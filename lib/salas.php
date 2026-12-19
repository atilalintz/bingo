<?php
// lib/salas.php - manutencao automatica das salas.

// Fecha (status 'finalizada') as salas esquecidas: criadas ha mais de $horas horas E sem nenhum
// sinal de vida de jogador nesse periodo. Jogos em andamento nunca casam: os jogadores dao sinal
// de vida a cada segundo (ajax_ping atualiza jogadores.ultimo_clique).
function fechar_salas_inativas(PDO $pdo, $horas = 12)
{
    $horas = (int)$horas;
    try {
        $pdo->exec("UPDATE partidas p
                    SET p.status = 'finalizada'
                    WHERE p.status <> 'finalizada'
                      AND p.criado_em < (NOW() - INTERVAL $horas HOUR)
                      AND NOT EXISTS (
                          SELECT 1 FROM jogadores j
                          WHERE j.partida_id = p.id
                            AND j.ultimo_clique > (NOW() - INTERVAL $horas HOUR)
                      )");
    } catch (Exception $e) {
        // Limpeza oportunista: se falhar, a pagina continua funcionando.
    }
}
