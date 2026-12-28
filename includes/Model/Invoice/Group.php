<?php

namespace Arctic\Model\Invoice;

use Arctic\Model;

/**
 * Class Group
 * A group of items on an invoice, usually one booking.
 * @property int $businessgroupid
 * @property-read int $invoiceid
 * @property-read int $id
 * @property string $name
 * @property string $description
 * @property string $paymentplan
 * @property string $cancellationpolicy
 * @property int $activityid The activity the group belongs to, or 0.
 * @property int $order
 * @property-read string $totalcost An amount as text with two decimal places, for example `25.00`.
 * @property string|null $activitystart Date and time in the installation's time zone.
 * @property string|null $activityend Date and time in the installation's time zone.
 * @property string|null $accrueon A date.
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 * @property Item[] $items
 */
class Group extends Model
{
    public static function getApiPath() {
        // currently does not have a direct api call
        // just accessed as a subobject of persons
        return null;
    }

    public function __construct() {
        parent::__construct();

        $this->_addMultipleReference('items', __NAMESPACE__ . '\Item', 'item', array(
            'invoiceid'=>'invoiceid',
            'id'=>'invoiceitemgroupid')
        );
    }
}
