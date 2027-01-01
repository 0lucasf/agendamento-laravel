<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Support\BuscaSemAcento;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $busca = is_string($request->input('busca')) ? trim($request->input('busca')) : '';

        $clientes = Cliente::query()
            ->when($busca !== '', function ($q) use ($busca) {
                // Sem diferenciar acento/caixa ("joao" acha "João") e
                // com %/_ como texto comum, não curinga.
                [$sqlNome, $termo] = BuscaSemAcento::contem('nome_busca', $busca);
                [$sqlTelefone] = BuscaSemAcento::contem('telefone', $busca);
                $q->where(fn ($q) => $q->whereRaw($sqlNome, [$termo])
                    ->orWhereRaw($sqlTelefone, [$termo]));
            })
            ->withCount('agendamentos')
            ->orderBy('nome')
            ->paginate(20)
            ->withQueryString();

        return view('clientes.index', compact('clientes', 'busca'));
    }

    public function create()
    {
        return view('clientes.create');
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:20'],
            'observacao' => ['nullable', 'string', 'max:255'],
        ]);

        $cliente = Cliente::create($dados);

        return redirect()->route('clientes.show', $cliente)
            ->with('sucesso', 'Cliente cadastrado.');
    }

    public function show(Cliente $cliente)
    {
        $cliente->load(['agendamentos' => fn ($q) => $q
            ->with(['profissional', 'servico'])
            ->orderByDesc('inicio')]);

        return view('clientes.show', compact('cliente'));
    }
}
