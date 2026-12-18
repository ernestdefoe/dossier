<?php

namespace ErnestDefoe\Dossier\Fields;

use Flarum\Database\AbstractModel;

/**
 * A member's answer to a custom field.
 *
 * @property int $id
 * @property int $field_id
 * @property int $user_id
 * @property string|null $value_text
 * @property string|null $value_long
 * @property string|null $value_num
 * @property \Carbon\Carbon|null $value_date
 * @property string|null $visibility
 */
class Value extends AbstractModel
{
    public const CHOICES = 'dossier_field_choices';

    protected $table = 'dossier_values';

    public $timestamps = false;

    protected $casts = [
        'field_id' => 'integer',
        'user_id' => 'integer',
        'value_date' => 'date',
    ];
}
