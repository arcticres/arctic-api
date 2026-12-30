<?php

// set directory
chdir(__DIR__);
require 'init.i.php';

// Ask only for what changed since the last run, in place of reading every reservation again.
// The ID of the last log entry handled is kept in a file between runs.
$position_file = __DIR__ . '/changelog_position.txt';
$models = array(\Arctic\ChangeLog::MODEL_RESERVATION, \Arctic\ChangeLog::MODEL_ACTIVITY);

if (!is_file($position_file)) {
	// first run: start from the newest entry
	$newest = \Arctic\ChangeLog::fetch($models, array('number' => 1));
	if ($newest['log']) file_put_contents($position_file, $newest['log'][0]['id']);
	echo 'Starting position saved. Run again to see what has changed since.', PHP_EOL;
	exit;
}

$entries = \Arctic\ChangeLog::fetchAllAfter($models, trim(file_get_contents($position_file)));
foreach ($entries as $entry) {
	printf("* %s %s %s #%s\n", $entry['timestamp'], $entry['type'], $entry['model'], $entry['modelid']);
	file_put_contents($position_file, $entry['id']);
}
printf("%d change(s).\n", count($entries));
