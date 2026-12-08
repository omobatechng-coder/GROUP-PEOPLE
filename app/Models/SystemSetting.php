<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class SystemSetting extends Model
{
    protected $fillable = [
        'group_name',
        'key',
        'value',
        'is_secret',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_secret' => 'boolean',
        ];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::where('key', $key)->first();
        if (! $row || $row->value === null || $row->value === '') {
            return $default;
        }

        if ($row->is_secret) {
            try {
                return Crypt::decryptString($row->value);
            } catch (\Throwable) {
                return $default;
            }
        }

        return $row->value;
    }

    public static function setValue(string $group, string $key, mixed $value, bool $isSecret = false, ?int $userId = null): self
    {
        $stored = $value;
        if ($isSecret && $value !== null && $value !== '') {
            $stored = Crypt::encryptString((string) $value);
        }

        return static::updateOrCreate(
            ['key' => $key],
            [
                'group_name' => $group,
                'value' => $stored,
                'is_secret' => $isSecret,
                'updated_by' => $userId,
            ]
        );
    }
}
