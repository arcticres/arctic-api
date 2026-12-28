<?php

namespace Arctic\Model;

use Arctic\Model;

/**
 * Class Account
 * An account in the outfitter's chart of accounts.
 * @property-read int $parentaccountid
 * @property-read int $id
 * @property-read string $name
 * @property-read string $action
 * @property-read string $specialtype
 * @property-read bool $builtin
 * @property-read bool $hidden
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 */
class Account extends Model
{
    public static function getApiPath() {
        return 'account';
    }

    public function __construct() {
        parent::__construct();
    }
}
