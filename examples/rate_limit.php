<?php

// set directory
chdir(__DIR__);
require 'init.i.php';

// When the API answers that the usage limit is reached, the library waits the number of seconds the API asks for and
// tries again, by default up to 3 times per request and never longer than 60 seconds at a time. Both can be changed
// in the last argument of \Arctic\Api::init(), with 'rate_limit_retries' and 'rate_limit_max_wait'.
//
// If the limit still applies after that, the library raises \Arctic\Exception\RateLimited.
try {
	foreach (\Arctic\Iterator::query('Arctic\Model\Person\Person', 'iscustomer = TRUE') as $person) {
		printf("* %s %s (#%d)\n", $person->namefirst, $person->namelast, $person->id);
	}
}
catch (\Arctic\Exception\RateLimited $e) {
	printf("The usage limit is still in force. Try again in %d seconds.\n", $e->getRetryAfter());
}
