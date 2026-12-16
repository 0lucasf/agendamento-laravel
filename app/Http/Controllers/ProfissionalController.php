<?php

namespace App\Http\Controllers;

use App\Models\Profissional;
use Illuminate\Http\Request;

class ProfissionalController extends Controller
{
    public function index()
    {
        return view('profissionais.index', [
            'profissionais' => Profissional::orderBy('nome')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:120'],
        ]);

        Profissional::create($dados);

        return redirect()->route('profissionais.index')->with('sucesso', 'Profissional cadastrado.');
    }

    public function alternarAtivo(Profissional $profissional)
    {
        $profissional->update(['ativo' => ! $profissional->ativo]);

        return back()->with('sucesso', $profissional->ativo ? 'Profissional ativado.' : 'Profissional desativado, não aparece mais para agendar.');
    }
}
