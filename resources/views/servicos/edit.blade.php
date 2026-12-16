@extends('layouts.app')

@section('titulo', 'Editar serviço')

@section('conteudo')
<h1>Editar {{ $servico->nome }}</h1>
<p class="sub">Mudar a duração não altera os agendamentos já marcados.</p>
<div class="cartao">
    <form method="post" action="{{ route('servicos.update', $servico) }}">
        @csrf
        @method('PUT')
        @include('servicos.form')
        <p style="margin-top:20px">
            <button class="botao" type="submit">Salvar</button>
            <a class="botao secundario" href="{{ route('servicos.index') }}">Voltar</a>
        </p>
    </form>
</div>
@endsection
