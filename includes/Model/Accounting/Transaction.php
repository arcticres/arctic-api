<?php

namespace Arctic\Model\Accounting;

use Arctic\Model;

/**
 * Class Transaction
 * How a payment, credit or refund was applied to one account.
 * Read only!
 * @property-read int $transactionid The invoice transaction being applied.
 * @property-read int $id
 * @property-read int $accountid The account the money is applied to or credited from.
 * @property-read int $businessgroupid
 * @property-read string $transactiondate When the transaction was processed. Date and time in the installation's time zone.
 * @property-read string $accrualdate The accrual date, `YYYY-MM-DD`. Usually the start date of the activity.
 * @property-read string $amount An amount as text with two decimal places, for example `25.00`.
 * @property-read bool $exported Whether it has appeared on an end of day balance report.
 * @property-read int $reportid The end of day balance report it appeared on.
 * @property-read string $createdon Date and time in the installation's time zone.
 */
class Transaction extends Model
{
	public static function getApiPath() {
		return 'accountingtransaction';
	}
}
