<?php
require_once '../includes/config.php';
require_once '../includes/header.php';

$conn = conectar();
$uid = $_SESSION['usuario_id'];
$msg = '';
$msg_tipo = '';

// Procesar apuesta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apostar'])) {
    $partido_id = (int)$_POST['partido_id'];
    $tipo = $_POST['tipo_apuesta'];
    $monto = (float)$_POST['monto'];
    $cuota = (float)$_POST['cuota'];

    if ($monto < 1) {
        $msg = 'El monto mínimo de apuesta es $1.';
        $msg_tipo = 'error';
    } elseif ($monto > $_SESSION['saldo']) {
        $msg = 'No tienes saldo suficiente. Tu saldo actual es $' . number_format($_SESSION['saldo'], 2);
        $msg_tipo = 'error';
    } else {
        $ganancia = round($monto * $cuota, 2);
        // Verificar que el partido sigue disponible
        $check = $conn->prepare("SELECT estado FROM partidos WHERE id = ? AND estado IN ('proximo','en_vivo')");
        $check->bind_param("i", $partido_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $conn->begin_transaction();
            try {
                $ins = $conn->prepare("INSERT INTO apuestas (usuario_id, partido_id, tipo_apuesta, monto, cuota, ganancia_potencial) VALUES (?,?,?,?,?,?)");
                $ins->bind_param("iisddd", $uid, $partido_id, $tipo, $monto, $cuota, $ganancia);
                $ins->execute();
                $upd = $conn->prepare("UPDATE usuarios SET saldo = saldo - ? WHERE id = ?");
                $upd->bind_param("di", $monto, $uid);
                $upd->execute();
                $conn->commit();
                $_SESSION['saldo'] -= $monto;
                $msg = "¡Apuesta realizada! Ganancia potencial: $" . number_format($ganancia, 2);
                $msg_tipo = 'success';
            } catch (Exception $e) {
                $conn->rollback();
                $msg = 'Error al procesar la apuesta.';
                $msg_tipo = 'error';
            }
        } else {
            $msg = 'Este partido ya no acepta apuestas.';
            $msg_tipo = 'error';
        }
    }
}

$filtro = $_GET['filtro'] ?? 'todos';
$where = '';
if ($filtro === 'vivo') $where = "WHERE estado='en_vivo'";
elseif ($filtro === 'proximos') $where = "WHERE estado='proximo'";
elseif ($filtro === 'finalizados') $where = "WHERE estado='finalizado'";

$partidos = $conn->query("SELECT * FROM partidos $where ORDER BY 
    CASE estado WHEN 'en_vivo' THEN 1 WHEN 'proximo' THEN 2 ELSE 3 END, fecha_partido ASC");
$conn->close();
?>

<div class="page-header">
    <div>
        <h1>🏀 Partidos</h1>
        <p class="page-subtitle">Selecciona un partido y haz tu apuesta</p>
    </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg_tipo ?>"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>

<!-- Filtros -->
<div class="filtros">
    <a href="?filtro=todos" class="filtro-btn <?= $filtro==='todos'?'active':'' ?>">Todos</a>
    <a href="?filtro=vivo" class="filtro-btn <?= $filtro==='vivo'?'active':'' ?>">🔴 En Vivo</a>
    <a href="?filtro=proximos" class="filtro-btn <?= $filtro==='proximos'?'active':'' ?>">📅 Próximos</a>
    <a href="?filtro=finalizados" class="filtro-btn <?= $filtro==='finalizados'?'active':'' ?>">✅ Finalizados</a>
</div>

<!-- PARTIDOS -->
<div class="partidos-grid">
<?php while ($p = $partidos->fetch_assoc()):
    $estado_clase = $p['estado'] === 'en_vivo' ? 'partido-live-card' : ($p['estado'] === 'finalizado' ? 'partido-done-card' : '');
?>
<div class="partido-card <?= $estado_clase ?>">
    <?php if ($p['estado'] === 'en_vivo'): ?>
        <div class="live-badge">● EN VIVO</div>
    <?php elseif ($p['estado'] === 'finalizado'): ?>
        <div class="done-badge">FINALIZADO</div>
    <?php else: ?>
        <div class="fecha-badge"><?= date('d/m/Y H:i', strtotime($p['fecha_partido'])) ?></div>
    <?php endif; ?>

    <div class="partido-equipos">
        <div class="equipo equipo-local">
            <div class="equipo-logo"><?= $p['logo_local'] ?></div>
            <div class="equipo-nombre"><?= htmlspecialchars($p['equipo_local']) ?></div>
            <?php if ($p['estado'] !== 'proximo'): ?>
                <div class="marcador"><?= $p['marcador_local'] ?></div>
            <?php endif; ?>
        </div>
        <div class="partido-centro">
            <?php if ($p['estado'] === 'proximo'): ?>
                <div class="vs-text">VS</div>
            <?php else: ?>
                <div class="marcador-sep">-</div>
            <?php endif; ?>
        </div>
        <div class="equipo equipo-visitante">
            <div class="equipo-logo"><?= $p['logo_visitante'] ?></div>
            <div class="equipo-nombre"><?= htmlspecialchars($p['equipo_visitante']) ?></div>
            <?php if ($p['estado'] !== 'proximo'): ?>
                <div class="marcador"><?= $p['marcador_visitante'] ?></div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($p['estado'] === 'finalizado' && $p['ganador']): ?>
        <div class="ganador-info">
            🏆 Ganador: <?= $p['ganador'] === 'local' ? htmlspecialchars($p['equipo_local']) : htmlspecialchars($p['equipo_visitante']) ?>
        </div>
    <?php endif; ?>

    <?php if ($p['estado'] !== 'finalizado'): ?>
    <!-- FORMULARIO DE APUESTA -->
    <form method="POST" class="apuesta-form">
        <input type="hidden" name="partido_id" value="<?= $p['id'] ?>">
        <div class="cuotas">
            <label class="cuota-opcion">
                <input type="radio" name="tipo_apuesta" value="local" data-cuota="<?= $p['cuota_local'] ?>" required>
                <div class="cuota-card">
                    <span class="cuota-team"><?= htmlspecialchars($p['equipo_local']) ?></span>
                    <span class="cuota-valor"><?= $p['cuota_local'] ?>x</span>
                </div>
            </label>
            <label class="cuota-opcion">
                <input type="radio" name="tipo_apuesta" value="visitante" data-cuota="<?= $p['cuota_visitante'] ?>">
                <div class="cuota-card">
                    <span class="cuota-team"><?= htmlspecialchars($p['equipo_visitante']) ?></span>
                    <span class="cuota-valor"><?= $p['cuota_visitante'] ?>x</span>
                </div>
            </label>
        </div>
        <input type="hidden" name="cuota" class="cuota-hidden" value="">
        <div class="monto-row">
            <input type="number" name="monto" class="monto-input" placeholder="Monto $" min="1" max="<?= $_SESSION['saldo'] ?>" step="0.01" required>
            <div class="ganancia-preview">Ganarías: <strong class="ganancia-val">$0.00</strong></div>
        </div>
        <button type="submit" name="apostar" class="btn-apostar">Apostar ahora 🎯</button>
    </form>
    <?php endif; ?>
</div>
<?php endwhile; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
