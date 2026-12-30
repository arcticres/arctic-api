<?php

namespace Arctic\Model\Person;

use Arctic\Model;

/**
 * Class Note
 * A staff note on a person.
 * @property-read int $personid
 * @property-read int $id
 * @property string $note
 * @property bool $highpriority
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 */
class Note extends Model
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
