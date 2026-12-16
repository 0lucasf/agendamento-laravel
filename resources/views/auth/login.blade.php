@extends('layouts.app')

@section('titulo', 'Entrar')

@section('conteudo')
<div class="login-caixa">
    <h1>Agenda da Barbearia</h1>
    <p class="sub">Entre para ver e organizar os atendimentos.</p>

    <div class="cartao">
        @if ($errors->any())
            <div class="erro-caixa">{{ $errors->first() }}</div>
        @endif

        <form method="post" action="{{ route('login') }}">
            @csrf
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>

            <label for="password">Senha</label>
            <input type="password" id="password" name="password" required>

            <p style="margin-top:18px">
                <button class="botao" type="submit" style="width:100%">Entrar</button>
            </p>
        </form>
    </div>
</div>
@endsection
