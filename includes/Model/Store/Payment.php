<?php

namespace Arctic\Model\Store;

use Arctic\Model;

/**
 * Class Payment
 * @property-read string $id The ID of the payment request.
 * @property-read string $status One of: pending, success, failure.
 * @property-read string $url The page to send the payer to. Present while the status is `pending`.
 * @property-read int $started When it was created, as Unix time.
 * @property-read int $expires When it stops being payable, as Unix time.
 * @property-read string $reason On a failure, why.
 * @property string $amount Required. An amount as text with two decimal places, for example `25.00`.
 * @property int $timeout Seconds the request stays payable. Default 1800.
 * @property string $note
 * @property string $url_success Where to send the payer after paying.
 * @property string $url_failure Where to send the payer if the payment fails.
 * @property int $personid The person paying.
 * @property string $namefirst
 * @property string $namelast
 * @property string $address1
 * @property string $address2
 * @property string $postalcode
 * @property int $invoiceid An existing invoice to pay toward.
 * @property int $businessgroupid
 * @property bool $kiosk
 * @property bool $card_reader
 * @property-read int $invoicetransactionid
 */
class Payment extends Model
{
    public static function getApiPath() {
        return 'payment';
    }

    public function __construct() {
        parent::__construct();
    }

    /**
     * Prevent cache.
     * @return bool
     */
    public static function getCacheProfile() {
        return false;
    }
}
