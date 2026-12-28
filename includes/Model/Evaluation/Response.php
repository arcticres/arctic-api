<?php

namespace Arctic\Model\Evaluation;

use Arctic\Model;

/**
 * Class Response
 * A guest's answers to a post-trip evaluation. The answers appear as extra fields, named after the outfitter's questions.
 * @property-read int $businessgroupid
 * @property-read int $evaluationid
 * @property-read int $id
 * @property-read int $personid
 * @property-read int $activityid
 * @property-read string $useragent
 * @property-read string $time Date and time in the installation's time zone.
 * @property \Arctic\Model\Activity\Activity $activity
 * @property \Arctic\Model\BusinessGroup $businessgroup
 * @property \Arctic\Model\Person\Person $person
 */
class Response extends Model
{
	public static function getApiPath() {
		return 'evaluationresponse';
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference( 'businessgroup' , 'Arctic\Model\BusinessGroup' , array( 'businessgroupid' => 'id' ) );
		$this->_addSingleReference( 'person' , 'Arctic\Model\Person\Person' , array( 'personid' => 'id' ) );
		$this->_addSingleReference( 'activity' , 'Arctic\Model\Activity\Activity' , array( 'activityid' => 'id' ) );
	}
}
