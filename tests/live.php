<?php

// Live tests: the library talks to a real Arctic Reservations installation. This file only reads; tests/write.php
// (run with --write) creates, changes and deletes records.

use Arctic\Api;
use Arctic\Model;

final class Live
{
	/**
	 * Connect the library to the installation under test. Returns false (after saying why) if there is none.
	 */
	public static function connect() {
		$config = null;
		if (is_file(__DIR__ . '/config.php')) {
			$config = require __DIR__ . '/config.php';
		}
		elseif (getenv('ARCTIC_INSTALLATION')) {
			$config = array(
				'installation' => getenv('ARCTIC_INSTALLATION'),
				'username' => getenv('ARCTIC_USERNAME'),
				'password' => getenv('ARCTIC_PASSWORD'),
				'params' => array('client_id' => (string)getenv('ARCTIC_CLIENT_ID'), 'client_secret' => (string)getenv('ARCTIC_CLIENT_SECRET')),
			);
			if (getenv('ARCTIC_HOST')) $config['params']['host'] = getenv('ARCTIC_HOST');
			if (getenv('ARCTIC_INSECURE')) $config['params']['secure'] = false;
		}

		if (!is_array($config) || empty($config['username']) || empty($config['password'])) {
			echo "  No installation to test against: copy tests/config.example.php to tests/config.php and fill it in.\n";
			return false;
		}

		$params = isset($config['params']) ? $config['params'] : array();
		if (!isset($params['timeout'])) $params['timeout'] = 60;

		Api::deinit();
		Api::init($config['installation'], $config['username'], $config['password'], $params);
		echo '  Installation: ' . (isset($params['host']) ? $params['host'] : $config['installation'] . '.arcticres.com') . "\n";

		return true;
	}

	/**
	 * The field names a class documents with @property tags (its own fields and its related records).
	 */
	public static function documentedFields($class) {
		$reflection = new \ReflectionClass($class);
		preg_match_all('/@property(?:-read|-write)?\s+\S+\s+\$(\w+)/', (string)$reflection->getDocComment(), $matches);
		return $matches[1];
	}

	/**
	 * Fields that a record came back with but its class does not document. Custom fields that an outfitter has added
	 * are expected here, so this is reported and does not fail a test.
	 */
	public static function undocumentedFields($class, array $record) {
		return array_values(array_diff(array_keys($record), self::documentedFields($class)));
	}

	public static $undocumented = array();
}

if (!Live::connect()) return;

// sign in once before anything else: if that fails, stop, so that a wrong password is tried one time and not once per
// test (repeated failed sign-ins get the caller's IP address blocked by the installation)
try {
	Model\BusinessGroup::browse(0, 1);
}
catch (\Arctic\Exception\Unauthorized $e) {
	Tests::run('sign in', function () use ($e) {
		Tests::check(false, 'signing in failed, so no live test was run: ' . $e->getMessage());
	});
	return;
}

// every record type that has a list of its own; null marks one that not every installation or API client can read
$top_level = array(
	'Arctic\Model\Person\Person', 'Arctic\Model\Invoice\Invoice', 'Arctic\Model\Activity\Activity', 'Arctic\Model\Reservation\Reservation',
	'Arctic\Model\Trip\Trip', 'Arctic\Model\Trip\TripType', 'Arctic\Model\Rental\Rental', 'Arctic\Model\Rental\Item',
	'Arctic\Model\Inventory\Item', 'Arctic\Model\Inventory\Allocation', 'Arctic\Model\Inquiry\Inquiry', 'Arctic\Model\Task\Task',
	'Arctic\Model\ActivityLog\Entry', 'Arctic\Model\Accounting\Transaction', 'Arctic\Model\Accounting\Sale', 'Arctic\Model\Account',
	'Arctic\Model\TaxRate', 'Arctic\Model\BusinessGroup', 'Arctic\Model\Country', 'Arctic\Model\FormField',
	'Arctic\Model\Store\ShippingClass', 'Arctic\Model\Store\ShippingMethod', 'Arctic\Model\Store\TaxRule',
	'Arctic\Model\Evaluation\Response', 'Arctic\Model\TripForm\Response', 'Arctic\Model\Guide\Guide',
);

foreach ($top_level as $class) {
	Tests::run('list and load ' . substr($class, strlen('Arctic\Model\\')), function () use ($class) {
		try {
			$records = $class::browse(0, 5);
		}
		catch (\Arctic\Exception\Forbidden $e) {
			Tests::skip('this API client is not allowed to read it');
		}

		Tests::check($records->getTotal() >= count($records), 'total is at least the rows returned');
		if (0 === count($records)) Tests::skip('no records on this installation');

		$first = $records[0];
		Tests::check(!empty($first->getID()), 'a listed record has an ID');

		$loaded = $class::load($first->getID());
		Tests::same($first->getID(), $loaded->getID(), 'the same record loads by its ID');

		$undocumented = Live::undocumentedFields($class, $loaded->toArray());
		if ($undocumented) Live::$undocumented[$class] = $undocumented;
	});
}

// related records that are read through their parent
$children = array(
	array('Arctic\Model\Person\Person', array('emailaddresses', 'phonenumbers', 'addresses', 'notes')),
	array('Arctic\Model\Invoice\Invoice', array('groups', 'items', 'transactions')),
	array('Arctic\Model\Reservation\Reservation', array('members')),
	array('Arctic\Model\Trip\Trip', array('pricinglevels', 'components', 'fees')),
	array('Arctic\Model\Trip\TripType', array('pricinglevels', 'components', 'fees')),
	array('Arctic\Model\Rental\Rental', array('includes')),
	array('Arctic\Model\Rental\Item', array('pricinglevels')),
);

foreach ($children as $child) {
	list($class, $references) = $child;
	Tests::run('related records of ' . substr($class, strlen('Arctic\Model\\')) . ' (' . implode(', ', $references) . ')', function () use ($class, $references) {
		try {
			$records = $class::browse(0, 20);
		}
		catch (\Arctic\Exception\Forbidden $e) {
			Tests::skip('this API client is not allowed to read it');
		}
		if (0 === count($records)) Tests::skip('no records on this installation');

		$definitions = $records[0]->getReferenceDefinitions();
		foreach ($references as $reference) {
			$child_class = ltrim($definitions[$reference]->getModelClass(), '\\');
			$found = false;
			foreach ($records as $record) {
				$count = count($record->$reference);
				Tests::check($count >= 0, $reference . ' can be counted');
				foreach ($record->$reference as $related) {
					$found = true;
					$undocumented = Live::undocumentedFields($child_class, $related->toArray());
					if ($undocumented) Live::$undocumented[$child_class] = $undocumented;
					break 2;
				}
			}
			if (!$found) echo '          (no ' . $reference . " on the first 20 records)\n";
		}
	});
}

Tests::run('queries, sorting and the iterator', function () {
	$people = Model\Person\Person::query('id > 0 ORDER BY id DESC', array('number' => 5));
	Tests::check(count($people) <= 5, 'the page size is respected');
	if (count($people) > 1) Tests::check($people[0]->id > $people[1]->id, 'sorted newest first');

	$total = Model\Person\Person::browse(0, 1)->getTotal();
	$iterator = \Arctic\Iterator::query('Arctic\Model\Person\Person', 'id > 0');
	$iterator->setNumberPerPage(200);
	$ids = array();
	foreach ($iterator as $person) {
		$ids[] = $person->id;
		if (count($ids) >= 450) break;
	}
	Tests::same(count($ids), count(array_unique($ids)), 'no person is read twice');
	Tests::same(min(450, $total), count($ids), 'every person is read (up to 450)');
});

Tests::run('explain and a query the API can not read', function () {
	$explanation = Model\Person\Person::explain('namelast = "Smith"');
	Tests::check(isset($explanation['query']) && isset($explanation['html']), 'the explanation has query and html');

	$exception = Tests::throws('Arctic\Exception\BadRequest', function () { Model\Person\Person::query('this is not === a query'); }, 'bad query');
	if ($exception) Tests::same(400, $exception->getCode(), 'exception code');
});

Tests::run('a record that does not exist raises NotFound', function () {
	$exception = Tests::throws('Arctic\Exception\NotFound', function () { Model\Person\Person::load(2000000000); }, 'missing person');
	if ($exception) Tests::same(404, $exception->getCode(), 'exception code');
});

Tests::run('load with expand', function () {
	$invoices = Model\Invoice\Invoice::browse(0, 1);
	if (0 === count($invoices)) Tests::skip('no invoices on this installation');

	Api::getInstance()->getCacheManager()->forceNoCacheForNext();
	$invoice = Model\Invoice\Invoice::load($invoices[0]->id, array('expand' => 'person'));
	Tests::same($invoices[0]->personid, $invoice->person->id, 'the person came with the invoice');
});

Tests::run('the change log', function () {
	try {
		$page = \Arctic\ChangeLog::fetch(array('reservation', 'reservationmember', 'activity'), array('number' => 5));
	}
	catch (\Arctic\Exception\Forbidden $e) {
		Tests::skip('this API client is not allowed to read it');
	}
	Tests::check(isset($page['log']) && is_array($page['log']), 'the response has a log');
	Tests::check(count($page['log']) <= 5, 'the page size is respected');
	if ($page['log']) {
		Tests::same(array(), array_values(array_diff(array('id', 'timestamp', 'type', 'model', 'modelid'), array_keys($page['log'][0]))), 'fields missing from a log entry');
		$newer = \Arctic\ChangeLog::fetch('reservation,reservationmember,activity', array('after_id' => $page['log'][0]['id'], 'number' => 3));
		Tests::check(is_array($newer['log']), 'after_id is accepted');
	}
});

Tests::run('email template lists (nothing is sent)', function () {
	foreach (array('Arctic\Model\Person\Person', 'Arctic\Model\Invoice\Invoice', 'Arctic\Model\Inquiry\Inquiry', 'Arctic\Model\Reservation\Reservation') as $class) {
		$records = $class::browse(0, 1);
		if (0 === count($records)) continue;
		$templates = $records[0]->emailTemplates();
		Tests::check(is_array($templates), $class . ' templates is a list');
		if ($templates) Tests::check(isset($templates[0]['id']) && isset($templates[0]['name']), $class . ' templates have an id and a name');
	}
});

Tests::run('rental item availability and price', function () {
	$items = Model\Rental\Item::browse(0, 1);
	if (0 === count($items)) Tests::skip('no rental items on this installation');

	$start = date('Y-m-d', strtotime('+30 days'));
	$end = date('Y-m-d', strtotime('+32 days'));
	Tests::check(is_array($items[0]->availability($start, $end)), 'availability is a list');
	Tests::check(is_array($items[0]->price($start, $end)), 'price is a list');
});

Tests::run('an invoice as a PDF', function () {
	$invoices = Model\Invoice\Invoice::browse(0, 1);
	if (0 === count($invoices)) Tests::skip('no invoices on this installation');

	$pdf = $invoices[0]->pdf();
	Tests::check(isset($pdf['filename']) && isset($pdf['data']), 'the response has filename and data');
	if (isset($pdf['data'])) Tests::same('%PDF', substr((string)base64_decode($pdf['data']), 0, 4), 'data is a base64 PDF');
});

Tests::run('sub-activities of a group', function () {
	$groups = Model\Activity\Activity::query('isgroup = true ORDER BY id', array('number' => 5));
	if (0 === count($groups)) Tests::skip('no group activities on this installation');
	Tests::check(count($groups[0]->subactivities) >= 0, 'sub-activities can be counted');
	foreach ($groups[0]->subactivities as $sub_activity) {
		Tests::same($groups[0]->id, $sub_activity->parentactivityid, 'a sub-activity points at its group');
	}
});

if (Live::$undocumented) {
	echo "\n  Fields returned that the classes do not document (custom fields are expected here):\n";
	foreach (Live::$undocumented as $class => $fields) echo '    ' . substr($class, strlen('Arctic\Model\\')) . ': ' . implode(', ', $fields) . "\n";
}

if ($GLOBALS['run_write']) {
	echo "\nLive tests that create, change and delete records\n";
	require __DIR__ . '/write.php';
}
