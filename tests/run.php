<?php

// Test runner for the Arctic API library. It needs nothing installed beyond PHP (7.4 or newer) with the curl extension.
//
//   php tests/run.php            the offline tests, against the stand-in API in tests/stub.php
//   php tests/run.php --live     also the read-only tests against a real installation
//   php tests/run.php --write    also the tests that create, change and delete records on that installation
//
// The live tests read the installation from tests/config.php (copy tests/config.example.php) or from the environment
// variables named in that file. Only ever point --write at a test installation.

error_reporting(E_ALL);
ini_set('display_errors', '1');

require dirname(__DIR__) . '/includes/Api.php';
spl_autoload_register('Arctic\\Api::autoloadClass');

final class Tests
{
	public static $passed = 0;
	public static $failed = array();
	public static $skipped = array();
	public static $notices = array();
	private static $_current;

	public static function run($name, callable $test) {
		self::$_current = $name;
		$failures_before = count(self::$failed);

		try {
			$test();
		}
		catch (SkipTest $e) {
			self::$skipped[] = $name . ': ' . $e->getMessage();
			echo '  skip  ' . $name . ' (' . $e->getMessage() . ")\n";
			return;
		}
		catch (\Throwable $e) {
			self::$failed[] = sprintf('%s: unexpected %s: %s (%s:%d)', $name, get_class($e), $e->getMessage(), basename($e->getFile()), $e->getLine());
		}

		if (count(self::$failed) === $failures_before) {
			self::$passed++;
			echo '  ok    ' . $name . "\n";
		}
		else {
			echo '  FAIL  ' . $name . "\n";
			foreach (array_slice(self::$failed, $failures_before) as $failure) echo '          ' . $failure . "\n";
		}
	}

	public static function check($condition, $message) {
		if (!$condition) self::$failed[] = self::$_current . ': ' . $message;
	}

	public static function same($expected, $actual, $message) {
		if ($expected !== $actual) {
			self::$failed[] = sprintf('%s: %s: expected %s, got %s', self::$_current, $message, var_export($expected, true), var_export($actual, true));
		}
	}

	/**
	 * Run $action and return the exception it throws (failing the test if it throws nothing, or the wrong class).
	 */
	public static function throws($class, callable $action, $message) {
		try {
			$action();
		}
		catch (\Throwable $e) {
			if (!($e instanceof $class)) self::$failed[] = sprintf('%s: %s: expected %s, got %s (%s)', self::$_current, $message, $class, get_class($e), $e->getMessage());
			return $e;
		}
		self::$failed[] = sprintf('%s: %s: expected %s, nothing was thrown', self::$_current, $message, $class);
		return null;
	}

	public static function skip($reason) {
		throw new SkipTest($reason);
	}
}

final class SkipTest extends \Exception
{
}

// any notice, warning or deprecation raised by the library fails the run
set_error_handler(function ($number, $message, $file, $line) {
	// silenced with @
	if (!(error_reporting() & $number)) return true;

	$key = sprintf('%s:%d %s', basename($file), $line, $message);
	Tests::$notices[$key] = true;
	return true;
});

$options = array_slice($argv, 1);
$run_live = in_array('--live', $options) || in_array('--write', $options);
$run_write = in_array('--write', $options);

echo 'PHP ' . PHP_VERSION . ', library ' . \Arctic\Api::VERSION . "\n\nOffline tests\n";
require __DIR__ . '/offline.php';

if ($run_live) {
	echo "\nLive tests (read only)\n";
	require __DIR__ . '/live.php';
}

echo "\n";
foreach (array_keys(Tests::$notices) as $notice) echo 'NOTICE ' . $notice . "\n";
printf("%d passed, %d failed, %d skipped, %d PHP notices\n", Tests::$passed, count(Tests::$failed), count(Tests::$skipped), count(Tests::$notices));
exit((Tests::$failed || Tests::$notices) ? 1 : 0);
