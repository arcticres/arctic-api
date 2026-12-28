<?php

namespace Arctic\Model\Trip;

use Arctic\Model;

/**
 * Class Component
 * An add-on.
 * @property-read string $parenttype Whether it belongs to a trip type or a trip. One of: triptype, trip.
 * @property-read string $parenttable
 * @property-read int $parentid The ID of the trip type or trip.
 * @property-read int $id
 * @property-read string $name
 * @property-read string $uniquename
 * @property-read string $addto Whether it is bought once per reservation or once per guest. One of: reservation, member, guide.
 * @property-read string $type `required`, `optional` (yes or no), or `set` (one of several choices). One of: required, optional, set.
 * @property-read string $setname
 * @property-read string $description
 * @property-read bool $showonline
 * @property-read string $onlinedescription
 * @property-read int $orimageid
 * @property-read bool $isdefault Whether new reservations include it.
 * @property-read string $price An amount as text with two decimal places, for example `25.00`.
 * @property-read int $accountid
 * @property-read int|null $openings A limit on how many can be bought per trip.
 * @property-read int $inventoryitemid
 * @property-read array $rentalitems
 * @property-read int $order
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 */
class Component extends Model
{
	public static function getApiPath() {
		// currently does not have a direct api call
		// just accessed as a subobject of trips
		return null;
	}

	public function __construct() {
		parent::__construct();
	}
}
