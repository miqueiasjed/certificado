<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClientRequest;
use App\Models\Client;
use App\Models\ClientUser;
use App\Models\NotificationQueue;
use App\Services\ClientUserService;
use App\Services\ModuleService;
use App\Services\ClientService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClientController extends Controller
{
    public function __construct(
        private ClientService $clientService,
        private ModuleService $moduleService,
    ) {
    }

    public function index(Request $request): Response
    {
        $search = $request->get('search', '');

        if (!empty($search) && strlen($search) >= 2) {
            $clients = $this->clientService->searchClients($search);
        } else {
            $clients = $this->clientService->getClientsPaginated();
        }

        return Inertia::render('Clients/Index', [
            'clients' => $clients,
            'search' => $search,
            'portal' => $this->resumoDoPortal(),
        ]);
    }

    /**
     * Situação do portal para o botão "Dar acesso ao portal" da lista: se o
     * módulo está ligado e quantos clientes ainda não têm acesso.
     *
     * @return array{ativo: bool, loginUrl: string, semAcesso: int}
     */
    private function resumoDoPortal(): array
    {
        return [
            'ativo' => $this->moduleService->ativo('portal_cliente'),
            'loginUrl' => route('portal.login'),
            'semAcesso' => Client::query()->whereDoesntHave('portalUsers')->count(),
        ];
    }

    public function create(): Response
    {
        return Inertia::render('Clients/Create');
    }

    public function store(ClientRequest $request)
    {
        try {
            $validatedData = $request->validated();
            $client = $this->clientService->createClient($validatedData);

            return redirect()->route('clients.index')
                ->with('success', 'Cliente criado com sucesso!');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Erro ao criar cliente: ' . $e->getMessage());
            return back()->withInput()
                ->with('error', 'Erro ao criar cliente: ' . $e->getMessage());
        }
    }

    public function show(int $id): Response
    {
        $client = $this->clientService->findClientWithAddresses($id);

        if (!$client) {
            abort(404);
        }

        $notificacoes = NotificationQueue::where('destinatario_tipo', NotificationQueue::DESTINATARIO_CLIENTE)
            ->where('destinatario_id', $id)
            ->orderByDesc('agendada_para')
            ->limit(10)
            ->get(['id', 'evento', 'canal', 'situacao', 'agendada_para']);

        $acesso = ClientUser::query()->where('client_id', $client->id)->first();

        return Inertia::render('Clients/Show', [
            'client' => $client,
            'notificacoes' => $notificacoes,
            'portal' => [
                'ativo' => $this->moduleService->ativo('portal_cliente'),
                'loginUrl' => route('portal.login'),
                'documentoValido' => ClientUserService::senhaInicialDoCliente($client) !== null,
                'acesso' => $acesso ? [
                    'email' => $acesso->email,
                    'ativo' => (bool) $acesso->ativo,
                    'trocarSenha' => (bool) $acesso->trocar_senha,
                    'ultimoAcessoEm' => $acesso->ultimo_acesso_em?->toIso8601String(),
                ] : null,
            ],
        ]);
    }

    public function edit(int $id): Response
    {
        $client = $this->clientService->findClient($id);

        if (!$client) {
            abort(404);
        }

        return Inertia::render('Clients/Edit', [
            'client' => $client,
        ]);
    }

    public function update(ClientRequest $request, int $id)
    {
        try {
            $client = $this->clientService->findClient($id);

            if (!$client) {
                return back()->with('error', 'Cliente não encontrado');
            }

            $this->clientService->updateClient($client, $request->validated());

            return redirect()->route('clients.index')
                ->with('success', 'Cliente atualizado com sucesso!');
        } catch (\Exception $e) {
            return back()->withInput()
                ->with('error', 'Erro ao atualizar cliente: ' . $e->getMessage());
        }
    }

    public function destroy(int $id)
    {
        try {
            $client = $this->clientService->findClient($id);

            if (!$client) {
                return back()->with('error', 'Cliente não encontrado');
            }

            $this->clientService->deleteClient($client);

            return redirect()->route('clients.index')
                ->with('success', 'Cliente excluído com sucesso!');
        } catch (\Exception $e) {
            return back()->with('error', 'Erro ao excluir cliente: ' . $e->getMessage());
        }
    }

    public function getAddresses($clientId)
    {
        try {
            $client = $this->clientService->findClient($clientId);

            if (!$client) {
                return response()->json(['error' => 'Cliente não encontrado'], 404);
            }

            $addresses = $client->addresses;

            return response()->json([
                'addresses' => $addresses
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Erro ao buscar endereços: ' . $e->getMessage()], 500);
        }
    }
}
