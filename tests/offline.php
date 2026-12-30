<?php

// Offline tests: the library talks to the stand-in API in tests/stub.php, served by PHP's built-in web server.

use Arctic\Api;
use Arctic\Exception;
use Arctic\Model;

/**
 * A cache that tests can fill in advance and look inside.
 */
final class TestCache implements \Arctic\Cache\Cache
{
	public $data = array();

	public function initiate(?array $config=null) {
		return true;
	}

	public function insert($key, $value, $ttl=0) {
		if (!isset($this->data[$key])) $this->data[$key] = $value;
		return true;
	}

	public function update($key, $value, $ttl=0) {
		if (isset($this->data[$key])) $this->data[$key] = $value;
		return true;
	}

	public function set($key, $value, $ttl=0) {
		$this->data[$key] = $value;
	}

	public function get($key) {
		return isset($this->data[$key]) ? $this->data[$key] : null;
	}

	public function remove($key) {
		unset($this->data[$key]);
	}

	public static function isViableDefaultCacheType(?array $config=null) {
		return false;
	}
}

final class Stub
{
	public static $port;
	public static $state_file;
	private static $_process;

	public static function start() {
		// find a free port
		$socket = stream_socket_server('tcp://127.0.0.1:0');
		$name = stream_socket_get_name($socket, false);
		self::$port = (int)substr($name, strrpos($name, ':') + 1);
		fclose($socket);

		self::$state_file = tempnam(sys_get_temp_dir(), 'arctic-stub-');

		$environment = getenv();
		$environment['ARCTIC_STUB_STATE'] = self::$state_file;
		self::$_process = proc_open(
			array(PHP_BINARY, '-S', '127.0.0.1:' . self::$port, __DIR__ . '/stub.php'),
			array(0 => array('pipe', 'r'), 1 => array('file', '/dev/null', 'w'), 2 => array('file', '/dev/null', 'w')),
			$pipes, __DIR__, $environment
		);

		// wait for it to accept connections
		for ($attempt = 0; $attempt < 50; $attempt++) {
			$connection = @fsockopen('127.0.0.1', self::$port, $error_number, $error_message, 0.2);
			if ($connection) {
				fclose($connection);
				return;
			}
			usleep(100000);
		}

		throw new \RuntimeException('The stand-in API did not start.');
	}

	public static function stop() {
		if (self::$_process) {
			proc_terminate(self::$_process);
			proc_close(self::$_process);
		}
		if (self::$state_file && is_file(self::$state_file)) unlink(self::$state_file);
	}

	/**
	 * Point the library at one scenario of the stand-in API, with a fresh state and cache.
	 */
	public static function connect($scenario, array $params=array()) {
		// forget what the scenario was sent before
		$state = json_decode(file_get_contents(self::$state_file), true);
		if (is_array($state) && isset($state[$scenario])) {
			unset($state[$scenario]);
			file_put_contents(self::$state_file, json_encode($state), LOCK_EX);
		}

		Api::deinit();
		Api::init('test', 'api-user', 'api-password', array_merge(array(
			'client_id' => 'client',
			'client_secret' => 'secret',
			'host' => '127.0.0.1:' . self::$port,
			'api_path' => '/' . $scenario . '/',
			'secure' => false,
			'cache' => 'Local',
		), $params));
	}

	/**
	 * The requests the stand-in API has received for one scenario, without the sign-in calls unless asked for.
	 */
	public static function requests($scenario, $include_sign_in=false) {
		clearstatcache();
		$state = json_decode(file_get_contents(self::$state_file), true);
		$requests = isset($state[$scenario]) ? $state[$scenario] : array();
		if ($include_sign_in) return $requests;

		return array_values(array_filter($requests, function ($request) {
			return 'oauth/application/token' !== $request['path'];
		}));
	}
}

Stub::start();
register_shutdown_function(array('Stub', 'stop'));

Tests::run('every class in the library loads', function () {
	$directory = dirname(__DIR__) . '/includes';
	$loaded = 0;
	foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
		if ('php' !== $file->getExtension()) continue;
		$class = 'Arctic\\' . str_replace('/', '\\', substr($file->getPathname(), strlen($directory) + 1, -4));
		Tests::check(class_exists($class) || interface_exists($class), $class . ' was not found in ' . $file->getFilename());
		$loaded++;
	}
	Tests::check($loaded > 60, 'found the class files (' . $loaded . ')');
});

Tests::run('signs in with the password grant and sends the token', function () {
	Stub::connect('signin');
	$person = Model\Person\Person::load(12);
	$requests = Stub::requests('signin', true);

	Tests::same(2, count($requests), 'requests sent');
	Tests::same('POST', $requests[0]['method'], 'sign-in method');
	Tests::same('oauth/application/token', $requests[0]['path'], 'sign-in path');
	parse_str($requests[0]['body'], $form);
	Tests::same(array('client_id' => 'client', 'client_secret' => 'secret', 'grant_type' => 'password', 'username' => 'api-user', 'password' => 'api-password'), $form, 'sign-in fields');
	Tests::same('application/json', $requests[0]['accept'], 'Accept header');
	Tests::same('Bearer token-1', $requests[1]['authorization'], 'Authorization header');
	Tests::same('ArcticAPI/' . Api::VERSION, $requests[1]['user_agent'], 'User-Agent header');
	Tests::same(12, $person->id, 'loaded ID');
});

Tests::run('a failed sign-in raises Unauthorized', function () {
	Stub::connect('badlogin');
	$exception = Tests::throws('Arctic\Exception\Unauthorized', function () { Model\Person\Person::load(12); }, 'failed sign-in');
	if ($exception) Tests::same(401, $exception->getCode(), 'exception code');
});

Tests::run('browse, load, insert, update and delete send the right requests', function () {
	Stub::connect('crud');

	$people = Model\Person\Person::browse(0, 3);
	Tests::same(3, count($people), 'rows in the page');
	Tests::same(7, $people->getTotal(), 'total');
	Tests::same(1, $people[0]->getID(), 'ID of the first row');

	$person = new Model\Person\Person();
	$person->namefirst = 'Ada';
	$person->insert();
	Tests::same(501, $person->getID(), 'ID after insert');

	$person->namelast = 'Lovelace';
	$person->update();
	$person->delete();

	$requests = Stub::requests('crud');
	Tests::same(array('GET', 'POST', 'PUT', 'DELETE'), array_column($requests, 'method'), 'methods');
	Tests::same(array('person', 'person', 'person/501', 'person/501'), array_column($requests, 'path'), 'paths');
	Tests::same(array('start' => '0', 'number' => '3'), $requests[0]['query'], 'paging parameters');
	Tests::same(array('namefirst' => 'Ada'), json_decode($requests[1]['body'], true), 'insert body');
	Tests::same('application/json', $requests[1]['content_type'], 'insert content type');
	Tests::same(array('namelast' => 'Lovelace'), json_decode($requests[2]['body'], true), 'update sends only what changed');
});

Tests::run('load passes extra parameters such as expand', function () {
	Stub::connect('expand');
	$invoice = Model\Invoice\Invoice::load(9, array('expand' => 'person,items'));
	$requests = Stub::requests('expand');
	Tests::same('invoice/9', $requests[0]['path'], 'path');
	Tests::same(array('expand' => 'person,items'), $requests[0]['query'], 'query string');
	Tests::same(9, $invoice->id, 'loaded ID');
});

Tests::run('errors carry the HTTP status', function () {
	Stub::connect('errors');
	$exception = Tests::throws('Arctic\Exception\NotFound', function () { Model\Person\Person::load(999999); }, 'missing record');
	if ($exception) Tests::same(404, $exception->getCode(), 'exception code');

	Stub::connect('notacceptable');
	$exception = Tests::throws('Arctic\Exception\NotAcceptable', function () { Model\Person\Person::load(1); }, '406 response');
	if ($exception) Tests::same(406, $exception->getCode(), 'exception code');
});

Tests::run('an HTML error page raises Server, not Parse', function () {
	Stub::connect('html500');
	$exception = Tests::throws('Arctic\Exception\Server', function () { Model\Person\Person::load(1); }, 'HTML 500');
	if ($exception) {
		Tests::same(500, $exception->getCode(), 'exception code');
		Tests::check(false === strpos($exception->getMessage(), '<'), 'the message has no HTML in it');
		Tests::check(false === strpos($exception->getMessage(), 'color: red'), 'the message has no stylesheet in it');
	}

	Stub::connect('empty502');
	$exception = Tests::throws('Arctic\Exception\Server', function () { Model\Person\Person::load(1); }, 'empty 502');
	if ($exception) Tests::same(502, $exception->getCode(), 'exception code');
});

Tests::run('a 429 is waited out and retried', function () {
	Stub::connect('ratelimit-once');
	$started = microtime(true);
	$person = Model\Person\Person::load(4);
	$waited = microtime(true) - $started;

	Tests::same(4, $person->id, 'loaded ID after the retry');
	Tests::same(2, count(Stub::requests('ratelimit-once')), 'requests sent');
	Tests::check($waited >= 1.0, sprintf('waited the second the API asked for (waited %.2f s)', $waited));
});

Tests::run('a 429 that does not clear raises RateLimited', function () {
	Stub::connect('ratelimit-always', array('rate_limit_retries' => 1));
	$exception = Tests::throws('Arctic\Exception\RateLimited', function () { Model\Person\Person::load(4); }, 'retries used up');
	if ($exception) {
		Tests::same(429, $exception->getCode(), 'exception code');
		Tests::same(1, $exception->getRetryAfter(), 'retry after');
	}
	Tests::same(2, count(Stub::requests('ratelimit-always')), 'requests sent (the first try and one retry)');
});

Tests::run('a 429 with a long wait raises RateLimited at once', function () {
	Stub::connect('ratelimit-long');
	$started = microtime(true);
	$exception = Tests::throws('Arctic\Exception\RateLimited', function () { Model\Person\Person::load(4); }, 'wait longer than rate_limit_max_wait');
	if ($exception) Tests::same(600, $exception->getRetryAfter(), 'retry after');
	Tests::check((microtime(true) - $started) < 1.0, 'did not wait');
	Tests::same(1, count(Stub::requests('ratelimit-long')), 'requests sent');
});

Tests::run('rate_limit_retries 0 turns the waiting off', function () {
	Stub::connect('ratelimit-once', array('rate_limit_retries' => 0));
	Tests::throws('Arctic\Exception\RateLimited', function () { Model\Person\Person::load(4); }, 'no retry');
});

Tests::run('a token that has expired is replaced before the next call', function () {
	// the stand-in API hands out tokens that last 31 seconds; the library treats a token as expired 30 seconds early
	Stub::connect('expiry');
	Model\Person\Person::load(1);
	sleep(2);
	Model\Person\Person::load(2);

	$requests = Stub::requests('expiry');
	Tests::same(array('Bearer token-1', 'Bearer token-2'), array_column($requests, 'authorization'), 'tokens used');
});

Tests::run('a rejected cached token is replaced and the call retried', function () {
	$cache = new TestCache();
	$cache->data['token::api-user'] = 'stale-token';
	Stub::connect('stale', array('cache' => $cache));

	$person = Model\Person\Person::load(3);
	Tests::same(3, $person->id, 'loaded ID after the retry');
	Tests::same(array('Bearer stale-token', 'Bearer token-1'), array_column(Stub::requests('stale'), 'authorization'), 'tokens used');
	Tests::same('token-1', $cache->data['token::api-user'], 'the new token was cached');
});

Tests::run('reservations and rentals are identified by activityid', function () {
	Stub::connect('activityid');
	$reservations = Model\Reservation\Reservation::browse(0, 2);
	Tests::same(1, $reservations[0]->getID(), 'ID from a list');
	Tests::same(2, count($reservations[1]->members), 'guests of a listed reservation');

	$rentals = Model\Rental\Rental::query('activityid > 0');
	Tests::same(1, $rentals[0]->getID(), 'rental ID from a list');

	$reservation = new Model\Reservation\Reservation();
	$reservation->tripid = 5;
	$reservation->insert();
	Tests::same(501, $reservation->getID(), 'ID after insert');

	$paths = array_column(Stub::requests('activityid'), 'path');
	Tests::check(in_array('reservation/2/member', $paths), 'guests were read from reservation/2/member');
});

Tests::run('the iterator reads every page once', function () {
	Stub::connect('paging');
	$iterator = \Arctic\Iterator::browse('Arctic\Model\Person\Person');
	$iterator->setNumberPerPage(50);
	$ids = array();
	foreach ($iterator as $person) $ids[] = $person->id;
	Tests::same(range(1, 120), $ids, 'IDs read');
	Tests::same(3, count(Stub::requests('paging')), 'pages read');
});

Tests::run('the iterator sorts a query by ID unless it already has a sort order', function () {
	Stub::connect('paging');
	foreach (\Arctic\Iterator::query('Arctic\Model\Person\Person', 'id > 0') as $person) break;
	foreach (\Arctic\Iterator::query('Arctic\Model\Reservation\Reservation', 'activityid > 0') as $reservation) break;
	foreach (\Arctic\Iterator::query('Arctic\Model\Person\Person', 'id > 0 order by namelast') as $person) break;

	$queries = array();
	foreach (Stub::requests('paging') as $request) $queries[] = $request['query']['query'];
	Tests::same(array('id > 0 ORDER BY id', 'activityid > 0 ORDER BY activityid', 'id > 0 order by namelast'), $queries, 'queries sent');
});

Tests::run('the iterator copes with the API returning more rows than asked for', function () {
	// a query with a page size under 5 comes back with 50 rows
	Stub::connect('paging');
	$iterator = \Arctic\Iterator::query('Arctic\Model\Person\Person', 'id > 0');
	$iterator->setNumberPerPage(3);
	$ids = array();
	foreach ($iterator as $person) $ids[] = $person->id;
	Tests::same(range(1, 120), $ids, 'IDs read, none twice');

	$iterator->setNumberPerPage(5000);
	foreach ($iterator as $person) break;
	$requests = Stub::requests('paging');
	Tests::same('200', $requests[count($requests) - 1]['query']['number'], 'page size is capped at 200');
});

Tests::run('sub-activities of a group are found with a query', function () {
	Stub::connect('subactivities');
	$activity = Model\Activity\Activity::load(40);
	Tests::same(7, count($activity->subactivities), 'sub-activities');
	$requests = Stub::requests('subactivities');
	Tests::same('parentactivityid = 40 ORDER BY id', $requests[1]['query']['query'], 'query sent');
});

Tests::run('activity actions send their options and refresh the record', function () {
	Stub::connect('actions');
	$activity = Model\Activity\Activity::load(5);
	$activity->rebuildInvoice(true);
	Tests::same('rebuild-invoice', $activity->name, 'the record was refreshed from the response');
	$activity->updateAllocations();

	$exception = Tests::throws('Arctic\Exception', function () use ($activity) { $activity->updateAllocations(false); }, 'inventory not available');
	if ($exception) Tests::check(false !== strpos($exception->getMessage(), 'Not enough inventory'), 'the API error is in the message');

	$requests = Stub::requests('actions');
	Tests::same(array('activity/5', 'activity/5/rebuild-invoice', 'activity/5/update-allocations', 'activity/5/update-allocations'), array_column($requests, 'path'), 'paths');
	Tests::same(array('POST', 'POST', 'POST'), array_slice(array_column($requests, 'method'), 1), 'methods');
	Tests::same(array('preserve_custom' => '1'), $requests[1]['query'], 'rebuildInvoice(true)');
	Tests::same(array(), $requests[2]['query'], 'updateAllocations()');
	Tests::same(array('is_trusted' => '0'), $requests[3]['query'], 'updateAllocations(false)');
});

Tests::run('email templates can be listed and an email sent', function () {
	Stub::connect('email');
	foreach (array('Arctic\Model\Person\Person', 'Arctic\Model\Invoice\Invoice', 'Arctic\Model\Inquiry\Inquiry', 'Arctic\Model\Reservation\Reservation') as $class) {
		$record = $class::load(3);
		$templates = $record->emailTemplates();
		Tests::same(array(11, 12), array_column($templates, 'id'), $class . ' template IDs');
		Tests::same(true, $record->email(12, true), $class . ' email() result');
	}

	$requests = Stub::requests('email');
	Tests::same('GET', $requests[1]['method'], 'template list method');
	Tests::same('person/3/email', $requests[1]['path'], 'template list path');
	Tests::same('POST', $requests[2]['method'], 'send method');
	Tests::same(array('templateid' => '12', 'outbox' => '1'), $requests[2]['query'], 'send parameters go in the address');
	Tests::same('reservation/3/email', $requests[11]['path'], 'reservation send path');
});

Tests::run('explain asks how a query is read', function () {
	Stub::connect('explain');
	$explanation = Model\Person\Person::explain('namelast = "Smith"');
	Tests::same('namelast = "Smith"', $explanation['query'], 'query echoed');
	$requests = Stub::requests('explain');
	Tests::same('person/explanation', $requests[0]['path'], 'path');
});

Tests::run('the change log is read page by page', function () {
	Stub::connect('changelog');
	$page = \Arctic\ChangeLog::fetch(array('reservation', 'activity'), array('number' => 10));
	Tests::same(10, count($page['log']), 'entries in one page');

	$entries = \Arctic\ChangeLog::fetchAllAfter('reservation', '100', true);
	Tests::same(350, count($entries), 'entries after entry 100');
	Tests::same('101', $entries[0]['id'], 'first entry');
	Tests::same('450', $entries[349]['id'], 'last entry');

	$requests = Stub::requests('changelog');
	Tests::same(array('number' => '10', 'models' => 'reservation,activity'), $requests[0]['query'], 'first call');
	Tests::same(array('after_id' => '100', 'number' => '200', 'data' => '1', 'models' => 'reservation'), $requests[1]['query'], 'second call');
	Tests::same(4, count($requests), 'calls made (one page of 10, then 200 + 150 + an empty page)');
});

Tests::run('webhook signatures are checked', function () {
	// the signature below was worked out separately, as HMAC-SHA256 of "2026-12-09 17:19:20:reservation:632:abc123"
	$delivery = array(
		'id' => 9, 'token' => 'abc123', 'model' => 'reservation', 'modelid' => 632, 'timestamp' => '2026-12-09 17:19:20',
		'type' => 'update', 'attempt' => 1,
		'signature' => '29cf12904060adc63a32008bf59c4319a8df2059f00899ff038eb8a5fbb0705c',
	);
	Tests::same(true, \Arctic\Webhook::isValid($delivery, 'test-secret'), 'right secret');
	Tests::same(false, \Arctic\Webhook::isValid($delivery, 'other-secret'), 'wrong secret');
	Tests::same(false, \Arctic\Webhook::isValid(array_merge($delivery, array('modelid' => 633)), 'test-secret'), 'changed delivery');
	Tests::same(false, \Arctic\Webhook::isValid(array('signature' => 'x'), 'test-secret'), 'missing fields');
	Tests::same(false, \Arctic\Webhook::isValid(null, 'test-secret'), 'not a delivery');
});

Tests::run('an unknown method raises BadMethodCallException', function () {
	Stub::connect('unknown');
	$exception = Tests::throws('BadMethodCallException', function () { Model\Person\Person::load(1)->noSuchMethod(); }, 'unknown method');
	if ($exception) Tests::check(false !== strpos($exception->getMessage(), 'noSuchMethod'), 'the message names the method');
});
