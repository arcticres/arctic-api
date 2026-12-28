<?php

namespace Arctic;

/**
 * Class ChangeLog
 * Reads the API change log (`GET log`), which lists what was created, changed and removed. Use it to ask only for what
 * changed since the last time you looked, in place of reading whole lists again.
 *
 * Each log entry is an array with the keys `id`, `timestamp`, `type` (`create`, `update` or `remove`), `model`,
 * `modelid` and `delta` (for an update, the fields that changed), plus `data` (the record as it is now) when asked for.
 *
 * $entries = \Arctic\ChangeLog::fetchAllAfter(array('reservation', 'activity'), $last_entry_id);
 */
class ChangeLog
{
	/**
	 * The models that the API logs.
	 */
	const MODEL_RESERVATION = 'reservation';
	const MODEL_RESERVATION_MEMBER = 'reservationmember';
	const MODEL_ACTIVITY = 'activity';

	/**
	 * Fetch one page of the change log.
	 * @param string|string[] $models One or more model names (see the MODEL_ constants).
	 * @param array $params Other parameters: `after_id` or `after` (oldest first), `before_id` or `before` (newest
	 * first), `number` (1 to 200, default 50) and `data` (1 to include each record as it is now).
	 * @return array|false An array with the keys `log` (the entries) and `next` (the address of the next page).
	 */
	public static function fetch($models, array $params=array()) {
		$params['models'] = implode(',', (array)$models);

		$response = Api::getInstance()->sendAuthenticatedRequest('log?' . http_build_query($params));
		if (false === $response) return false;

		// invalid type
		if (!is_array($response)) {
			Api::getInstance()->raiseError('Invalid Response', 'Expected an array. Received: ' . gettype($response) . '.');
			return false;
		}

		// error
		if (isset($response['error'])) {
			Api::getInstance()->raiseError($response['error'], isset($response['details']) ? $response['details'] : null);
			return false;
		}

		return $response;
	}

	/**
	 * Fetch every log entry that came after a known entry, oldest first, reading as many pages as it takes. Keep the
	 * `id` of the last entry returned and pass it in next time.
	 * @param string|string[] $models One or more model names (see the MODEL_ constants).
	 * @param string $after_id The `id` of the last log entry you have already handled.
	 * @param bool $include_data Include each record as it is now, in the `data` key of each entry.
	 * @return array[]|false The log entries.
	 */
	public static function fetchAllAfter($models, $after_id, $include_data=false) {
		$entries = array();

		while (true) {
			$params = array('after_id' => $after_id, 'number' => 200);
			if ($include_data) $params['data'] = 1;

			$response = self::fetch($models, $params);
			if (false === $response) return false;
			if (empty($response['log'])) break;

			foreach ($response['log'] as $entry) {
				$entries[] = $entry;
				$after_id = $entry['id'];
			}
		}

		return $entries;
	}
}
