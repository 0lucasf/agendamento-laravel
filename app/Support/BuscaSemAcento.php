<?php

namespace App\Support;

/**
 * Busca de texto sem diferenciar acento nem caixa: quem digita "joao"
 * encontra "João" e quem digita "cafe" encontra "Café".
 *
 * Como funciona: a coluna de busca (nome_busca/descricao_busca) guarda
 * o texto já normalizado por normalizar(), mantida pelo mutator do
 * model e preenchida nas linhas antigas pela migration. A consulta
 * normaliza o termo do mesmo jeito e usa INSTR (contém), que existe
 * igual no SQLite e no MySQL/MariaDB e trata % e _ como texto comum,
 * não curinga — buscar "%" não lista a tabela inteira.
 */
final class BuscaSemAcento
{
    /** @var array<string, string> */
    private const MAPA = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a',
        'Á' => 'a', 'À' => 'a', 'Â' => 'a', 'Ã' => 'a', 'Ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'É' => 'e', 'È' => 'e', 'Ê' => 'e', 'Ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'Í' => 'i', 'Ì' => 'i', 'Î' => 'i', 'Ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'Ó' => 'o', 'Ò' => 'o', 'Ô' => 'o', 'Õ' => 'o', 'Ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'Ú' => 'u', 'Ù' => 'u', 'Û' => 'u', 'Ü' => 'u',
        'ç' => 'c', 'Ç' => 'c', 'ñ' => 'n', 'Ñ' => 'n',
        'ý' => 'y', 'ÿ' => 'y', 'Ý' => 'y',
    ];

    public static function normalizar(string $texto): string
    {
        return mb_strtolower(strtr($texto, self::MAPA));
    }

    /**
     * Condição SQL "coluna normalizada contém o termo".
     * $coluna é sempre um nome fixo escrito no código; o termo vai
     * como binding, nunca interpolado.
     *
     * @return array{0: string, 1: string} [sql, termo normalizado]
     */
    public static function contem(string $coluna, string $termo): array
    {
        return ["INSTR({$coluna}, ?) > 0", self::normalizar($termo)];
    }
}
