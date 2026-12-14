<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Ordem de Serviço - {{ $workOrder->order_number }}</title>
    {{-- O DomPDF não entende flex nem grid: todo arranjo lado a lado deste
         documento é feito com tabela ou inline-block. --}}
    <style>
        @page {
            margin: 26px 30px 30px 30px;
        }

        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10.5px;
            margin: 0;
            padding: 0;
            color: #1f2937;
            line-height: 1.35;
        }

        table {
            border-collapse: collapse;
        }

        p {
            margin: 0;
        }

        .icone {
            width: 13px;
            height: 13px;
            vertical-align: middle;
        }

        .icone-grande {
            width: 17px;
            height: 17px;
            vertical-align: middle;
        }

        /* ---------- Cabeçalho ---------- */

        .arco {
            position: absolute;
            top: -26px;
            right: -30px;
            width: 230px;
            height: 92px;
        }

        .topo {
            text-align: center;
            margin-bottom: 10px;
        }

        .topo .logo {
            height: 80px;
            width: auto;
            margin-bottom: 6px;
        }

        .titulo {
            display: inline-block;
            background: #147450;
            color: #ffffff;
            font-size: 19px;
            font-weight: bold;
            letter-spacing: 1px;
            padding: 8px 34px;
            border-radius: 8px;
        }

        .titulo .icone-grande {
            width: 20px;
            height: 20px;
            margin-right: 8px;
        }

        /* ---------- Cartão da empresa ---------- */

        .empresa {
            width: 100%;
            border: 1px solid #b9d9c3;
            border-radius: 8px;
            background: #f3faf5;
            margin-bottom: 10px;
        }

        .empresa td.coluna {
            padding: 8px 10px;
            vertical-align: middle;
            border-left: 1px solid #cfe5d6;
        }

        .empresa td.coluna.primeira {
            border-left: none;
        }

        .empresa .rotulo-forte {
            font-weight: bold;
            color: #0f5a3d;
            font-size: 11px;
        }

        .empresa .texto {
            font-size: 9.5px;
            color: #374151;
        }

        .empresa td.nowrap {
            white-space: nowrap;
        }

        .linha-datas {
            font-size: 9px;
            color: #4b5563;
            margin: 2px 0 0 2px;
        }

        .linha-datas strong {
            color: #0f5a3d;
        }

        .registros {
            text-align: center;
            font-size: 8.5px;
            color: #4b5563;
            margin: -4px 0 10px 0;
        }

        .com-icone td {
            vertical-align: middle;
        }

        .com-icone td.ico {
            width: 20px;
            padding-right: 5px;
        }

        /* ---------- Quadro de destaque (número, data, situação) ---------- */

        .destaque {
            width: 100%;
            border: 1px solid #b9d9c3;
            border-radius: 8px;
            margin-bottom: 12px;
        }

        .destaque td.celula {
            width: 20%;
            padding: 6px 6px;
            text-align: center;
            vertical-align: top;
            border-left: 1px solid #e5e7eb;
        }

        .destaque td.celula.primeira {
            border-left: none;
        }

        .etiqueta {
            display: inline-block;
            background: #147450;
            color: #ffffff;
            font-weight: bold;
            font-size: 10px;
            padding: 4px 10px;
            border-radius: 5px;
            margin-bottom: 5px;
        }

        .etiqueta .icone {
            width: 11px;
            height: 11px;
            margin-right: 3px;
        }

        .valor-destaque {
            display: block;
            background: #f3f4f6;
            border-radius: 5px;
            padding: 5px 4px;
            font-size: 12px;
            font-weight: bold;
            color: #111827;
        }

        .situacao-pending     { background: #f3f4f6; color: #374151; }
        .situacao-scheduled   { background: #d7f2df; color: #0f5a3d; }
        .situacao-in_progress { background: #dbeafe; color: #1e3a8a; }
        .situacao-completed   { background: #bfe9cc; color: #0f5a3d; }
        .situacao-cancelled   { background: #fee2e2; color: #991b1b; }
        .situacao-on_hold     { background: #fef3c7; color: #92400e; }

        .prioridade-low       { background: #d7f2df; color: #0f5a3d; }
        .prioridade-medium    { background: #fdecb8; color: #7c5a0b; }
        .prioridade-high      { background: #ffe0c2; color: #9a3412; }
        .prioridade-urgent    { background: #fee2e2; color: #991b1b; }
        .prioridade-emergency { background: #ede9fe; color: #5b21b6; }

        /* ---------- Linhas de campo (Serviço, Cliente, Endereço, Contato) ---------- */

        .campo {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 4px;
        }

        .campo td.nome {
            width: 112px;
            background: #147450;
            color: #ffffff;
            font-weight: bold;
            font-size: 11px;
            padding: 5px 10px;
            border-radius: 6px 0 0 6px;
            white-space: nowrap;
        }

        .campo td.nome .icone {
            margin-right: 5px;
        }

        .campo td.conteudo {
            background: #f7f8f7;
            border: 1px solid #cfe5d6;
            border-left: none;
            border-radius: 0 6px 6px 0;
            padding: 5px 10px;
            font-size: 10.5px;
        }

        .campo .detalhe {
            color: #6b7280;
            font-size: 9.5px;
        }

        /* ---------- Blocos com título (Descrição, Observações, seções) ---------- */

        .par {
            width: 100%;
            margin: 6px 0 2px 0;
        }

        .par td.metade {
            width: 50%;
            vertical-align: top;
        }

        .bloco-titulo {
            background: #147450;
            color: #ffffff;
            font-weight: bold;
            font-size: 11px;
            padding: 6px 10px;
            border-radius: 6px 6px 0 0;
        }

        .bloco-titulo .icone {
            margin-right: 5px;
        }

        .bloco-corpo {
            border: 1px solid #cfe5d6;
            border-top: none;
            border-radius: 0 0 6px 6px;
            padding: 8px 10px;
            min-height: 40px;
            font-size: 10px;
            color: #374151;
        }

        .vazio {
            color: #9ca3af;
            font-style: italic;
        }

        .secao-titulo {
            background: #147450;
            color: #ffffff;
            font-weight: bold;
            font-size: 11px;
            padding: 6px 10px;
            border-radius: 6px;
            margin: 9px 0 5px 0;
        }

        .secao-titulo .icone {
            margin-right: 5px;
        }

        .info-section {
            margin-bottom: 6px;
        }

        .subtitulo {
            color: #0f5a3d;
            font-size: 11.5px;
            font-weight: bold;
            margin: 8px 0 4px 0;
            padding-bottom: 3px;
            border-bottom: 1px solid #d7ebdd;
        }

        .info-table {
            width: 100%;
            margin-bottom: 6px;
        }

        .info-table td,
        .info-table th {
            padding: 5px 7px;
            vertical-align: top;
            font-size: 9.5px;
            border: 1px solid #e3e8e4;
            text-align: left;
        }

        .info-table th {
            background: #eef7f1;
            color: #0f5a3d;
            font-weight: bold;
        }

        .info-table td strong {
            color: #0f5a3d;
            font-size: 8.5px;
            display: block;
            margin-bottom: 2px;
        }

        .info-table tr.faixa td {
            background: #eef7f1;
            color: #0f5a3d;
            font-weight: bold;
        }

        .info-table tr.faixa-praga td {
            background: #fff4ec;
            color: #c2410c;
            font-weight: bold;
        }

        .eventos-dispositivo {
            margin-top: 4px;
            padding: 5px 8px;
            background: #f9fbf9;
            border-left: 3px solid #147450;
        }

        .eventos-dispositivo.sem-evento {
            border-left-color: #9ca3af;
            color: #6b7280;
            font-style: italic;
        }

        .ativo { color: #15803d; font-weight: bold; }
        .inativo { color: #dc2626; font-weight: bold; }

        .adequation-item {
            padding: 7px 10px;
            border: 1px solid #e3e8e4;
            border-radius: 6px;
            margin-bottom: 5px;
        }

        .adequation-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 8.5px;
            font-weight: bold;
            margin-right: 4px;
        }

        .priority-alta    { background: #fee2e2; color: #991b1b; }
        .priority-media   { background: #fef3c7; color: #854d0e; }
        .priority-baixa   { background: #dcfce7; color: #166534; }
        .status-pendente  { background: #fef3c7; color: #92400e; }
        .status-concluido { background: #d1fae5; color: #065f46; }
        .type-badge       { background: #dbeafe; color: #1e40af; }

        .photo-grid {
            width: auto;
            margin-top: 4px;
        }

        .photo-cell {
            width: 92px;
            padding: 2px 8px 2px 0;
            text-align: center;
            vertical-align: top;
            border: none !important;
        }

        .photo-box {
            display: inline-block;
            width: 86px;
            min-height: 116px;
            text-align: center;
        }

        .photo-box img {
            width: 82px;
            height: 110px;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
        }

        .photo-caption {
            font-size: 8px;
            color: #6b7280;
            margin: 2px 0 0 0;
            max-width: 82px;
        }

        .rotulo-foto {
            font-size: 8.5px;
            font-weight: bold;
            color: #6b7280;
            margin: 0 0 4px 0;
        }

        /* ---------- Assinaturas ---------- */

        .signature-section {
            margin-top: 14px;
            page-break-inside: avoid;
        }

        .signature-box {
            display: inline-block;
            width: 31%;
            vertical-align: top;
            text-align: center;
            padding: 0 1%;
        }

        .sig-image-area {
            height: 46px;
            text-align: center;
        }

        .sig-line {
            border-top: 1px solid #4b5563;
            margin: 5px 0;
        }

        .sig-role {
            font-weight: bold;
            font-size: 10px;
            color: #0f5a3d;
            margin-bottom: 2px;
        }

        .sig-name {
            font-size: 10px;
            color: #1f2937;
        }

        .sig-hint {
            font-size: 9px;
            color: #6b7280;
            margin-top: 2px;
        }

        .signature-image {
            width: 80px;
            height: auto;
        }

        /* Assinatura do cliente coletada em campo (Task 13.5): altura fixa e
           largura proporcional, para uma assinatura larga não empurrar o
           rodapé para a página seguinte. */
        .client-signature-image {
            height: 55px;
            width: auto;
            max-width: 100%;
        }

        .sig-recusa {
            font-weight: bold;
            font-size: 9.5px;
            color: #b91c1c;
        }

        .sig-recusa-motivo {
            font-size: 9px;
            color: #6b7280;
            margin-top: 3px;
        }

        .sig-coleta-local {
            text-align: center;
            font-size: 8.5px;
            color: #9ca3af;
            margin: 4px 0 0 0;
        }

        .footer-info {
            text-align: center;
            font-size: 8.5px;
            color: #6b7280;
            margin-top: 8px;
            padding-top: 5px;
            border-top: 1px solid #d7ebdd;
        }

        .no-break {
            page-break-inside: avoid;
        }

        /* A partir de 2 produtos o documento aperta o espaçamento para caber
           numa página. */
        body.compact-mode {
            font-size: 9.5px;
        }

        body.compact-mode .topo .logo { height: 72px; }
        body.compact-mode .titulo { font-size: 16px; padding: 6px 28px; }
        body.compact-mode .secao-titulo { margin: 10px 0 6px 0; padding: 5px 10px; }
        body.compact-mode .info-table td,
        body.compact-mode .info-table th { padding: 3px 6px; font-size: 8.5px; }
        body.compact-mode .signature-section { margin-top: 14px; }
        body.compact-mode .sig-image-area { height: 50px; }
        body.compact-mode .signature-image { width: 60px; }
        body.compact-mode .client-signature-image { height: 40px; }
        body.compact-mode .footer-info { margin-top: 10px; }
    </style>
</head>

@php


    $productCount = $workOrder->products ? $workOrder->products->count() : 0;
    $compactMode = $productCount >= 2;

    $verde = '#147450';

    $enderecoEmpresa = collect([
        trim(($company->street ?? '').($company->number ? ', '.$company->number : '')),
        $company->district,
        $company->city ? $company->city.($company->state ? '/'.$company->state : '') : null,
    ])->filter()->implode(', ');

    $endereco = $workOrder->address;
    $enderecoCliente = $endereco
        ? collect([
            trim(($endereco->street ?? '').($endereco->number ? ', '.$endereco->number : '')),
            $endereco->district,
            $endereco->city ? $endereco->city.($endereco->state ? '/'.$endereco->state : '') : null,
            $endereco->zip ? 'CEP '.$endereco->zip : null,
        ])->filter()->implode(' - ')
        : '';

    $contatoCliente = collect([
        $workOrder->client->phone ?? null,
        $workOrder->client->email ?? null,
    ])->filter()->implode('  ·  ');

    // Curva discreta no canto superior direito, no verde do documento.
    $arco = 'data:image/svg+xml;base64,'.base64_encode(
        '<svg xmlns="http://www.w3.org/2000/svg" width="230" height="92" viewBox="0 0 230 92">'
        .'<path d="M60 0 C120 6 190 30 230 78 L230 0 Z" fill="#147450"/>'
        .'<path d="M28 0 C100 4 176 30 230 92" fill="none" stroke="#7fbf8f" stroke-width="3"/>'
        .'</svg>'
    );
@endphp
<body class="{{ $compactMode ? 'compact-mode' : '' }}">

    <img class="arco" src="{{ $arco }}" alt="">

    <!-- Cabeçalho com Logo e Título -->
    <div class="topo">
        @if(isset($logoSrc) && $logoSrc)
            <img class="logo" src="{{ $logoSrc }}" alt="Logo"><br>
        @endif
        <span class="titulo"><img class="icone-grande" src="{{ \App\Support\IconePdf::src('prancheta') }}" alt="">ORDEM DE SERVIÇO</span>
    </div>

    <!-- Informações da empresa -->
    <table class="empresa">
        <tr>
            <td class="coluna primeira" style="width: 27%;">
                <table class="com-icone"><tr>
                    <td class="ico"><img class="icone-grande" src="{{ \App\Support\IconePdf::src('empresa', $verde) }}" alt=""></td>
                    <td>
                        <div class="rotulo-forte">{{ $company->name }}</div>
                        @if($company->cnpj)
                        <div class="texto">CNPJ: {{ $company->cnpj }}</div>
                        @endif
                    </td>
                </tr></table>
            </td>
            @if($enderecoEmpresa)
            <td class="coluna" style="width: 32%;">
                <table class="com-icone"><tr>
                    <td class="ico"><img class="icone-grande" src="{{ \App\Support\IconePdf::src('local', $verde) }}" alt=""></td>
                    <td class="texto">
                        {{ $enderecoEmpresa }}
                        @if($company->zip)<br>CEP: {{ $company->zip }}@endif
                    </td>
                </tr></table>
            </td>
            @endif
            @if($company->phone)
            <td class="coluna nowrap" style="width: 16%;">
                <table class="com-icone"><tr>
                    <td class="ico"><img class="icone-grande" src="{{ \App\Support\IconePdf::src('telefone', $verde) }}" alt=""></td>
                    <td class="texto">{{ $company->phone }}</td>
                </tr></table>
            </td>
            @endif
            @if($company->email)
            <td class="coluna" style="width: 25%;">
                <table class="com-icone"><tr>
                    <td class="ico"><img class="icone-grande" src="{{ \App\Support\IconePdf::src('email', $verde) }}" alt=""></td>
                    <td class="texto">{{ $company->email }}</td>
                </tr></table>
            </td>
            @endif
        </tr>
    </table>

    @if($company->register_visa || $company->register_crea)
    <p class="registros">
        @if($company->register_visa)Registro VISA: {{ $company->register_visa }}@endif
        @if($company->register_visa && $company->register_crea) &nbsp;|&nbsp; @endif
        @if($company->register_crea)Registro CREA: {{ $company->register_crea }}@endif
    </p>
    @endif

    <!-- Quadro de destaque -->
    <table class="destaque">
        <tr>
            <td class="celula primeira">
                <span class="etiqueta"><img class="icone" src="{{ \App\Support\IconePdf::src('prancheta') }}" alt="">Nº da OS</span>
                <span class="valor-destaque">{{ $workOrder->order_number }}</span>
            </td>
            <td class="celula">
                <span class="etiqueta"><img class="icone" src="{{ \App\Support\IconePdf::src('calendario') }}" alt="">Data</span>
                <span class="valor-destaque">{{ $dataDaOs ?? $currentDate }}</span>
            </td>
            <td class="celula">
                <span class="etiqueta"><img class="icone" src="{{ \App\Support\IconePdf::src('relogio') }}" alt="">Horário</span>
                <span class="valor-destaque">{{ $horarioDaOs ?? $currentTime }}</span>
            </td>
            <td class="celula">
                <span class="etiqueta"><img class="icone" src="{{ \App\Support\IconePdf::src('situacao') }}" alt="">Status</span>
                <span class="valor-destaque situacao-{{ $workOrder->status }}">{{ $workOrder->status_text }}</span>
            </td>
            <td class="celula">
                <span class="etiqueta"><img class="icone" src="{{ \App\Support\IconePdf::src('camadas') }}" alt="">Prioridade</span>
                <span class="valor-destaque prioridade-{{ $workOrder->priority_level }}">{{ $workOrder->priority_level_text }}</span>
            </td>
        </tr>
    </table>

    <!-- Serviço e cliente -->
    <table class="campo">
        <tr>
            <td class="nome"><img class="icone" src="{{ \App\Support\IconePdf::src('ferramenta') }}" alt="">Serviço:</td>
            <td class="conteudo">{{ $workOrder->service->name ?? '-' }}</td>
        </tr>
    </table>
    <table class="campo">
        <tr>
            <td class="nome"><img class="icone" src="{{ \App\Support\IconePdf::src('pessoa') }}" alt="">Cliente:</td>
            <td class="conteudo">
                {{ $workOrder->client->name ?? 'Não informado' }}
                @if($workOrder->client->document_number ?? null)
                <span class="detalhe">&nbsp;&nbsp;CPF/CNPJ: {{ $workOrder->client->document_number }}</span>
                @endif
            </td>
        </tr>
    </table>
    <table class="campo">
        <tr>
            <td class="nome"><img class="icone" src="{{ \App\Support\IconePdf::src('local') }}" alt="">Endereço:</td>
            <td class="conteudo">{{ $enderecoCliente ?: 'Não informado' }}</td>
        </tr>
    </table>
    <table class="campo">
        <tr>
            <td class="nome"><img class="icone" src="{{ \App\Support\IconePdf::src('telefone') }}" alt="">Contato:</td>
            <td class="conteudo">{{ $contatoCliente ?: 'Não informado' }}</td>
        </tr>
    </table>

    <!-- Descrição e observações -->
    <table class="par">
        <tr>
            <td class="metade" style="padding-right: 6px;">
                <div class="bloco-titulo"><img class="icone" src="{{ \App\Support\IconePdf::src('lista') }}" alt="">Descrição do Serviço</div>
                <div class="bloco-corpo">
                    @if($workOrder->description)
                        {{ $workOrder->description }}
                    @else
                        <span class="vazio">Sem descrição.</span>
                    @endif
                </div>
            </td>
            <td class="metade" style="padding-left: 6px;">
                <div class="bloco-titulo"><img class="icone" src="{{ \App\Support\IconePdf::src('balao') }}" alt="">Observações</div>
                <div class="bloco-corpo">
                    @if($workOrder->observations)
                        {{ $workOrder->observations }}
                    @else
                        <span class="vazio">Sem observações.</span>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <p class="linha-datas">
        <strong>Criada em</strong> {{ $criadaEm ?? $workOrder->created_at->format('d/m/Y H:i') }}
        &nbsp;&nbsp;·&nbsp;&nbsp;
        <strong>Duração</strong> {{ $workOrder->duration_text ?? '-' }}
    </p>

    <!-- Cômodos Atendidos -->
    <div class="secao-titulo"><img class="icone" src="{{ \App\Support\IconePdf::src('casa') }}" alt="">Cômodos atendidos</div>
    <div class="info-section">
        @if($workOrder->rooms && $workOrder->rooms->count() > 0)
            @foreach($workOrder->rooms as $room)
                <div style="margin-bottom: 10px;">
                    <div class="subtitulo">{{ $room->name }}</div>

                    @if($room->pivot->observation)
                    <p style="margin: 3px 0;"><strong>Observação:</strong> {{ $room->pivot->observation }}</p>
                    @endif

                    @if($room->pivot->event_type_id)
                    @php
                        $eventType = \App\Models\EventType::find($room->pivot->event_type_id);
                    @endphp
                    <table class="info-table" style="margin-top: 4px;">
                        <tr class="faixa">
                            <td colspan="4">Evento realizado</td>
                        </tr>
                        <tr>
                            <td><strong>Tipo</strong>{{ $eventType->name ?? '-' }}</td>
                            <td><strong>Data</strong>{{ $room->pivot->event_date ? \Carbon\Carbon::parse($room->pivot->event_date)->format('d/m/Y') : '-' }}</td>
                            <td colspan="2"><strong>Descrição</strong>{{ $room->pivot->event_description ?? '-' }}</td>
                        </tr>
                        @if($room->pivot->event_observations)
                        <tr>
                            <td colspan="4"><strong>Observações</strong>{{ $room->pivot->event_observations }}</td>
                        </tr>
                        @endif
                        @php $roomPhotos = $roomEventPhotosByRoomId[$room->id] ?? collect(); @endphp
                        @if($roomPhotos->count() > 0)
                        <tr>
                            <td colspan="4">
                                <p class="rotulo-foto">Fotos do evento ({{ $roomPhotos->count() }}):</p>
                                <table class="photo-grid">
                                    @foreach($roomPhotos->filter(fn ($photo) => $photo->base64)->chunk(3) as $photoRow)
                                    <tr>
                                        @foreach($photoRow as $photo)
                                        <td class="photo-cell">
                                            <div class="photo-box">
                                                <img src="{{ $photo->base64 }}">
                                                @if($photo->caption)
                                                <p class="photo-caption">{{ $photo->caption }}</p>
                                                @endif
                                            </div>
                                        </td>
                                        @endforeach
                                        @for($i = $photoRow->count(); $i < 3; $i++)
                                        <td class="photo-cell">&nbsp;</td>
                                        @endfor
                                    </tr>
                                    @endforeach
                                </table>
                            </td>
                        </tr>
                        @endif
                    </table>
                    @endif

                    @if($room->pivot->pest_type)
                    @php
                        $pestTypes = [
                            'cockroach' => 'Barata',
                            'ant' => 'Formiga',
                            'spider' => 'Aranha',
                            'rat' => 'Rato',
                            'mosquito' => 'Mosquito',
                            'fly' => 'Mosca',
                            'termite' => 'Cupim',
                            'other' => 'Outro',
                        ];
                    @endphp
                    <table class="info-table" style="margin-top: 4px;">
                        <tr class="faixa-praga">
                            <td colspan="4">Avistamento de praga</td>
                        </tr>
                        <tr>
                            <td><strong>Tipo</strong>{{ $pestTypes[$room->pivot->pest_type] ?? ucfirst(str_replace('_', ' ', $room->pivot->pest_type)) }}</td>
                            <td><strong>Data</strong>{{ $room->pivot->pest_sighting_date ? \Carbon\Carbon::parse($room->pivot->pest_sighting_date)->format('d/m/Y') : '-' }}</td>
                            <td><strong>Localização</strong>{{ $room->pivot->pest_location ?? '-' }}</td>
                            <td><strong>Quantidade</strong>{{ $room->pivot->pest_quantity ?? '-' }}</td>
                        </tr>
                        @if($room->pivot->pest_observation)
                        <tr>
                            <td colspan="4"><strong>Observação</strong>{{ $room->pivot->pest_observation }}</td>
                        </tr>
                        @endif
                    </table>
                    @endif
                </div>
            @endforeach
        @else
            <p class="vazio">Nenhum cômodo atendido registrado para esta ordem de serviço.</p>
        @endif
    </div>

    <!-- Dispositivos Utilizados -->
    <div class="secao-titulo"><img class="icone" src="{{ \App\Support\IconePdf::src('caixa') }}" alt="">Dispositivos utilizados</div>
    <div class="info-section">
        @php
            // Dispositivos da OS, com ou sem evento: os da tabela
            // work_order_device somados aos que aparecem nos eventos.
            $devicesFromTable = $workOrder->devices ?? collect();
            $events = $workOrder->workOrderDeviceEvents ?? collect();

            $allDeviceIds = array_unique(array_merge(
                $devicesFromTable->pluck('id')->toArray(),
                $events->pluck('device_id')->unique()->toArray()
            ));

            $devices = collect();
            if (count($allDeviceIds) > 0) {
                $devices = \App\Models\Device::whereIn('id', $allDeviceIds)
                    ->where('address_id', $workOrder->address_id)
                    ->with(['baitType'])
                    ->get();
            }
        @endphp

        @if($devices && $devices->count() > 0)
            @foreach($devices as $device)
                <div style="margin-bottom: 10px;">
                    <div class="subtitulo">{{ $device->label }} ({{ $device->number }})</div>

                    <table class="info-table" style="margin-top: 4px;">
                        <tr>
                            <td><strong>Tipo de isca</strong>{{ $device->baitType ? $device->baitType->name : '-' }}</td>
                            <td><strong>Localização</strong>{{ $device->default_location_note ?? '-' }}</td>
                            <td>
                                <strong>Status</strong>
                                @if($device->active)
                                    <span class="ativo">Ativo</span>
                                @else
                                    <span class="inativo">Inativo</span>
                                @endif
                            </td>
                        </tr>
                    </table>

                    @php
                        $deviceEvents = $workOrder->workOrderDeviceEvents ? $workOrder->workOrderDeviceEvents->where('device_id', $device->id) : collect();
                    @endphp
                    @if($deviceEvents && $deviceEvents->count() > 0)
                    <div class="eventos-dispositivo">
                        <p style="font-weight: bold; color: #0f5a3d; margin-bottom: 4px;">Eventos do dispositivo</p>
                        <table class="info-table">
                            <tr>
                                <th>Tipo</th>
                                <th>Data</th>
                                <th>Descrição</th>
                            </tr>
                            @foreach($deviceEvents as $event)
                            <tr>
                                <td>{{ $event->eventType->name ?? 'Não informado' }}</td>
                                <td>{{ $event->event_date ? $event->event_date->format('d/m/Y') : '-' }}</td>
                                <td>{{ $event->event_description ?? '-' }}</td>
                            </tr>
                            @if($event->event_observations)
                            <tr>
                                <td colspan="3" style="background: #fafafa;"><strong>Observações</strong>{{ $event->event_observations }}</td>
                            </tr>
                            @endif
                            @if($event->photos && $event->photos->count() > 0)
                            <tr>
                                <td colspan="3">
                                    <p class="rotulo-foto">Fotos do evento ({{ $event->photos->count() }}):</p>
                                    <table class="photo-grid">
                                        @foreach($event->photos->filter(fn ($photo) => $photo->base64)->chunk(3) as $photoRow)
                                        <tr>
                                            @foreach($photoRow as $photo)
                                            <td class="photo-cell">
                                                <div class="photo-box">
                                                    <img src="{{ $photo->base64 }}">
                                                    @if($photo->caption)
                                                    <p class="photo-caption">{{ $photo->caption }}</p>
                                                    @endif
                                                </div>
                                            </td>
                                            @endforeach
                                            @for($i = $photoRow->count(); $i < 3; $i++)
                                            <td class="photo-cell">&nbsp;</td>
                                            @endfor
                                        </tr>
                                        @endforeach
                                    </table>
                                </td>
                            </tr>
                            @endif
                            @endforeach
                        </table>
                    </div>
                    @else
                    <div class="eventos-dispositivo sem-evento">Nenhum evento registrado para este dispositivo.</div>
                    @endif
                </div>
            @endforeach
        @else
            <p class="vazio">Nenhum dispositivo registrado para esta ordem de serviço.</p>
        @endif
    </div>

    <!-- Técnicos Responsáveis -->
    <div class="secao-titulo"><img class="icone" src="{{ \App\Support\IconePdf::src('pessoas') }}" alt="">Técnicos responsáveis</div>
    <div class="info-section">
        @if($workOrder->technicians && $workOrder->technicians->count() > 0)
            <table class="info-table">
                <tr>
                    <th>Nome</th>
                    <th>Especialidade</th>
                    <th>Registro</th>
                    <th>Função</th>
                </tr>
                @foreach($workOrder->technicians as $technician)
                <tr>
                    <td>{{ $technician->name }}</td>
                    <td>{{ $technician->specialty ?? '-' }}</td>
                    <td>{{ $technician->registration_number ?? '-' }}</td>
                    <td>
                        @if($technician->pivot->is_primary)
                            <span class="ativo">Técnico principal</span>
                        @else
                            Técnico
                        @endif
                    </td>
                </tr>
                @endforeach
            </table>
        @elseif($workOrder->technician)
            <table class="info-table">
                <tr>
                    <td><strong>Nome</strong>{{ $workOrder->technician->name }}</td>
                    <td><strong>Especialidade</strong>{{ $workOrder->technician->specialty ?? '-' }}</td>
                </tr>
            </table>
        @else
            <p class="vazio">Nenhum técnico atribuído.</p>
        @endif
    </div>

    <!-- Produtos e Serviços -->
    <div class="secao-titulo"><img class="icone" src="{{ \App\Support\IconePdf::src('frasco') }}" alt="">Produtos</div>
    <div class="info-section">
        @if($workOrder->products && $workOrder->products->count() > 0)
            <table class="info-table">
                <tr>
                    <th>Produto</th>
                    <th>Quantidade</th>
                    <th>Unidade</th>
                    <th>Observações</th>
                </tr>
                @foreach($workOrder->products as $product)
                <tr>
                    <td>{{ $product->name }}</td>
                    <td>{{ $product->pivot->quantity ?? '-' }}</td>
                    <td>{{ $product->pivot->unit ?? '-' }}</td>
                    <td>{{ $product->pivot->observations ?? '-' }}</td>
                </tr>
                @endforeach
            </table>
        @endif

        @if($workOrder->services && $workOrder->services->count() > 0)
            <table class="info-table">
                <tr>
                    <th>Serviço</th>
                    <th>Descrição</th>
                    <th>Observações</th>
                </tr>
                @foreach($workOrder->services as $service)
                <tr>
                    <td>{{ $service->name }}</td>
                    <td>{{ $service->description ?? '-' }}</td>
                    <td>{{ $service->pivot->observations ?? '-' }}</td>
                </tr>
                @endforeach
            </table>
        @endif

        @if((!$workOrder->products || $workOrder->products->count() == 0) && (!$workOrder->services || $workOrder->services->count() == 0))
            <p class="vazio">Nenhum produto ou serviço registrado para esta ordem de serviço.</p>
        @endif
    </div>

    <!-- Adequação -->
    @if($workOrder->adequations && $workOrder->adequations->count() > 0)
    <div class="secao-titulo"><img class="icone" src="{{ \App\Support\IconePdf::src('alerta') }}" alt="">Adequações</div>
    <div class="info-section">
        @php
            $typeLabels     = ['estrutural' => 'Estrutural', 'sanitario' => 'Sanitário', 'higienico' => 'Higiênico', 'quimico' => 'Químico', 'outros' => 'Outros'];
            $priorityLabels = ['alta' => 'Alta', 'media' => 'Média', 'baixa' => 'Baixa'];
        @endphp
        @foreach($workOrder->adequations as $adequation)
        <div class="adequation-item">
            <div style="margin-bottom: 4px;">
                <span class="adequation-badge priority-{{ $adequation->priority }}">{{ $priorityLabels[$adequation->priority] ?? $adequation->priority }}</span>
                <span class="adequation-badge type-badge">{{ $typeLabels[$adequation->type] ?? $adequation->type }}</span>
                <span class="adequation-badge status-{{ $adequation->status }}">{{ $adequation->status === 'concluido' ? 'Concluído' : 'Pendente' }}</span>
                @if($adequation->deadline)
                <span style="font-size: 9px; color: #6b7280;">Prazo: {{ $adequation->deadline->format('d/m/Y') }}</span>
                @endif
            </div>
            <p style="color: #374151;">{{ $adequation->description }}</p>
            @if($adequation->photos && $adequation->photos->count() > 0)
            <div style="margin-top: 6px;">
                <p class="rotulo-foto">Fotos ({{ $adequation->photos->count() }}):</p>
                <table class="photo-grid">
                    @foreach($adequation->photos->filter(fn ($photo) => $photo->base64)->chunk(3) as $photoRow)
                    <tr>
                        @foreach($photoRow as $photo)
                        <td class="photo-cell">
                            <div class="photo-box">
                                <img src="{{ $photo->base64 }}">
                                @if($photo->caption)
                                <p class="photo-caption">{{ $photo->caption }}</p>
                                @endif
                            </div>
                        </td>
                        @endforeach
                        @for($i = $photoRow->count(); $i < 3; $i++)
                        <td class="photo-cell">&nbsp;</td>
                        @endfor
                    </tr>
                    @endforeach
                </table>
            </div>
            @endif
        </div>
        @endforeach
    </div>
    @endif

    <!-- Assinaturas -->
    <div class="signature-section no-break">
        <div class="signature-box">
            <div class="sig-image-area">
                @if(isset($opSrc) && $opSrc)
                    <img src="{{ $opSrc }}" alt="Assinatura" class="signature-image">
                @endif
            </div>
            <div class="sig-line"></div>
            <div class="sig-role">{{ $company->operational_manager_title ?? 'Gerente Operacional' }}</div>
            <div class="sig-name">{{ $company->operational_manager_name }}</div>
        </div>
        <div class="signature-box">
            <div class="sig-image-area">
                @if(isset($chemSrc) && $chemSrc)
                    <img src="{{ $chemSrc }}" alt="Assinatura" class="signature-image">
                @endif
            </div>
            <div class="sig-line"></div>
            <div class="sig-role">{{ $company->technical_responsible_title ?? 'Responsável Técnico' }}</div>
            <div class="sig-name">{{ $company->technical_responsible_name }}</div>
        </div>
        <div class="signature-box">
            @if($workOrder->situacao_assinatura === 'assinada' && $workOrder->signature)
                <div class="sig-image-area">
                    @if(isset($assinaturaClienteSrc) && $assinaturaClienteSrc)
                        <img src="{{ $assinaturaClienteSrc }}" alt="Assinatura do cliente" class="client-signature-image">
                    @endif
                </div>
                <div class="sig-line"></div>
                <div class="sig-name">{{ $workOrder->signature->assinante_nome }}</div>
                @if($workOrder->signature->assinante_documento)
                <div class="sig-hint">{{ $workOrder->signature->assinante_documento }}</div>
                @endif
                @if($workOrder->signature->assinante_vinculo)
                <div class="sig-hint">{{ $workOrder->signature->assinante_vinculo }}</div>
                @endif
                <div class="sig-hint">Assinado em {{ $assinaturaClienteDataHora }}</div>
            @elseif($workOrder->situacao_assinatura === 'recusada')
                <div class="sig-image-area"></div>
                <div class="sig-line"></div>
                <div class="sig-recusa">Assinatura recusada pelo cliente em {{ $assinaturaClienteRecusaData }}</div>
                @if($workOrder->recusa_motivo)
                <div class="sig-recusa-motivo">{{ $workOrder->recusa_motivo }}</div>
                @endif
            @else
                <div class="sig-image-area"></div>
                <div class="sig-line"></div>
                <div class="sig-role">Responsável pelo Local</div>
                <div class="sig-hint">Nome e CPF</div>
            @endif
        </div>
    </div>

    @if(!empty($assinaturaClienteCoordenadas))
    <p class="sig-coleta-local">{{ $assinaturaClienteCoordenadas }}</p>
    @endif

    <!-- Rodapé -->
    <div class="footer-info">
        {{-- Referência normativa (Plano 24, Task 24.2): vem do cadastro
             (`normative_references`), nunca do código. Omitida por completo
             quando não há referência cadastrada, porque documento que falha de
             gerar é pior que documento sem a linha. --}}
        @if(!empty($referenciaNormativa ?? ''))
        <p>Serviço prestado em conformidade com a {{ $referenciaNormativa }}.</p>
        @endif
        <p>Documento gerado em {{ $currentDate }} às {{ $currentTime }}</p>
    </div>
</body>
</html>
