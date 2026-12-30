<?php

namespace Arctic\Model\Inventory;

use Arctic\Model;

/**
 * Class Item
 * A stock of something that bookings draw on.
 * Read only!
 * @property-read int $id
 * @property-read string $name
 * @property-read string $limit `hard`: can never be overbooked. `soft`: staff can overbook. One of: hard, soft.
 * @property-read int $quantityavailable
 * @property-read string $referencetable What the inventory item belongs to.
 * @property-read int $referenceid
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 */
class Item extends Model
{
	public static function getApiPath() {
		return 'inventory';
	}
}
