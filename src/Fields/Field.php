<?php

namespace ErnestDefoe\Dossier\Fields;

use Flarum\Database\AbstractModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A custom profile field the admin made.
 *
 * @property int $id
 * @property string $key
 * @property string $type one of {@see FieldTypes::TYPES}
 * @property string $name
 * @property string|null $help
 * @property string|null $icon
 * @property array<string, mixed>|null $config
 * @property string $visibility one of {@see FieldGate::LEVELS}
 * @property bool $member_may_narrow
 * @property string $edit_by owner|staff
 * @property list<int>|null $group_ids
 * @property string $required none|nudge|posting
 * @property int $position
 */
class Field extends AbstractModel
{
    public const REQUIRED = ['none', 'nudge', 'posting'];

    public const EDIT_BY = ['owner', 'staff'];

    protected $table = 'dossier_fields';

    public $timestamps = true;

    protected $casts = [
        'config' => 'array',
        'member_may_narrow' => 'boolean',
        'group_ids' => 'array',
        'position' => 'integer',
    ];

    /** @return HasMany<Value, $this> */
    public function values(): HasMany
    {
        return $this->hasMany(Value::class, 'field_id');
    }

    /** @return array<string, mixed> */
    public function settings(): array
    {
        return $this->config ?? [];
    }

    /** Whether this member has the field at all: every member, or only those in its groups. */
    public function appliesTo(array $groupIds): bool
    {
        return ! $this->group_ids || array_intersect($this->group_ids, $groupIds);
    }
}
