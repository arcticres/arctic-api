<?php

namespace Arctic\Model;

use Arctic\Model;

/**
 * Class TaxRate
 * @property-read int $id
 * @property-read string $name
 * @property-read string $rate The rate as text.
 * @property-read int $accountid
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 */
class TaxRate extends Model
{
    public static function getApiPath() {
        return 'taxrate';
    }

    public function __construct() {
        parent::__construct();
    }
}
