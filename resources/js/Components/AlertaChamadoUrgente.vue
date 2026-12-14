<template>
  <div v-if="urgentes.length > 0" class="border-b border-red-200 bg-red-600 text-white" role="alert">
    <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
      <div class="flex min-w-0 items-start gap-3">
        <svg class="mt-0.5 h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z" />
        </svg>
        <div class="min-w-0 text-sm">
          <p class="font-semibold">
            {{ urgentes.length === 1 ? 'Chamado urgente aguardando atendimento' : `${urgentes.length} chamados urgentes aguardando atendimento` }}
          </p>
          <ul class="mt-0.5 space-y-0.5 text-red-50">
            <li v-for="chamado in urgentes.slice(0, 3)" :key="chamado.id">
              <strong class="font-medium text-white">{{ chamado.cliente || 'Cliente' }}</strong>: {{ chamado.assunto }}
              <span class="text-red-200">({{ formatarDataHora(chamado.criada_em) }})</span>
            </li>
            <li v-if="urgentes.length > 3" class="text-red-200">e mais {{ urgentes.length - 3 }}</li>
          </ul>
        </div>
      </div>
      <Link
        href="/solicitacoes?situacao=aberta"
        class="inline-flex shrink-0 items-center justify-center rounded-md bg-white px-3 py-1.5 text-sm font-semibold text-red-700 hover:bg-red-50">
        Atender agora
      </Link>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { usePermissoes } from '@/Composables/usePermissoes';
import { formatarDataHora } from '@/utils/formatDate';

// Chamado urgente aberto pelo cliente no portal: fica no topo de todas as telas
// do painel para quem cuida das solicitações, até alguém responder ou mudar a
// situação. Consulta o servidor a cada minuto, então um chamado novo aparece
// sem ninguém precisar recarregar a página.
const INTERVALO_MS = 60 * 1000;

const $page = usePage();
const { pode } = usePermissoes();

const urgentes = ref([]);
let temporizador = null;

const habilitado = computed(() => {
  const modulos = $page.props.modulos;
  const portalAtivo = Array.isArray(modulos) ? modulos.includes('portal_cliente') : Boolean(modulos?.portal_cliente);

  return portalAtivo && pode('solicitacao-ver');
});

const tituloOriginal = typeof document !== 'undefined' ? document.title : '';

async function consultar() {
  if (!habilitado.value || document.visibilityState === 'hidden') {
    return;
  }

  try {
    const { data } = await axios.get('/solicitacoes/urgentes', { headers: { Accept: 'application/json' } });
    urgentes.value = Array.isArray(data?.urgentes) ? data.urgentes : [];
  } catch {
    // Falha de rede ou sessão expirada: mantém o que já estava na tela e tenta
    // de novo na próxima rodada.
  }

  document.title = urgentes.value.length > 0 && !document.title.startsWith('(!) ')
    ? `(!) ${document.title}`
    : (urgentes.value.length === 0 ? document.title.replace(/^\(!\) /, '') : document.title);
}

function aoVoltarParaAba() {
  if (document.visibilityState === 'visible') {
    consultar();
  }
}

onMounted(() => {
  if (!habilitado.value) {
    return;
  }

  consultar();
  temporizador = setInterval(consultar, INTERVALO_MS);
  document.addEventListener('visibilitychange', aoVoltarParaAba);
});

onUnmounted(() => {
  if (temporizador) {
    clearInterval(temporizador);
  }
  document.removeEventListener('visibilitychange', aoVoltarParaAba);
  if (tituloOriginal && document.title.startsWith('(!) ')) {
    document.title = document.title.replace(/^\(!\) /, '');
  }
});
</script>
