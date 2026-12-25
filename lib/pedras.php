<?php
// lib/pedras.php - pedras do desempate.

// Sorteia $quantidade pedras DISTINTAS entre 1 e 75 (sem reposicao), para nunca haver empate de pedras.
function gerar_pedras_distintas($quantidade)
{
    $quantidade = max(0, min((int)$quantidade, 75));
    $bolas = range(1, 75);
    // Embaralhamento Fisher-Yates com random_int (criptograficamente seguro).
    for ($i = count($bolas) - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        $tmp = $bolas[$i];
        $bolas[$i] = $bolas[$j];
        $bolas[$j] = $tmp;
    }
    return array_slice($bolas, 0, $quantidade);
}
