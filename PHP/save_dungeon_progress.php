<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['error' => 'Only POST requests are allowed.']);
}

if (empty($_SESSION['login']) || empty($_SESSION['id'])) {
    respond(401, ['error' => 'Please sign in to save dungeon progress.']);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (
    !isset($_SESSION['game_csrf_token'])
    || !is_string($csrfToken)
    || !hash_equals($_SESSION['game_csrf_token'], $csrfToken)
) {
    respond(403, ['error' => 'Your session expired. Reload the game and try again.']);
}

$userId = filter_var($_SESSION['id'], FILTER_VALIDATE_INT);
if ($userId === false || $userId < 1) {
    respond(401, ['error' => 'Please sign in again to save dungeon progress.']);
}

$payload = json_decode(file_get_contents('php://input'), true);
$dungeon = is_array($payload) && isset($payload['dungeon'])
    ? filter_var($payload['dungeon'], FILTER_VALIDATE_INT)
    : false;
$worldId = is_array($payload) && isset($payload['worldId'])
    ? filter_var($payload['worldId'], FILTER_VALIDATE_INT)
    : false;
$answers = is_array($payload) ? ($payload['answers'] ?? null) : null;

$expectedAnswers = [
    1 => ['Footsteps', '34', 'A piano'],
    2 => ['A sponge', 'A coin', '9'],
    3 => ['Lava', '24 meters', 'A flame'],
];
$dungeonNames = [
    1 => 'The haunted vault',
    2 => 'The Crystal Sanctum',
    3 => 'The Ember Depths',
];

if (
    $dungeon === false
    || !isset($expectedAnswers[$dungeon])
    || $worldId === false
    || $worldId < 1
    || !is_array($answers)
    || array_values($answers) !== $expectedAnswers[$dungeon]
) {
    respond(400, ['error' => 'Dungeon completion could not be verified.']);
}

require_once __DIR__ . '/config.php';
if (!isset($conn) || !($conn instanceof PDO)) {
    respond(500, ['error' => 'Unable to connect to the progress database.']);
}

try {
    $conn->beginTransaction();
    $getProgress = $conn->prepare(
        'SELECT highest_unlocked_dungeon, completed_dungeon_count
         FROM player_worlds
         WHERE world_ID = :world_id AND user_ID = :user_id AND is_active = 1
         FOR UPDATE'
    );
    $getProgress->execute(['world_id' => $worldId, 'user_id' => $userId]);
    $currentProgress = $getProgress->fetch(PDO::FETCH_ASSOC);
    if ($currentProgress === false) {
        $conn->rollBack();
        respond(409, ['error' => 'This world is no longer active. Open your active world and try again.']);
    }
    $highestUnlockedDungeon = (int) $currentProgress['highest_unlocked_dungeon'];

    if ($dungeon > $highestUnlockedDungeon) {
        $conn->rollBack();
        respond(409, ['error' => 'Complete the earlier dungeon before progressing.']);
    }

    $nextUnlockedDungeon = min(3, $dungeon + 1);
    $saveProgress = $conn->prepare(
        'UPDATE player_worlds
         SET highest_unlocked_dungeon = GREATEST(highest_unlocked_dungeon, :next_dungeon),
             completed_dungeon_count = GREATEST(completed_dungeon_count, :completed_dungeon)
         WHERE world_ID = :world_id AND user_ID = :user_id AND is_active = 1'
    );
    $saveProgress->execute([
        'next_dungeon' => $nextUnlockedDungeon,
        'completed_dungeon' => $dungeon,
        'world_id' => $worldId,
        'user_id' => $userId,
    ]);

    $updateDungeonProgress = $conn->prepare(
        'UPDATE dungeon_progress
         SET highest_unlocked_dungeon = GREATEST(highest_unlocked_dungeon, :highest_unlocked_dungeon)
         WHERE world_ID = :world_id'
    );
    $updateDungeonProgress->execute([
        'highest_unlocked_dungeon' => $nextUnlockedDungeon,
        'world_id' => $worldId,
    ]);

    $saveDungeon = $conn->prepare(
        'INSERT INTO dungeon_progress
            (world_ID, progress_ID, dungeon_name, level, highest_unlocked_dungeon)
         VALUES (:world_id, NULL, :dungeon_name, :level, :highest_unlocked_dungeon)
         ON DUPLICATE KEY UPDATE
            level = GREATEST(level, VALUES(level)),
            highest_unlocked_dungeon = GREATEST(
                highest_unlocked_dungeon,
                VALUES(highest_unlocked_dungeon)
            )'
    );
    $saveDungeon->execute([
        'world_id' => $worldId,
        'dungeon_name' => $dungeonNames[$dungeon],
        'level' => $dungeon,
        'highest_unlocked_dungeon' => $nextUnlockedDungeon,
    ]);

    $getProgress->execute(['world_id' => $worldId, 'user_id' => $userId]);
    $updatedProgress = $getProgress->fetch(PDO::FETCH_ASSOC);
    $conn->commit();
    respond(200, [
        'highestUnlockedDungeon' => (int) $updatedProgress['highest_unlocked_dungeon'],
        'completedDungeonCount' => (int) $updatedProgress['completed_dungeon_count'],
        'completedDungeon' => $dungeon,
    ]);
} catch (PDOException $error) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('Unable to save dungeon progress: ' . $error->getMessage());
    respond(500, ['error' => 'Unable to save dungeon progress. Please try again.']);
}
