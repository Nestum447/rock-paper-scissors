<?php
session_start();
require 'db.php';

$stats = $pdo->query("SELECT * FROM estadisticas WHERE id = 1")->fetch(PDO::FETCH_ASSOC);
$historial = $pdo->query("SELECT * FROM historial ORDER BY id DESC LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);
$ultima = $_SESSION['ultima_jugada'] ?? null;
unset($_SESSION['ultima_jugada']);

$iconos = [
    'piedra' => '✊',
    'papel'  => '✋',
    'tijera' => '✌️'
];

$mensajes = [
    'victoria' => ['texto' => '🎉 ¡Ganaste esta ronda!', 'color' => '#10b981'],
    'derrota'  => ['texto' => '💀 Ganó la CPU', 'color' => '#fb7185'],
    'empate'   => ['texto' => '🤝 ¡Empate!', 'color' => '#f59e0b']
];
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Piedra, Papel o Tijera</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #0f172a;
            color: #f8fafc;
            margin: 0;
            padding: 16px;
        }
        .contenedor {
            max-width: 500px;
            margin: 0 auto;
        }
        h1 {
            text-align: center;
            font-size: 1.6rem;
            margin: 0 0 14px 0;
        }
        .marcador {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            background: #1e293b;
            padding: 12px;
            border-radius: 14px;
            text-align: center;
            margin-bottom: 12px;
            border: 1px solid #334155;
        }
        .stat-num {
            font-size: 1.6rem;
            font-weight: 900;
            display: block;
        }
        .stat-label {
            font-size: 11px;
            text-transform: uppercase;
            color: #94a3b8;
            font-weight: 700;
        }
        .rachas {
            display: flex;
            justify-content: space-around;
            background: #1e293b;
            padding: 10px;
            border-radius: 12px;
            margin-bottom: 16px;
            font-size: 14px;
            border: 1px solid #334155;
        }
        .arena {
            background: #1e293b;
            border-radius: 16px;
            padding: 20px 14px;
            text-align: center;
            margin-bottom: 16px;
            border: 2px solid #334155;
            min-height: 150px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .duelo {
            display: flex;
            justify-content: space-around;
            align-items: center;
            margin-bottom: 12px;
        }
        .combatiente {
            text-align: center;
            min-width: 100px;
        }
        .mano-gigante {
            font-size: 3.6rem;
            line-height: 1.1;
            display: block;
        }
        .cpu-sombra {
            filter: brightness(0) invert(0.18) blur(6px);
            opacity: 0.25;
            transform: scale(0.8);
            transition: filter 1.6s ease-out, opacity 1.6s ease-out, transform 1.6s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .cpu-revelada {
            filter: brightness(1) invert(0) blur(0px);
            opacity: 1;
            transform: scale(1);
        }
        .cpu-label {
            font-size: 12px;
            color: #94a3b8;
            transition: opacity 0.6s ease;
        }
        .vs {
            font-weight: 900;
            color: #64748b;
            font-size: 1.2rem;
        }
        .resultado-texto {
            font-size: 1.2rem;
            font-weight: 800;
            min-height: 28px;
            transition: opacity 0.5s ease, transform 0.5s ease;
        }
        .oculto-inicio {
            opacity: 0;
            transform: translateY(6px);
        }
        .visible-final {
            opacity: 1;
            transform: translateY(0);
        }
        .botones-juego {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 18px;
        }
        .btn-jugada {
            background: #1e293b;
            border: 2px solid #475569;
            border-radius: 14px;
            padding: 16px 8px;
            text-align: center;
            text-decoration: none;
            color: white;
            transition: transform 0.1s, border-color 0.2s;
        }
        .btn-jugada:active {
            transform: scale(0.95);
            border-color: #38bdf8;
        }
        .btn-emoji {
            font-size: 2.4rem;
            display: block;
            margin-bottom: 6px;
        }
        .btn-nombre {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .panel {
            background: #1e293b;
            padding: 14px 16px;
            border-radius: 12px;
            margin-bottom: 14px;
        }
        .historial-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 7px 0;
            border-bottom: 1px solid #334155;
            font-size: 14px;
        }
        .historial-item:last-child { border-bottom: none; }
        .badge {
            font-size: 11px;
            padding: 2px 8px;
            border-radius: 10px;
            font-weight: 800;
            text-transform: uppercase;
        }
        .badge-victoria { background: rgba(16, 185, 129, 0.2); color: #34d399; }
        .badge-derrota { background: rgba(251, 113, 133, 0.2); color: #fb7185; }
        .badge-empate { background: rgba(245, 158, 11, 0.2); color: #fbbf24; }
    </style>
</head>
<body>
    <div class="contenedor">
        <h1>✊ ✋ ✌️ Piedra, Papel o Tijera</h1>

        <div class="marcador">
            <div>
                <span class="stat-num" style="color:#34d399;" id="statVic"><?= (int)$stats['victorias'] ?></span>
                <span class="stat-label">Victorias</span>
            </div>
            <div>
                <span class="stat-num" style="color:#fbbf24;" id="statEmp"><?= (int)$stats['empates'] ?></span>
                <span class="stat-label">Empates</span>
            </div>
            <div>
                <span class="stat-num" style="color:#fb7185;" id="statDer"><?= (int)$stats['derrotas'] ?></span>
                <span class="stat-label">Derrotas</span>
            </div>
        </div>

        <div class="rachas">
            <span>🔥 Racha actual: <strong><?= (int)$stats['racha_actual'] ?></strong></span>
            <span>🏆 Récord máximo: <strong><?= (int)$stats['racha_maxima'] ?></strong></span>
        </div>

        <div class="arena">
            <?php if ($ultima): ?>
                <div class="duelo">
                    <div class="combatiente">
                        <span class="mano-gigante"><?= $iconos[$ultima['jugador']] ?></span>
                        <span style="font-size:12px; color:#94a3b8;">Tú (<?= ucfirst($ultima['jugador']) ?>)</span>
                    </div>
                    <div class="vs">VS</div>
                    <div class="combatiente">
                        <span class="mano-gigante cpu-sombra" id="manoCpu"><?= $iconos[$ultima['cpu']] ?></span>
                        <span class="cpu-label" id="labelCpu">CPU pensando...</span>
                    </div>
                </div>
                <div class="resultado-texto oculto-inicio" id="textoResultado" style="color: <?= $mensajes[$ultima['resultado']]['color'] ?>;">
                    <?= $mensajes[$ultima['resultado']]['texto'] ?>
                </div>
            <?php else: ?>
                <div style="color:#94a3b8; font-size:15px;">Elige tu jugada abajo para desafiar a la CPU</div>
            <?php endif; ?>
        </div>

        <div class="botones-juego">
            <a href="acciones.php?jugar=piedra" class="btn-jugada">
                <span class="btn-emoji">✊</span>
                <span class="btn-nombre">Piedra</span>
            </a>
            <a href="acciones.php?jugar=papel" class="btn-jugada">
                <span class="btn-emoji">✋</span>
                <span class="btn-nombre">Papel</span>
            </a>
            <a href="acciones.php?jugar=tijera" class="btn-jugada">
                <span class="btn-emoji">✌️</span>
                <span class="btn-nombre">Tijera</span>
            </a>
        </div>

        <?php if (!empty($historial)): ?>
            <div class="panel">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <strong style="font-size:14px; color:#cbd5e1;">Últimas rondas</strong>
                    <a href="acciones.php?reiniciar=1" style="color:#94a3b8; font-size:12px; text-decoration:none;">Reiniciar todo</a>
                </div>
                <?php foreach ($historial as $h): ?>
                    <div class="historial-item">
                        <span>Tú <?= $iconos[$h['jugador']] ?> vs <?= $iconos[$h['cpu']] ?> CPU</span>
                        <span class="badge badge-<?= htmlspecialchars($h['resultado']) ?>"><?= htmlspecialchars($h['resultado']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($ultima): ?>
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            const manoCpu = document.getElementById('manoCpu');
            const labelCpu = document.getElementById('labelCpu');
            const textoResultado = document.getElementById('textoResultado');
            const nombreCpu = <?= json_encode('CPU (' . ucfirst($ultima['cpu']) . ')') ?>;

            // 1. Empieza a emerger de la sombra lentamente
            setTimeout(() => {
                manoCpu.classList.add('cpu-revelada');
            }, 150);

            // 2. Cuando la jugada ya es visible, muestra el nombre y el resultado
            setTimeout(() => {
                labelCpu.textContent = nombreCpu;
                textoResultado.classList.remove('oculto-inicio');
                textoResultado.classList.add('visible-final');
            }, 1750);
        });
    </script>
    <?php endif; ?>
</body>
</html>
