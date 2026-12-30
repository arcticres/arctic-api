<?php

// A page that receives webhooks from Arctic Reservations. It only needs the Webhook class, not API credentials.
require_once __DIR__ . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'Webhook.php';

// the secret of the webhook, shown where the webhook is set up in Arctic Reservations
$webhook_secret = 'WEBHOOK_SECRET';

$delivery = json_decode(file_get_contents('php://input'), true);

// check that the delivery really came from Arctic Reservations
if (!\Arctic\Webhook::isValid($delivery, $webhook_secret)) {
	http_response_code(403);
	exit;
}

// a delivery can arrive more than once: its "id" stays the same, so use it to skip repeats
error_log(sprintf('Webhook %s: %s %s #%s', $delivery['id'], $delivery['type'], $delivery['model'], $delivery['modelid']));

// any status from 200 to 299 tells Arctic Reservations the delivery arrived; anything else is tried again later
http_response_code(204);
