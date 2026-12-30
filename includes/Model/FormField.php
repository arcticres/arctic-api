<?php

namespace Arctic\Model;

use Arctic\Model;

/**
 * Class FormField
 * A field on one of the outfitter's forms, including the custom fields they added.
 * @property-read string $formname The form the field is on.
 * @property-read int $id
 * @property-read string $type
 * @property-read string $name The field name, as it appears in records that carry the custom field.
 * @property-read bool $builtin
 * @property-read bool $hidden
 * @property-read string $mapto
 * @property-read array $data The field's settings. They differ by field type.
 * @property-read int $parentobjectid The field this one sits inside, or 0.
 * @property-read int $order
 * @property-read string $createdon Date and time in the installation's time zone.
 * @property-read string $modifiedon Date and time in the installation's time zone.
 * @property-read bool $deleted
 */
class FormField extends Model
{
    public static function getApiPath() {
        return 'formfield';
    }

    public function __construct() {
        parent::__construct();
    }
}
