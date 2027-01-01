<?php

namespace App\Models;

use App\Support\BuscaSemAcento;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    use HasFactory;

    protected $fillable = ['nome', 'telefone', 'observacao'];

    protected $hidden = ['nome_busca'];

    /** Mantém nome_busca sincronizado sempre que o nome muda. */
    protected function nome(): Attribute
    {
        return Attribute::set(fn ($valor) => [
            'nome' => $valor,
            'nome_busca' => BuscaSemAcento::normalizar((string) $valor),
        ]);
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class);
    }
}
