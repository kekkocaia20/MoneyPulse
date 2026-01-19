<?php
session_start([
    'cookie_httponly' => true,
    'use_strict_mode' => true,
    'cookie_secure' => true
]);

require __DIR__ . '/config.php';

$error = "";

// Se già loggato, vai alla dashboard
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';

    // ✅ Prendi anche l'id dalla tabella user
    $stmt = $pdo->prepare("SELECT id, username, password_hash FROM user WHERE username = :username");
    $stmt->execute([':username' => $user]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    // Debug temporaneo (se vuoi vedere cosa arriva)
    // var_dump($admin); exit;

    if ($admin && password_verify($pass, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['user_id'] = $admin['id']; // ✅ Ora viene salvato davvero
        $_SESSION['username'] = $admin['username'];
        header('Location: index.php');
        exit;
    } else {
        $error = "Username o password errati";
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - MoneyPulse</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="img/logo.png">
    <link rel="apple-touch-icon" href="img/logo.png">
    <link rel="icon" sizes="192x192" href="img/logo.png">
    <link rel="icon" sizes="512x512" href="img/logo.png">
    <link rel="stylesheet" href="css/login.css">
</head>
<body>
<div class="container">
    <div class="logo-container">
        <img src="img/logo.png" alt="MoneyPulse Logo" class="logo-img">
    </div>

    <h1>Benvenuto su <span>MoneyPulse</span></h1>

    <form method="post" class="mx-auto" onsubmit="showLoader()">
        <div class="mb-3">
            <label for="username" class="form-label">Username</label>
            <input type="text" id="username" name="username" class="form-control" required>
        </div>

        <div class="mb-3 position-relative">
            <label for="password" class="form-label">Password</label>
            <div class="password-wrapper">
                <input type="password" id="password" name="password" class="form-control" required>
                <span class="toggle-password" onclick="togglePassword()">
                    <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                </span>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100">Accedi</button>
        <div class="loader" id="loader"></div>
        <?php if ($error): ?>
        <div class="alert alert-danger mt-3"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
    </form>
</div>

<script>
function showLoader() {
    const loader = document.getElementById('loader');
    loader.classList.add('active');

    const button = document.querySelector('button[type="submit"]');
    button.disabled = true;
    button.innerText = "Accesso in corso...";
}

function togglePassword() {
    const passwordField = document.getElementById("password");
    const eyeIcon = document.getElementById("eye-icon");
    
    if (passwordField.type === "password") {
        passwordField.type = "text";
        eyeIcon.innerHTML = `
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7
                   0.518-1.651 1.481-3.114 2.764-4.243M15 12a3 3 0 00-3-3m0 0a3 3 0 00-3 3m6 0
                   a3 3 0 01-3 3m9.364 1.364L4.636 4.636" />`;
    } else {
        passwordField.type = "password";
        eyeIcon.innerHTML = `
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M2.458 12C3.732 7.943 7.523 5 12 5
                   c4.478 0 8.268 2.943 9.542 7
                   -1.274 4.057-5.064 7-9.542 7
                   -4.477 0-8.268-2.943-9.542-7z" />`;
    }
}
</script>
</body>
</html>




