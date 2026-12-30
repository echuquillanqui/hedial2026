<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\ExtraMaterial;
use App\Models\HemodialysisMaterialConsumption;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Support\CurrentSede;
use Illuminate\Database\Eloquent\Builder;

class Patient extends Model
{
    use HasFactory;

    public const ISOLATED_MODULE = 'AISLADO';

    public const MODULES = ['1', '2', '3', '4', self::ISOLATED_MODULE];

    protected static function booted(): void
    {
        static::addGlobalScope('current_sede', function (Builder $query) {
            if (CurrentSede::id()) {
                $query->where($query->getModel()->qualifyColumn('sede_id'), CurrentSede::id());
            }
        });
    }

    protected $casts = [
        'birth_date' => 'date',
        'is_insured' => 'boolean',
        'is_active' => 'boolean',
    ];

    // Permite asignación masiva de todos los campos definidos como nullables en la migración
    protected $guarded = [];

    /**
     * Limit patient selectors for new clinical care to enabled records.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeScheduledForSequence($query, ?string $sequence)
    {
        if (! $sequence) {
            return $query;
        }

        return $query->where(function ($query) use ($sequence) {
            $query->where('secuencia', $sequence)
                ->orWhere('modulo', self::ISOLATED_MODULE);
        });
    }


    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class);
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    /**
     * Un paciente puede tener múltiples hojas de referencia.
     */
    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function sectorizations()
    {
        return $this->hasMany(PatientSectorization::class);
    }

    public function nephrologyConsultations(): HasMany
    {
        return $this->hasMany(NephrologyConsultation::class);
    }

    public function laboratoryOrders(): HasMany
    {
        return $this->hasMany(LaboratoryOrder::class);
    }

    public function initialClinicalHistory()
    {
        return $this->hasOne(InitialClinicalHistory::class);
    }

    public function hemodialysisConsents(): HasMany
    {
        return $this->hasMany(HemodialysisConsent::class);
    }

    public function nutritionAssessments()
    {
        return $this->hasManyThrough(NutritionAssessment::class, Order::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim(collect([$this->surname, $this->last_name, $this->first_name, $this->other_names])->filter()->join(' '));
    }

    public function latestMedicalRecord()
    {
        return $this->hasOneThrough(
            Medical::class, 
            Order::class, 
            'patient_id', // Llave foránea en orders
            'order_id',   // Llave foránea en medical
            'id',         // Llave local en patients
            'id'          // Llave local en orders
        );
    }

    public function extraMaterials()
    {
        return $this->hasMany(ExtraMaterial::class);
    }

    public function hemodialysisMaterialConsumptions()
    {
        return $this->hasMany(HemodialysisMaterialConsumption::class);
    }
}
