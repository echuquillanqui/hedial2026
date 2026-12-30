<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use App\Support\CurrentSede;

class LaboratoryOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::addGlobalScope('current_sede', function (Builder $query) {
            if (CurrentSede::id()) {
                $query->whereHas('patient', fn ($patient) => $patient->where('sede_id', CurrentSede::id()));
            }
        });
    }

    protected $fillable = [
        'patient_name',
        'order_id',
        'patient_id',
        'requested_by',
        'period',
        'sampled_at',
        'provenance',
        'status',
        'validated_by_user_id',
        'generated_by_user_id',
    ];

    protected $casts = ['sampled_at' => 'date'];

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(LaboratoryOrderItem::class);
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by_user_id');
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by_user_id');
    }
}
