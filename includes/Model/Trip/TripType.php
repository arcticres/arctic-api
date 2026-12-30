<?php

namespace Arctic\Model\Trip;

use Arctic\Model;
use Arctic\Method\Method;

class _MethodAvailability extends Method
{
	public function __construct() {
		parent::__construct(Method::TYPE_EXISTING_MODEL, \Arctic\Api::METHOD_POST, 'availability');
	}

	protected function _prepareRequest($api_path, $arguments) {
		if (empty($arguments)) throw new \Arctic\Exception\BadRequest('Trip availability data is required.');

		// body
		$body = array_shift($arguments);
		if (!is_array($body)) throw new \Arctic\Exception\BadRequest('Expected an associative array for type availability data.');

		// encode arguments and build URL
		$url = $this->_buildUrl($api_path, $arguments);

		// encode body
		return $this->_runRequest($url, $this->_method, json_encode($body));
	}

	protected function _parseResponse($response) {
		return $response;
	}
}

/**
 * Class TripType
 * A kind of trip the outfitter runs. Trips are its departures.
 * @property-read int $businessgroupid
 * @property-read int $parenttripid
 * @property-read int $id
 * @property-read string|null $subtripstartoffset
 * @property-read string|null $starttime The usual start time.
 * @property-read string $name
 * @property-read string $shortname
 * @property-read string $color A hex colour.
 * @property-read int $openings The number of places.
 * @property-read string $duration Hours, minutes and seconds, for example `72:00:00`.
 * @property-read int $registrationformid
 * @property-read bool $orenable Whether it can be booked on the guest site.
 * @property-read string $orname The name shown on the guest site.
 * @property-read string $ordescription
 * @property-read string $ordetails
 * @property-read int $orimageid
 * @property-read string $orcutoff How long before the start online booking closes, for example `0:00:00`.
 * @property-read int $orminimumguests
 * @property-read int $registrationcutoffdays
 * @property-read bool $attachsameasparent
 * @property-read string $notes
 * @property-read int $accountid
 * @property-read int $paymentplanid
 * @property-read int $cancellationpolicyid
 * @property-read array $keywords
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 * @property \Arctic\Model\BusinessGroup $businessgroup
 * @property PricingLevel[] $pricinglevels
 * @property Component[] $components
 * @property Fee[] $fees
 * @method array updateAvailability(array $data)
 */
class TripType extends Model
{
	public static function getApiPath() {
		return 'triptype';
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference( 'businessgroup' , 'Arctic\Model\BusinessGroup' , array( 'businessgroupid' => 'id' ) );
		$this->_addMultipleReference('pricinglevels', __NAMESPACE__ . '\PricingLevel' , 'pricinglevel' );
		$this->_addMultipleReference('components', __NAMESPACE__ . '\Component' , 'component' );
		$this->_addMultipleReference('fees', __NAMESPACE__ . '\Fee' , 'fee' );
	}

	protected static function _mapMethod($method) {
		// trip type specific method: availability(array $data)
		if ('updateAvailability' === $method) {
			return new _MethodAvailability();
		}

		return parent::_mapMethod($method);
	}
}
