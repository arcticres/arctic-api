<?php

namespace Arctic\Method;

use Arctic\Api;

/**
 * Class Explain
 * Asks the API how it reads a query, without running it (`GET <record>/explanation?query=...`). Returns an array with
 * the keys `query`, `filter` and `html`. A query the API can not read raises Exception\BadRequest.
 */
class Explain extends Method
{
	public function __construct() {
		parent::__construct(self::TYPE_GENERAL, Api::METHOD_GET, 'explanation', array('query'));
	}

	/**
	 * @param array $response
	 * @return array
	 */
	protected function _parseResponse($response) {
		return $response;
	}
}
