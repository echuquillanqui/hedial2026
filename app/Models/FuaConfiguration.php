<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Support\CurrentSede;
use RuntimeException;

class FuaConfiguration extends Model
{
    protected $guarded = [];

    public static function global(): self
    {
        return static::forEmpresa(CurrentSede::model()?->empresa_id);
    }

    public static function forEmpresa(?int $empresaId): self
    {
        $empresaId ??= Empresa::query()->orderBy('id')->value('id');
        if (! $empresaId) {
            throw new RuntimeException('No hay una empresa configurada para los parámetros FUA.');
        }

        if (! Empresa::query()->whereKey($empresaId)->where('is_active', true)->exists()) {
            throw new RuntimeException('La empresa seleccionada no está activa.');
        }

        return static::query()->firstOrCreate(['empresa_id' => $empresaId]);
    }

    public function referralFacilityName(): string
    {
        return trim((string) ($this->ipress_name ?: $this->company_name));
    }
}
