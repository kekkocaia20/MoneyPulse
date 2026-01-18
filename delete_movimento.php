<?php
session_start();
require __DIR__ . '/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = intval($_POST['id']);
    $user_id = $_SESSION['user_id'];

    // ✅ Elimina solo se il movimento appartiene a quell’utente
    $stmt = $pdo->prepare("DELETE FROM movimenti WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $id, ':uid' => $user_id]);

    $_SESSION['msg_success'] = "✅ Movimento eliminato con successo!";
}
header('Location: index.php');
exit;
?>
