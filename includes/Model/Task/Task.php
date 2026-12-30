<?php

namespace Arctic\Model\Task;

use Arctic\Model;

/**
 * Class Task
 * A to-do item for staff. Outfitter custom fields appear as extra fields.
 * @property int $businessgroupid
 * @property-read int $id
 * @property string $notes
 * @property int $assignedpersonid The staff user it is assigned to, as a person ID. Must be a person who is a staff user. Use this field to assign.
 * @property int $tripid The trip it relates to, or 0.
 * @property string|null $dueon A date, `YYYY-MM-DD`.
 * @property string|null $completedon When it was completed. Date and time in the installation's time zone.
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 * @property \Arctic\Model\Trip\Trip $trip
 * @property \Arctic\Model\BusinessGroup $businessgroup
 */
class Task extends Model
{
	public static function getApiPath() {
		return 'task';
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference( 'businessgroup' , 'Arctic\Model\BusinessGroup' , array( 'businessgroupid' => 'id' ) );
		$this->_addSingleReference( 'trip' , 'Arctic\Model\Trip\Trip' , array( 'tripid' => 'id' ) );
	}
}
