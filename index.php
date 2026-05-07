<?php
require_once 'includes/config.php';
if (estaLogueado()) {
    header('Location: pages/dashboard.php');
    exit;
}

$error = '';
$success = '';
$modo = isset($_GET['modo']) ? $_GET['modo'] : 'login';

// Procesar login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $usuario = trim($_POST['usuario']);
    $password = $_POST['password'];
    $conn = conectar();
    $stmt = $conn->prepare("SELECT id, usuario, password, saldo FROM usuarios WHERE usuario = ? OR email = ?");
    $stmt->bind_param("ss", $usuario, $usuario);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $conn->close();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['usuario_id'] = $user['id'];
        $_SESSION['usuario'] = $user['usuario'];
        $_SESSION['saldo'] = $user['saldo'];
        header('Location: pages/dashboard.php');
        exit;
    } else {
        $error = 'Usuario o contraseña incorrectos.';
    }
}

// Procesar registro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registro'])) {
    $usuario = trim($_POST['usuario']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirmar = $_POST['confirmar'];
    if (strlen($usuario) < 3) { $error = 'El usuario debe tener al menos 3 caracteres.'; }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $error = 'Email no válido.'; }
    elseif (strlen($password) < 6) { $error = 'La contraseña debe tener al menos 6 caracteres.'; }
    elseif ($password !== $confirmar) { $error = 'Las contraseñas no coinciden.'; }
    else {
        $conn = conectar();
        $check = $conn->prepare("SELECT id FROM usuarios WHERE usuario = ? OR email = ?");
        $check->bind_param("ss", $usuario, $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'El usuario o email ya está registrado.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO usuarios (usuario, email, password, saldo) VALUES (?, ?, ?, 100.00)");
            $stmt->bind_param("sss", $usuario, $email, $hash);
            if ($stmt->execute()) {
                $success = '¡Registro exitoso! Bono de bienvenida: $100. Ya puedes iniciar sesión.';
                $modo = 'login';
            }
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HoopBets - Apuestas de Basketball</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="auth-body">
<div class="auth-container">
    <div class="auth-left">
        <div class="auth-brand">
            <div class="brand-icon">🏀</div>
            <h1>HoopBets</h1>
            <p>La plataforma de apuestas de basketball entre amigos</p>
        </div>
        <div class="auth-stats">
            <div class="stat"><span class="stat-num">NBA</span><span class="stat-label">Liga Principal</span></div>
            <div class="stat"><span class="stat-num">LIVE</span><span class="stat-label">En Vivo</span></div>
            <div class="stat"><span class="stat-num">24/7</span><span class="stat-label">Disponible</span></div>
        </div>
    </div>

    <div class="auth-right">
        <div class="auth-tabs">
            <a href="?modo=login" class="auth-tab <?= $modo==='login' ? 'active' : '' ?>">Iniciar Sesión</a>
            <a href="?modo=registro" class="auth-tab <?= $modo==='registro' ? 'active' : '' ?>">Registrarse</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <?php if ($modo === 'login'): ?>
        <form method="POST" class="auth-form">
            <div class="form-group">
                <label>Usuario o Email</label>
                <input type="text" name="usuario" placeholder="tu_usuario" required>
            </div>
            <div class="form-group">
                <label>Contraseña</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" name="login" class="btn-primary btn-full">Entrar al juego →</button>
            <p class="auth-hint">Usuario demo: <strong></strong> / Contraseña: <strong></strong></p>
        </form>

        <?php else: ?>
        <form method="POST" class="auth-form">
            <div class="form-group">
                <label>Usuario</label>
                <input type="text" name="usuario" placeholder="Ej: jordanfan23" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" placeholder="tu@email.com" required>
            </div>
            <div class="form-group">
                <label>Contraseña</label>
                <input type="password" name="password" placeholder="Mínimo 6 caracteres" required>
            </div>
            <div class="form-group">
                <label>Confirmar Contraseña</label>
                <input type="password" name="confirmar" placeholder="Repite tu contraseña" required>
            </div>
            <button type="submit" name="registro" class="btn-primary btn-full">Crear cuenta gratis 🎉</button>
            <p class="auth-hint">🎁 Bono de bienvenida: $100 al registrarte</p>
        </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
