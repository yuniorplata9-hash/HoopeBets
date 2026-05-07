<?php
redirigirSiNoLogueado();
$saldo_actual = getSaldoActual($_SESSION['usuario_id']);
$_SESSION['saldo'] = $saldo_actual;
$pagina_actual = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HoopBets - <?= ucfirst($pagina_actual) ?></title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="app-wrapper">
    <!-- SIDEBAR -->
    <nav class="sidebar">
        <div class="sidebar-logo">
            <span class="logo-icon">🏀</span>
            <span class="logo-text">HoopBets</span>
        </div>
        <div class="sidebar-balance">
            <div class="balance-label">Saldo disponible</div>
            <div class="balance-amount">$<?= number_format($saldo_actual, 2) ?></div>
        </div>
        <ul class="sidebar-nav">
            <li><a href="dashboard.php" class="<?= $pagina_actual==='dashboard'?'active':'' ?>">
                <span class="nav-icon">🏠</span> Inicio
            </a></li>
            <li><a href="partidos.php" class="<?= $pagina_actual==='partidos'?'active':'' ?>">
                <span class="nav-icon">🏀</span> Partidos
            </a></li>
            <li><a href="mis-apuestas.php" class="<?= $pagina_actual==='mis-apuestas'?'active':'' ?>">
                <span class="nav-icon">🎯</span> Mis Apuestas
            </a></li>
            <li><a href="configuracion.php" class="<?= $pagina_actual==='configuracion'?'active':'' ?>">
                <span class="nav-icon">⚙️</span> Configuración
            </a></li>
        </ul>
        <div class="sidebar-footer">
            <div class="user-info-mini">
                <span class="user-avatar-mini">👤</span>
                <span><?= htmlspecialchars($_SESSION['usuario']) ?></span>
            </div>
            <a href="logout.php" class="btn-logout">Salir</a>
        </div>
    </nav>

    <!-- MAIN CONTENT -->
    <main class="main-content">
