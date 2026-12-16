<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $busca = trim((string) $request->input('busca'));

        $clientes = Cliente::query()
            ->when($busca !== '', function ($q) use ($busca) {
                $q->where('nome', 'like', '%' . $busca . '%')
                    ->orWhere('telefone', 'like', '%' . $busca . '%');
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
