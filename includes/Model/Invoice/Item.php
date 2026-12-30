<?php

namespace Arctic\Model\Invoice;

use Arctic\Model;

/**
 * Class Item
 * One line on an invoice.
 * @property int $businessgroupid
 * @property-read int $invoiceid
 * @property-read int $invoiceitemgroupid
 * @property-read int $parentinvoiceitemid
 * @property-read int $id
 * @property string $description
 * @property string $shortname
 * @property string $quantity A number as text.
 * @property string $specialquantity One of: hourly, daily, weekly.
 * @property string $amount A number as text.
 * @property string $amounttype One of: absolute, percent.
 * @property bool $percentofinclusive
 * @property bool $percentoforiginal
 * @property-read string $calculatedamount An amount as text with two decimal places, for example `25.00`.
 * @property int $accountid The ID of an account.
 * @property string $type One of: cost, discount.
 * @property bool $iscredit
 * @property bool $isvisible
 * @property bool $includedinparent
 * @property string $includedpercentcalculation One of: total, inclusive.
 * @property-read string $referencetable
 * @property-read int $referenceid
 * @property int $order
 * @property string $ordercategory One of: charge, pre-discount-fee, discount, fee, tax, untaxed-fee, commission.
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 * @property Item[] $subitems
 */
class Item extends Model
{
    const TYPE_COST = 'cost';
    const TYPE_DISCOUNT = 'discount';

    const AMOUNTTYPE_ABSOLUTE = 'absolute';
    const AMOUNTTYPE_PERCENT = 'percent';

    const ORDERCATEGORY_CHARGE = 'charge';
    const ORDERCATEGORY_DISCOUNT = 'discount';
    const ORDERCATEGORY_FEE_TAXED = 'fee';
    const ORDERCATEGORY_TAX = 'tax';
    const ORDERCATEGORY_FEE_UNTAXED = 'untaxed-fee';
    const ORDERCATEGORY_COMMISSION = 'commission';

    public static function getApiPath() {
        // currently does not have a direct api call
        // just accessed as a subobject of persons
        return null;
    }

    public function __construct() {
        parent::__construct();

        $this->_addMultipleReference('subitems', __NAMESPACE__ . '\Item', 'subitem', array(
            'invoiceid'=>'invoiceid',
            'invoiceitemgroupid'=>'invoiceitemgroupid',
            'id'=>'parentinvoiceitemid'
        ));
    }
}
