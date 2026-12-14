<template>
  <Head title="Troque sua senha" />

  <div class="flex min-h-screen flex-col items-center justify-center bg-gray-50 px-4 py-12" :style="variaveisDeCor">
    <div class="w-full max-w-sm">
      <div class="flex flex-col items-center text-center">
        <img
          v-if="empresa?.logo_url"
          :src="empresa.logo_url"
          :alt="empresa.nome"
          class="h-16 w-16 rounded-md bg-white object-contain p-1 shadow-sm">
        <div v-else class="flex h-16 w-16 items-center justify-center rounded-full" style="background-color: var(--portal-cor-primaria)">
          <svg class="h-8 w-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
          </svg>
        </div>
        <h1 class="mt-4 text-xl font-semibold text-gray-900">
          {{ empresa?.nome ? `Portal ${empresa.nome}` : 'Portal do Cliente' }}
        </h1>
      </div>

      <h2 class="mt-6 text-center text-lg font-medium text-gray-900">Bem-vindo, {{ nome }}</h2>
      <p class="mt-2 text-center text-sm text-gray-600">
        Este é o seu primeiro acesso. Escolha uma senha nova para continuar. Ela vai substituir o CPF/CNPJ que você usou para entrar.
      </p>

      <ul class="mt-4 space-y-1.5 rounded-md border border-gray-200 bg-white p-4 text-sm">
        <li class="flex items-center gap-2" :class="regraTamanhoOk ? 'text-green-700' : 'text-gray-500'">
          <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
          </svg>
          Pelo menos 8 caracteres
        </li>
        <li class="flex items-center gap-2" :class="regraConfirmacaoOk ? 'text-green-700' : 'text-gray-500'">
          <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
          </svg>
          As duas senhas precisam ser iguais
        </li>
        <li class="flex items-center gap-2 text-gray-500">
          <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
          </svg>
          Não pode ser o seu CPF ou CNPJ
        </li>
      </ul>

      <form class="mt-6 space-y-5" @submit.prevent="enviar">
        <div>
          <label for="senha" class="mb-1 block text-sm font-medium text-gray-700">Nova senha</label>
          <input
            id="senha"
            v-model="form.senha"
            type="password"
            autocomplete="new-password"
            required
            class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-500"
            :class="{ 'border-red-500': form.errors.senha }">
          <p v-if="form.errors.senha" class="mt-1 text-sm text-red-600">{{ form.errors.senha }}</p>
        </div>

        <div>
          <label for="senha_confirmation" class="mb-1 block text-sm font-medium text-gray-700">Confirme a nova senha</label>
          <input
            id="senha_confirmation"
            v-model="form.senha_confirmation"
            type="password"
            autocomplete="new-password"
            required
            class="w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-500">
        </div>

        <button
          type="submit"
          :disabled="form.processing"
          class="flex w-full justify-center rounded-md px-4 py-2 text-sm font-medium text-white shadow-sm transition-opacity hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-60"
          style="background-color: var(--portal-cor-primaria)">
          {{ form.processing ? 'Salvando...' : 'Salvar senha e entrar' }}
        </button>
      </form>

      <form class="mt-4 text-center" @submit.prevent="sair">
        <button type="submit" class="text-sm text-gray-500 hover:text-gray-700">Sair</button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { resolverCoresDoPortal } from '@/utils/corDoPortal';

defineProps({
  nome: {
    type: String,
    default: '',
  },
});

const $page = usePage();

// `empresa` vem compartilhada por `HandleInertiaRequests`: aqui o cliente já
// está autenticado, então a marca do portal está disponível.
const empresa = computed(() => $page.props.empresa);

const variaveisDeCor = computed(() => {
  const { corPrimaria, corDestaque } = resolverCoresDoPortal(empresa.value);

  return {
    '--portal-cor-primaria': corPrimaria,
    '--portal-cor-destaque': corDestaque,
  };
});

const form = useForm({
  senha: '',
  senha_confirmation: '',
});

const regraTamanhoOk = computed(() => form.senha.length >= 8);
const regraConfirmacaoOk = computed(() => form.senha.length > 0 && form.senha === form.senha_confirmation);

const enviar = () => {
  form.post(route('portal.senha.trocar.post', undefined, false));
};

const sair = () => {
  router.post(route('portal.logout', undefined, false));
};
</script>
