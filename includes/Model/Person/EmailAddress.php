<?php

namespace Arctic\Model\Person;

use Arctic\Model;

/**
 * Class EmailAddress
 * An email address of a person.
 * @property-read int $personid
 * @property-read int $id
 * @property string $type For example `Home` or `Work`. Required.
 * @property bool $isprimary Always true when it is the person's only email address.
 * @property string $emailaddress Required.
 * @property bool $subscribetoemaillist
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 */
class EmailAddress extends Model
{
	public static function getApiPath() {
		// currently does not have a direct api call
		// just accessed as a subobject of persons
		return null;
	}

	public function __construct() {
		parent::__construct();
	}
}
