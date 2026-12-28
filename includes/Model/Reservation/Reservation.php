<?php

namespace Arctic\Model\Reservation;

use Arctic\Api;
use Arctic\Method\Method;
use Arctic\Model;

/**
 * @class Reservation
 * A booking on a trip. It has no `id`: it is addressed by `activityid`.
 * @property-read int $activityid The ID of the reservation, and of its activity.
 * @property int $tripid The trip. Required when creating.
 * @property-read array $allocations
 * @property array $components Add-ons for the whole reservation, by unique name or name.
 * @property int $groupguests For a group booking, the number of guests in the group.
 * @property-read string|null $registrationupdatedon
 * @property-read bool $registrationcomplete
 * @property-read bool $deleted
 * @property-read int $guests The number of guests.
 * @property-write array $membercounts Guest counts by pricing level name or unique name, for example `{"Adult": 2, "Youth": 1}`.
 * @property-write array $componentcounts Add-ons by name or unique name. The value is `true` for an add-on on the whole reservation, or a count for an add-on per guest.
 * @property \Arctic\Model\Activity\Activity $activity
 * @property \Arctic\Model\Trip\Trip $trip
 * @property ReservationMember[] $members
 * @method email(int $templateid=null,bool $outbox=false) Send an email built from one of the outfitter's email templates. This sends a real email.
 * @method array emailTemplates() List the email templates that can be sent with email().
 */
class Reservation extends Model
{
	public static function getApiPath() {
		return 'reservation';
	}

	public static function getIdField() {
		return 'activityid';
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference('activity', '\Arctic\Model\Activity\Activity', array('activityid' => 'id'), true);
		$this->_addSingleReference('trip', '\Arctic\Model\Trip\Trip', array('tripid' => 'id'));
		$this->_addMultipleReference('members', __NAMESPACE__ . '\ReservationMember', 'member');

		// initialize activity
		$this->_initiateBlankReference('activity');
	}

	protected static function _mapMethod( $method ) {
		// reservation specific method: email($templateid=null, $outbox=false)
		if ( $method === 'email' ) {
			return new Method(Method::TYPE_EXISTING_MODEL, Api::METHOD_POST, 'email', array('templateid', 'outbox'));
		}

		// reservation specific method: emailTemplates()
		if ( $method === 'emailTemplates' ) {
			return new \Arctic\Method\EmailTemplates();
		}

		return parent::_mapMethod($method);
	}
}
