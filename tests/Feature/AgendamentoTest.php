<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\Profissional;
use App\Models\Servico;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgendamentoTest extends TestCase
{
    use RefreshDatabase;

    private User $dono;

    private Profissional $rafael;

    private Profissional $diego;

    private Servico $corte;      // 40 min

    private Servico $corteBarba; // 60 min

    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        // Segunda-feira, 10h da manhã: dentro do funcionamento, sem domingo
        // no caminho e com a semana inteira pela frente.
        $this->travelTo(Carbon::create(2026, 12, 14, 10, 0));

        $this->dono = User::factory()->create();
        $this->rafael = Profissional::factory()->create(['nome' => 'Rafael']);
        $this->diego = Profissional::factory()->create(['nome' => 'Diego']);
        $this->corte = Servico::factory()->create(['nome' => 'Corte', 'duracao_minutos' => 40, 'preco' => 35]);
        $this->corteBarba = Servico::factory()->create(['nome' => 'Corte + Barba', 'duracao_minutos' => 60, 'preco' => 55]);
        $this->cliente = Cliente::factory()->create(['nome' => 'João Pedro']);
    }

    private function dados(array $extra = []): array
    {
        return array_merge([
            'cliente_id' => $this->cliente->id,
            'profissional_id' => $this->rafael->id,
            'servico_id' => $this->corte->id,
            'data' => '2026-12-15', // terça
            'hora' => '10:00',
        ], $extra);
    }

    public function test_sem_login_nao_ve_a_agenda(): void
    {
        $this->get(route('agenda'))->assertRedirect(route('login'));
    }

    public function test_login_com_senha_errada_nao_entra(): void
    {
        $this->post(route('login'), ['email' => $this->dono->email, 'password' => 'errada'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_marca_agendamento_e_calcula_o_fim_pela_duracao(): void
    {
        $this->actingAs($this->dono)
            ->post(route('agendamentos.store'), $this->dados())
            ->assertRedirect(route('agenda', ['data' => '2026-12-15']));

        $agendamento = Agendamento::first();
        $this->assertSame('2026-12-15 10:00', $agendamento->inicio->format('Y-m-d H:i'));
        $this->assertSame('2026-12-15 10:40', $agendamento->fim->format('Y-m-d H:i'));
        $this->assertSame('agendado', $agendamento->status);
    }

    public function test_cliente_novo_e_cadastrado_junto_com_o_agendamento(): void
    {
        $this->actingAs($this->dono)->post(route('agendamentos.store'), $this->dados([
            'cliente_id' => null,
            'cliente_nome' => 'Cliente Novo',
            'cliente_telefone' => '(87) 98123-4567',
        ]))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('clientes', ['nome' => 'Cliente Novo', 'telefone' => '(87) 98123-4567']);
        $this->assertSame(1, Agendamento::count());
    }

    public function test_nao_marca_dois_atendimentos_batendo_no_mesmo_profissional(): void
    {
        $this->actingAs($this->dono)->post(route('agendamentos.store'), $this->dados());

        // 10:30 ainda está dentro do corte das 10:00–10:40
        $this->actingAs($this->dono)
            ->post(route('agendamentos.store'), $this->dados(['hora' => '10:30']))
            ->assertSessionHasErrors('hora');

        $this->assertSame(1, Agendamento::count());
    }

    public function test_servico_longo_tambem_bloqueia_o_horario_seguinte(): void
    {
        // Corte + Barba das 10:00 às 11:00
        $this->actingAs($this->dono)->post(route('agendamentos.store'), $this->dados([
            'servico_id' => $this->corteBarba->id,
        ]));

        $this->actingAs($this->dono)
            ->post(route('agendamentos.store'), $this->dados(['hora' => '10:45']))
            ->assertSessionHasErrors('hora');
    }

    public function test_encostar_no_fim_do_outro_pode(): void
    {
        $this->actingAs($this->dono)->post(route('agendamentos.store'), $this->dados());

        // Um termina 10:40, o próximo começa 10:40
        $this->actingAs($this->dono)
            ->post(route('agendamentos.store'), $this->dados(['hora' => '10:40']))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Agendamento::count());
    }

    public function test_outro_profissional_pode_atender_no_mesmo_horario(): void
    {
        $this->actingAs($this->dono)->post(route('agendamentos.store'), $this->dados());

        $this->actingAs($this->dono)
            ->post(route('agendamentos.store'), $this->dados(['profissional_id' => $this->diego->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Agendamento::count());
    }

    public function test_nao_agenda_no_passado(): void
    {
        $this->actingAs($this->dono)
            ->post(route('agendamentos.store'), $this->dados(['data' => '2026-12-14', 'hora' => '09:00']))
            ->assertSessionHasErrors('hora');

        $this->assertSame(0, Agendamento::count());
    }

    public function test_nao_agenda_no_domingo(): void
    {
        // 20/12/2026 é domingo
        $this->actingAs($this->dono)
            ->post(route('agendamentos.store'), $this->dados(['data' => '2026-12-20']))
            ->assertSessionHasErrors('data');
    }

    public function test_nao_agenda_terminando_depois_do_fechamento(): void
    {
        // Corte + Barba às 18:30 terminaria 19:30, mas fecha 19:00
        $this->actingAs($this->dono)
            ->post(route('agendamentos.store'), $this->dados([
                'servico_id' => $this->corteBarba->id,
                'hora' => '18:30',
            ]))
            ->assertSessionHasErrors('hora');
    }

    public function test_cancelar_libera_o_horario(): void
    {
        $this->actingAs($this->dono)->post(route('agendamentos.store'), $this->dados());
        $agendamento = Agendamento::first();

        $this->actingAs($this->dono)
            ->post(route('agendamentos.status', $agendamento), ['status' => 'cancelado'])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->dono)
            ->post(route('agendamentos.store'), $this->dados())
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Agendamento::count());
    }

    public function test_concluir_muda_o_status(): void
    {
        $this->actingAs($this->dono)->post(route('agendamentos.store'), $this->dados());
        $agendamento = Agendamento::first();

        $this->actingAs($this->dono)
            ->post(route('agendamentos.status', $agendamento), ['status' => 'concluido']);

        $this->assertSame('concluido', $agendamento->fresh()->status);
    }

    public function test_horarios_livres_escondem_os_ocupados_e_os_que_ja_passaram(): void
    {
        $this->actingAs($this->dono)->post(route('agendamentos.store'), $this->dados());

        $livres = Agendamento::horariosLivres(
            $this->rafael->id,
            $this->corte,
            Carbon::create(2026, 12, 15)
        );

        $this->assertNotContains('10:00', $livres); // ocupado
        $this->assertNotContains('10:30', $livres); // bateria com o corte
        $this->assertContains('11:00', $livres);
        $this->assertContains('08:00', $livres);
        // Último início possível: 18:30 terminaria 19:10, então não entra
        $this->assertNotContains('18:30', $livres);
        $this->assertContains('18:00', $livres);
    }

    public function test_agenda_do_dia_mostra_os_atendimentos(): void
    {
        $this->actingAs($this->dono)->post(route('agendamentos.store'), $this->dados());

        $this->actingAs($this->dono)
            ->get(route('agenda', ['data' => '2026-12-15']))
            ->assertOk()
            ->assertSee('João Pedro')
            ->assertSee('Rafael');
    }

    public function test_preco_do_servico_aceita_virgula_e_ponto(): void
    {
        $this->actingAs($this->dono)->post(route('servicos.store'), [
            'nome' => 'Barba desenhada', 'duracao_minutos' => 30, 'preco' => '28,50',
        ])->assertSessionHasNoErrors();
        $this->assertSame('28.50', Servico::where('nome', 'Barba desenhada')->first()->preco);

        $this->actingAs($this->dono)->post(route('servicos.store'), [
            'nome' => 'Navalhado', 'duracao_minutos' => 30, 'preco' => '32.00',
        ])->assertSessionHasNoErrors();
        $this->assertSame('32.00', Servico::where('nome', 'Navalhado')->first()->preco);
    }

    public function test_reabrir_cancelado_nao_bate_com_quem_ocupou_o_horario(): void
    {
        $this->actingAs($this->dono)->post(route('agendamentos.store'), $this->dados());
        $primeiro = Agendamento::first();
        $this->actingAs($this->dono)
            ->post(route('agendamentos.status', $primeiro), ['status' => 'cancelado']);
        // Outro cliente pega o horário liberado
        $this->actingAs($this->dono)->post(route('agendamentos.store'), $this->dados());

        $this->actingAs($this->dono)
            ->post(route('agendamentos.status', $primeiro), ['status' => 'agendado'])
            ->assertSessionHas('erro');

        $this->assertSame('cancelado', $primeiro->fresh()->status);
        $this->assertSame(1, Agendamento::where('status', 'agendado')->count());
    }

    public function test_profissional_ou_servico_desativado_nao_recebe_agendamento(): void
    {
        $this->rafael->update(['ativo' => false]);
        $this->actingAs($this->dono)
            ->post(route('agendamentos.store'), $this->dados())
            ->assertSessionHasErrors('profissional_id');

        $this->rafael->update(['ativo' => true]);
        $this->corte->update(['ativo' => false]);
        $this->actingAs($this->dono)
            ->post(route('agendamentos.store'), $this->dados())
            ->assertSessionHasErrors('servico_id');

        $this->assertSame(0, Agendamento::count());
    }

    public function test_agenda_com_data_errada_na_url_mostra_hoje(): void
    {
        $this->actingAs($this->dono)->get(route('agenda', ['data' => 'lixo']))->assertOk();
        $this->actingAs($this->dono)->get(route('agenda', ['data' => '2026-02-30']))->assertOk();
        $this->actingAs($this->dono)->get(route('agendamentos.create', ['data' => 'lixo']))->assertOk();
    }

    public function test_preco_com_tres_casas_e_recusado(): void
    {
        $this->actingAs($this->dono)->post(route('servicos.store'), [
            'nome' => 'Teste', 'duracao_minutos' => 30, 'preco' => '35,005',
        ])->assertSessionHasErrors('preco');
        $this->assertDatabaseMissing('servicos', ['nome' => 'Teste']);
    }

    public function test_preco_com_milhar_malformado_e_recusado(): void
    {
        // "1.2.3,45" não é milhar de verdade: recusar em vez de gravar 123,45.
        foreach (['1.2.3,45', '12.34,56'] as $preco) {
            $this->actingAs($this->dono)->post(route('servicos.store'), [
                'nome' => 'Malformado', 'duracao_minutos' => 30, 'preco' => $preco,
            ])->assertSessionHasErrors('preco');
        }
        $this->assertDatabaseMissing('servicos', ['nome' => 'Malformado']);

        // Milhar agrupado certo continua aceito.
        $this->actingAs($this->dono)->post(route('servicos.store'), [
            'nome' => 'Pacote completo', 'duracao_minutos' => 30, 'preco' => '1.234,56',
        ])->assertSessionHasNoErrors();
        $this->assertSame('1234.56', Servico::where('nome', 'Pacote completo')->first()->preco);
    }

    public function test_busca_de_cliente_sem_acento_e_sem_curinga(): void
    {
        $this->actingAs($this->dono)->get(route('clientes.index', ['busca' => 'joao']))
            ->assertOk()->assertSee('João Pedro');

        // "%" é texto comum, não curinga que lista todo mundo.
        $this->actingAs($this->dono)->get(route('clientes.index', ['busca' => '%']))
            ->assertOk()->assertDontSee('João Pedro');
    }
}
