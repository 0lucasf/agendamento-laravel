@if ($errors->any())
    <div class="erro-caixa">{{ $errors->first() }}</div>
@endif
<label for="nome">Nome do serviço</label>
<input type="text" id="nome" name="nome" value="{{ old('nome', $servico->nome ?? '') }}" maxlength="120" required autofocus>
<div class="linha">
    <div>
        <label for="duracao_minutos">Duração (minutos)</label>
        <input type="number" id="duracao_minutos" name="duracao_minutos" value="{{ old('duracao_minutos', $servico->duracao_minutos ?? 40) }}" min="5" max="480" required>
    </div>
    <div>
        <label for="preco">Preço (R$)</label>
        <input type="text" id="preco" name="preco" value="{{ old('preco', isset($servico) ? number_format((float) $servico->preco, 2, ',', '.') : '') }}" placeholder="35,00" required>
    </div>
</div>
