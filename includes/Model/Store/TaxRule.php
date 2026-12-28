<?php

namespace Arctic\Model\Store;

use Arctic\Model;

/**
 * Class TaxRule
 * @property-read int $id
 * @property-read string $filtertool
 * @property-read array $includetaxrates Tax rate IDs.
 * @property-read array $excludetaxrates Tax rate IDs.
 * @property-read int $order
 */
class TaxRule extends Model
{
    public static function getApiPath() {
        return 'taxrule';
    }

    public function __construct() {
        parent::__construct();
    }
}
