@extends('layouts.app')

@section('titulo', $cliente->nome)

@section('conteudo')
<h1>{{ $cliente->nome }}</h1>
<p class="sub">
    {{ $cliente->telefone ?? 'Sem telefone cadastrado' }}
    @if ($cliente->observacao) · {{ $cliente->observacao }} @endif
</p>

<div class="cartao">
    <h2 style="margin:0 0 10px;font-size:1.1rem">Histórico</h2>
    @if ($cliente->agendamentos->isEmpty())
        <p class="vazio">Nenhum atendimento ainda.</p>
    @else
        <table>
            <thead><tr><th>Quando</th><th>Serviço</th><th>Profissional</th><th>Status</th></tr></thead>
            <tbody>
            @foreach ($cliente->agendamentos as $a)
                <tr>
                    <td>{{ $a->inicio->translatedFormat('d/m/Y') }} às {{ $a->inicio->format('H:i') }}</td>
                    <td>{{ $a->servico->nome }} · {{ $a->servico->precoFormatado() }}</td>
                    <td>{{ $a->profissional->nome }}</td>
                    <td><span class="etiqueta {{ $a->status }}">{{ ucfirst($a->status) }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>

<a class="botao secundario" href="{{ route('clientes.index') }}">← Todos os clientes</a>
@endsection
