@extends('layouts.app')

@section('titulo', 'Novo agendamento')

@section('conteudo')
<h1>Novo agendamento</h1>
<p class="sub">Escolha profissional, serviço e dia: os horários mostrados são só os que estão livres.</p>

@if ($errors->any())
    <div class="erro-caixa">
        @foreach ($errors->all() as $erro)
            <div>{{ $erro }}</div>
        @endforeach
    </div>
@endif

<div class="cartao">
    {{-- Trocar profissional/serviço/dia recarrega a tela com os horários livres --}}
    <form method="get" action="{{ route('agendamentos.create') }}">
        <div class="linha">
            <div>
                <label for="profissional_id">Profissional</label>
                <select id="profissional_id" name="profissional_id" onchange="this.form.submit()">
                    @foreach ($profissionais as $p)
                        <option value="{{ $p->id }}" @selected($p->id === $profissionalId)>{{ $p->nome }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="servico_id">Serviço</label>
                <select id="servico_id" name="servico_id" onchange="this.form.submit()">
                    @foreach ($servicos as $s)
                        <option value="{{ $s->id }}" @selected($s->id === $servicoId)>
                            {{ $s->nome }} · {{ $s->duracao_minutos }} min · {{ $s->precoFormatado() }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="data">Dia</label>
                <input type="date" id="data" name="data" value="{{ $data }}" onchange="this.form.submit()">
            </div>
        </div>
    </form>

    <form method="post" action="{{ route('agendamentos.store') }}">
        @csrf
        <input type="hidden" name="profissional_id" value="{{ $profissionalId }}">
        <input type="hidden" name="servico_id" value="{{ $servicoId }}">
        <input type="hidden" name="data" value="{{ $data }}">

        <label>Horários livres</label>
        @if (empty($horarios))
            <p class="vazio">Nenhum horário livre nesse dia para esse profissional e serviço. Tente outro dia.</p>
        @else
            <div class="horarios">
                @foreach ($horarios as $hora)
                    <label>
                        <input type="radio" name="hora" value="{{ $hora }}" @checked(old('hora') === $hora) required>
                        {{ $hora }}
                    </label>
                @endforeach
            </div>
        @endif

        <div class="linha">
            <div>
                <label for="cliente_id">Cliente já cadastrado</label>
                <select id="cliente_id" name="cliente_id">
                    <option value="">— cliente novo, preencher ao lado —</option>
                    @foreach ($clientes as $c)
                        <option value="{{ $c->id }}" @selected((string) old('cliente_id') === (string) $c->id)>{{ $c->nome }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="cliente_nome">Nome do cliente novo</label>
                <input type="text" id="cliente_nome" name="cliente_nome" value="{{ old('cliente_nome') }}" maxlength="120">
            </div>
            <div>
                <label for="cliente_telefone">Telefone (WhatsApp)</label>
                <input type="tel" id="cliente_telefone" name="cliente_telefone" value="{{ old('cliente_telefone') }}" maxlength="20" placeholder="(87) 9....-....">
            </div>
        </div>

        <label for="observacao">Observação</label>
        <input type="text" id="observacao" name="observacao" value="{{ old('observacao') }}" maxlength="255" placeholder="Ex.: degradê baixo, tesoura em cima">

        <p style="margin-top:20px">
            <button class="botao" type="submit" @disabled(empty($horarios))>Marcar agendamento</button>
            <a class="botao secundario" href="{{ route('agenda', ['data' => $data]) }}">Voltar</a>
        </p>
    </form>
</div>
@endsection
