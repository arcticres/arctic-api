<?php

namespace Arctic\Model\Person;

use Arctic\Model;

/**
 * Class Address
 * A postal address of a person. At least one address field is required.
 * @property-read int $personid
 * @property-read int $id
 * @property string $type For example `Home`. Required.
 * @property bool $isprimary
 * @property string $address1
 * @property string $address2
 * @property string $city
 * @property string $state
 * @property string $postalcode
 * @property int $countryid The ID of a country.
 * @property bool $subscribetomaillist
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 * @property \Arctic\Model\Country $country
 */
class Address extends Model
{
	public static function getApiPath() {
		// currently does not have a direct api call
		// just accessed as a subobject of persons
		return null;
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference('country', 'Arctic\Model\Country', array('countryid'=>'id'));
	}
}
