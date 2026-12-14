<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chamado marcado como urgente pelo próprio cliente no portal. Coluna nova
 * com padrão `false`: os chamados que já existem continuam como estão.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_requests', function (Blueprint $table) {
            $table->boolean('urgente')->default(false)->after('prioridade');
        });
    }

    public function down(): void
    {
        Schema::table('client_requests', function (Blueprint $table) {
            $table->dropColumn('urgente');
        });
    }
};
