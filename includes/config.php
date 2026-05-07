<?php
// ============================================
// Configuración de la Base de Datos
// ============================================
define('DB_HOST', '127.0.0.1:3307'); 
define('DB_USER', 'root');        // Cambia si tienes otro usuario
define('DB_PASS', '');            // Cambia si tienes contraseña
define('DB_NAME', 'hoopbets');

function conectar() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die(json_encode(['error' => 'Error de conexión: ' . $conn->connect_error]));
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

session_start();

function estaLogueado() {
    return isset($_SESSION['usuario_id']);
}

function redirigirSiNoLogueado() {
    if (!estaLogueado()) {
        header('Location: ../index.php');
        exit;
    }
}

function getSaldoActual($usuario_id) {
    $conn = conectar();
    $stmt = $conn->prepare("SELECT saldo FROM usuarios WHERE id = ?");
    $stmt->bind_param("i", $usuario_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $conn->close();
    return $result['saldo'];
}
?>
