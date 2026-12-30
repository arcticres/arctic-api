<?php

// set directory
chdir(__DIR__);
require 'init.i.php';

// trips that started in the last three days and have at least one guest
$query = sprintf("start >= '%s' AND start <= '%s' AND guests >= 1 ORDER BY start", date('Y-m-d', strtotime('-3 days')), date('Y-m-d'));

$trips = \Arctic\Model\Trip\Trip::query($query);
foreach ($trips as $trip) {
    echo '* ', $trip->name, ' ', $trip->start, ' ', $trip->starttime, PHP_EOL;
}
