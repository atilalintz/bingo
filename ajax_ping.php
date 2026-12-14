<?php
// ajax_ping.php
require_once 'config/db.php';
session_start();
if (isset($_SESSION['usuario_id'])) {
    $pdo->prepare("UPDATE jogadores SET ultima_atividade = NOW() WHERE id = ?")
        ->execute([$_SESSION['usuario_id']]);
}
