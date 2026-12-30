<?php

namespace Arctic\Model\Rental;

use Arctic\Model;

/**
 * @class RentalInclude
 * One rented item on a rental.
 * @property-read int $activityid
 * @property-read int $id
 * @property-read int $rentalitemid The rental item.
 * @property-read int $rentalitempricinglevelid
 * @property-read int $inventoryallocationid The allocation that holds the inventory.
 * @property-read array $setinventoryallocationids
 * @property-read int $quantity
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 * @property Rental $rental
 * @property Item $item
 */
class RentalInclude extends Model
{
	public static function getApiPath() {
		// currently does not have a direct api call
		// just accessed as a subobject of rentals
		return null;
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference('rental', __NAMESPACE__ . '\Rental', array('activityid' => 'activityid'));
		$this->_addSingleReference('item', __NAMESPACE__ . '\Item', array('rentalitemid' => 'id'));
	}
}
