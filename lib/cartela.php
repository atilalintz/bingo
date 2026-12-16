<?php
// lib/cartela.php - validacao de cartelas de bingo no servidor.

// Faixa de cada coluna e quantidade de numeros (a N tem 4: o centro e livre).
const CARTELA_COLUNAS = [
    'B' => ['min' => 1,  'max' => 15, 'qtd' => 5],
    'I' => ['min' => 16, 'max' => 30, 'qtd' => 5],
    'N' => ['min' => 31, 'max' => 45, 'qtd' => 4],
    'G' => ['min' => 46, 'max' => 60, 'qtd' => 5],
    'O' => ['min' => 61, 'max' => 75, 'qtd' => 5],
];

// Recebe o texto JSON da cartela. Devolve o JSON limpo e ordenado (string)
// se for uma cartela valida, ou null se nao for.
function validar_cartela($texto)
{
    if (!is_string($texto) || $texto === '' || strlen($texto) > 2000) {
        return null;
    }

    $dados = json_decode($texto, true);
    if (!is_array($dados)) {
        return null;
    }

    // Exatamente as 5 colunas B, I, N, G, O (nem a mais, nem a menos).
    if (count($dados) !== count(CARTELA_COLUNAS)) {
        return null;
    }

    $limpa = [];
    foreach (CARTELA_COLUNAS as $letra => $regra) {
        if (!isset($dados[$letra]) || !is_array($dados[$letra])) {
            return null;
        }

        $valores = array_values($dados[$letra]);
        if (count($valores) !== $regra['qtd']) {
            return null;
        }

        $inteiros = [];
        foreach ($valores as $v) {
            // Aceita inteiro ou texto so com digitos ("12"); recusa decimal, null, letras etc.
            if (is_string($v) && preg_match('/^[0-9]{1,2}$/', $v)) {
                $v = (int)$v;
            }
            if (!is_int($v) || $v < $regra['min'] || $v > $regra['max']) {
                return null;
            }
            $inteiros[] = $v;
        }

        // Sem numero repetido na mesma coluna.
        if (count(array_unique($inteiros)) !== count($inteiros)) {
            return null;
        }

        sort($inteiros, SORT_NUMERIC);
        $limpa[$letra] = $inteiros;
    }

    return json_encode($limpa);
}
