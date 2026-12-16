<?php

namespace App\Http\Controllers;

use App\Http\Requests\AgendamentoRequest;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Profissional;
use App\Models\Servico;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AgendamentoController extends Controller
{
    public function create(Request $request)
    {
        $profissionais = Profissional::ativos()->orderBy('nome')->get();
        $servicos = Servico::ativos()->orderBy('nome')->get();
        $clientes = Cliente::orderBy('nome')->get();

        // A tela recarrega com profissional/serviço/dia escolhidos e mostra
        // só os horários que estão livres de verdade.
        $profissionalId = filter_var($request->input('profissional_id'), FILTER_VALIDATE_INT)
            ?: $profissionais->first()?->id;
        $servicoId = filter_var($request->input('servico_id'), FILTER_VALIDATE_INT)
            ?: $servicos->first()?->id;
        $data = $request->input('data', now()->format('Y-m-d'));
        if (! is_string($data)) {
            $data = now()->format('Y-m-d');
        }
        try {
            if (Carbon::createFromFormat('Y-m-d', $data)->format('Y-m-d') !== $data) {
                $data = now()->format('Y-m-d');
            }
        } catch (\InvalidArgumentException) {
            $data = now()->format('Y-m-d');
        }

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
        // Trava a linha do profissional e confere o conflito de novo aqui
        // dentro: dois cliques ao mesmo tempo não marcam o mesmo horário.
        $agendamento = DB::transaction(function () use ($request) {
            Profissional::whereKey($request->input('profissional_id'))
                ->lockForUpdate()->firstOrFail();

            if (Agendamento::temConflito(
                (int) $request->input('profissional_id'),
                $request->inicio(),
                $request->fim()
            )) {
                throw ValidationException::withMessages([
                    'hora' => 'Esse profissional já tem atendimento nesse horário. Escolha outro horário ou outro profissional.',
                ]);
            }

            $clienteId = $request->input('cliente_id');
            if (! $clienteId) {
                $cliente = Cliente::create([
                    'nome' => $request->input('cliente_nome'),
                    'telefone' => $request->input('cliente_telefone'),
                ]);
                $clienteId = $cliente->id;
            }

            return Agendamento::create([
                'cliente_id' => $clienteId,
                'profissional_id' => $request->input('profissional_id'),
                'servico_id' => $request->input('servico_id'),
                'inicio' => $request->inicio(),
                'fim' => $request->fim(),
                'status' => 'agendado',
                'observacao' => $request->input('observacao'),
            ]);
        });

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

        // De agendado dá para concluir, cancelar ou marcar falta.
        // Dos outros, só dá para reabrir — e reabrir confere se o horário
        // não foi ocupado por outro atendimento nesse meio-tempo.
        $novo = $dados['status'];
        if ($agendamento->status === 'agendado' && $novo === 'agendado') {
            return back()->with('erro', 'Esse agendamento já está aberto.');
        }
        if ($agendamento->status !== 'agendado' && $novo !== 'agendado') {
            return back()->with('erro', 'Reabra o agendamento antes de mudar o status dele.');
        }
        if ($novo === 'agendado') {
            if ($agendamento->status !== 'concluido' && $agendamento->inicio->isPast()) {
                return back()->with('erro', 'Esse horário já passou. Marque um novo agendamento.');
            }
            $conflito = DB::transaction(function () use ($agendamento) {
                Profissional::whereKey($agendamento->profissional_id)
                    ->lockForUpdate()->firstOrFail();

                if (Agendamento::temConflito(
                    $agendamento->profissional_id,
                    $agendamento->inicio,
                    $agendamento->fim,
                    $agendamento->id
                )) {
                    return true;
                }
                $agendamento->update(['status' => 'agendado']);

                return false;
            });
            if ($conflito) {
                return back()->with('erro', 'Não dá para reabrir: outro atendimento já ocupou esse horário.');
            }
        } else {
            $agendamento->update(['status' => $novo]);
        }

        $mensagens = [
            'concluido' => 'Atendimento concluído.',
            'cancelado' => 'Agendamento cancelado, horário liberado.',
            'faltou' => 'Marcado como falta.',
            'agendado' => 'Agendamento reaberto.',
        ];

        return back()->with('sucesso', $mensagens[$dados['status']]);
    }
}
