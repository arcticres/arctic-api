<?php

// A stand-in for the Arctic Reservations API, served by PHP's built-in web server. tests/run.php starts it and points
// the library at it, so the offline tests can run without an Arctic installation.
//
// The first segment of the address names a scenario (see the cases below); the rest is the API path. Every request is
// recorded in the file named by the ARCTIC_STUB_STATE environment variable so that tests can look at what was sent.

$state_file = getenv('ARCTIC_STUB_STATE');
$uri = parse_url($_SERVER['REQUEST_URI']);
$segments = explode('/', ltrim($uri['path'], '/'), 2);
$scenario = $segments[0];
$path = isset($segments[1]) ? trim($segments[1], '/') : '';
$query = array();
if (isset($uri['query'])) parse_str($uri['query'], $query);
$raw_body = file_get_contents('php://input');
$method = $_SERVER['REQUEST_METHOD'];
$authorization = isset($_SERVER['HTTP_AUTHORIZATION']) ? $_SERVER['HTTP_AUTHORIZATION'] : null;

// record the request
$state = is_file($state_file) ? json_decode(file_get_contents($state_file), true) : array();
if (!isset($state[$scenario])) $state[$scenario] = array();
$earlier_requests = $state[$scenario];
$state[$scenario][] = array(
	'method' => $method,
	'path' => $path,
	'query' => $query,
	'authorization' => $authorization,
	'user_agent' => isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : null,
	'accept' => isset($_SERVER['HTTP_ACCEPT']) ? $_SERVER['HTTP_ACCEPT'] : null,
	'content_type' => isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : null,
	'body' => $raw_body,
);
file_put_contents($state_file, json_encode($state), LOCK_EX);

function respond($status, $data, array $headers=array()) {
	http_response_code($status);
	header('Content-Type: application/json');
	foreach ($headers as $name => $value) header($name . ': ' . $value);
	echo json_encode($data);
	exit;
}

function countEarlier(array $earlier_requests, $is_token) {
	$count = 0;
	foreach ($earlier_requests as $request) {
		if ($is_token === ('oauth/application/token' === $request['path'])) $count++;
	}
	return $count;
}

function listEnvelope(array $query, $total, $make_entry) {
	$start = isset($query['start']) ? (int)$query['start'] : 0;
	$number = isset($query['number']) ? (int)$query['number'] : 50;
	if ($number < 1 || $number > 200) $number = 50;

	// the real API returns 50 rows for a query with a page size under 5, while reporting the number asked for
	$rows = (isset($query['query']) && $number < 5) ? 50 : $number;

	$entries = array();
	for ($index = $start; $index < min($total, $start + $rows); $index++) {
		$entries[] = $make_entry($index + 1);
	}

	return array('start' => $start, 'page' => (int)floor($start / $number), 'number' => $number, 'total' => $total, 'entries' => $entries);
}

// SIGN-IN
if ('oauth/application/token' === $path) {
	parse_str($raw_body, $form);
	if ('badlogin' === $scenario) respond(200, array('error' => 'invalid_grant'));
	if (!isset($form['grant_type'], $form['client_id'], $form['client_secret'], $form['username'], $form['password'])) respond(200, array('error' => 'invalid_request'));
	respond(200, array(
		'access_token' => 'token-' . (countEarlier($earlier_requests, true) + 1),
		'token_type' => 'bearer',
		'expires_in' => ('expiry' === $scenario ? 31 : 3600),
		'refresh_token' => 'refresh',
	));
}

// every other call must be signed in; the token named "stale-token" stands for one that has expired
if (null === $authorization || 0 !== strpos($authorization, 'Bearer token-')) {
	respond(403, array('error' => 'forbidden', 'details' => 'Not signed in.'));
}

// SCENARIOS THAT FAIL
$earlier_calls = countEarlier($earlier_requests, false);
switch ($scenario) {
	case 'ratelimit-once':
		if (0 === $earlier_calls) respond(429, array('error' => 'rate_limited', 'details' => 'API usage limit reached. Retry after 1 seconds.'), array('Retry-After' => '1'));
		break;
	case 'ratelimit-always':
		respond(429, array('error' => 'rate_limited', 'details' => 'API usage limit reached. Retry after 1 seconds.'), array('Retry-After' => '1'));
	case 'ratelimit-long':
		respond(429, array('error' => 'rate_limited', 'details' => 'API usage limit reached. Retry after 600 seconds.'), array('Retry-After' => '600'));
	case 'html500':
		http_response_code(500);
		header('Content-Type: text/html');
		echo '<html><head><style>body { color: red; }</style><title>Exception</title></head><body><h1>Something went wrong</h1></body></html>';
		exit;
	case 'empty502':
		http_response_code(502);
		exit;
	case 'notacceptable':
		respond(406, array('error' => 'not_acceptable', 'details' => 'Nope.'));
}

// THE API
$parts = explode('/', $path);
$resource = $parts[0];
$id = isset($parts[1]) ? $parts[1] : null;
$sub = isset($parts[2]) ? $parts[2] : null;
$body = ('' !== $raw_body ? json_decode($raw_body, true) : null);

if ('log' === $resource) {
	$total = 450;
	$after = isset($query['after_id']) ? (int)$query['after_id'] : 0;
	$number = isset($query['number']) ? (int)$query['number'] : 50;
	$log = array();
	for ($entry_id = $after + 1; $entry_id <= min($total, $after + $number); $entry_id++) {
		$log[] = array('id' => (string)$entry_id, 'timestamp' => '2026-01-01 00:00:00', 'type' => 'update', 'model' => 'reservation', 'modelid' => '1', 'delta' => array());
	}
	respond(200, array('log' => $log, 'next' => $log ? 'log?after_id=' . ($after + count($log)) : null));
}

if ('explanation' === $id) {
	if (empty($query['query'])) respond(400, array('error' => 'query_parser', 'details' => 'No query.'));
	respond(200, array('query' => $query['query'], 'filter' => array(), 'html' => '<p>explained</p>'));
}

// lists
if ('GET' === $method && null === $id) {
	$id_field = (in_array($resource, array('reservation', 'rental')) ? 'activityid' : 'id');
	$total = ('paging' === $scenario ? 120 : 7);
	respond(200, listEnvelope($query, $total, function ($number) use ($id_field, $query) {
		return array($id_field => $number, 'name' => 'Row ' . $number, 'sent_query' => isset($query['query']) ? $query['query'] : null);
	}));
}

// sub-lists and actions on one record
if (null !== $sub) {
	if ('email' === $sub && 'GET' === $method) {
		respond(200, array('start' => 0, 'page' => 0, 'number' => 50, 'total' => 2, 'entries' => array(
			array('businessgroupid' => 1, 'id' => 11, 'name' => 'Confirmation', 'subject' => 'Your trip'),
			array('businessgroupid' => 1, 'id' => 12, 'name' => 'Reminder', 'subject' => 'Coming up'),
		)));
	}
	if ('email' === $sub) respond(200, array('id' => 77, 'sent_query' => $query));
	if ('update-allocations' === $sub && isset($query['is_trusted']) && '0' === $query['is_trusted']) respond(200, array('error' => 'Not enough inventory.'));
	if ('POST' === $method) respond(200, array('id' => (int)$id, 'name' => $sub, 'sent_query' => $query, 'sent_body' => $body));

	// a sub-list
	respond(200, array('entries' => array(
		array('id' => 1, 'activityid' => (int)$id, 'name' => $sub . ' 1'),
		array('id' => 2, 'activityid' => (int)$id, 'name' => $sub . ' 2'),
	)));
}

// one record
switch ($method) {
	case 'GET':
		if ('999999' === $id) respond(404, array('error' => 'not_found', 'details' => 'Unable to load the requested object.'));
		$id_field = (in_array($resource, array('reservation', 'rental')) ? 'activityid' : 'id');
		respond(200, array($id_field => (int)$id, 'name' => 'Row ' . $id, 'sent_query' => $query));
	case 'POST':
		if (!is_array($body)) respond(400, array('error' => 'bad_request', 'details' => 'A JSON body is required.'));
		$id_field = (in_array($resource, array('reservation', 'rental')) ? 'activityid' : 'id');
		respond(200, array_merge($body, array($id_field => 501)));
	case 'PUT':
		if (!is_array($body)) respond(400, array('error' => 'bad_request', 'details' => 'A JSON body is required.'));
		respond(200, array_merge(array('id' => (int)$id, 'name' => 'Row ' . $id), $body));
	case 'DELETE':
		respond(200, array('deleted' => true));
}

respond(404, array('error' => 'invalid_request_or_method', 'details' => 'API end point does not support the requested method or API call.'));
