<?php

namespace Arctic\Model\Rental;

use Arctic\Model;

/**
 * @class Rental
 * A booking of rental items. It has no `id`: it is addressed by `activityid`. Dates, customer and status are on its activity.
 * @property-read int $activityid The ID of the rental, and of its activity.
 * @property-read string|null $registrationupdatedon
 * @property-read bool $registrationcomplete
 * @property-read bool $deleted
 * @property \Arctic\Model\Activity\Activity $activity
 * @property RentalInclude[] $includes
 */
class Rental extends Model
{
	public static function getApiPath() {
		return 'rental';
	}

	public static function getIdField() {
		return 'activityid';
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference('activity', '\Arctic\Model\Activity\Activity', array('activityid' => 'id'));
		$this->_addMultipleReference('includes', __NAMESPACE__ . '\RentalInclude', 'include');
	}
}
