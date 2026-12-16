@extends('layouts.app')

@section('titulo', 'Novo cliente')

@section('conteudo')
<h1>Novo cliente</h1>
<p class="sub">Também dá para cadastrar direto na tela de agendamento.</p>

<div class="cartao">
    @if ($errors->any())
        <div class="erro-caixa">{{ $errors->first() }}</div>
    @endif
    <form method="post" action="{{ route('clientes.store') }}">
        @csrf
        <label for="nome">Nome</label>
        <input type="text" id="nome" name="nome" value="{{ old('nome') }}" maxlength="120" required autofocus>
        <label for="telefone">Telefone (WhatsApp)</label>
        <input type="tel" id="telefone" name="telefone" value="{{ old('telefone') }}" maxlength="20" placeholder="(87) 9....-....">
        <label for="observacao">Observação</label>
        <input type="text" id="observacao" name="observacao" value="{{ old('observacao') }}" maxlength="255" placeholder="Ex.: gosta de degradê, vem a cada 15 dias">
        <p style="margin-top:20px">
            <button class="botao" type="submit">Cadastrar</button>
            <a class="botao secundario" href="{{ route('clientes.index') }}">Voltar</a>
        </p>
    </form>
</div>
@endsection
