<?php

namespace Arctic\Model\Store;

use Arctic\Model;

/**
 * Class ShippingMethod
 * @property-read int $id
 * @property-read string $name
 * @property-read int $deliveryminimumdays
 * @property-read int $deliverymaximumdays
 * @property-read bool $allowpostofficeboxes
 * @property-read string $filtertool
 * @property-read string $costbase An amount as text with two decimal places, for example `25.00`.
 * @property-read string $costperitem An amount as text with two decimal places, for example `25.00`.
 * @property-read string $costperweight An amount as text.
 * @property-read array $taxrates
 * @property-read int $accountid
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 */
class ShippingMethod extends Model
{
    public static function getApiPath() {
        return 'shippingmethod';
    }

    public function __construct() {
        parent::__construct();
    }
}
