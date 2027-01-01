<?php

use App\Support\BuscaSemAcento;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            // Nome normalizado (sem acento, minúsculas) para a busca
            // encontrar "João" digitando "joao". Mantido pelo mutator
            // do model Cliente; aqui preenchemos as linhas antigas.
            $table->string('nome_busca')->nullable()->index();
        });

        DB::transaction(function () {
            DB::table('clientes')->orderBy('id')->chunkById(500, function ($clientes) {
                foreach ($clientes as $cliente) {
                    DB::table('clientes')->where('id', $cliente->id)
                        ->update(['nome_busca' => BuscaSemAcento::normalizar($cliente->nome)]);
                }
            });
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->dropIndex(['nome_busca']);
            $table->dropColumn('nome_busca');
        });
    }
};
