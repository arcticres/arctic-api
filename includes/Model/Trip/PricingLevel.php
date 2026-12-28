<?php

namespace Arctic\Model\Trip;

use Arctic\Model;

/**
 * Class PricingLevel
 * A price for a kind of guest, such as Adult or Youth.
 * @property-read string $parenttype Whether it belongs to a trip type or a trip. One of: triptype, trip.
 * @property-read string $parenttable
 * @property-read int $parentid The ID of the trip type or trip.
 * @property-read int $id
 * @property-read string $name
 * @property-read bool $default Whether this is the default pricing level.
 * @property-read string $uniquename
 * @property-read string $description
 * @property-read string $amount An amount as text with two decimal places, for example `25.00`.
 * @property-read array|null $invoicesubitems Extra charges that come with the pricing level.
 * @property-read bool $showonline
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 */
class PricingLevel extends Model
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
