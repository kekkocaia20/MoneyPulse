<?php
session_start();

// ✅ Verifica che l’utente sia loggato
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// ✅ Controlla che l'ID utente sia impostato
if (!isset($_SESSION['user_id'])) {
    die("Errore: ID utente non impostato. Effettua di nuovo il login.");
}

require __DIR__ . '/config.php';

// ✅ Prendi l'ID utente dalla sessione
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tipo = $_POST['tipo'] ?? '';
    $categoria = $_POST['categoria'] ?? '';
    $descrizione = $_POST['descrizione'] ?? '';
    $importo = $_POST['importo'] ?? 0;
    $data_movimento = $_POST['data_movimento'] ?? date('Y-m-d');

    $sql = "INSERT INTO movimenti 
            (user_id, tipo, categoria, descrizione, importo, data_movimento)
            VALUES 
            (:user_id, :tipo, :categoria, :descrizione, :importo, :data_movimento)";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':user_id' => $user_id,
        ':tipo' => $tipo,
        ':categoria' => $categoria,
        ':descrizione' => $descrizione,
        ':importo' => $importo,
        ':data_movimento' => $data_movimento
    ]);

    $_SESSION['msg_success'] = "✅ Movimento registrato con successo!";
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Insert - MoneyPulse</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/insert.css">
    <link rel="icon" type="image/png" href="img/logo.png">
    <link rel="apple-touch-icon" href="img/logo.png">
    <link rel="icon" sizes="192x192" href="img/logo.png">
    <link rel="icon" sizes="512x512" href="img/logo.png">
</head>
<body>
<div class="container">

    <!-- Titolo -->
    <div class="header text-center mb-4">
      <h2 class="title">Inserisci Movimento</h2>
    </div>

  <form action="" method="POST" class="needs-validation" novalidate>
    <div class="mb-3">
      <label for="tipo" class="form-label">Tipo</label>
        <select class="form-select" id="tipo" name="tipo" required>
          <option value="">-- Seleziona il tipo --</option>
          <option value="Movimento in Entrata">Movimento in Entrata</option>
          <option value="Movimento in Uscita">Movimento in Uscita</option>
        </select>
    </div>
    <div class="mb-3">
      <label for="categoria" class="form-label">Categoria</label>
        <select class="form-select" id="categoria" name="categoria" required>
          <option value="">-- Seleziona la categoria --</option>
          <option value="Stipendio">Stipendio</option>
          <option value="Casa">Casa</option>
          <option value="Cibo e Spesa">Cibo e Spesa</option>
          <option value="Trasporti">Trasporti</option>
          <option value="Salute">Salute</option>
          <option value="Istruzione / Formazione">Istruzione / Formazione</option>
          <option value="Tempo libero">Tempo libero</option>
          <option value="Regali / Donazioni">Regali / Donazioni</option>
          <option value="Risparmi / Investimenti">Risparmi / Investimenti</option>
          <option value="Altro">Altro</option>
        </select>
    </div>
    <div class="mb-3">
        <label for="descrizione" class="form-label">Descrizione</label>
        <textarea class="form-control" name="descrizione" id="descrizione" rows="4"></textarea>
    </div>
    <div class="mb-3">
        <label for="importo" class="form-label">Importo</label>
        <input type="number" step="0.01" class="form-control" name="importo" id="importo">
    </div>
    <div class="mb-3">
        <label for="data_movimento" class="form-label">Data Movimento</label>
        <input type="date" class="form-control" name="data_movimento" id="data_movimento" required>
    </div>
    <button type="submit" class="btn btn-primary">Inserisci</button>
  </form>
</div>

</body>
</html>