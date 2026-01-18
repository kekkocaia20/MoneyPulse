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

$user_id = $_SESSION['user_id'];

// Query riepilogo Entrate / Uscite
$stmt = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN tipo = 'Movimento in Entrata' THEN importo ELSE 0 END) AS entrate,
        SUM(CASE WHEN tipo = 'Movimento in Uscita' THEN importo ELSE 0 END) AS uscite
    FROM movimenti 
    WHERE user_id = :uid
");
$stmt->execute([':uid' => $user_id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

$tot_entrate = $data['entrate'] ?? 0;
$tot_uscite  = $data['uscite'] ?? 0;
$saldo       = $tot_entrate - $tot_uscite;

// Ultimi 10 movimenti
$stmt2 = $pdo->prepare("
    SELECT * FROM movimenti 
    WHERE user_id = :uid 
    ORDER BY data_movimento DESC 
    LIMIT 10
");
$stmt2->execute([':uid' => $user_id]);
$movimenti = $stmt2->fetchAll(PDO::FETCH_ASSOC);

// 📈 Andamento Totale per Mese (Entrate e Uscite)
$stmt3 = $pdo->prepare("
    SELECT 
        DATE_FORMAT(data_movimento, '%Y-%m') AS mese,
        SUM(CASE WHEN tipo = 'Movimento in Entrata' THEN importo ELSE 0 END) AS entrate_mese,
        SUM(CASE WHEN tipo = 'Movimento in Uscita' THEN importo ELSE 0 END) AS uscite_mese
    FROM movimenti
    WHERE user_id = :uid
    GROUP BY DATE_FORMAT(data_movimento, '%Y-%m')
    ORDER BY mese ASC
");
$stmt3->execute([':uid' => $user_id]);
$andamento_mensile_raw = $stmt3->fetchAll(PDO::FETCH_ASSOC);

$mesi = [];
$entrate_mensili = [];
$uscite_mensili = [];
foreach ($andamento_mensile_raw as $riga) {
    $mesi[] = date("M Y", strtotime($riga['mese'] . "-01")); // es: "Gen 2025"
    $entrate_mensili[] = (float)$riga['entrate_mese'];
    $uscite_mensili[] = (float)$riga['uscite_mese'];
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - MoneyPulse</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="css/dashboard.css">
  <link rel="icon" type="image/png" href="img/logo.png">
  <link rel="apple-touch-icon" href="img/logo.png">
  <link rel="icon" sizes="192x192" href="img/logo.png">
  <link rel="icon" sizes="512x512" href="img/logo.png">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
  
<!-- Navbar -->
<nav class="navbar px-3" style="background: var(--gradient);">
  <div class="container-fluid d-flex justify-content-between align-items-center">
    <!-- Brand -->
    <a class="navbar-brand fw-bold text-white" href="index.php">MoneyPulse</a>

    <!-- Right side actions -->
    <div class="d-flex align-items-center gap-2">
      <a href="insert.php" class="btn btn-light text-success fw-semibold d-flex align-items-center">
        <i class="bi bi-plus-circle me-1"></i>
        <span class="d-none d-sm-inline">Inserisci Movimento</span>
      </a>

      <a href="logout.php" class="btn btn-outline-light d-flex align-items-center">
        <i class="bi bi-box-arrow-right"></i>
        <span class="d-none d-sm-inline ms-1">Logout</span>
      </a>
    </div>
  </div>
</nav>

<?php if (!empty($_SESSION['msg_success'])): ?>
  <div id="msg-success" class="alert alert-success text-center position-relative">
    <?= $_SESSION['msg_success']; unset($_SESSION['msg_success']); ?>
  </div>

  <script>
    // Dopo 10 secondi (10000 ms), il messaggio svanisce dolcemente
    setTimeout(() => {
      const msg = document.getElementById('msg-success');
      if (msg) {
        msg.style.transition = "opacity 0.8s ease";
        msg.style.opacity = "0";
        setTimeout(() => msg.remove(), 800); // Rimuove l’elemento dopo la transizione
      }
    }, 10000);
  </script>
<?php endif; ?>

<div class="welcome-box text-center my-4">
  <h4 class="fw-semibold text-secondary mb-1">
    👋 Ciao <?= htmlspecialchars($_SESSION['username']) ?>!
  </h4>
  <p class="text-muted fs-6">
    Ecco il tuo resoconto finanziario aggiornato.
  </p>
</div>


<div class="container my-5">

  <!-- Sezione Riepilogo -->
  <div class="row g-4 mb-4">
    <div class="col-md-4">
      <div class="card-info bg-gradient-1 shadow">
        <h5>Entrate Totali</h5>
        <h2>€ <?= number_format($tot_entrate, 2, ',', '.') ?></h2>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card-info bg-gradient-2 shadow">
        <h5>Uscite Totali</h5>
        <h2>€ <?= number_format($tot_uscite, 2, ',', '.') ?></h2>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card-info bg-gradient-3 shadow">
        <h5>Saldo Totale</h5>
        <h2>€ <?= number_format($saldo, 2, ',', '.') ?></h2>
      </div>
    </div>
  </div>

  <!-- Sezione Grafici: Andamento Mensile (Full Width) -->
  <div class="row g-4 mb-5">
    <div class="col-lg-12">
      <div class="card p-4 shadow-sm" style="border-radius: var(--radius-lg); background: var(--card-bg);">
        <h5 class="mb-3 text-center fw-semibold">Andamento Mensile</h5>
        <canvas id="chartAndamentoMensile"></canvas>
      </div>
    </div>
  </div>

<!-- Ultimi Movimenti -->
<div class="card p-4 shadow-sm" style="border-radius: var(--radius-lg); background: var(--card-bg);">
    <h5 class="mb-3 fw-semibold">Ultimi Movimenti</h5>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead class="table-light">
          <tr>
            <th>Data</th>
            <th>Tipo</th>
            <th>Categoria</th>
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

<script>
const ctxAndamento = document.getElementById('chartAndamentoMensile').getContext('2d');
const gradientEntrate = ctxAndamento.createLinearGradient(0, 0, 0, 400);
gradientEntrate.addColorStop(0, '#00bfa6');
gradientEntrate.addColorStop(1, '#b2f5ea');

const gradientUscite = ctxAndamento.createLinearGradient(0, 0, 0, 400);
gradientUscite.addColorStop(0, '#ef4444');
gradientUscite.addColorStop(1, '#fecaca');

new Chart(ctxAndamento, {
  type: 'bar',
  data: {
    labels: <?= json_encode($mesi) ?>,
    datasets: [
      {
        label: 'Entrate',
        data: <?= json_encode($entrate_mensili) ?>,
        backgroundColor: gradientEntrate,
        borderRadius: 8,
      },
      {
        label: 'Uscite',
        data: <?= json_encode($uscite_mensili) ?>,
        backgroundColor: gradientUscite,
        borderRadius: 8,
      }
    ]
  },
  options: {
    responsive: true,
    plugins: {
      legend: {
        position: 'top',
        labels: { color: '#374151' }
      },
      tooltip: {
        backgroundColor: '#fff',
        titleColor: '#111',
        bodyColor: '#111',
        borderColor: '#ddd',
        borderWidth: 1,
      }
    },
    scales: {
      y: { grid: { color: '#e5e7eb' }, ticks: { color: '#4b5563' } },
      x: { grid: { display: false }, ticks: { color: '#4b5563' } }
    }
  }
});
// Aumenta l'altezza del canvas per il grafico a larghezza intera
document.getElementById('chartAndamentoMensile').style.height = '350px';
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Footer -->
<footer class="footer mt-5 py-3 text-center" style="background: var(--gradient);">
  <div class="container">
    <a href="table.php" class="btn btn-view-all">
      <i class="bi bi-list-ul me-1"></i> Visualizza tutti i movimenti
    </a>
    <p class="mt-3 text-muted small mb-0">
      © <?= date('Y') ?> MoneyPulse · Tutti i diritti riservati
    </p>
  </div>
</footer>
</body>
</html>


