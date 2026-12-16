<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Agenda') · Barbearia</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@auth
    <header class="topo">
        <a class="marca" href="{{ route('agenda') }}">Agenda da Barbearia</a>
        <nav>
            <a href="{{ route('agenda') }}">Agenda</a>
            <a href="{{ route('agendamentos.create') }}">Novo agendamento</a>
            <a href="{{ route('clientes.index') }}">Clientes</a>
            <a href="{{ route('servicos.index') }}">Serviços</a>
            <a href="{{ route('profissionais.index') }}">Profissionais</a>
        </nav>
        <form class="sair" method="post" action="{{ route('sair') }}">
            @csrf
            <button type="submit">Sair</button>
        </form>
    </header>
@endauth

<main class="conteudo">
    @if (session('sucesso'))
        <div class="sucesso">{{ session('sucesso') }}</div>
    @endif
    @if (session('erro'))
        <div class="erro-caixa">{{ session('erro') }}</div>
    @endif

    @yield('conteudo')
</main>
</body>
</html>
