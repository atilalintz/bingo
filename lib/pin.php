<?php
// lib/pin.php - PIN de 4 digitos para reconectar com o mesmo apelido.

const PIN_MAX_TENTATIVAS = 5;
const PIN_BLOQUEIO_MINUTOS = 5;

// Exatamente 4 digitos, em texto. (\z: fim absoluto, nao aceita quebra de linha no fim.)
function pin_formato_valido($pin)
{
    return is_string($pin) && preg_match('/^[0-9]{4}\z/', $pin) === 1;
}

// O PIN nunca e guardado em texto: so o hash.
function pin_gerar_hash($pin)
{
    return password_hash($pin, PASSWORD_DEFAULT);
}

// Confere o PIN de um jogador que ja existe.
// $jogador: linha com id, pin_hash, pin_tentativas e bloqueado (1 se ainda bloqueado).
// Deve ser chamada dentro de uma transacao, com a linha lida com FOR UPDATE.
// Devolve 'ok', 'errado' ou 'bloqueado'.
function pin_conferir(PDO $pdo, $jogador, $pin)
{
    // Bloqueado por excesso de tentativas: recusa sem nem olhar o PIN.
    if (!empty($jogador->bloqueado)) {
        return 'bloqueado';
    }

    // Sem PIN gravado (host ou jogador antigo): ninguem pode assumir este apelido.
    $hash = $jogador->pin_hash;
    $confere = ($hash !== null && $hash !== '' && password_verify((string)$pin, $hash));

    if ($confere) {
        $pdo->prepare("UPDATE jogadores SET pin_tentativas = 0, pin_bloqueado_ate = NULL WHERE id = ?")
            ->execute([$jogador->id]);
        return 'ok';
    }

    // PIN errado: conta o erro; ao atingir o limite, bloqueia por alguns minutos.
    $novas = (int)$jogador->pin_tentativas + 1;
    if ($novas >= PIN_MAX_TENTATIVAS) {
        $pdo->prepare("UPDATE jogadores SET pin_tentativas = ?, pin_bloqueado_ate = DATE_ADD(NOW(), INTERVAL " . (int)PIN_BLOQUEIO_MINUTOS . " MINUTE) WHERE id = ?")
            ->execute([$novas, $jogador->id]);
    } else {
        $pdo->prepare("UPDATE jogadores SET pin_tentativas = ? WHERE id = ?")
            ->execute([$novas, $jogador->id]);
    }
    return 'errado';
}

// Lancada quando o PIN esta errado ou o apelido esta bloqueado (o contador ja foi gravado).
class PinRecusadoException extends Exception {}
