<?php

namespace Arctic\Method;

use Arctic\Api;

/**
 * Class EmailTemplates
 * Lists the email templates that can be sent for one existing record (`GET <record>/<id>/email`). Returns an array of
 * templates, each an array with the keys `businessgroupid`, `id`, `name` and `subject`.
 */
class EmailTemplates extends Method
{
	public function __construct() {
		parent::__construct(self::TYPE_EXISTING_MODEL, Api::METHOD_GET, 'email');
	}

	/**
	 * @param array $response
	 * @return array
	 */
	protected function _parseResponse($response) {
		return isset($response['entries']) ? $response['entries'] : array();
	}
}
