<?php

namespace Arctic\Model;

use Arctic\Model;

/**
 * Class Country
 * Read only!
 * @property-read int $id
 * @property-read string $name
 * @property-read string $twodigitcode
 * @property-read string $threedigitcode
 * @property-read string $numericcode
 * @property-read string $phonecode
 * @property-read string $postalcodemask
 * @property-read string $phonenumbermask
 */
class Country extends Model
{
	public static function getApiPath() {
		return 'country';
	}

	public function __construct() {
		parent::__construct();
	}

    /**
     * Cache indefinitely.
     * @return bool
     */
    public static function getCacheProfile() {
        return true;
    }
}
