<?php
session_start();
require 'db.php';

$opciones = ['piedra', 'papel', 'tijera'];

if (isset($_GET['jugar']) && in_array($_GET['jugar'], $opciones)) {
    $jugador = $_GET['jugar'];
    $cpu = $opciones[random_int(0, 2)];

    if ($jugador === $cpu) {
        $resultado = 'empate';
        $pdo->exec("UPDATE estadisticas SET empates = empates + 1, racha_actual = 0 WHERE id = 1");
    } elseif (
        ($jugador === 'piedra' && $cpu === 'tijera') ||
        ($jugador === 'papel' && $cpu === 'piedra') ||
        ($jugador === 'tijera' && $cpu === 'papel')
    ) {
        $resultado = 'victoria';
        $pdo->exec("UPDATE estadisticas SET 
            victorias = victorias + 1, 
            racha_actual = racha_actual + 1,
            racha_maxima = MAX(racha_maxima, racha_actual + 1)
            WHERE id = 1");
    } else {
        $resultado = 'derrota';
        $pdo->exec("UPDATE estadisticas SET derrotas = derrotas + 1, racha_actual = 0 WHERE id = 1");
    }

    $stmt = $pdo->prepare("INSERT INTO historial (jugador, cpu, resultado, fecha) VALUES (?, ?, ?, ?)");
    $stmt->execute([$jugador, $cpu, $resultado, date('H:i:s')]);

    $_SESSION['ultima_jugada'] = [
        'jugador' => $jugador,
        'cpu' => $cpu,
        'resultado' => $resultado
    ];
}

if (isset($_GET['reiniciar'])) {
    $pdo->exec("UPDATE estadisticas SET victorias = 0, derrotas = 0, empates = 0, racha_actual = 0, racha_maxima = 0 WHERE id = 1");
    $pdo->exec("DELETE FROM historial");
    unset($_SESSION['ultima_jugada']);
}

header("Location: index.php");
exit;
?>
