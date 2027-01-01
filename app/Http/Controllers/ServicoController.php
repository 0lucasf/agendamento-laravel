<?php

namespace App\Http\Controllers;

use App\Models\Servico;
use Illuminate\Http\Request;

class ServicoController extends Controller
{
    public function index()
    {
        return view('servicos.index', [
            'servicos' => Servico::orderBy('nome')->get(),
        ]);
    }

    public function create()
    {
        return view('servicos.create');
    }

    public function store(Request $request)
    {
        Servico::create($this->validar($request));

        return redirect()->route('servicos.index')->with('sucesso', 'Serviço cadastrado.');
    }

    public function edit(Servico $servico)
    {
        return view('servicos.edit', compact('servico'));
    }

    public function update(Request $request, Servico $servico)
    {
        $servico->update($this->validar($request));

        return redirect()->route('servicos.index')->with('sucesso', 'Serviço atualizado.');
    }

    public function alternarAtivo(Servico $servico)
    {
        $servico->update(['ativo' => ! $servico->ativo]);

        return back()->with('sucesso', $servico->ativo ? 'Serviço ativado.' : 'Serviço desativado, não aparece mais para agendar.');
    }

    private function validar(Request $request): array
    {
        // Aceita preço do jeito que a pessoa digita: 35, 35,00 ou 35.00.
        // Com vírgula, o ponto é milhar e só vale em grupos de três
        // (1.234,56 sim; 1.2.3,45 e 12.34,56 são erro de digitação e
        // caem na validação em vez de virar outro valor em silêncio).
        // Sem vírgula, o ponto é o decimal (35.50).
        $preco = is_string($request->input('preco')) ? trim($request->input('preco')) : '';
        if (str_contains($preco, ',')) {
            $preco = preg_match('/^(\d+|\d{1,3}(\.\d{3})+),\d{1,2}$/', $preco)
                ? str_replace(['.', ','], ['', '.'], $preco)
                : 'invalido';
        }
        $request->merge(['preco' => $preco]);

        return $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'duracao_minutos' => ['required', 'integer', 'min:5', 'max:480'],
            // Dinheiro tem duas casas: 35,005 é erro de digitação, não arredonda calado.
            'preco' => ['required', 'numeric', 'min:0', 'max:9999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
        ], [
            'duracao_minutos.min' => 'A duração precisa ser de pelo menos 5 minutos.',
        ]);
    }
}
