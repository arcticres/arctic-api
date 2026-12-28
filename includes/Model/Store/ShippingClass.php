<?php

namespace Arctic\Model\Store;

use Arctic\Model;

/**
 * Class ShippingClass
 * @property-read int $id
 * @property-read string $name
 * @property-read bool $canpickup
 * @property-read bool $pickupwithactivity
 * @property-read bool $edelivery
 * @property-read string $pickupfiltertool
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 * @property ShippingMethod $methods[]
 */
class ShippingClass extends Model
{
    public static function getApiPath() {
        return 'shippingclass';
    }

    public function __construct() {
        parent::__construct();

        $this->_addMultipleReference('methods', __NAMESPACE__ . '\ShippingMethod', 'method');
    }
}
