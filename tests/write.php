<?php

// Live tests that create, change and delete records. Run with --write, and only against a TEST installation.
// Everything created is named "APItest" and is deleted again at the end of its test. No email is sent.

use Arctic\Api;
use Arctic\Model;

final class Write
{
	/**
	 * Load a record again from the API, going around the library's cache.
	 */
	public static function fresh($class, $id) {
		Api::getInstance()->getCacheManager()->forceNoCacheForNext();
		return $class::load($id);
	}

	/**
	 * Is the record gone (not found, or marked deleted)?
	 */
	public static function isGone($class, $id) {
		try {
			$record = self::fresh($class, $id);
		}
		catch (\Arctic\Exception\NotFound $e) {
			return true;
		}
		return (bool)$record->deleted;
	}

	public static function businessGroupId() {
		$business_groups = Model\BusinessGroup::browse(0, 1);
		return $business_groups[0]->id;
	}
}

$unique = date('YmdHis');
$test_person_id = null;

Tests::run('person: create, change, contact details, create-or-update', function () use ($unique, &$test_person_id) {
	$person = new Model\Person\Person();
	$person->namefirst = 'APItest';
	$person->namelast = 'Library' . $unique;

	$email_address = new Model\Person\EmailAddress();
	$email_address->type = 'Home';
	$email_address->emailaddress = 'apitest' . $unique . '@example.com';
	$person->emailaddresses[] = $email_address;

	$person->insert();
	$test_person_id = $person->getID();
	Tests::check($test_person_id > 0, 'the new person has an ID');

	// change
	$person->namecompany = 'APItest Company';
	$person->update();
	$loaded = Write::fresh('Arctic\Model\Person\Person', $test_person_id);
	Tests::same('APItest Company', $loaded->namecompany, 'the change was saved');
	Tests::same(1, count($loaded->emailaddresses), 'the email address was saved with the person');

	// contact details on an existing person
	$phone_number = new Model\Person\PhoneNumber();
	$phone_number->type = 'Mobile';
	$phone_number->phonenumber = '555-010-0199';
	$loaded->phonenumbers[] = $phone_number;

	$address = new Model\Person\Address();
	$address->type = 'Home';
	$address->address1 = '1 Test Street';
	$address->city = 'Testville';
	$address->postalcode = '00000';
	$loaded->addresses[] = $address;

	$note = new Model\Person\Note();
	$note->note = 'APItest note';
	$loaded->notes[] = $note;

	$reloaded = Write::fresh('Arctic\Model\Person\Person', $test_person_id);
	Tests::same(1, count($reloaded->phonenumbers), 'phone numbers');
	Tests::same(1, count($reloaded->addresses), 'addresses');
	Tests::same(1, count($reloaded->notes), 'notes');

	// change, then delete, a contact detail
	$saved_phone_number = $reloaded->phonenumbers[0];
	$saved_phone_number->phonenumber = '555-010-0100';
	$saved_phone_number->update();
	$saved_phone_number->delete();
	Tests::same(0, count(Write::fresh('Arctic\Model\Person\Person', $test_person_id)->phonenumbers), 'phone numbers after deleting one');

	// create-or-update finds the same person again
	$again = new Model\Person\Person();
	$again->namefirst = 'APItest';
	$again->namelast = 'Library' . $unique;
	$again_email_address = new Model\Person\EmailAddress();
	$again_email_address->type = 'Home';
	$again_email_address->emailaddress = 'apitest' . $unique . '@example.com';
	$again->emailaddresses[] = $again_email_address;
	$again->insertOrUpdate();
	Tests::same($test_person_id, $again->getID(), 'create-or-update matched the existing person');
});

Tests::run('task: create, change, delete', function () {
	$task = new Model\Task\Task();
	$task->businessgroupid = Write::businessGroupId();
	$task->notes = 'APItest task';
	$task->dueon = date('Y-m-d', strtotime('+7 days'));
	$task->insert();
	$task_id = $task->getID();
	Tests::check($task_id > 0, 'the new task has an ID');

	$task->notes = 'APItest task, changed';
	$task->update();
	Tests::same('APItest task, changed', Write::fresh('Arctic\Model\Task\Task', $task_id)->notes, 'the change was saved');

	try {
		$task->delete();
	}
	catch (\Arctic\Exception\Server $e) {
		// seen in December 2026: the API answered every task delete with a server error
		Tests::skip('create and change passed, but the API failed to delete the task with a server error: delete task ' . $task_id . ' ("APItest task, changed") by hand');
	}
	Tests::check(Write::isGone('Arctic\Model\Task\Task', $task_id), 'the task is gone after delete');
});

Tests::run('inquiry: create, change, delete', function () use (&$test_person_id) {
	if (!$test_person_id) Tests::skip('the test person was not created');

	$inquiry = new Model\Inquiry\Inquiry();
	$inquiry->businessgroupid = Write::businessGroupId();
	$inquiry->personid = $test_person_id;
	$inquiry->notes = 'APItest inquiry';
	$inquiry->insert();
	$inquiry_id = $inquiry->getID();
	Tests::check($inquiry_id > 0, 'the new inquiry has an ID');

	try {
		$inquiry->notes = 'APItest inquiry, changed';
		$inquiry->update();
		Tests::same('APItest inquiry, changed', Write::fresh('Arctic\Model\Inquiry\Inquiry', $inquiry_id)->notes, 'the change was saved');
	}
	finally {
		$inquiry->delete();
	}
	Tests::check(Write::isGone('Arctic\Model\Inquiry\Inquiry', $inquiry_id), 'the inquiry is gone after delete');
});

Tests::run('reservation: create, rebuild invoice, update allocations, cancel, delete', function () use (&$test_person_id) {
	if (!$test_person_id) Tests::skip('the test person was not created');

	// find a trip in the future with room and a pricing level
	$trip = null;
	$pricing_level_name = null;
	$trips = Model\Trip\Trip::query(sprintf("start >= '%s' AND canceled = false ORDER BY start", date('Y-m-d', strtotime('+14 days'))), array('number' => 40));
	foreach ($trips as $candidate) {
		if ($candidate->remainingopenings < 1 || $candidate->parenttripid) continue;
		foreach ($candidate->pricinglevels as $pricing_level) {
			$trip = $candidate;
			$pricing_level_name = $pricing_level->name;
			break 2;
		}
	}
	if (!$trip) Tests::skip('no future trip with room and a pricing level on this installation');

	$reservation = new Model\Reservation\Reservation();
	$reservation->tripid = $trip->id;
	$reservation->membercounts = array($pricing_level_name => 1);
	$reservation->activity->personid = $test_person_id;
	$reservation->insert();
	$reservation_id = $reservation->getID();
	Tests::check($reservation_id > 0, 'the new reservation has an ID (its activityid)');

	try {
		$loaded = Write::fresh('Arctic\Model\Reservation\Reservation', $reservation_id);
		Tests::same($trip->id, $loaded->tripid, 'the reservation is on the trip');
		Tests::same(1, count($loaded->members), 'guests');

		$activity = Write::fresh('Arctic\Model\Activity\Activity', $reservation_id);
		Tests::same($test_person_id, $activity->personid, 'the customer');
		Tests::check($activity->invoiceid > 0, 'the activity has an invoice');

		$activity->rebuildInvoice();
		Tests::same($reservation_id, $activity->id, 'rebuildInvoice returned the activity');
		$activity->updateAllocations();
		Tests::same($reservation_id, $activity->id, 'updateAllocations returned the activity');

		$invoice = Write::fresh('Arctic\Model\Invoice\Invoice', $activity->invoiceid);
		$invoice->refresh();
		Tests::same($activity->invoiceid, $invoice->id, 'refresh returned the invoice');

		$activity->setStatus(Model\Activity\Activity::STATUS_CANCELED);
		Tests::same('canceled', Write::fresh('Arctic\Model\Activity\Activity', $reservation_id)->status, 'status after cancelling');
	}
	finally {
		$reservation->delete();
	}
	Tests::check(Write::isGone('Arctic\Model\Reservation\Reservation', $reservation_id), 'the reservation is gone after delete');
});

Tests::run('person: delete', function () use (&$test_person_id) {
	if (!$test_person_id) Tests::skip('the test person was not created');

	try {
		Write::fresh('Arctic\Model\Person\Person', $test_person_id)->delete();
	}
	catch (\Arctic\Exception\Forbidden $e) {
		Tests::skip('this API client is not allowed to delete people: delete person ' . $test_person_id . ' ("APItest") by hand');
	}
	Tests::check(Write::isGone('Arctic\Model\Person\Person', $test_person_id), 'the person is gone after delete');
});
