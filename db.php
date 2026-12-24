<?php
try {
    $pdo = new PDO('sqlite:' . __DIR__ . '/ppt.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $pdo->exec("CREATE TABLE IF NOT EXISTS estadisticas (
        id INTEGER PRIMARY KEY,
        victorias INTEGER NOT NULL DEFAULT 0,
        derrotas INTEGER NOT NULL DEFAULT 0,
        empates INTEGER NOT NULL DEFAULT 0,
        racha_actual INTEGER NOT NULL DEFAULT 0,
        racha_maxima INTEGER NOT NULL DEFAULT 0
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS historial (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        jugador TEXT NOT NULL,
        cpu TEXT NOT NULL,
        resultado TEXT NOT NULL,
        fecha TEXT NOT NULL
    )");

    $existe = $pdo->query("SELECT COUNT(*) FROM estadisticas WHERE id = 1")->fetchColumn();
    if ($existe == 0) {
        $pdo->exec("INSERT INTO estadisticas (id, victorias, derrotas, empates, racha_actual, racha_maxima) VALUES (1, 0, 0, 0, 0, 0)");
    }
} catch (PDOException $e) {
    die("Error de base de datos: " . $e->getMessage());
}
?>
