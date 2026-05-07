<?php
require_once '../includes/config.php';
require_once '../includes/header.php';

$conn = conectar();
$uid = $_SESSION['usuario_id'];

// Stats del usuario
$stats = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN estado='ganada' THEN 1 ELSE 0 END) as ganadas,
    SUM(CASE WHEN estado='perdida' THEN 1 ELSE 0 END) as perdidas,
    SUM(CASE WHEN estado='pendiente' THEN 1 ELSE 0 END) as pendientes,
    SUM(CASE WHEN estado='ganada' THEN ganancia_potencial ELSE 0 END) as total_ganado
    FROM apuestas WHERE usuario_id = $uid")->fetch_assoc();

// Próximos partidos (top 3)
$proximos = $conn->query("SELECT * FROM partidos WHERE estado='proximo' ORDER BY fecha_partido ASC LIMIT 3");

// Partido en vivo
$en_vivo = $conn->query("SELECT * FROM partidos WHERE estado='en_vivo' LIMIT 1")->fetch_assoc();

// Últimas apuestas
$ultimas = $conn->query("SELECT a.*, p.equipo_local, p.equipo_visitante, p.estado as estado_partido, p.ganador
    FROM apuestas a JOIN partidos p ON a.partido_id = p.id
    WHERE a.usuario_id = $uid ORDER BY a.fecha_apuesta DESC LIMIT 5");
$conn->close();
?>

<div class="page-header">
    <div>
        <h1>¡Bienvenido, <?= htmlspecialchars($_SESSION['usuario']) ?>! 🏀</h1>
        <p class="page-subtitle">Dashboard de apuestas</p>
    </div>
    <div class="header-balance">
        <span class="balance-label-sm">Saldo</span>
        <span class="balance-big">$<?= number_format($_SESSION['saldo'], 2) ?></span>
    </div>
</div>

<!-- STATS -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">🎯</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['total'] ?? 0 ?></div>
            <div class="stat-label">Apuestas totales</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon">✅</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['ganadas'] ?? 0 ?></div>
            <div class="stat-label">Ganadas</div>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon">❌</div>
        <div class="stat-info">
            <div class="stat-value"><?= $stats['perdidas'] ?? 0 ?></div>
            <div class="stat-label">Perdidas</div>
        </div>
    </div>
    <div class="stat-card gold">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
            <div class="stat-value">$<?= number_format($stats['total_ganado'] ?? 0, 2) ?></div>
            <div class="stat-label">Total ganado</div>
        </div>
    </div>
</div>

<!-- EN VIVO -->
<?php if ($en_vivo): ?>
<div class="section-title">🔴 En Vivo Ahora</div>
<div class="partido-live">
    <div class="live-badge">● EN VIVO</div>
    <div class="live-teams">
        <div class="live-team">
            <div class="team-logo"><?= $en_vivo['logo_local'] ?></div>
            <div class="team-name"><?= htmlspecialchars($en_vivo['equipo_local']) ?></div>
        </div>
        <div class="live-score">
            <span><?= $en_vivo['marcador_local'] ?></span>
            <span class="score-sep">-</span>
            <span><?= $en_vivo['marcador_visitante'] ?></span>
        </div>
        <div class="live-team">
            <div class="team-logo"><?= $en_vivo['logo_visitante'] ?></div>
            <div class="team-name"><?= htmlspecialchars($en_vivo['equipo_visitante']) ?></div>
        </div>
    </div>
    <a href="partidos.php" class="btn-outline">Apostar →</a>
</div>
<?php endif; ?>

<!-- PRÓXIMOS PARTIDOS -->
<div class="section-title">📅 Próximos Partidos</div>
<div class="partidos-mini-grid">
<?php while ($p = $proximos->fetch_assoc()): ?>
    <div class="partido-mini-card">
        <div class="partido-mini-teams">
            <span><?= $p['logo_local'] ?> <?= htmlspecialchars($p['equipo_local']) ?></span>
            <span class="vs-badge">VS</span>
            <span><?= $p['logo_visitante'] ?> <?= htmlspecialchars($p['equipo_visitante']) ?></span>
        </div>
        <div class="partido-mini-meta">
            <span class="cuota-badge">L: <?= $p['cuota_local'] ?>x</span>
            <span class="partido-fecha"><?= date('d/m H:i', strtotime($p['fecha_partido'])) ?></span>
            <span class="cuota-badge">V: <?= $p['cuota_visitante'] ?>x</span>
        </div>
        <a href="partidos.php" class="btn-sm">Apostar</a>
    </div>
<?php endwhile; ?>
</div>

<!-- ÚLTIMAS APUESTAS -->
<div class="section-title">🕐 Mis Últimas Apuestas</div>
<?php if ($ultimas->num_rows === 0): ?>
    <div class="empty-state">
        <div class="empty-icon">🎯</div>
        <p>Aún no has hecho ninguna apuesta.<br><a href="partidos.php">¡Ve a los partidos y empieza!</a></p>
    </div>
<?php else: ?>
<div class="table-wrapper">
<table class="table">
    <thead><tr>
        <th>Partido</th><th>Tu apuesta</th><th>Monto</th><th>Ganancia pot.</th><th>Estado</th>
    </tr></thead>
    <tbody>
    <?php while ($a = $ultimas->fetch_assoc()):
        $estado_clase = $a['estado'] === 'ganada' ? 'badge-green' : ($a['estado'] === 'perdida' ? 'badge-red' : 'badge-yellow');
    ?>
    <tr>
        <td><?= htmlspecialchars($a['equipo_local']) ?> vs <?= htmlspecialchars($a['equipo_visitante']) ?></td>
        <td><?= $a['tipo_apuesta'] === 'local' ? $a['equipo_local'] : $a['equipo_visitante'] ?> (<?= $a['cuota'] ?>x)</td>
        <td>$<?= number_format($a['monto'], 2) ?></td>
        <td>$<?= number_format($a['ganancia_potencial'], 2) ?></td>
        <td><span class="badge <?= $estado_clase ?>"><?= ucfirst($a['estado']) ?></span></td>
    </tr>
    <?php endwhile; ?>
    </tbody>
</table>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
