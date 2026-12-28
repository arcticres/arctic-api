<?php

namespace Arctic\Model\Rental;

use Arctic\Api;
use Arctic\Method\Method;
use Arctic\Model;

class _MethodPrice extends Method
{
	protected $_cache_key;

	public function __construct() {
		parent::__construct(self::TYPE_EXISTING_MODEL, Api::METHOD_GET, 'price', array('start', 'end'));
	}

	protected function _prepareRequest( $api_path , $arguments ) {
		if (empty($arguments[0]) || empty($arguments[1])) {
			Api::getInstance()->raiseError('No Start or End Specified','A start and end date or date time must be provided to calculate a price.');
		}

		$this->_cache_key = sprintf('%s::%s::%s', $api_path, $arguments[0], $arguments[1]);

		// check cache
		if ($cached_response = Api::getInstance()->getCacheManager()->get($this->_cache_key, $this->_model_class)) {
			return $cached_response;
		}

		return parent::_prepareRequest($api_path, $arguments);
	}

	protected function _parseResponse($response) {
		// cache response
		if ($this->_cache_key) {
			Api::getInstance()->getCacheManager()->set($this->_cache_key, $response, $this->_model_class);
		}

		return $response;
	}
}

class _MethodAvailability extends Method
{
	protected $_cache_key;

	public function __construct() {
		parent::__construct(self::TYPE_EXISTING_MODEL, Api::METHOD_GET, 'availability', array('start', 'end'));
	}

	protected function _prepareRequest( $api_path , $arguments ) {
		$this->_cache_key = sprintf('%s::%s::%s', $api_path, isset($arguments[0]) ? $arguments[0] : '_', isset($arguments[1]) ? $arguments[1] : '_');

		// check cache
		if ($cached_response = Api::getInstance()->getCacheManager()->get($this->_cache_key, $this->_model_class)) {
			return $cached_response;
		}

		return parent::_prepareRequest($api_path, $arguments);
	}

	protected function _parseResponse($response) {
		// cache response
		if ($this->_cache_key) {
			Api::getInstance()->getCacheManager()->set($this->_cache_key, $response, $this->_model_class);
		}

		return $response;
	}
}

/**
 * @class Item
 * Something the outfitter rents out. Outfitter custom fields appear as extra fields.
 * @property-read int $businessgroupid
 * @property-read int $id
 * @property-read string $name
 * @property-read string $timeincrement
 * @property-read int $accountid
 * @property-read array|null $invoicesubitems
 * @property-read string $minimumduration Hours, minutes and seconds.
 * @property-read string|null $maximumduration
 * @property-read string $recoverytime Time kept free after each rental.
 * @property-read string $color
 * @property-read bool $orenable Whether it can be booked on the guest site.
 * @property-read string $orname The name shown on the guest site.
 * @property-read string $ordescription
 * @property-read string $ordetails
 * @property-read int $orimageid
 * @property-read string $orcutoff
 * @property-read int $registrationformid
 * @property-read int $registrationcutoffdays
 * @property-read int $inventoryitemid The inventory item that limits how many can be rented.
 * @property-read string $currentquantity How many exist right now. A number as text.
 * @property-read string $currentquantityavailable How many are free right now. A number as text.
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 * @property-read array|null $availability If you include `available_start` and `available_end` parameters with a request, these entries will be populated on load.
 * @property \Arctic\Model\BusinessGroup $businessgroup
 * @property PricingLevel[] $pricinglevels
 * @method array price($start, $end) Get an array of prices over the specified time period.
 * @method array availability($start=null, $end=null) Get an array of changes to the available quantity, due to either adjustments in the inventory or allocations.
 */
class Item extends Model
{
	public static function getApiPath() {
		return 'rentalitem';
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference( 'businessgroup' , '\Arctic\Model\BusinessGroup' , array( 'businessgroupid' => 'id' ) );
		$this->_addMultipleReference('pricinglevels', __NAMESPACE__ . '\PricingLevel' , 'pricinglevel' );
	}

	protected static function _mapMethod($method) {
		// invoice specific method: price($start, $end)
		if ($method === 'price') {
			return new _MethodPrice();
		}

		// rental item specific method: availability($start=null, $end=null)
		if ($method === 'availability') {
			return new _MethodAvailability();
		}

		return parent::_mapMethod($method);
	}
}
