<?php

namespace App\Models;

use App\Support\ClinicalService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;
use App\Support\CurrentSede;

class Fua extends Model
{
    public const HEMODIALYSIS = ClinicalService::HEMODIALYSIS;
    public const NEPHROLOGY = ClinicalService::NEPHROLOGY;
    public const NUTRITION = ClinicalService::NUTRITION;
    public const PSYCHOLOGY = ClinicalService::PSYCHOLOGY;
    public const SOCIAL_WORK = ClinicalService::SOCIAL_WORK;
    public const CORRECTION = ClinicalService::CORRECTION;

    protected $fillable = ['empresa_id', 'order_id', 'responsible_user_id', 'generated_by', 'type', 'series', 'correlative', 'number', 'corrects_fua_id', 'status'];

    protected static function booted(): void
    {
        static::addGlobalScope('current_empresa', function (Builder $query) {
            if ($empresaId = CurrentSede::model()?->empresa_id) {
                $query->where($query->getModel()->qualifyColumn('empresa_id'), $empresaId);
            }
        });
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function correctedFua(): BelongsTo
    {
        return $this->belongsTo(self::class, 'corrects_fua_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(FuaCorrection::class, 'original_fua_id');
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function effectiveType(): string
    {
        return $this->type === self::CORRECTION
            ? ($this->correctedFua?->type ?? self::HEMODIALYSIS)
            : $this->type;
    }
}
