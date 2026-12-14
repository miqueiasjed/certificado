<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\ClientUser;
use App\Models\Company;
use App\Models\NotificationQueue;
use App\Models\User;
use App\Support\TenantAtual;
use Database\Factories\ClientFactory;
use Database\Seeders\ModulesSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Acesso ao portal criado pela empresa: login com o e-mail do cadastro, senha
 * inicial igual ao CPF/CNPJ (só números) e troca obrigatória no primeiro
 * login. Nenhum e-mail sai nesse fluxo.
 */
class PortalAcessoPorDocumentoTest extends TestCase
{
    use RefreshDatabase;

    private Company $empresa;

    private User $gestor;

    protected function setUp(): void
    {
        parent::setUp();

        TenantAtual::limpar();

        $this->empresa = Company::query()->firstOrFail();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(ModulesSeeder::class);

        $this->gestor = TenantAtual::comTenant($this->empresa->id, function (): User {
            $usuario = User::factory()->create();
            $usuario->assignRole('administrador');

            return $usuario;
        });
    }

    protected function tearDown(): void
    {
        TenantAtual::limpar();

        parent::tearDown();
    }

    public function test_dar_acesso_cria_login_com_email_e_cpf_cnpj_sem_enviar_email(): void
    {
        $cliente = $this->criarCliente(['email' => 'Contato@Cliente.test', 'cnpj' => '12.345.678/0001-90']);

        $this->actingAs($this->gestor)
            ->post("/clients/{$cliente->id}/portal-acesso")
            ->assertSessionHas('success');

        $acesso = $this->acessoDo($cliente);

        $this->assertSame('contato@cliente.test', $acesso->email);
        $this->assertTrue($acesso->trocar_senha);
        $this->assertTrue($acesso->ativo);
        $this->assertTrue(Hash::check('12345678000190', $acesso->password));
        $this->assertSame(0, NotificationQueue::query()->withoutGlobalScopes()->count());
    }

    public function test_dar_acesso_recusa_cliente_sem_documento_valido_ou_que_ja_tem_acesso(): void
    {
        $semDocumento = $this->criarCliente(['cnpj' => '000.000.000-00']);

        $this->actingAs($this->gestor)
            ->post("/clients/{$semDocumento->id}/portal-acesso")
            ->assertSessionHas('error');

        $this->assertNull($this->acessoDo($semDocumento));

        $cliente = $this->criarCliente();
        $this->actingAs($this->gestor)->post("/clients/{$cliente->id}/portal-acesso");
        $this->actingAs($this->gestor)
            ->post("/clients/{$cliente->id}/portal-acesso")
            ->assertSessionHas('error', 'Este cliente já tem acesso ao portal.');
    }

    public function test_dar_acesso_para_todos_cria_os_que_faltam_e_lista_os_pulados(): void
    {
        $this->criarCliente(['cnpj' => '123.456.789-09']);
        $this->criarCliente(['cnpj' => '98.765.432/0001-10']);
        $semDocumento = $this->criarCliente(['cnpj' => '123']);

        $resposta = $this->actingAs($this->gestor)->post('/clients/portal-acessos');

        $resultado = $resposta->getSession()->get('acessosPortal');
        $this->assertSame(2, $resultado['criados']);
        $this->assertCount(1, $resultado['pulados']);
        $this->assertSame($semDocumento->id, $resultado['pulados'][0]['id']);

        // Segunda rodada não duplica ninguém.
        $segunda = $this->actingAs($this->gestor)->post('/clients/portal-acessos');
        $this->assertSame(0, $segunda->getSession()->get('acessosPortal')['criados']);
        $this->assertSame(2, ClientUser::query()->withoutGlobalScopes()->count());
    }

    public function test_quem_nao_pode_editar_cliente_nao_cria_acesso(): void
    {
        $cliente = $this->criarCliente();
        $leitura = TenantAtual::comTenant($this->empresa->id, function (): User {
            $usuario = User::factory()->create();
            $usuario->assignRole('leitura');

            return $usuario;
        });

        $this->actingAs($leitura)->post("/clients/{$cliente->id}/portal-acesso")->assertForbidden();
        $this->assertNull($this->acessoDo($cliente));
    }

    public function test_primeiro_login_com_documento_mascarado_leva_para_a_troca_e_bloqueia_o_portal(): void
    {
        $cliente = $this->criarClienteComAcesso('12.345.678/0001-90');

        $this->post('/portal/login', ['email' => $cliente->email, 'password' => '12.345.678/0001-90'])
            ->assertRedirect(route('portal.senha.trocar'));

        $this->assertTrue(Auth::guard('cliente')->check());

        $this->get('/portal')->assertRedirect(route('portal.senha.trocar'));
        $this->get('/portal/senha/trocar')->assertOk();
    }

    public function test_troca_de_senha_libera_o_portal_e_recusa_o_proprio_documento(): void
    {
        $cliente = $this->criarClienteComAcesso('123.456.789-09');

        $this->post('/portal/login', ['email' => $cliente->email, 'password' => '12345678909']);

        $this->post('/portal/senha/trocar', ['senha' => '12345678909', 'senha_confirmation' => '12345678909'])
            ->assertSessionHasErrors('senha');

        $this->post('/portal/senha/trocar', ['senha' => 'senha-nova-123', 'senha_confirmation' => 'senha-nova-123'])
            ->assertRedirect(route('portal.painel'));

        $acesso = $this->acessoDo($cliente);
        $this->assertFalse($acesso->trocar_senha);
        $this->assertTrue(Hash::check('senha-nova-123', $acesso->password));

        $this->get('/portal')->assertOk();

        // Depois da troca o CPF/CNPJ deixa de entrar.
        $this->post('/portal/logout');
        $this->post('/portal/login', ['email' => $cliente->email, 'password' => '123.456.789-09'])
            ->assertSessionHasErrors('email');
    }

    public function test_voltar_a_senha_para_o_documento_obriga_nova_troca(): void
    {
        $cliente = $this->criarClienteComAcesso('123.456.789-09');
        TenantAtual::comTenant($this->empresa->id, function () use ($cliente): void {
            $acesso = $this->acessoDo($cliente);
            $acesso->password = 'senha-antiga-123';
            $acesso->trocar_senha = false;
            $acesso->save();
        });

        $this->actingAs($this->gestor)
            ->post("/clients/{$cliente->id}/portal-acesso/redefinir-senha")
            ->assertSessionHas('success');

        $acesso = $this->acessoDo($cliente);
        $this->assertTrue($acesso->trocar_senha);
        $this->assertTrue(Hash::check('12345678909', $acesso->password));
    }

    public function test_desativar_e_reativar_o_acesso(): void
    {
        $cliente = $this->criarClienteComAcesso('123.456.789-09');

        $this->actingAs($this->gestor)->patch("/clients/{$cliente->id}/portal-acesso/situacao");
        $this->assertFalse($this->acessoDo($cliente)->ativo);

        $this->actingAs($this->gestor)->patch("/clients/{$cliente->id}/portal-acesso/situacao");
        $this->assertTrue($this->acessoDo($cliente)->ativo);
    }

    // -----------------------------------------------------------------
    // Apoio
    // -----------------------------------------------------------------

    private function criarCliente(array $atributos = []): Client
    {
        return TenantAtual::comTenant(
            $this->empresa->id,
            fn (): Client => ClientFactory::new()->create(array_merge(['cnpj' => '12.345.678/0001-90'], $atributos))
        );
    }

    private function criarClienteComAcesso(string $documento): Client
    {
        $cliente = $this->criarCliente(['cnpj' => $documento]);

        $this->actingAs($this->gestor)->post("/clients/{$cliente->id}/portal-acesso");
        Auth::guard('web')->logout();

        return $cliente;
    }

    private function acessoDo(Client $cliente): ?ClientUser
    {
        return ClientUser::query()->withoutGlobalScopes()->where('client_id', $cliente->id)->first();
    }
}
