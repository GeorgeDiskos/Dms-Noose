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
    <link rel="stylesheet" href="styles/homeStyle.css?v=21">
    <style>
        body {
            background: linear-gradient(135deg, #03001e 0%, #0d0221 100%);
            color: #fff;
            min-height: 100vh;
        }

        .games-container {
            max-width: 1200px;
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

        /* 2-column grid: each card gets exactly 1fr (== 50% of the
           available width, minus its share of the gap) -- Grid does that
           math itself, no calc() needed. Drops to a single column under
           768px (see the media query at the bottom of this block) so
           cards never get squeezed narrower than they can comfortably
           read on a phone. */
        .games-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
        }

        /* Grid items stretch to fill their column by default, so a card's
           own edges already land on its column's edges -- this just makes
           that explicit and, more importantly, keeps it true even if a
           card ever gets a max-width for some other reason: left-column
           cards hug the grid's left edge, right-column cards hug its
           right edge, instead of floating centred inside their column. */
        .game-card:nth-child(odd)  { justify-self: start; }
        .game-card:nth-child(even) { justify-self: end; }

        .game-card {
            position: relative;
            display: flex;
            flex-direction: column;
            width: 100%;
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

        @media (max-width: 768px) {
            .games-grid {
                grid-template-columns: 1fr;
            }
            .game-card:nth-child(odd),
            .game-card:nth-child(even) {
                justify-self: stretch; /* full 100% width on a single column, no left/right hugging to speak of */
            }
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
            display: flex;
            flex-direction: column;
            flex: 1; /* body fills whatever height is left under the thumb, so... */
            padding: 18px 20px;
        }

        .game-card-body p {
            flex: 1; /* ...and this pushes the PLAY button down to the same spot on every card, description length aside */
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
            margin: 0 0 16px;
        }

        .game-card-play {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            align-self: flex-start;
            padding: 8px 16px;
            border: 1px solid rgba(22, 219, 248, 0.5);
            border-radius: 20px;
            background: rgba(22, 219, 248, 0.08);
            color: #16dbf8;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            transition: background 0.25s ease, box-shadow 0.25s ease, border-color 0.25s ease;
        }

        /* Card-level hover (not its own :hover) so the button lights up
           together with the rest of the card as one unit -- the whole
           card is the clickable <a>, this is just its visual "button". */
        .game-card:hover .game-card-play {
            background: rgba(22, 219, 248, 0.22);
            border-color: #16dbf8;
            box-shadow: 0 0 14px rgba(22, 219, 248, 0.4);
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
                    <span class="game-card-play">&#9654; Play</span>
                </div>
            </a>
        </div>
    </div>

    <div id="site-footer"></div>

    <script src="scripts/home.js?v=21"></script>
    <script>
        fetch('./includes/footer.html', { cache: 'no-store' })
            .then(response => response.text())
            .then(html => {
                document.getElementById('site-footer').innerHTML = html;
            });
    </script>
</body>
</html>
