<?php

namespace App\Http\Requests;

use App\Models\Agendamento;
use App\Models\Servico;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AgendamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // a rota já exige login
    }

    public function rules(): array
    {
        return [
            'cliente_id' => ['nullable', 'exists:clientes,id'],
            'cliente_nome' => ['required_without:cliente_id', 'nullable', 'string', 'max:120'],
            'cliente_telefone' => ['nullable', 'string', 'max:20'],
            // Desativado não recebe agendamento novo, nem forçando o POST.
            'profissional_id' => ['required', Rule::exists('profissionais', 'id')->where('ativo', true)],
            'servico_id' => ['required', Rule::exists('servicos', 'id')->where('ativo', true)],
            'data' => ['required', 'date_format:Y-m-d'],
            'hora' => ['required', 'date_format:H:i'],
            'observacao' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'cliente_nome.required_without' => 'Escolha um cliente ou digite o nome do cliente novo.',
            'profissional_id.required' => 'Escolha o profissional.',
            'servico_id.required' => 'Escolha o serviço.',
            'data.required' => 'Escolha o dia.',
            'hora.required' => 'Escolha o horário.',
        ];
    }

    public function inicio(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i', $this->input('data') . ' ' . $this->input('hora'));
    }

    public function fim(): Carbon
    {
        $servico = Servico::findOrFail($this->input('servico_id'));

        return $this->inicio()->addMinutes($servico->duracao_minutos);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $inicio = $this->inicio();
            $fim = $this->fim();

            if ($inicio->isPast()) {
                $validator->errors()->add('hora', 'Esse horário já passou. Escolha um horário daqui pra frente.');

                return;
            }

            if (in_array($inicio->dayOfWeek, config('barbearia.dias_fechados'), true)) {
                $validator->errors()->add('data', 'A barbearia não abre nesse dia da semana.');

                return;
            }

            $abre = $inicio->copy()->setTimeFromTimeString(config('barbearia.abre'));
            $fecha = $inicio->copy()->setTimeFromTimeString(config('barbearia.fecha'));
            if ($inicio->lt($abre) || $fim->gt($fecha)) {
                $validator->errors()->add('hora', sprintf(
                    'Fora do horário de funcionamento (%s às %s). Esse serviço terminaria às %s.',
                    config('barbearia.abre'),
                    config('barbearia.fecha'),
                    $fim->format('H:i')
                ));

                return;
            }

            if (Agendamento::temConflito((int) $this->input('profissional_id'), $inicio, $fim)) {
                $validator->errors()->add('hora', 'Esse profissional já tem atendimento nesse horário. Escolha outro horário ou outro profissional.');
            }
        });
    }
}
