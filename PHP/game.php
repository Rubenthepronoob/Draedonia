<?php
session_start();

if (empty($_SESSION['login']) || empty($_SESSION['id'])) {
    header('Location: login.php?redirect=game.php');
    exit;
}

require_once __DIR__ . '/config.php';

$userId = filter_var($_SESSION['id'], FILTER_VALIDATE_INT);
if ($userId === false || $userId < 1 || !isset($conn) || !($conn instanceof PDO)) {
    http_response_code(500);
    exit('Unable to load your game progress.');
}

$getProgress = $conn->prepare(
    'SELECT world_ID, highest_unlocked_dungeon, completed_dungeon_count
     FROM player_worlds
     WHERE user_ID = :user_id AND is_active = 1
     ORDER BY world_ID DESC
     LIMIT 1'
);
$getProgress->execute(['user_id' => $userId]);
$activeWorld = $getProgress->fetch(PDO::FETCH_ASSOC);
if (!$activeWorld) {
    http_response_code(500);
    exit('Unable to find your active world.');
}
$worldId = (int) $activeWorld['world_ID'];
$highestUnlockedDungeon = (int) $activeWorld['highest_unlocked_dungeon'];
$completedDungeonCount = (int) $activeWorld['completed_dungeon_count'];

if (!isset($_SESSION['game_csrf_token'])) {
    $_SESSION['game_csrf_token'] = bin2hex(random_bytes(32));
}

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

    <div id="game-world"
        data-world-id="<?= $worldId ?>"
        data-highest-unlocked-dungeon="<?= $highestUnlockedDungeon ?>"
        data-completed-dungeon-count="<?= $completedDungeonCount ?>"
        data-completion-url="save_dungeon_progress.php"
        data-csrf-token="<?= htmlspecialchars($_SESSION['game_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <div id="map-container">
            <img src="../images/pixil-frame-0.png" id="playmap" alt="playmap">
            <button id="dungeon-entry" class="dungeon" type="button" aria-label="Enter The Sunken Vault">
                <img src="../images/target(1).png" id="dungeon" alt="">
            </button>
            <button id="dungeon-entry2" class="dungeon" type="button" aria-label="Enter The Crystal Sanctum"
                <?= $highestUnlockedDungeon < 2 ? 'hidden' : '' ?>>
                <img src="../images/target(1).png" id="dungeon2" alt="">
            </button>
            <button id="dungeon-entry3" class="dungeon" type="button" aria-label="Enter The Obsidian Depths"
                <?= $highestUnlockedDungeon < 3 ? 'hidden' : '' ?>>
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
                        <p id="dungeon-completed-progress" class="dungeon-completed-progress">
                            Dungeons completed: <?= $completedDungeonCount ?> of 3
                        </p>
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