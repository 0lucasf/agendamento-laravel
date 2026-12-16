<?php

namespace App\Http\Controllers;

use App\Http\Requests\AgendamentoRequest;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Profissional;
use App\Models\Servico;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AgendamentoController extends Controller
{
    public function create(Request $request)
    {
        $profissionais = Profissional::ativos()->orderBy('nome')->get();
        $servicos = Servico::ativos()->orderBy('nome')->get();
        $clientes = Cliente::orderBy('nome')->get();

        // A tela recarrega com profissional/serviço/dia escolhidos e mostra
        // só os horários que estão livres de verdade.
        $profissionalId = (int) $request->input('profissional_id', $profissionais->first()?->id);
        $servicoId = (int) $request->input('servico_id', $servicos->first()?->id);
        $data = $request->input('data', now()->format('Y-m-d'));

        $horarios = [];
        $servico = $servicos->firstWhere('id', $servicoId);
        if ($profissionalId && $servico) {
            $horarios = Agendamento::horariosLivres(
                $profissionalId,
                $servico,
                Carbon::createFromFormat('Y-m-d', $data)
            );
        }

        return view('agendamentos.create', compact(
            'profissionais', 'servicos', 'clientes',
            'profissionalId', 'servicoId', 'data', 'horarios'
        ));
    }

    public function store(AgendamentoRequest $request)
    {
        $clienteId = $request->input('cliente_id');
        if (! $clienteId) {
            $cliente = Cliente::create([
                'nome' => $request->input('cliente_nome'),
                'telefone' => $request->input('cliente_telefone'),
            ]);
            $clienteId = $cliente->id;
        }

        $agendamento = Agendamento::create([
            'cliente_id' => $clienteId,
            'profissional_id' => $request->input('profissional_id'),
            'servico_id' => $request->input('servico_id'),
            'inicio' => $request->inicio(),
            'fim' => $request->fim(),
            'status' => 'agendado',
            'observacao' => $request->input('observacao'),
        ]);

        return redirect()
            ->route('agenda', ['data' => $agendamento->inicio->format('Y-m-d')])
            ->with('sucesso', 'Agendamento marcado: ' . $agendamento->cliente->nome
                . ' às ' . $agendamento->inicio->format('H:i') . '.');
    }

    public function mudarStatus(Request $request, Agendamento $agendamento)
    {
        $dados = $request->validate([
            'status' => ['required', 'in:concluido,cancelado,faltou,agendado'],
        ]);

        $agendamento->update(['status' => $dados['status']]);

        $mensagens = [
            'concluido' => 'Atendimento concluído.',
            'cancelado' => 'Agendamento cancelado, horário liberado.',
            'faltou' => 'Marcado como falta.',
            'agendado' => 'Agendamento reaberto.',
        ];

        return back()->with('sucesso', $mensagens[$dados['status']]);
    }
}
