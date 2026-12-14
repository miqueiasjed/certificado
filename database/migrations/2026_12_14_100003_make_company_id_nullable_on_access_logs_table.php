<?php

use App\Support\DominioMultiempresa;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * `access_logs.company_id` passa a aceitar nulo.
 *
 * A tentativa de login com e-mail que não existe no sistema não pertence a
 * empresa nenhuma: ninguém está autenticado e não há usuário para dizer de qual
 * tenant ela é. Com a coluna obrigatória e sem valor padrão (Deploy 5 do Plano
 * 4), o banco recusava esse insert e o `RegistraAcesso` engolia o erro, então
 * justamente o padrão que revela tentativa de invasão não era gravado.
 *
 * A linha sem empresa fica fora do escopo global de qualquer tenant (o filtro é
 * `company_id = tenant`) e só aparece para a plataforma. Tentativa com e-mail
 * cadastrado continua gravada na empresa dona do e-mail, preenchida pelo
 * próprio `RegistraAcesso`.
 *
 * Só afrouxa uma restrição, sem backfill e sem dado a mexer, por isso vai num
 * deploy só. O índice e a chave estrangeira para `companies` ficam como estão:
 * o `change()` reescreve só a definição da coluna.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('access_logs', function (Blueprint $table) {
            $table->unsignedBigInteger(DominioMultiempresa::COLUNA_TENANT)->nullable()->default(null)->change();
        });
    }

    /**
     * Volta a exigir empresa. Linhas sem empresa gravadas nesse meio tempo são
     * tentativas com e-mail inexistente; sem dono possível, saem da tabela para
     * a restrição poder voltar.
     */
    public function down(): void
    {
        DB::table('access_logs')->whereNull(DominioMultiempresa::COLUNA_TENANT)->delete();

        Schema::table('access_logs', function (Blueprint $table) {
            $table->unsignedBigInteger(DominioMultiempresa::COLUNA_TENANT)->nullable(false)->change();
        });
    }
};
