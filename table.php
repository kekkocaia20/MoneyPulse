<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
  header('Location: login.php');
  exit;
}

if (!isset($_SESSION['user_id']) || !isset($_SESSION['username'])) {
  die("Errore: sessione non valida. Effettua di nuovo il login.");
}

require __DIR__ . '/config.php';

// Recupera l'ID utente dalla sessione
$user_id = $_SESSION['user_id'];

// Ultimi movimenti (puoi aggiungere LIMIT 10 se vuoi solo i più recenti)
$stmt = $pdo->prepare("
    SELECT * FROM movimenti 
    WHERE user_id = :uid 
    ORDER BY data_movimento DESC
");
$stmt->execute([':uid' => $user_id]);

$movimenti = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="img/logo.png">
    <link rel="apple-touch-icon" href="img/logo.png">
    <link rel="icon" sizes="192x192" href="img/logo.png">
    <link rel="icon" sizes="512x512" href="img/logo.png">
    <link rel="stylesheet" href="css/table.css">
    <title>MoneyPulse - Movimenti</title>
</head>
<body>

<div class="text-center mb-4">
  <a href="index.php" class="btn btn-back">
    <i class="bi bi-arrow-left"></i> Torna alla Dashboard
  </a>
</div>

<div class="card p-4 shadow-sm" style="border-radius: var(--radius-lg); background: var(--card-bg);">
    <h5 class="mb-3 fw-semibold">Movimenti</h5>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead class="table-light">
          <tr>
            <th>Data</th>
            <th>Tipo</th>
            <th>Categoria</th>
            <th>Descrizione</th>
            <th>Importo</th>
            <th>Azioni</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($movimenti)): ?>
            <tr><td colspan="6" class="text-center text-muted">Nessun movimento registrato</td></tr>
          <?php else: ?>
            <?php foreach ($movimenti as $m): ?>
              <tr>
                <td><?= htmlspecialchars($m['data_movimento']) ?></td>
                <td>
                  <span class="badge <?= $m['tipo'] === 'Movimento in Entrata' ? 'bg-success' : 'bg-danger' ?>">
                    <?= htmlspecialchars($m['tipo']) ?>
                  </span>
                </td>
                <td><?= htmlspecialchars($m['categoria']) ?></td>
                <td><?= htmlspecialchars($m['descrizione']) ?></td>
                <td>
                 <strong class="<?= $m['tipo'] === 'Movimento in Entrata' ? 'text-success' : 'text-danger' ?>">
                 <?= $m['tipo'] === 'Movimento in Entrata' ? '+' : '–' ?>
                 <?= number_format($m['importo'], 2, ',', '.') ?> €
                 </strong>
                </td>
                <td>
                <form method="POST" action="delete_movimento.php" onsubmit="return confirm('Sei sicuro di voler eliminare questo movimento?');">
                   <input type="hidden" name="id" value="<?= htmlspecialchars($m['id']) ?>">
                   <button type="submit" class="btn btn-sm btn-danger">Elimina</button>
                </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>