<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $defaultEmpresaId = DB::table('empresas')->orderBy('id')->value('id');

        Schema::table('fua_configurations', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->cascadeOnDelete();
        });

        DB::table('fua_configurations')->whereNull('empresa_id')->update(['empresa_id' => $defaultEmpresaId]);
        Schema::table('fua_configurations', function (Blueprint $table) {
            $table->unique('empresa_id');
        });
    }

    public function down(): void
    {
        Schema::table('fua_configurations', function (Blueprint $table) {
            $table->dropUnique('fua_configurations_empresa_id_unique');
            $table->dropConstrainedForeignId('empresa_id');
        });
    }
};
