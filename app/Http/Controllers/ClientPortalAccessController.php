<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Services\ClientUserService;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;
use RuntimeException;

/**
 * Acesso do cliente ao portal, pela tela de clientes do painel: criar (um
 * cliente ou todos de uma vez), voltar a senha para o CPF/CNPJ, desativar e
 * reativar.
 *
 * `{client}` chega por route model binding com o escopo de empresa de
 * `Client` ativo: cliente de outra empresa dá 404 antes de chegar aqui. O
 * acesso é sempre lido a partir desse cliente, nunca por id solto.
 */
class ClientPortalAccessController extends Controller
{
    public function __construct(
        private readonly ClientUserService $clientUsers,
    ) {}

    public function store(Client $client): RedirectResponse
    {
        try {
            $acesso = $this->clientUsers->criarAcessoComDocumento($client);
        } catch (InvalidArgumentException|RuntimeException $erro) {
            return back()->with('error', $erro->getMessage());
        }

        return back()->with(
            'success',
            "Acesso criado. O cliente entra com o e-mail {$acesso->email} e o CPF/CNPJ, só os números, e troca a senha no primeiro acesso."
        );
    }

    public function storeParaTodos(): RedirectResponse
    {
        $resultado = $this->clientUsers->criarAcessosParaTodos();

        return back()->with('acessosPortal', $resultado);
    }

    public function redefinirSenha(Client $client): RedirectResponse
    {
        $acesso = $client->portalUsers()->first();

        if ($acesso === null) {
            return back()->with('error', 'Este cliente ainda não tem acesso ao portal.');
        }

        try {
            $this->clientUsers->redefinirParaDocumento($acesso);
        } catch (InvalidArgumentException $erro) {
            return back()->with('error', $erro->getMessage());
        }

        return back()->with('success', 'Senha redefinida. O cliente entra com o CPF/CNPJ, só os números, e escolhe uma senha nova.');
    }

    public function alternarSituacao(Client $client): RedirectResponse
    {
        $acesso = $client->portalUsers()->first();

        if ($acesso === null) {
            return back()->with('error', 'Este cliente ainda não tem acesso ao portal.');
        }

        if ($acesso->ativo) {
            $this->clientUsers->desativar($acesso);

            return back()->with('success', 'Acesso ao portal desativado.');
        }

        $this->clientUsers->reativar($acesso);

        return back()->with('success', 'Acesso ao portal reativado.');
    }
}
