<?php

namespace Arctic\Model\Reservation;

use Arctic\Model;

/**
 * @class ReservationMember
 * One guest on a reservation. Outfitter custom fields appear as extra fields.
 * @property-read int $activityid
 * @property int $id In a reservation body: send the ID to change that guest; leave it out to add a guest.
 * @property int $personid The person, or 0 when the guest is not yet named.
 * @property string $pricingleveluniquename The pricing level, by its unique name. Send any one of the three pricing level fields and the others are filled in from the trip.
 * @property string $pricinglevelname
 * @property string $pricinglevelcost An amount as text with two decimal places, for example `25.00`.
 * @property array $components The add-ons for this guest, by unique name or name.
 * @property-read string|null $registrationupdatedon
 * @property-read bool $registrationcomplete
 * @property-read string $registrationby One of: booking-agent, group-leader, reservation-leader, self, staff.
 * @property-read string|null $manageurl A personal link for this guest.
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 * @property Reservation $reservation
 * @property \Arctic\Model\Person\Person $person
 */
class ReservationMember extends Model
{
	public static function getApiPath() {
		// currently does not have a direct api call
		// just accessed as a subobject of reservations
		return null;
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference('reservation', __NAMESPACE__ . '\Reservation', array('activityid' => 'activityid'));
		$this->_addSingleReference('person', 'Arctic\Model\Person\Person', array('personid'=>'id'));
	}
}
