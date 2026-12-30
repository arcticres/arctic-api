<?php

namespace Arctic\Model\ActivityLog;

use Arctic\Model;

/**
 * Class Entry
 * One line of the staff activity log.
 * Read only!
 * @property-read int|null $businessgroupid
 * @property-read int $id
 * @property-read string $type One or more type words separated by `;`.
 * @property-read string $description What happened. Contains HTML links.
 * @property-read int $severity -1 low, 0 standard, 1 high, 2 critical.
 * @property-read bool $pending
 * @property-read string $time Date and time in the installation's time zone.
 * @property-read string|null $dismissedon
 * @property \Arctic\Model\BusinessGroup $businessgroup
 */
class Entry extends Model
{
	public static function getApiPath() {
		return 'activitylog';
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference( 'businessgroup' , 'Arctic\Model\BusinessGroup' , array( 'businessgroupid' => 'id' ) );
	}
}
