<?php

namespace Arctic\Model;

use Arctic\Model;

/**
 * Class BusinessGroup
 * A division of the outfitter's business. Most records belong to one, and permission levels can be set per business group.
 * @property-read int $parentbusinessgroupid
 * @property-read int $id
 * @property-read string $name
 * @property-read bool $separateretailinventory
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 */
class BusinessGroup extends Model
{
	public static function getApiPath() {
		return 'businessgroup';
	}

	public function __construct() {
		parent::__construct();
	}
}
