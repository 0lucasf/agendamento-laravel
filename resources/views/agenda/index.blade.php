@extends('layouts.app')

@section('titulo', 'Agenda do dia')

@section('conteudo')
<h1>Agenda de {{ $dia->translatedFormat('l, d \d\e F') }}</h1>
<p class="sub">Funcionamento das {{ config('barbearia.abre') }} às {{ config('barbearia.fecha') }}, de segunda a sábado.</p>

<div class="navegacao-dia">
    <a class="botao secundario pequeno" href="{{ route('agenda', ['data' => $dia->copy()->subDay()->format('Y-m-d')]) }}">← Dia anterior</a>
    <a class="botao secundario pequeno" href="{{ route('agenda') }}">Hoje</a>
    <a class="botao secundario pequeno" href="{{ route('agenda', ['data' => $dia->copy()->addDay()->format('Y-m-d')]) }}">Próximo dia →</a>
    <form method="get" action="{{ route('agenda') }}" style="display:flex;gap:8px;align-items:center">
        <input type="date" name="data" value="{{ $dia->format('Y-m-d') }}" style="width:auto">
        <button class="botao secundario pequeno" type="submit">Ir</button>
    </form>
    <a class="botao" href="{{ route('agendamentos.create', ['data' => $dia->format('Y-m-d')]) }}" style="margin-left:auto">+ Novo agendamento</a>
</div>

<div class="resumo">
    <div class="numero"><strong>{{ $resumo['total'] }}</strong><span>atendimentos no dia</span></div>
    <div class="numero"><strong>{{ $resumo['concluidos'] }}</strong><span>concluídos</span></div>
    <div class="numero"><strong>R$ {{ number_format($resumo['previsto'], 2, ',', '.') }}</strong><span>previsto no dia</span></div>
</div>

@if ($fechado)
    <div class="cartao vazio">A barbearia não abre nesse dia.</div>
@elseif ($agendamentos->isEmpty())
    <div class="cartao vazio">Nenhum atendimento marcado para esse dia ainda.</div>
@else
    @foreach ($profissionais as $profissional)
        @php $doProfissional = $agendamentos->where('profissional_id', $profissional->id); @endphp
        @if ($doProfissional->isNotEmpty())
            <div class="cartao">
                <h2 style="margin:0 0 10px;font-size:1.1rem">{{ $profissional->nome }}</h2>
                <table>
                    <thead>
                        <tr><th>Horário</th><th>Cliente</th><th>Serviço</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                    @foreach ($doProfissional as $a)
                        <tr>
                            <td><strong>{{ $a->inicio->format('H:i') }}</strong> – {{ $a->fim->format('H:i') }}</td>
                            <td>
                                <a href="{{ route('clientes.show', $a->cliente) }}">{{ $a->cliente->nome }}</a>
                                @if ($a->cliente->telefone)<br><small>{{ $a->cliente->telefone }}</small>@endif
                                @if ($a->observacao)<br><small>{{ $a->observacao }}</small>@endif
                            </td>
                            <td>{{ $a->servico->nome }}<br><small>{{ $a->servico->precoFormatado() }}</small></td>
                            <td><span class="etiqueta {{ $a->status }}">{{ ucfirst($a->status) }}</span></td>
                            <td>
                                <div class="acoes">
                                    @if ($a->status === 'agendado')
                                        @foreach (['concluido' => 'Concluir', 'faltou' => 'Faltou', 'cancelado' => 'Cancelar'] as $status => $rotulo)
                                            <form method="post" action="{{ route('agendamentos.status', $a) }}">
                                                @csrf
                                                <input type="hidden" name="status" value="{{ $status }}">
                                                <button class="botao secundario pequeno" type="submit">{{ $rotulo }}</button>
                                            </form>
                                        @endforeach
                                    @else
                                        <form method="post" action="{{ route('agendamentos.status', $a) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="agendado">
                                            <button class="botao secundario pequeno" type="submit">Reabrir</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @endforeach
@endif
@endsection
