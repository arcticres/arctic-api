<?php

// Settings for the live tests (php tests/run.php --live). Copy this file to tests/config.php, which git ignores, and
// fill it in. Use an API client on a TEST installation: --write creates, changes and deletes records.
//
// Each value can also be given as an environment variable in place of this file:
// ARCTIC_INSTALLATION, ARCTIC_USERNAME, ARCTIC_PASSWORD, ARCTIC_CLIENT_ID, ARCTIC_CLIENT_SECRET,
// and optionally ARCTIC_HOST and ARCTIC_INSECURE=1 (plain http, for a copy running on your own machine).

return array(
	'installation' => 'yourinstallation',
	'username' => '',
	'password' => '',
	'params' => array(
		'client_id' => '',
		'client_secret' => '',
		// 'host' => 'localhost:8888',
		// 'secure' => false,
	),
);
