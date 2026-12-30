<?php

namespace Arctic\Model\Person;

use Arctic\Model;

/**
 * Class PhoneNumber
 * A phone number of a person.
 * @property-read int $personid
 * @property-read int $id
 * @property string $type For example `Mobile`. Required.
 * @property bool $isprimary
 * @property int $countryid The ID of a country.
 * @property string $phonenumber Required.
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 * @property \Arctic\Model\Country $country
 */
class PhoneNumber extends Model
{
	public static function getApiPath() {
		// currently does not have a direct api call
		// just accessed as a subobject of persons
		return null;
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference('country', 'Arctic\Model\Country', array( 'countryid' => 'id' ) );
	}
}
