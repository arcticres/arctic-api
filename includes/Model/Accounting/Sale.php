<?php

namespace Arctic\Model\Accounting;

use Arctic\Model;

/**
 * Class Sale
 * A sale recorded against one account.
 * Read only!
 * @property-read int $invoiceitemgroupid The invoice group that produced the line.
 * @property-read int $id
 * @property-read int $accountid
 * @property-read int $businessgroupid
 * @property-read string $amount An amount as text with two decimal places, for example `25.00`.
 * @property-read string $accrualdate The accrual date, `YYYY-MM-DD`. Usually the start date of the activity.
 * @property-read string $time When the adjustment was made. Date and time in the installation's time zone.
 */
class Sale extends Model
{
	public static function getApiPath() {
		return 'accountingsale';
	}
}
