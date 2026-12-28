<?php

namespace Arctic\Model\Invoice;
use Arctic\Model;

/**
 * Class Transaction
 * A payment, credit or refund on an invoice.
 * @property-read int $invoiceid
 * @property-read int $id
 * @property int $previoustransactionid
 * @property string $type One of: payment, scheduled-payment, credit, refund, hold.
 * @property string $description
 * @property string $amount An amount as text with two decimal places, for example `25.00`.
 * @property-read string $referenceclass How the payment was taken.
 * @property-read int $referenceid
 * @property string $time Date and time in the installation's time zone.
 * @property-read bool $isbatched
 * @property-read string|null $settled
 * @property-read int $batchid
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 */
class Transaction extends Model
{
    const TYPE_PAYMENT = 'payment';
    const TYPE_SCHEDULED_PAYMENT = 'scheduled-payment'; // for transparent transactions that can be scheduled in the future
    const TYPE_CREDIT = 'credit'; // unused
    const TYPE_REFUND = 'refund';
    const TYPE_HOLD = 'hold'; // hold funds (credit card specific)

    public static function getApiPath() {
        // currently does not have a direct api call
        // just accessed as a subobject of persons
        return null;
    }

    public function __construct() {
        parent::__construct();
    }
}
