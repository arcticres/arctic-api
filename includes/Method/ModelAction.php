<?php

namespace Arctic\Method;

use Arctic\Api;
use Arctic\Model;

/**
 * Class ModelAction
 * An action on one existing record (for example `POST activity/<id>/rebuild-invoice`) that answers with the record as it
 * is after the action. The record's data is replaced with the response.
 *
 * Arguments are sent in the address, where the API reads them. Booleans are sent as 1 and 0.
 */
class ModelAction extends Method
{
	public function __construct($uri, ?array $argument_mapping=null, $method=Api::METHOD_POST) {
		parent::__construct(self::TYPE_EXISTING_MODEL, $method, $uri, $argument_mapping);
	}

	protected function _prepareRequest($api_path, $arguments) {
		foreach ($arguments as $index => $argument) {
			if (is_bool($argument)) $arguments[$index] = ($argument ? 1 : 0);
		}

		return parent::_prepareRequest($api_path, $arguments);
	}

	/**
	 * @param array $response
	 * @return Model
	 */
	protected function _parseResponse($response) {
		// reload model data
		$this->_model->fillExistingData($this->_model->getID(), $response);

		// update cache if there is an ID
		if ($id = $this->_model->getID()) {
			Api::getInstance()->getCacheManager()->set($id, $response, $this->_model_class);
		}

		return $this->_model;
	}
}
