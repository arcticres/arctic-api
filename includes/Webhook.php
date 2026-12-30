<?php

namespace Arctic;

/**
 * Class Webhook
 * Helps a webhook receiver check that a delivery really came from Arctic Reservations.
 *
 * $delivery = json_decode(file_get_contents('php://input'), true);
 * if (!\Arctic\Webhook::isValid($delivery, $webhook_secret)) { http_response_code(403); exit; }
 */
class Webhook
{
	/**
	 * Work out the signature that a delivery should carry.
	 * @param array $delivery The decoded JSON body of the delivery.
	 * @param string $secret The secret of the webhook, shown where the webhook is set up in Arctic Reservations.
	 * @return string|null Null if the delivery lacks one of the signed fields.
	 */
	public static function sign(array $delivery, $secret) {
		foreach (array('timestamp', 'model', 'modelid', 'token') as $field) {
			if (!isset($delivery[$field]) || !is_scalar($delivery[$field])) return null;
		}

		$signed = sprintf('%s:%s:%d:%s', $delivery['timestamp'], $delivery['model'], $delivery['modelid'], $delivery['token']);

		return hash_hmac('sha256', $signed, (string)$secret);
	}

	/**
	 * Does the delivery carry the right signature for this secret?
	 * @param array|null $delivery The decoded JSON body of the delivery.
	 * @param string $secret The secret of the webhook, shown where the webhook is set up in Arctic Reservations.
	 * @return bool
	 */
	public static function isValid($delivery, $secret) {
		if (!is_array($delivery) || !isset($delivery['signature']) || !is_string($delivery['signature'])) return false;

		$expected = self::sign($delivery, $secret);
		if (null === $expected) return false;

		return hash_equals($expected, $delivery['signature']);
	}
}
