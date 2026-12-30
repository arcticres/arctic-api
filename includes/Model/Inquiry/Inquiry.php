<?php

namespace Arctic\Model\Inquiry;

use Arctic\Api;
use Arctic\Method\Method;
use Arctic\Model;

/**
 * Class Inquiry
 * A sales lead: someone who asked about a trip. Outfitter custom fields appear as extra fields.
 * @property int $businessgroupid
 * @property-read int $id
 * @property int $personid The person who asked. Required.
 * @property int $bookingagentid
 * @property string $mode How the inquiry came in.
 * @property string $notes
 * @property int $assignedpersonid The staff user it is assigned to, as a person ID. Must be a person who is a staff user. Use this field to assign.
 * @property int $tripid The trip asked about, or 0.
 * @property-read int $inquiryformid
 * @property string|null $followupon The date to follow up, `YYYY-MM-DD`.
 * @property string|null $followedupon When it was followed up. Date and time in the installation's time zone.
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 * @property \Arctic\Model\Trip\Trip $trip
 * @property \Arctic\Model\BusinessGroup $businessgroup
 * @property \Arctic\Model\Person\Person $person
 * @method email(int $templateid=null,bool $outbox=false) Send an email built from one of the outfitter's email templates. This sends a real email.
 * @method array emailTemplates() List the email templates that can be sent with email().
 */
class Inquiry extends Model
{
	public static function getApiPath() {
		return 'inquiry';
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference( 'businessgroup' , 'Arctic\Model\BusinessGroup' , array( 'businessgroupid' => 'id' ) );
		$this->_addSingleReference( 'person' , 'Arctic\Model\Person\Person' , array( 'personid' => 'id' ) );
		$this->_addSingleReference( 'trip' , 'Arctic\Model\Trip\Trip' , array( 'tripid' => 'id' ) );
	}

	protected static function _mapMethod( $method ) {
		// inquiry specific method: email($templateid=null, $outbox=false)
		if ( $method === 'email' ) {
			return new Method(Method::TYPE_EXISTING_MODEL, Api::METHOD_POST, 'email', array('templateid', 'outbox'));
		}

		// inquiry specific method: emailTemplates()
		if ( $method === 'emailTemplates' ) {
			return new \Arctic\Method\EmailTemplates();
		}

		return parent::_mapMethod($method);
	}
}
