@extends('layouts.app')

@section('titulo', 'Profissionais')

@section('conteudo')
<h1>Profissionais</h1>
<p class="sub">Quem atende na barbearia. Desativar tira da tela de agendamento sem apagar o histórico.</p>

<div class="cartao">
    <table>
        <thead><tr><th>Nome</th><th>Situação</th><th></th></tr></thead>
        <tbody>
        @foreach ($profissionais as $profissional)
            <tr>
                <td>{{ $profissional->nome }}</td>
                <td>{{ $profissional->ativo ? 'Ativo' : 'Desativado' }}</td>
                <td>
                    <form method="post" action="{{ route('profissionais.alternar', $profissional) }}">
                        @csrf
                        <button class="botao secundario pequeno" type="submit">{{ $profissional->ativo ? 'Desativar' : 'Ativar' }}</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="cartao">
    <h2 style="margin:0 0 6px;font-size:1.1rem">Adicionar profissional</h2>
    @if ($errors->any())
        <div class="erro-caixa">{{ $errors->first() }}</div>
    @endif
    <form method="post" action="{{ route('profissionais.store') }}">
        @csrf
        <label for="nome">Nome</label>
        <input type="text" id="nome" name="nome" value="{{ old('nome') }}" maxlength="120" required>
        <p style="margin-top:16px"><button class="botao" type="submit">Cadastrar</button></p>
    </form>
</div>
@endsection
