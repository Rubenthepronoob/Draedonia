<?php
session_start();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" sizes="32x32" href="../images/Shattered Purple Crystal Portal Emblem.png">
    <link rel="stylesheet" href="../CSS/game.css">
    <title>Draedonia</title>
</head>

<body>
    <nav id="nav">
        <button
            onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = 'index.php'; }"
            type="button" id="navButton" class="backButton">Back</button>
    </nav>

    <div id="game-world">
        <div id="map-container">
            <img src="../images/pixil-frame-0.png" id="playmap" alt="playmap">
            <button id="dungeon-entry" class="dungeon" type="button" aria-label="Enter The Sunken Vault">
                <img src="../images/target(1).png" id="dungeon" alt="">
            </button>
            <button id="dungeon-entry2" class="dungeon hide" type="button" aria-label="Enter The Crystal Sanctum">
                <img src="../images/target(1).png" id="dungeon2" alt="">
            </button>
            <button id="dungeon-entry3" class="dungeon" type="button" aria-label="Enter The Obsidian Depths">
                <img src="../images/target(1).png" id="dungeon3" alt="">
            </button>
        </div>
        <div id="dungeon-transition" class="dungeon-transition" role="status" aria-live="polite" tabindex="-1" hidden>
            <img id="dungeon-zoom-image" src="" alt="">
            <p>Entering dungeon...</p>
        </div>
        <section id="dungeon-interior" role="dialog" aria-modal="true" aria-labelledby="dungeon-title"
            aria-hidden="true" hidden>
            <div class="dungeon-panel">
                <header class="dungeon-header">
                    <div>
                        <p id="dungeon-label" class="eyebrow">DUNGEON 1</p>
                        <h1 id="dungeon-title">The Sunken Vault</h1>
                        <p id="puzzle-progress" class="puzzle-progress"></p>
                    </div>
                    <button id="leave-dungeon" class="return-button" type="button">Return to world</button>
                </header>
                <div id="puzzle-area" class="puzzle-area"></div>
                <p id="puzzle-feedback" class="puzzle-feedback" role="status" aria-live="polite"></p>
            </div>
        </section>
    </div>
    <script src="../JS/game.js"></script>
    <script src="../JS/prevention.js"></script>
</body>

</html>