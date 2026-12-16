<?php

namespace Database\Seeders;

use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Profissional;
use App\Models\Servico;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Dados de exemplo de uma barbearia fictícia em Bom Conselho.
     * Rodar de novo não duplica: usa updateOrCreate/firstOrCreate.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'dono@exemplo.com'],
            ['name' => 'Dono da barbearia', 'password' => Hash::make('barbearia123')]
        );

        $profissionais = collect(['Rafael', 'Diego', 'Thiago'])
            ->map(fn ($nome) => Profissional::firstOrCreate(['nome' => $nome]));

        $servicos = collect([
            ['nome' => 'Corte', 'duracao_minutos' => 40, 'preco' => 35.00],
            ['nome' => 'Barba', 'duracao_minutos' => 30, 'preco' => 25.00],
            ['nome' => 'Corte + Barba', 'duracao_minutos' => 60, 'preco' => 55.00],
            ['nome' => 'Sobrancelha', 'duracao_minutos' => 15, 'preco' => 15.00],
            ['nome' => 'Pigmentação', 'duracao_minutos' => 45, 'preco' => 40.00],
            ['nome' => 'Corte infantil', 'duracao_minutos' => 40, 'preco' => 30.00],
        ])->map(fn ($s) => Servico::updateOrCreate(['nome' => $s['nome']], $s));

        $clientes = collect([
            ['nome' => 'João Pedro Almeida', 'telefone' => '(87) 98111-2233'],
            ['nome' => 'Carlos Eduardo Silva', 'telefone' => '(87) 98222-3344'],
            ['nome' => 'Mateus Ferreira', 'telefone' => '(87) 98333-4455'],
            ['nome' => 'Lucas Gabriel Santos', 'telefone' => '(87) 98444-5566'],
            ['nome' => 'Pedro Henrique Costa', 'telefone' => '(87) 98555-6677'],
            ['nome' => 'Gabriel Oliveira', 'telefone' => '(87) 98666-7788'],
        ])->map(fn ($c) => Cliente::firstOrCreate(['nome' => $c['nome']], $c));

        if (Agendamento::count() > 0) {
            return;
        }

        // Alguns atendimentos hoje e no próximo dia útil, sempre no futuro
        // em relação à hora de rodar o seed quando der.
        $hoje = now()->startOfDay();
        $amanha = $hoje->copy()->addDay();
        while (in_array($amanha->dayOfWeek, config('barbearia.dias_fechados'), true)) {
            $amanha->addDay();
        }

        $exemplos = [
            // [dia, hora, cliente, profissional, serviço, status]
            [$hoje, '09:00', 0, 0, 2, 'concluido'],
            [$hoje, '10:00', 1, 0, 0, 'agendado'],
            [$hoje, '10:00', 2, 1, 1, 'agendado'],
            [$hoje, '14:30', 3, 2, 0, 'agendado'],
            [$hoje, '16:00', 4, 0, 4, 'agendado'],
            [$amanha, '08:30', 5, 1, 2, 'agendado'],
            [$amanha, '11:00', 0, 2, 3, 'agendado'],
            [$amanha, '15:00', 1, 0, 0, 'agendado'],
        ];

        foreach ($exemplos as [$dia, $hora, $c, $p, $s, $status]) {
            $inicio = Carbon::parse($dia->format('Y-m-d') . ' ' . $hora);
            // Se o horário de hoje já passou e estava como agendado, marca
            // como concluído para a agenda de exemplo fazer sentido.
            if ($status === 'agendado' && $inicio->isPast()) {
                $status = 'concluido';
            }
            Agendamento::create([
                'cliente_id' => $clientes[$c]->id,
                'profissional_id' => $profissionais[$p]->id,
                'servico_id' => $servicos[$s]->id,
                'inicio' => $inicio,
                'fim' => $inicio->copy()->addMinutes($servicos[$s]->duracao_minutos),
                'status' => $status,
            ]);
        }
    }
}
