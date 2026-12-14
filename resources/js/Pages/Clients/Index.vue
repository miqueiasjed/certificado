<template>
  <AuthenticatedLayout>
    <template #header>
      <PageHeader title="Clientes" description="Gerencie todos os clientes cadastrados no sistema">
        <template #actions>
          <button
            v-if="portal.ativo && portal.semAcesso > 0 && pode('cliente-editar')"
            type="button"
            class="btn-secondary"
            @click="mostrarAcessoParaTodos = true"
          >
            Dar acesso ao portal
          </button>
          <Link v-if="pode('cliente-criar')" href="/clients/create" class="btn-primary">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
            </svg>
            Novo Cliente
          </Link>
        </template>
      </PageHeader>
    </template>

    <div class="space-y-6">
      <!-- Resultado do "Dar acesso ao portal" para todos -->
      <Card v-if="resultadoPortal">
        <div class="p-6 space-y-3">
          <div class="flex items-start justify-between gap-3">
            <div>
              <h3 class="text-lg font-medium text-gray-900">Acesso ao portal</h3>
              <p class="text-sm text-gray-700">
                {{ resultadoPortal.criados === 1 ? '1 cliente recebeu acesso.' : `${resultadoPortal.criados} clientes receberam acesso.` }}
                Cada um entra com o próprio e-mail e, no primeiro acesso, com o CPF/CNPJ só com números.
              </p>
              <p class="text-sm text-gray-500 mt-1">Endereço do portal: <span class="font-medium text-gray-700 break-all">{{ portal.loginUrl }}</span></p>
            </div>
            <button type="button" class="text-gray-400 hover:text-gray-600" title="Fechar" @click="resultadoFechado = true">
              <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
              </svg>
            </button>
          </div>
          <div v-if="resultadoPortal.pulados.length > 0">
            <p class="text-sm font-medium text-yellow-800">
              {{ resultadoPortal.pulados.length === 1 ? '1 cliente ficou sem acesso:' : `${resultadoPortal.pulados.length} clientes ficaram sem acesso:` }}
            </p>
            <ul class="mt-2 divide-y divide-gray-100 rounded-md border border-gray-200 text-sm">
              <li v-for="pulado in resultadoPortal.pulados" :key="pulado.id" class="flex flex-wrap items-center justify-between gap-2 px-3 py-2">
                <Link :href="`/clients/${pulado.id}`" class="font-medium text-green-700 hover:text-green-900">{{ pulado.nome }}</Link>
                <span class="text-gray-500">{{ pulado.motivo }}</span>
              </li>
            </ul>
          </div>
        </div>
      </Card>

      <!-- Busca -->
      <Card>
        <div class="p-6">
          <div class="max-w-md">
            <label for="search" class="sr-only">Buscar clientes</label>
            <div class="relative">
              <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
              </div>
              <input
                id="search"
                v-model="search"
                type="text"
                @input="debouncedSearch"
                class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md leading-5 bg-white placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-1 focus:ring-green-500 focus:border-green-500 sm:text-sm"
                placeholder="Buscar por nome, email, CPF/CNPJ..."
              />
              <button
                v-if="search"
                @click="clearSearch"
                class="absolute inset-y-0 right-0 pr-3 flex items-center"
              >
                <svg class="h-5 w-5 text-gray-400 hover:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
              </button>
            </div>
            <p class="mt-2 text-sm text-gray-500">
              Digite pelo menos 2 caracteres para buscar
            </p>
          </div>
        </div>
      </Card>

      <!-- Lista de Clientes -->
      <Card padding="none">
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Cliente
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Contato
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Documento
                </th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                  Ações
                </th>
              </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
              <tr v-for="client in clients.data" :key="client.id" class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="flex items-center">
                    <div class="flex-shrink-0 h-10 w-10">
                      <div class="h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                        <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                        </svg>
                      </div>
                    </div>
                    <div class="ml-4">
                      <div class="text-sm font-medium text-gray-900">{{ client.name }}</div>
                      <div class="text-sm text-gray-500">ID: {{ client.id }}</div>
                    </div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="space-y-1">
                    <div class="text-sm text-gray-900">
                      <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                        {{ client.email }}
                      </span>
                    </div>
                    <div class="text-sm text-gray-500">{{ client.phone }}</div>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                  <div class="text-sm text-gray-900">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                      {{ client.cnpj }}
                    </span>
                  </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                  <div class="flex items-center space-x-2">
                    <Link
                      :href="`/clients/${client.id}`"
                      class="text-green-600 hover:text-green-900 transition-colors"
                      title="Ver detalhes"
                    >
                      <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                      </svg>
                    </Link>
                    <Link
                      v-if="pode('cliente-editar')"
                      :href="`/clients/${client.id}/edit`"
                      class="text-blue-600 hover:text-blue-900 transition-colors"
                      title="Editar"
                    >
                      <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                      </svg>
                    </Link>
                    <button
                      v-if="pode('cliente-excluir')"
                      @click="deleteClient(client.id)"
                      class="text-red-600 hover:text-red-900 transition-colors"
                      title="Excluir"
                    >
                      <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>

          <!-- Estado vazio -->
          <div v-if="!clients.data || clients.data.length === 0" class="text-center py-12">
            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
            </svg>
            <h3 class="mt-2 text-sm font-medium text-gray-900">Nenhum cliente encontrado</h3>
            <p class="mt-1 text-sm text-gray-500">
              {{ search ? 'Tente ajustar os termos de busca.' : 'Comece criando seu primeiro cliente.' }}
            </p>
            <div class="mt-6">
              <Link
                v-if="!search && pode('cliente-criar')"
                href="/clients/create"
                class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500"
              >
                <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                Novo Cliente
              </Link>
            </div>
          </div>
        </div>
      </Card>

      <!-- Paginação -->
      <div v-if="clients.links && clients.links.length > 3">
        <Pagination :links="clients.links" />
      </div>
    </div>

    <!-- Confirmação do acesso ao portal para todos -->
    <ConfirmDeleteModal
      :show="mostrarAcessoParaTodos"
      title="Dar acesso ao portal"
      :message="`${portal.semAcesso === 1 ? '1 cliente ainda não tem' : portal.semAcesso + ' clientes ainda não têm'} acesso ao portal. Cada um vai entrar com o e-mail do cadastro e, no primeiro acesso, com o CPF/CNPJ só com números, e depois escolhe uma senha nova. Nenhum e-mail é enviado: avise os clientes do jeito que preferir.`"
      confirm-text="Dar acesso"
      variant="warning"
      :processing="criandoAcessos"
      @confirm="darAcessoParaTodos"
      @cancel="mostrarAcessoParaTodos = false"
    />

    <!-- Modal de Confirmação de Exclusão -->
    <ConfirmDeleteModal
      :show="!!clientIdParaExcluir"
      message="Tem certeza que deseja excluir este cliente?"
      :processing="excluindoClient"
      @confirm="confirmarExclusaoClient"
      @cancel="clientIdParaExcluir = null"
    />
  </AuthenticatedLayout>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/PageHeader.vue';
import Card from '@/Components/Card.vue';
import Pagination from '@/Components/Pagination.vue';
import ConfirmDeleteModal from '@/Components/ConfirmDeleteModal.vue';
import { usePermissoes } from '@/Composables/usePermissoes';

const props = defineProps({
  clients: Object,
  search: String,
  portal: {
    type: Object,
    default: () => ({ ativo: false, semAcesso: 0, loginUrl: '' }),
  },
});

const page = usePage();

// Acesso ao portal para todos os clientes que ainda não têm.
const mostrarAcessoParaTodos = ref(false);
const criandoAcessos = ref(false);
const resultadoFechado = ref(false);

const resultadoPortal = computed(() => (resultadoFechado.value ? null : page.props.flash?.acessosPortal ?? null));

watch(() => page.props.flash?.acessosPortal, () => {
  resultadoFechado.value = false;
});

const darAcessoParaTodos = () => {
  router.post('/clients/portal-acessos', {}, {
    preserveScroll: true,
    onStart: () => { criandoAcessos.value = true; },
    onFinish: () => {
      criandoAcessos.value = false;
      mostrarAcessoParaTodos.value = false;
    },
  });
};

const { pode } = usePermissoes();

const search = ref(props.search || '');
let searchTimeout = null;

// Busca com debounce para melhor performance
const debouncedSearch = () => {
  if (searchTimeout) {
    clearTimeout(searchTimeout);
  }

  searchTimeout = setTimeout(() => {
    if (search.value.length >= 2 || search.value.length === 0) {
      searchClients();
    }
  }, 300);
};

const searchClients = () => {
  if (search.value.length >= 2 || search.value.length === 0) {
    router.get('/clients', { search: search.value }, {
      preserveState: true,
      replace: true,
    });
  }
};

// Limpar busca
const clearSearch = () => {
  search.value = '';
  searchClients();
};

const clientIdParaExcluir = ref(null);
const excluindoClient = ref(false);

const deleteClient = (clientId) => {
  clientIdParaExcluir.value = clientId;
};

const confirmarExclusaoClient = () => {
  excluindoClient.value = true;
  router.delete(`/clients/${clientIdParaExcluir.value}`, {
    onSuccess: () => {
      // Success message will be shown via flash
    },
    onFinish: () => {
      excluindoClient.value = false;
      clientIdParaExcluir.value = null;
    },
  });
};
</script>
