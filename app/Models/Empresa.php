<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empresa extends Model
{
    protected $fillable = ['name', 'code', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function sedes(): HasMany
    {
        return $this->hasMany(Sede::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function fuaConfiguration()
    {
        return $this->hasOne(FuaConfiguration::class);
    }
}
