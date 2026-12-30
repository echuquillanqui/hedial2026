<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('code', 30)->unique()->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();
        $defaultEmpresaId = DB::table('empresas')->insertGetId([
            'name' => 'Empresa principal',
            'code' => 'EMP-PRINCIPAL',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        Schema::table('sedes', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        DB::table('sedes')->whereNull('empresa_id')->update(['empresa_id' => $defaultEmpresaId]);
        Schema::table('sedes', function (Blueprint $table) {
            $table->dropUnique('sedes_name_unique');
            $table->dropUnique('sedes_code_unique');
            $table->unique(['empresa_id', 'name']);
            $table->unique(['empresa_id', 'code']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->nullOnDelete();
        });
        DB::table('users')->whereNull('empresa_id')->update(['empresa_id' => $defaultEmpresaId]);

        Schema::table('patients', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        DB::table('patients')->whereNull('sede_id')->update(['empresa_id' => $defaultEmpresaId]);
        DB::table('patients as patients')
            ->join('sedes', 'sedes.id', '=', 'patients.sede_id')
            ->update(['patients.empresa_id' => DB::raw('sedes.empresa_id')]);
        Schema::table('patients', function (Blueprint $table) {
            $table->dropUnique('patients_dni_unique');
            $table->unique(['empresa_id', 'dni']);
        });
    }

    public function down(): void
    {
        Schema::table('patients', function (Blueprint $table) {
            $table->dropUnique('patients_empresa_id_dni_unique');
            $table->unique('dni');
            $table->dropConstrainedForeignId('empresa_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('empresa_id');
        });
        Schema::table('sedes', function (Blueprint $table) {
            $table->dropUnique('sedes_empresa_id_name_unique');
            $table->dropUnique('sedes_empresa_id_code_unique');
            $table->unique('name');
            $table->unique('code');
            $table->dropConstrainedForeignId('empresa_id');
        });
        Schema::dropIfExists('empresas');
    }
};
