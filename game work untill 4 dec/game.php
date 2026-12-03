<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" sizes="32x32" href="../images/Shattered Purple Crystal Portal Emblem.png">
    <link rel="stylesheet" href="game.css">
    <title>Draedonia</title>
</head>
<body>
<div id="game-world">
    <img src="../images/pixil-frame-0.png" id="playmap" alt="playmap">
    <button id="dungeon-entry" type="button" aria-label="Enter the dungeon">
        <img src="../images/pixil-frame-0(1).png" id="dungeon" alt="">
    </button>
    <section id="dungeon-interior" role="dialog" aria-modal="true" aria-labelledby="dungeon-title" aria-hidden="true" hidden>
        <div class="dungeon-panel">
            <header class="dungeon-header">
                <div>
                    <p class="eyebrow">THE SUNKEN VAULT</p>
                    <h1 id="dungeon-title">Dungeon Trials</h1>
                    <p id="puzzle-progress" class="puzzle-progress"></p>
                </div>
                <button id="leave-dungeon" class="return-button" type="button">Return to world</button>
            </header>
            <div id="puzzle-area" class="puzzle-area"></div>
            <p id="puzzle-feedback" class="puzzle-feedback" role="status" aria-live="polite"></p>
        </div>
    </section>
</div>
<script src="game.js"></script>
<script src="../JS/prevention.js"></script>
</body>
</html>