<?php

namespace Arctic\Model\Inventory;

use Arctic\Model;

/**
 * Class Allocation
 * Inventory held for a period, usually by a booking.
 * Read only!
 * @property-read int $inventoryitemid
 * @property-read int $id
 * @property-read string $start Date and time in the installation's time zone.
 * @property-read string $end Date and time in the installation's time zone.
 * @property-read int $quantity
 * @property-read string $referencetable What holds the inventory.
 * @property-read int $referenceid
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 */
class Allocation extends Model
{
	public static function getApiPath() {
		return 'allocation';
	}
}
