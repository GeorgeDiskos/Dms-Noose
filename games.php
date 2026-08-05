<?php
session_start();
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CYBER-NET | Games</title>
    <link rel="stylesheet" href="styles/homeStyle.css?v=19">
    <style>
        body {
            background: linear-gradient(135deg, #03001e 0%, #0d0221 100%);
            color: #fff;
            min-height: 100vh;
        }

        .games-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 24px;
        }

        .games-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .games-title {
            color: #16dbf8;
            font-size: 2rem;
            letter-spacing: 3px;
            text-shadow: 0 0 18px rgba(22, 219, 248, 0.5);
            margin: 0 0 8px;
        }

        .games-subtitle {
            color: #b7b7d5;
            font-size: 14px;
            letter-spacing: 1px;
        }

        .games-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 24px;
        }

        .game-card {
            position: relative;
            display: block;
            background: rgba(13, 2, 33, 0.95);
            border: 1px solid rgba(22, 219, 248, 0.3);
            border-radius: 12px;
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            transition: border-color 0.3s ease, box-shadow 0.3s ease, transform 0.3s ease;
        }

        .game-card:hover {
            border-color: #16dbf8;
            box-shadow: 0 0 30px rgba(22, 219, 248, 0.25);
            transform: translateY(-6px);
        }

        .game-card-thumb {
            height: 160px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle, rgba(192, 136, 241, 0.15) 0%, rgba(3, 0, 30, 0.9) 70%);
        }

        .game-card-thumb img {
            max-height: 110px;
            max-width: 70%;
            object-fit: contain;
        }

        .game-card-body {
            padding: 18px 20px;
        }

        .game-card-title-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
        }

        .game-card-title {
            font-family: 'Orbitron', sans-serif;
            font-size: 16px;
            color: #16dbf8;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 0;
        }

        .game-status {
            flex-shrink: 0;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            white-space: nowrap;
        }

        .game-status.in-development {
            background: rgba(192, 136, 241, 0.15);
            border: 1px solid rgba(192, 136, 241, 0.5);
            color: #c088f1;
        }

        .game-status.playable {
            background: rgba(0, 255, 102, 0.12);
            border: 1px solid rgba(0, 255, 102, 0.5);
            color: #00ff66;
        }

        .game-status.planned {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #b7b7d5;
        }

        .game-card p {
            color: #b7b7d5;
            font-size: 13px;
            line-height: 1.6;
            margin: 0;
        }
    </style>
</head>
<body>
    <div id="global-navbar"></div>

    <div class="games-container">
        <div class="games-header">
            <h2 class="games-title">🎮 GAMES</h2>
            <p class="games-subtitle">Browser games being built into the CYBER-NET network</p>
        </div>

        <div class="games-grid">
            <a class="game-card" href="pacman-procedural.html">
                <div class="game-card-thumb">
                    <img src="assets/pacman/heads/dms_pacman_1.png" alt="Pacman-style game">
                </div>
                <div class="game-card-body">
                    <div class="game-card-title-row">
                        <h3 class="game-card-title">Pacman</h3>
                        <span class="game-status playable">Playable Beta</span>
                    </div>
                    <p>A custom Pacman-style maze game with CYBER-NET's own characters.</p>
                </div>
            </a>
        </div>
    </div>

    <div id="site-footer"></div>

    <script src="scripts/home.js?v=12"></script>
    <script>
        fetch('./includes/footer.html', { cache: 'no-store' })
            .then(response => response.text())
            .then(html => {
                document.getElementById('site-footer').innerHTML = html;
            });
    </script>
</body>
</html>
