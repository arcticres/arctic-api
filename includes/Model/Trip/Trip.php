<?php

namespace Arctic\Model\Trip;

use Arctic\Model;

/**
 * Class Trip
 * One departure of a trip type, on one date.
 * @property-read int $businessgroupid
 * @property-read int $triptypeid
 * @property-read int $parenttripid
 * @property-read int $id
 * @property-read string|null $subtripstartoffset
 * @property-read string $start The start date, `YYYY-MM-DD`.
 * @property-read string|null $starttime The start time, for example `7:00:00`.
 * @property string $name
 * @property string $shortname
 * @property-read string $color A hex colour.
 * @property int $openings The number of places.
 * @property-read string $duration Hours, minutes and seconds, for example `72:00:00`.
 * @property-read int $registrationformid
 * @property bool $orenable Whether it can be booked on the guest site.
 * @property string $orname The name shown on the guest site.
 * @property string $ordescription
 * @property string $ordetails
 * @property int $orimageid
 * @property string $orcutoff How long before the start online booking closes, for example `0:00:00`.
 * @property int $orminimumguests
 * @property int $registrationcutoffdays
 * @property-read bool $attachsameasparent
 * @property string $notes
 * @property-read int $accountid
 * @property-read int $paymentplanid
 * @property-read int $cancellationpolicyid
 * @property-read array $keywords
 * @property-read int $inventoryitemid
 * @property-read array|null $allocations
 * @property-read bool $canceled
 * @property-read string|null $onlinebookingurl The link to book this trip on the guest site.
 * @property-read int $guests Guests booked.
 * @property-read int $remainingopenings Places left.
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 * @property \Arctic\Model\BusinessGroup $businessgroup
 * @property PricingLevel[] $pricinglevels
 * @property Component[] $components
 * @property Fee[] $fees
 * @property \Arctic\Model\Guide\GuideSchedule[] $guides
 */
class Trip extends Model
{
	public static function getApiPath() {
		return 'trip';
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference( 'businessgroup' , 'Arctic\Model\BusinessGroup' , array( 'businessgroupid' => 'id' ) );
		$this->_addMultipleReference('pricinglevels', __NAMESPACE__ . '\PricingLevel' , 'pricinglevel' );
		$this->_addMultipleReference('components', __NAMESPACE__ . '\Component' , 'component' );
		$this->_addMultipleReference('fees', __NAMESPACE__ . '\Fee' , 'fee' );
		$this->_addMultipleReference('guides', 'Arctic\Model\Guide\GuideSchedule', 'guide');
	}
}
