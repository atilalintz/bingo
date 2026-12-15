<?php
// ajax_ping.php
require_once 'config/db.php';
session_start();
if (isset($_SESSION['usuario_id'])) {
    $pdo->prepare("UPDATE jogadores SET ultimo_clique = NOW() WHERE id = ?")
        ->execute([$_SESSION['usuario_id']]);
}
