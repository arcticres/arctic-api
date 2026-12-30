<?php

namespace Arctic\Model\Rental;

use Arctic\Model;

/**
 * Class PricingLevel
 * @property-read int $rentalitemid
 * @property-read int $id
 * @property-read string $name
 * @property-read bool $default
 * @property-read bool $showonline
 * @property-read array $prices The price steps.
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 */
class PricingLevel extends Model
{
	public static function getApiPath() {
		// currently does not have a direct api call
		// just accessed as a subobject of rental items
		return null;
	}

	public function __construct() {
		parent::__construct();
	}
}
