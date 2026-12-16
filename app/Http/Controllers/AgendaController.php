<?php

namespace App\Http\Controllers;

use App\Models\Agendamento;
use App\Models\Profissional;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AgendaController extends Controller
{
    public function index(Request $request)
    {
        // Data digitada errada na URL não pode derrubar a agenda:
        // se não for uma data de verdade, mostra hoje.
        $dia = now()->startOfDay();
        $dataPedida = $request->input('data');
        if (is_string($dataPedida)) {
            try {
                $tentativa = Carbon::createFromFormat('Y-m-d', $dataPedida);
                if ($tentativa->format('Y-m-d') === $dataPedida) {
                    $dia = $tentativa->startOfDay();
                }
            } catch (\InvalidArgumentException) {
                // fica hoje mesmo
            }
        }

        $agendamentos = Agendamento::with(['cliente', 'profissional', 'servico'])
            ->whereBetween('inicio', [$dia, $dia->copy()->endOfDay()])
            ->orderBy('inicio')
            ->get();

        $resumo = [
            'total' => $agendamentos->where('status', '!=', 'cancelado')->count(),
            'concluidos' => $agendamentos->where('status', 'concluido')->count(),
            'previsto' => $agendamentos
                ->whereIn('status', ['agendado', 'concluido'])
                ->sum(fn ($a) => (float) $a->servico->preco),
        ];

        return view('agenda.index', [
            'dia' => $dia,
            'agendamentos' => $agendamentos,
            // Ativos + quem tem atendimento no dia (desativar o profissional
            // não pode esconder os agendamentos que ele já tinha).
            'profissionais' => Profissional::query()
                ->where(fn ($q) => $q->where('ativo', true)
                    ->orWhereIn('id', $agendamentos->pluck('profissional_id')))
                ->orderBy('nome')->get(),
            'resumo' => $resumo,
            'fechado' => in_array($dia->dayOfWeek, config('barbearia.dias_fechados'), true),
        ]);
    }
}
