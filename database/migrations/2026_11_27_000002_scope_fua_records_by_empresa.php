<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuas', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });
        Schema::table('fua_corrections', function (Blueprint $table) {
            $table->foreignId('empresa_id')->nullable()->after('id')->constrained('empresas')->restrictOnDelete();
        });

        DB::table('fuas as fuas')
            ->join('orders', 'orders.id', '=', 'fuas.order_id')
            ->join('sedes', 'sedes.id', '=', 'orders.sede_id')
            ->update(['fuas.empresa_id' => DB::raw('sedes.empresa_id')]);
        DB::table('fua_corrections as corrections')
            ->join('orders', 'orders.id', '=', 'corrections.order_id')
            ->join('sedes', 'sedes.id', '=', 'orders.sede_id')
            ->update(['corrections.empresa_id' => DB::raw('sedes.empresa_id')]);
        DB::table('fua_corrections as corrections')
            ->join('fuas', 'fuas.id', '=', 'corrections.original_fua_id')
            ->whereNull('corrections.empresa_id')
            ->update(['corrections.empresa_id' => DB::raw('fuas.empresa_id')]);

        $defaultEmpresaId = DB::table('empresas')->orderBy('id')->value('id');
        DB::table('fuas')->whereNull('empresa_id')->update(['empresa_id' => $defaultEmpresaId]);
        DB::table('fua_corrections')->whereNull('empresa_id')->update(['empresa_id' => $defaultEmpresaId]);

        Schema::table('fuas', function (Blueprint $table) {
            $table->dropUnique('fuas_number_unique');
            $table->dropUnique('fuas_series_correlative_unique');
            $table->unique(['empresa_id', 'number']);
            $table->unique(['empresa_id', 'series', 'correlative']);
        });
        Schema::table('fua_corrections', function (Blueprint $table) {
            $table->dropUnique('fua_corrections_number_unique');
            $table->dropUnique('fua_corrections_series_correlative_unique');
            $table->unique(['empresa_id', 'number']);
            $table->unique(['empresa_id', 'series', 'correlative']);
        });
    }

    public function down(): void
    {
        Schema::table('fua_corrections', function (Blueprint $table) {
            $table->dropUnique('fua_corrections_empresa_id_number_unique');
            $table->dropUnique('fua_corrections_empresa_id_series_correlative_unique');
            $table->unique('number');
            $table->unique(['series', 'correlative']);
            $table->dropConstrainedForeignId('empresa_id');
        });
        Schema::table('fuas', function (Blueprint $table) {
            $table->dropUnique('fuas_empresa_id_number_unique');
            $table->dropUnique('fuas_empresa_id_series_correlative_unique');
            $table->unique('number');
            $table->unique(['series', 'correlative']);
            $table->dropConstrainedForeignId('empresa_id');
        });
    }
};
