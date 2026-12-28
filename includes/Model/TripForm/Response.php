<?php

namespace Arctic\Model\TripForm;

use Arctic\Model;

/**
 * Class Response
 * A completed trip form. The answers appear as extra fields, named after the outfitter's form fields.
 * @property-read int $id
 * @property-read int $businessgroupid
 * @property-read int $triptripformid
 * @property-read int $tripformformid
 * @property-read int $tripid
 * @property-read int $personid
 * @property-read string $time Date and time in the installation's time zone.
 * @property \Arctic\Model\Trip\Trip $trip
 * @property \Arctic\Model\BusinessGroup $businessgroup
 * @property \Arctic\Model\Person\Person $person
 */
class Response extends Model
{
	public static function getApiPath() {
		return 'tripformresponse';
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference( 'businessgroup' , 'Arctic\Model\BusinessGroup' , array( 'businessgroupid' => 'id' ) );
		$this->_addSingleReference( 'person' , 'Arctic\Model\Person\Person' , array( 'personid' => 'id' ) );
		$this->_addSingleReference( 'trip' , 'Arctic\Model\Trip\Trip' , array( 'tripid' => 'id' ) );
	}
}
