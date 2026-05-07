<?php
require_once '../includes/config.php';
require_once '../includes/header.php';

$conn = conectar();
$uid = $_SESSION['usuario_id'];

$filtro = $_GET['estado'] ?? 'todas';
$where_estado = '';
if ($filtro === 'pendientes') $where_estado = "AND a.estado='pendiente'";
elseif ($filtro === 'ganadas') $where_estado = "AND a.estado='ganada'";
elseif ($filtro === 'perdidas') $where_estado = "AND a.estado='perdida'";

$apuestas = $conn->query("SELECT a.*, 
    p.equipo_local, p.equipo_visitante, p.logo_local, p.logo_visitante,
    p.estado as estado_partido, p.marcador_local, p.marcador_visitante, p.ganador, p.fecha_partido
    FROM apuestas a JOIN partidos p ON a.partido_id = p.id
    WHERE a.usuario_id = $uid $where_estado ORDER BY a.fecha_apuesta DESC");

$resumen = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(monto) as total_apostado,
    SUM(CASE WHEN estado='ganada' THEN ganancia_potencial ELSE 0 END) as total_ganado,
    SUM(CASE WHEN estado='perdida' THEN monto ELSE 0 END) as total_perdido
    FROM apuestas WHERE usuario_id = $uid")->fetch_assoc();
$conn->close();
?>

<div class="page-header">
    <div>
        <h1>🎯 Mis Apuestas</h1>
        <p class="page-subtitle">Historial completo de tus apuestas</p>
    </div>
</div>

<!-- Resumen financiero -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">💸</div>
        <div class="stat-info">
            <div class="stat-value">$<?= number_format($resumen['total_apostado'] ?? 0, 2) ?></div>
            <div class="stat-label">Total apostado</div>
        </div>
    </div>
    <div class="stat-card green">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
            <div class="stat-value">$<?= number_format($resumen['total_ganado'] ?? 0, 2) ?></div>
            <div class="stat-label">Total ganado</div>
        </div>
    </div>
    <div class="stat-card red">
        <div class="stat-icon">📉</div>
        <div class="stat-info">
            <div class="stat-value">$<?= number_format($resumen['total_perdido'] ?? 0, 2) ?></div>
            <div class="stat-label">Total perdido</div>
        </div>
    </div>
    <div class="stat-card gold">
        <div class="stat-icon">📊</div>
        <div class="stat-info">
            <div class="stat-value"><?= $resumen['total'] ?? 0 ?></div>
            <div class="stat-label">Total apuestas</div>
        </div>
    </div>
</div>

<!-- Filtros -->
<div class="filtros">
    <a href="?estado=todas" class="filtro-btn <?= $filtro==='todas'?'active':'' ?>">Todas</a>
    <a href="?estado=pendientes" class="filtro-btn <?= $filtro==='pendientes'?'active':'' ?>">⏳ Pendientes</a>
    <a href="?estado=ganadas" class="filtro-btn <?= $filtro==='ganadas'?'active':'' ?>">✅ Ganadas</a>
    <a href="?estado=perdidas" class="filtro-btn <?= $filtro==='perdidas'?'active':'' ?>">❌ Perdidas</a>
</div>

<?php if ($apuestas->num_rows === 0): ?>
<div class="empty-state">
    <div class="empty-icon">🎯</div>
    <p>No hay apuestas en esta categoría.<br>
    <?php if ($filtro === 'todas'): ?><a href="partidos.php">¡Haz tu primera apuesta!</a><?php endif; ?>
    </p>
</div>
<?php else: ?>
<div class="apuestas-lista">
<?php while ($a = $apuestas->fetch_assoc()):
    $estado_clase = $a['estado'] === 'ganada' ? 'apuesta-ganada' : ($a['estado'] === 'perdida' ? 'apuesta-perdida' : 'apuesta-pendiente');
    $equipo_apostado = $a['tipo_apuesta'] === 'local' ? $a['equipo_local'] : $a['equipo_visitante'];
    $logo_apostado = $a['tipo_apuesta'] === 'local' ? $a['logo_local'] : $a['logo_visitante'];
?>
<div class="apuesta-card <?= $estado_clase ?>">
    <div class="apuesta-left">
        <div class="apuesta-partido">
            <?= $a['logo_local'] ?> <?= htmlspecialchars($a['equipo_local']) ?>
            <span class="vs-mini">vs</span>
            <?= $a['logo_visitante'] ?> <?= htmlspecialchars($a['equipo_visitante']) ?>
        </div>
        <div class="apuesta-meta">
            <span>📅 <?= date('d/m/Y H:i', strtotime($a['fecha_apuesta'])) ?></span>
            <span>Aposté a: <strong><?= $logo_apostado ?> <?= htmlspecialchars($equipo_apostado) ?></strong></span>
            <span>Cuota: <strong><?= $a['cuota'] ?>x</strong></span>
        </div>
        <?php if ($a['estado_partido'] !== 'proximo' && $a['marcador_local'] !== null): ?>
        <div class="marcador-mini">
            Resultado: <?= $a['marcador_local'] ?> - <?= $a['marcador_visitante'] ?>
        </div>
        <?php endif; ?>
    </div>
    <div class="apuesta-right">
        <div class="apuesta-monto">$<?= number_format($a['monto'], 2) ?></div>
        <div class="apuesta-ganancia">
            <?php if ($a['estado'] === 'ganada'): ?>
                <span class="text-green">+$<?= number_format($a['ganancia_potencial'], 2) ?></span>
            <?php elseif ($a['estado'] === 'perdida'): ?>
                <span class="text-red">-$<?= number_format($a['monto'], 2) ?></span>
            <?php else: ?>
                <span class="text-gold">Pot: $<?= number_format($a['ganancia_potencial'], 2) ?></span>
            <?php endif; ?>
        </div>
        <div class="badge <?= $a['estado']==='ganada'?'badge-green':($a['estado']==='perdida'?'badge-red':'badge-yellow') ?>">
            <?= $a['estado'] === 'ganada' ? '✅ Ganada' : ($a['estado'] === 'perdida' ? '❌ Perdida' : '⏳ Pendiente') ?>
        </div>
    </div>
</div>
<?php endwhile; ?>
</div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
