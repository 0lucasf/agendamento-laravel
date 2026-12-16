@extends('layouts.app')

@section('titulo', 'Novo serviço')

@section('conteudo')
<h1>Novo serviço</h1>
<div class="cartao">
    <form method="post" action="{{ route('servicos.store') }}">
        @csrf
        @include('servicos.form')
        <p style="margin-top:20px">
            <button class="botao" type="submit">Cadastrar</button>
            <a class="botao secundario" href="{{ route('servicos.index') }}">Voltar</a>
        </p>
    </form>
</div>
@endsection
