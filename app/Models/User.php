<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    protected $guard_name = 'web';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'empresa_id',
        'name',
        'username',
        'email',
        'dni',
        'license_number',     // Número de colegiatura
        'specialty_number',   // RNE o número de especialidad
        'profession',         // Profesión (Médico, Enfermero, etc.)
        'digital_seal_path',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];


    public function sedes(): BelongsToMany
    {
        return $this->belongsToMany(Sede::class)->withTimestamps();
    }

    public function empresa()
    {
        return $this->belongsTo(Empresa::class);
    }

    public function operationalAreas(): BelongsToMany
    {
        return $this->belongsToMany(OperationalArea::class, 'operational_area_user')->withTimestamps();
    }

    public function nurseModuleAssignments(): HasMany
    {
        return $this->hasMany(NurseModuleAssignment::class);
    }

    public function isNursingProfessional(): bool
    {
        return $this->hasRole('enfermeria')
            || str_contains(mb_strtoupper((string) $this->profession), 'ENFERMER');
    }

    public function isMedicalProfessional(): bool
    {
        $profession = mb_strtolower((string) $this->profession);

        return $this->hasRole('medico')
            || str_contains($profession, 'medic')
            || str_contains($profession, 'médic')
            || str_contains($profession, 'nefro');
    }

    public function scopeMedicalProfessionals(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where('profession', 'like', '%MEDIC%')
                ->orWhere('profession', 'like', '%MÉDIC%')
                ->orWhere('profession', 'like', '%NEFRO%')
                ->orWhereHas('roles', fn (Builder $roles) => $roles->where('name', 'medico'));
        });
    }

    public function scopeNursingProfessionals(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where('profession', 'like', '%ENFERMER%')
                ->orWhereHas('roles', fn (Builder $roles) => $roles->where('name', 'enfermeria'));
        });
    }

    // Referencias donde es el Responsable de la RF
    public function referralsAsResponsible(): HasMany
    {
        return $this->hasMany(Referral::class, 'referral_responsible_id');
    }

    // Referencias donde es el Responsable del Establecimiento
    public function referralsAsFacilityHead(): HasMany
    {
        return $this->hasMany(Referral::class, 'facility_responsible_id');
    }

    // Referencias donde es el Personal que acompaña
    public function referralsAsEscort(): HasMany
    {
        return $this->hasMany(Referral::class, 'escort_staff_id');
    }

    // Referencias donde es el Personal que recibe
    public function referralsAsReceiver(): HasMany
    {
        return $this->hasMany(Referral::class, 'receiving_staff_id');
    }

    /**
     * Sesiones de hemodiálisis que este usuario ha iniciado.
     */
    public function sesionesIniciadas()
    {
        return $this->hasMany(Medical::class, 'usuario_que_inicia_hd');
    }

    /**
     * Sesiones de hemodiálisis que este usuario ha finalizado.
     */
    public function sesionesFinalizadas()
    {
        return $this->hasMany(Medical::class, 'usuario_que_finaliza_hd');
    }

    public function controlesIniciados()
    {
        return $this->hasMany(Nurse::class, 'enfermero_que_inicia_id');
    }

    /**
     * Registros de enfermería finalizados por este usuario
     */
    public function controlesFinalizados()
    {
        return $this->hasMany(Nurse::class, 'enfermero_que_finaliza_id');
    }
}
