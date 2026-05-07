<?php
require_once '../includes/config.php';
require_once '../includes/header.php';

$conn = conectar();
$uid = $_SESSION['usuario_id'];
$user = $conn->query("SELECT * FROM usuarios WHERE id = $uid")->fetch_assoc();

$msg = '';
$msg_tipo = '';
$tab = $_GET['tab'] ?? 'perfil';

// Cambiar contraseña
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_password'])) {
    $actual = $_POST['password_actual'];
    $nueva = $_POST['password_nueva'];
    $confirmar = $_POST['confirmar_nueva'];
    if (!password_verify($actual, $user['password'])) {
        $msg = 'La contraseña actual no es correcta.';
        $msg_tipo = 'error';
    } elseif (strlen($nueva) < 6) {
        $msg = 'La nueva contraseña debe tener mínimo 6 caracteres.';
        $msg_tipo = 'error';
    } elseif ($nueva !== $confirmar) {
        $msg = 'Las contraseñas nuevas no coinciden.';
        $msg_tipo = 'error';
    } else {
        $hash = password_hash($nueva, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hash, $uid);
        $stmt->execute();
        $msg = '¡Contraseña actualizada exitosamente!';
        $msg_tipo = 'success';
    }
    $tab = 'password';
}

// Solicitar recarga
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['solicitar_recarga'])) {
    $monto = (float)$_POST['monto_recarga'];
    $metodo = htmlspecialchars($_POST['metodo']);
    if ($monto < 10) {
        $msg = 'El monto mínimo de recarga es $10.';
        $msg_tipo = 'error';
    } else {
        $stmt = $conn->prepare("INSERT INTO recargas (usuario_id, monto, metodo) VALUES (?, ?, ?)");
        $stmt->bind_param("ids", $uid, $monto, $metodo);
        $stmt->execute();
        $msg = "¡Solicitud de recarga por $" . number_format($monto, 2) . " enviada! Un representante la procesará pronto.";
        $msg_tipo = 'success';
    }
    $tab = 'recargar';
}

// Enviar mensaje
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_mensaje'])) {
    $asunto = htmlspecialchars(trim($_POST['asunto']));
    $mensaje = htmlspecialchars(trim($_POST['mensaje']));
    if (strlen($asunto) < 3 || strlen($mensaje) < 10) {
        $msg = 'Por favor completa todos los campos correctamente.';
        $msg_tipo = 'error';
    } else {
        $stmt = $conn->prepare("INSERT INTO mensajes (usuario_id, asunto, mensaje) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $uid, $asunto, $mensaje);
        $stmt->execute();
        $msg = '¡Mensaje enviado! Un representante te responderá pronto.';
        $msg_tipo = 'success';
    }
    $tab = 'soporte';
}

// Historial recargas
$recargas = $conn->query("SELECT * FROM recargas WHERE usuario_id = $uid ORDER BY fecha DESC LIMIT 10");
$conn->close();
?>

<div class="page-header">
    <h1>⚙️ Configuración</h1>
    <p class="page-subtitle">Gestiona tu cuenta</p>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg_tipo ?>"><?= $msg ?></div>
<?php endif; ?>

<!-- TABS -->
<div class="config-tabs">
    <a href="?tab=perfil" class="config-tab <?= $tab==='perfil'?'active':'' ?>">👤 Mi Perfil</a>
    <a href="?tab=password" class="config-tab <?= $tab==='password'?'active':'' ?>">🔒 Contraseña</a>
    <a href="?tab=recargar" class="config-tab <?= $tab==='recargar'?'active':'' ?>">💳 Recargar</a>
    <a href="?tab=soporte" class="config-tab <?= $tab==='soporte'?'active':'' ?>">💬 Soporte</a>
</div>

<div class="config-content">

<!-- PERFIL -->
<?php if ($tab === 'perfil'): ?>
<div class="config-section">
    <div class="perfil-card">
        <div class="perfil-avatar">👤</div>
        <div class="perfil-info">
            <h2><?= htmlspecialchars($user['usuario']) ?></h2>
            <p class="text-muted"><?= htmlspecialchars($user['email']) ?></p>
            <p class="text-muted">Miembro desde <?= date('d/m/Y', strtotime($user['fecha_registro'])) ?></p>
        </div>
    </div>
    <div class="perfil-datos">
        <div class="dato-row">
            <span class="dato-label">👤 Usuario</span>
            <span class="dato-valor"><?= htmlspecialchars($user['usuario']) ?></span>
        </div>
        <div class="dato-row">
            <span class="dato-label">📧 Email</span>
            <span class="dato-valor"><?= htmlspecialchars($user['email']) ?></span>
        </div>
        <div class="dato-row">
            <span class="dato-label">💰 Saldo actual</span>
            <span class="dato-valor text-green"><strong>$<?= number_format($user['saldo'], 2) ?></strong></span>
        </div>
        <div class="dato-row">
            <span class="dato-label">📅 Registro</span>
            <span class="dato-valor"><?= date('d/m/Y H:i', strtotime($user['fecha_registro'])) ?></span>
        </div>
    </div>
</div>

<!-- PASSWORD -->
<?php elseif ($tab === 'password'): ?>
<div class="config-section">
    <h3 class="section-sub-title">🔒 Cambiar Contraseña</h3>
    <form method="POST" class="config-form">
        <div class="form-group">
            <label>Contraseña actual</label>
            <input type="password" name="password_actual" placeholder="Tu contraseña actual" required>
        </div>
        <div class="form-group">
            <label>Nueva contraseña</label>
            <input type="password" name="password_nueva" placeholder="Mínimo 6 caracteres" required>
        </div>
        <div class="form-group">
            <label>Confirmar nueva contraseña</label>
            <input type="password" name="confirmar_nueva" placeholder="Repite la nueva contraseña" required>
        </div>
        <button type="submit" name="cambiar_password" class="btn-primary">Actualizar contraseña</button>
    </form>
</div>

<!-- RECARGAR -->
<?php elseif ($tab === 'recargar'): ?>
<div class="config-section">
    <h3 class="section-sub-title">💳 Solicitar Recarga de Saldo</h3>
    <div class="saldo-actual-box">
        <span>Saldo actual:</span>
        <strong class="text-green">$<?= number_format($user['saldo'], 2) ?></strong>
    </div>
    <form method="POST" class="config-form">
        <div class="form-group">
            <label>Monto a recargar ($)</label>
            <input type="number" name="monto_recarga" placeholder="Ej: 50" min="10" step="0.01" required>
        </div>
        <div class="form-group">
            <label>Método de pago</label>
            <select name="metodo">
                <option value="Transferencia bancaria">Transferencia bancaria</option>
                <option value="Efectivo">Efectivo (al representante)</option>
                <option value="Paypal">PayPal</option>
                <option value="Otro">Otro</option>
            </select>
        </div>
        <button type="submit" name="solicitar_recarga" class="btn-primary">Solicitar recarga 💳</button>
        <p class="form-hint">⚠️ Tu solicitud será procesada por un representante en las próximas horas.</p>
    </form>

    <!-- Historial recargas -->
    <?php if ($recargas->num_rows > 0): ?>
    <h4 class="section-sub-title" style="margin-top:2rem">Historial de recargas</h4>
    <div class="table-wrapper">
    <table class="table">
        <thead><tr><th>Fecha</th><th>Monto</th><th>Método</th><th>Estado</th></tr></thead>
        <tbody>
        <?php while ($r = $recargas->fetch_assoc()): ?>
        <tr>
            <td><?= date('d/m/Y H:i', strtotime($r['fecha'])) ?></td>
            <td>$<?= number_format($r['monto'], 2) ?></td>
            <td><?= htmlspecialchars($r['metodo']) ?></td>
            <td><span class="badge <?= $r['estado']==='aprobada'?'badge-green':($r['estado']==='rechazada'?'badge-red':'badge-yellow') ?>">
                <?= ucfirst($r['estado']) ?>
            </span></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<!-- SOPORTE -->
<?php elseif ($tab === 'soporte'): ?>
<div class="config-section">
    <h3 class="section-sub-title">💬 Contactar al Representante</h3>
    <div class="soporte-info">
        <div class="soporte-item">📱 WhatsApp: <strong>+1 (809) 000-0000</strong></div>
        <div class="soporte-item">📧 Email: <strong>soporte@hoopbets.com</strong></div>
        <div class="soporte-item">🕐 Horario: <strong>Lun-Dom 8am - 10pm</strong></div>
    </div>
    <form method="POST" class="config-form">
        <div class="form-group">
            <label>Asunto</label>
            <input type="text" name="asunto" placeholder="Ej: Problema con mi apuesta" required>
        </div>
        <div class="form-group">
            <label>Mensaje</label>
            <textarea name="mensaje" rows="5" placeholder="Describe tu consulta o problema en detalle..." required></textarea>
        </div>
        <button type="submit" name="enviar_mensaje" class="btn-primary">Enviar mensaje 📤</button>
    </form>
</div>
<?php endif; ?>

</div>

<?php require_once '../includes/footer.php'; ?>
