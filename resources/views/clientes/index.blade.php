@extends('layouts.app')

@section('titulo', 'Clientes')

@section('conteudo')
<h1>Clientes</h1>
<p class="sub">Quem já cortou aqui, com o histórico de cada um.</p>

<div class="navegacao-dia">
    <form method="get" action="{{ route('clientes.index') }}" style="display:flex;gap:8px;flex:1;max-width:420px">
        <input type="text" name="busca" value="{{ $busca }}" placeholder="Buscar por nome ou telefone">
        <button class="botao secundario" type="submit">Buscar</button>
    </form>
    <a class="botao" href="{{ route('clientes.create') }}" style="margin-left:auto">+ Novo cliente</a>
</div>

<div class="cartao">
    @if ($clientes->isEmpty())
        <p class="vazio">Nenhum cliente encontrado.</p>
    @else
        <table>
            <thead><tr><th>Nome</th><th>Telefone</th><th>Atendimentos</th></tr></thead>
            <tbody>
            @foreach ($clientes as $cliente)
                <tr>
                    <td><a href="{{ route('clientes.show', $cliente) }}">{{ $cliente->nome }}</a></td>
                    <td>{{ $cliente->telefone ?? '—' }}</td>
                    <td>{{ $cliente->agendamentos_count }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <p>{{ $clientes->links() }}</p>
    @endif
</div>
@endsection
