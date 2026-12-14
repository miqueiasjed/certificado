<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Acesso ao portal criado pela empresa com senha inicial igual ao CPF/CNPJ do
 * cliente: `trocar_senha` obriga a troca no primeiro login. Coluna nova com
 * padrão `false`, então os acessos que já existem seguem como estão.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_users', function (Blueprint $table) {
            $table->boolean('trocar_senha')->default(false)->after('password');
        });
    }

    public function down(): void
    {
        Schema::table('client_users', function (Blueprint $table) {
            $table->dropColumn('trocar_senha');
        });
    }
};
