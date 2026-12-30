<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\Sede;
use Illuminate\Database\Seeder;
use RuntimeException;

class PatientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $sedes = Sede::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get(['id', 'empresa_id']);

        if ($sedes->isEmpty()) {
            throw new RuntimeException('Debe ejecutar SedeSeeder antes de PatientSeeder.');
        }

        Patient::factory()
            ->count(50)
            ->sequence(fn ($sequence) => [
                'sede_id' => $sedes[$sequence->index % $sedes->count()]->id,
                'empresa_id' => $sedes[$sequence->index % $sedes->count()]->empresa_id,
            ])
            ->create();
    }
}
