<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BreachIncident extends Model
{
    protected $fillable = [
        'company_id',
        'title',
        'severity',
        'discovered_at',
        'ndpc_deadline_at',
        'ndpc_notified_at',
        'affected_staff_count',
        'staff_notified_at',
        'description',
        'mitigation_measures',
        'status',
        'reported_by',
    ];

    protected function casts(): array
    {
        return [
            'discovered_at' => 'datetime',
            'ndpc_deadline_at' => 'datetime',
            'ndpc_notified_at' => 'datetime',
            'staff_notified_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }
}
