<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RetentionPolicy extends Model
{
    protected $fillable = [
        'category_key',
        'category_name',
        'legal_basis',
        'statutory_reference',
        'retention_days',
        'applies_post_exit',
        'blocks_erasure_during_period',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'applies_post_exit' => 'boolean',
            'blocks_erasure_during_period' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function getHumanDurationAttribute(): string
    {
        $days = (int) $this->retention_days;
        if ($days === 0) {
            return 'Immediate erasure on withdrawal / request';
        }
        if ($days % 365 === 0) {
            $yrs = (int) ($days / 365);

            return $yrs.' '.($yrs === 1 ? 'year' : 'years').($this->applies_post_exit ? ' post-termination' : '');
        }

        return $days.' days'.($this->applies_post_exit ? ' post-termination' : '');
    }
}
