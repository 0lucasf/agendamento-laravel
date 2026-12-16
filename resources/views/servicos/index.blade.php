@extends('layouts.app')

@section('titulo', 'Serviços')

@section('conteudo')
<h1>Serviços</h1>
<p class="sub">Preço e duração de cada serviço. A duração é o que bloqueia a agenda.</p>

<p><a class="botao" href="{{ route('servicos.create') }}">+ Novo serviço</a></p>

<div class="cartao">
    <table>
        <thead><tr><th>Serviço</th><th>Duração</th><th>Preço</th><th>Situação</th><th></th></tr></thead>
        <tbody>
        @foreach ($servicos as $servico)
            <tr>
                <td>{{ $servico->nome }}</td>
                <td>{{ $servico->duracao_minutos }} min</td>
                <td>{{ $servico->precoFormatado() }}</td>
                <td>{{ $servico->ativo ? 'Ativo' : 'Desativado' }}</td>
                <td>
                    <div class="acoes">
                        <a class="botao secundario pequeno" href="{{ route('servicos.edit', $servico) }}">Editar</a>
                        <form method="post" action="{{ route('servicos.alternar', $servico) }}">
                            @csrf
                            <button class="botao secundario pequeno" type="submit">{{ $servico->ativo ? 'Desativar' : 'Ativar' }}</button>
                        </form>
                    </div>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
