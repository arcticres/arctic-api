<?php

namespace Arctic\Model\Trip;

use Arctic\Model;

/**
 * Class Fee
 * A fee added to bookings. Belongs to a trip type or a trip.
 * Read only!
 * @property-read string $parenttype Whether it belongs to a trip type or a trip. One of: triptype, trip.
 * @property-read string $parenttable
 * @property-read int $parentid The ID of the trip type or trip.
 * @property-read int $id
 * @property-read string $uniquename
 * @property-read array|null $invoiceitemtemplate
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 */
class Fee extends Model
{
	public static function getApiPath() {
		// does not have a direct api call
		// just accessed as a subobject of trips and trip types
		return null;
	}
}
