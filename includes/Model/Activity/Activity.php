<?php

namespace Arctic\Model\Activity;

use Arctic\Model;

class _MethodStatus extends \Arctic\Method\Method
{
	public function __construct() {
		parent::__construct(self::TYPE_EXISTING_MODEL, \Arctic\Api::METHOD_POST, 'status');
	}

	protected function _prepareRequest( $api_path , $arguments ) {
		$request = [
			'status' => $arguments[0]
		];
		if (isset($arguments[1])) {
			$request['cancellation_fee'] = $arguments[1];
		}
		if (isset($arguments[2])) {
			$request['preserve_commissions'] = $arguments[2];
		}

		// encode arguments and build URL
		$url = $this->_buildUrl($api_path, $arguments);

		// run the request
		return $this->_runRequest($url, $this->_method, json_encode($request));
	}

	protected function _parseResponse($response) {
		// reload model data
		$this->_model->fillExistingData( $this->_model->getID()  , $response );

		// update cache if an ID was returned
		if ($id = $this->_model->getID()) {
			\Arctic\Api::getInstance()->getCacheManager()->set($id, $response, $this->_model_class);
		}

		return $this->_model;
	}
}

/**
 * @class Activity
 * The booking record behind a reservation or a rental: who booked, the invoice, and the status.
 * @property-read int $businessgroupid
 * @property-read int $parentactivityid If this activity is part of a group, the ID of the group activity.
 * @property-read int $id
 * @property-read string $type The kind of activity, for example a reservation or a rental.
 * @property-read string $name Unused.
 * @property-read string $start When the activity begins. Date and time in the installation's time zone.
 * @property-read string $end When the activity ends. Date and time in the installation's time zone.
 * @property int $personid The person who is the primary customer.
 * @property int $bookingagentid The person who is the booking agent, or 0.
 * @property-read int $invoiceid
 * @property-read int $invoiceitemgroupid The invoice group that holds the charges.
 * @property-read int $packageid
 * @property-read bool $isgroup Whether this is a group booking.
 * @property string $groupname The name of the group, used for searching.
 * @property-read string $groupmode One of: burstable, fixed.
 * @property-read string $groupinvoice One of: separate, shared.
 * @property-read array|null $grouppricing
 * @property-read array|null $groupholds
 * @property-read string|null $groupholdsexpire A date.
 * @property-read bool $madeonline Whether the booking was made on the guest site.
 * @property string $source How the customer heard of the outfitter.
 * @property string $promocode
 * @property-read string $status Change it with **Change the status of an activity**. One of: pending, unfinished, finished, canceled, noshow, over.
 * @property-read string|null $manageurl A personal link for the guest to manage the booking.
 * @property-read string|null $holduntil When an unpaid booking expires. Only present on installations that use holds.
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 * @property \Arctic\Model\Activity\Activity $parentactivity
 * @property \Arctic\Model\Activity\Activity[] $subactivities
 * @property \Arctic\Model\Invoice\Invoice $invoice
 * @property \Arctic\Model\Person\Person $person
 * @property \Arctic\Model\Person\Person $bookingagent
 * @method setStatus($status, $cancellation_fee=null, $preserve_commissions=false)
 * @method rebuildInvoice(bool $preserve_custom=false) Work out the charges for the activity again. Pass true to keep custom items that were added under a charge.
 * @method updateAllocations(bool $is_trusted=true) Work out again which inventory the activity holds. Pass false to respect soft inventory limits as a guest booking would. Raises an exception if the inventory is not available.
 */
class Activity extends Model
{
	const STATUS_PENDING = 'pending';
	const STATUS_UNFINISHED = 'unfinished';
	const STATUS_FINISHED = 'finished';
	const STATUS_CANCELED = 'canceled';
	const STATUS_NOSHOW = 'noshow';
	const STATUS_OVER = 'over';

	const GROUP_MODE_BURSTABLE = 'burstable';
	const GROUP_MODE_FIXED = 'fixed';

	const GROUP_INVOICE_SEPARATE = 'separate';
	const GROUP_INVOICE_SHARED = 'shared';

	public static function getApiPath() {
		return 'activity';
	}

	public function __construct() {
		parent::__construct();

		$this->_addSingleReference('invoice', 'Arctic\Model\Invoice\Invoice', array('invoiceid'=>'id'));
		$this->_addSingleReference('person', 'Arctic\Model\Person\Person', array('personid'=>'id'));
		$this->_addSingleReference('bookingagent', 'Arctic\Model\Person\Person', array('bookingagentid'=>'id'));
		$this->_addSingleReference('parentactivity', __NAMESPACE__ . '\Activity', array('parentactivityid' => 'id'));
		$this->_addMultipleReference('subactivities', __NAMESPACE__ . '\Activity', null, array('id' => 'parentactivityid'));
	}

	protected static function _mapMethod( $method ) {
		// activity specific method: setStatus($status=null, $cancellation_fee=null, $preserve_commissions=false)
		if ( $method === 'setStatus' ) {
			return new _MethodStatus();
		}

		// activity specific method: rebuildInvoice($preserve_custom=false)
		if ( $method === 'rebuildInvoice' ) {
			return new \Arctic\Method\ModelAction('rebuild-invoice', array('preserve_custom'));
		}

		// activity specific method: updateAllocations($is_trusted=true)
		if ( $method === 'updateAllocations' ) {
			return new \Arctic\Method\ModelAction('update-allocations', array('is_trusted'));
		}

		return parent::_mapMethod($method);
	}
}
