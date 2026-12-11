<?php
define("DATABASE", "draedonia");
define("SERVERNAME", "localhost");
define("USERNAME", "root");
define("PASSWORD", "");
define("CRUD_TABLE", "accounts");

$servername = SERVERNAME;
$username = USERNAME;
$password = PASSWORD;
$dbname = DATABASE;

try {
    // Connect to MySQL without selecting a database
    $conn = new PDO(
        "mysql:host=$servername;charset=utf8mb4",
        $username,
        $password
    );
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Check whether the database already exists
    $checkDatabase = $conn->prepare(
        'SELECT SCHEMA_NAME
        FROM INFORMATION_SCHEMA.SCHEMATA
        WHERE SCHEMA_NAME = :dbname'
    );
    $checkDatabase->execute(['dbname' => $dbname]);
    $databaseExists = $checkDatabase->fetchColumn() !== false;

    if (!$databaseExists) {
        $conn->exec(
            "CREATE DATABASE `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci"
        );
    }

    $conn->exec("USE `$dbname`");

    // Import the schema only when creating the database
    if (!$databaseExists) {
        $sqlPath = __DIR__ . "/../SQL/Database.sql";

        if (!is_readable($sqlPath)) {
            throw new Exception("Database.sql is missing or unreadable: $sqlPath");
        }

        $sql = file_get_contents($sqlPath);
        if ($sql === false) {
            throw new Exception("Could not read Database.sql");
        }

        $conn->exec($sql);
    }

    // Keep existing databases up to date as well as newly-created databases.
    $conn->exec(
        'CREATE TABLE IF NOT EXISTS `player_worlds` (
            `world_ID` int(9) NOT NULL AUTO_INCREMENT,
            `user_ID` int(9) NOT NULL,
            `world_name` varchar(40) NOT NULL,
            `highest_unlocked_dungeon` tinyint(3) unsigned NOT NULL DEFAULT 1,
            `completed_dungeon_count` tinyint(3) unsigned NOT NULL DEFAULT 0,
            `is_active` tinyint(1) NOT NULL DEFAULT 0,
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`world_ID`),
            UNIQUE KEY `player_worlds_user_name` (`user_ID`, `world_name`),
            KEY `player_worlds_user_active` (`user_ID`, `is_active`),
            CONSTRAINT `player_worlds_ibfk_1`
                FOREIGN KEY (`user_ID`) REFERENCES `accounts` (`user_ID`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci'
    );

    $conn->exec(
        'CREATE TABLE IF NOT EXISTS `dungeon_progress` (
            `dungeon_progress_ID` int(9) NOT NULL AUTO_INCREMENT,
            `progress_ID` int(9) DEFAULT NULL,
            `world_ID` int(9) DEFAULT NULL,
            `dungeon_name` varchar(40) NOT NULL,
            `level` tinyint(3) unsigned NOT NULL,
            `highest_unlocked_dungeon` tinyint(3) unsigned NOT NULL DEFAULT 1,
            PRIMARY KEY (`dungeon_progress_ID`),
            UNIQUE KEY `dungeon_progress_world_name` (`world_ID`, `dungeon_name`),
            KEY `progress_ID` (`progress_ID`),
            KEY `dungeon_progress_world_ID` (`world_ID`),
            CONSTRAINT `dungeon_progress_ibfk_1`
                FOREIGN KEY (`progress_ID`) REFERENCES `progress` (`progress_ID`),
            CONSTRAINT `dungeon_progress_world_ibfk_1`
                FOREIGN KEY (`world_ID`) REFERENCES `player_worlds` (`world_ID`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci'
    );

    $dungeonProgressColumns = $conn->prepare(
        'SELECT COLUMN_NAME, IS_NULLABLE
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = :dbname AND TABLE_NAME = :table_name'
    );
    $dungeonProgressColumns->execute([
        'dbname' => $dbname,
        'table_name' => 'dungeon_progress',
    ]);
    $dungeonProgressColumnInfo = [];
    foreach ($dungeonProgressColumns->fetchAll(PDO::FETCH_ASSOC) as $column) {
        $dungeonProgressColumnInfo[$column['COLUMN_NAME']] = $column['IS_NULLABLE'];
    }

    $addedDungeonWorldColumn = false;
    if (!isset($dungeonProgressColumnInfo['world_ID'])) {
        $conn->exec(
            'ALTER TABLE `dungeon_progress` ADD COLUMN `world_ID` int(9) DEFAULT NULL AFTER `progress_ID`'
        );
        $addedDungeonWorldColumn = true;
    }
    if (($dungeonProgressColumnInfo['progress_ID'] ?? 'NO') !== 'YES') {
        $conn->exec(
            'ALTER TABLE `dungeon_progress` MODIFY COLUMN `progress_ID` int(9) DEFAULT NULL'
        );
    }
    if (!isset($dungeonProgressColumnInfo['highest_unlocked_dungeon'])) {
        $conn->exec(
            'ALTER TABLE `dungeon_progress`
             ADD COLUMN `highest_unlocked_dungeon` tinyint(3) unsigned NOT NULL DEFAULT 1'
        );
    }

    $dungeonNameColumn = $conn->prepare(
        'SELECT CHARACTER_MAXIMUM_LENGTH
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = :dbname
           AND TABLE_NAME = :table_name
           AND COLUMN_NAME = :column_name'
    );
    $dungeonNameColumn->execute([
        'dbname' => $dbname,
        'table_name' => 'dungeon_progress',
        'column_name' => 'dungeon_name',
    ]);
    if ((int) $dungeonNameColumn->fetchColumn() < 40) {
        $conn->exec(
            'ALTER TABLE `dungeon_progress` MODIFY COLUMN `dungeon_name` varchar(40) NOT NULL'
        );
    }

    $dungeonWorldIndex = $conn->prepare(
        'SELECT INDEX_NAME
         FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = :dbname
           AND TABLE_NAME = :table_name
           AND INDEX_NAME = :index_name'
    );
    $dungeonWorldIndex->execute([
        'dbname' => $dbname,
        'table_name' => 'dungeon_progress',
        'index_name' => 'dungeon_progress_world_name',
    ]);
    if ($dungeonWorldIndex->fetchColumn() === false) {
        $conn->exec(
            'ALTER TABLE `dungeon_progress`
             ADD UNIQUE KEY `dungeon_progress_world_name` (`world_ID`, `dungeon_name`)'
        );
    }

    $dungeonWorldForeignKey = $conn->prepare(
        'SELECT CONSTRAINT_NAME
         FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = :dbname
           AND TABLE_NAME = :table_name
           AND COLUMN_NAME = :column_name
           AND REFERENCED_TABLE_NAME = :referenced_table'
    );
    $dungeonWorldForeignKey->execute([
        'dbname' => $dbname,
        'table_name' => 'dungeon_progress',
        'column_name' => 'world_ID',
        'referenced_table' => 'player_worlds',
    ]);
    if ($dungeonWorldForeignKey->fetchColumn() === false) {
        $conn->exec(
            'ALTER TABLE `dungeon_progress`
             ADD CONSTRAINT `dungeon_progress_world_ibfk_1`
             FOREIGN KEY (`world_ID`) REFERENCES `player_worlds` (`world_ID`) ON DELETE CASCADE'
        );
    }

    $highestUnlockedColumn = $conn->prepare(
        'SELECT COLUMN_NAME
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = :dbname
           AND TABLE_NAME = :table_name
           AND COLUMN_NAME = :column_name'
    );
    $highestUnlockedColumn->execute([
        'dbname' => $dbname,
        'table_name' => 'player_worlds',
        'column_name' => 'highest_unlocked_dungeon',
    ]);
    if ($highestUnlockedColumn->fetchColumn() === false) {
        $conn->exec(
            'ALTER TABLE `player_worlds`
             ADD COLUMN `highest_unlocked_dungeon` tinyint(3) unsigned NOT NULL DEFAULT 1'
        );
    }

    $completedCountColumn = $conn->prepare(
        'SELECT COLUMN_NAME
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = :dbname
           AND TABLE_NAME = :table_name
           AND COLUMN_NAME = :column_name'
    );
    $completedCountColumn->execute([
        'dbname' => $dbname,
        'table_name' => 'player_worlds',
        'column_name' => 'completed_dungeon_count',
    ]);
    if ($completedCountColumn->fetchColumn() === false) {
        $conn->exec(
            'ALTER TABLE `player_worlds`
             ADD COLUMN `completed_dungeon_count` tinyint(3) unsigned NOT NULL DEFAULT 0'
        );
    }

    $conn->exec(
        'UPDATE `player_worlds`
         SET `completed_dungeon_count` = GREATEST(
             `completed_dungeon_count`,
             GREATEST(0, `highest_unlocked_dungeon` - 1)
         )'
    );

    $legacyProgressTable = $conn->prepare(
        'SELECT TABLE_NAME
         FROM INFORMATION_SCHEMA.TABLES
         WHERE TABLE_SCHEMA = :dbname AND TABLE_NAME = :table_name'
    );
    $legacyProgressTable->execute([
        'dbname' => $dbname,
        'table_name' => 'player_dungeon_progress',
    ]);
    if ($legacyProgressTable->fetchColumn() !== false) {
        $conn->exec(
            'INSERT IGNORE INTO player_worlds (user_ID, world_name, highest_unlocked_dungeon, is_active)
             SELECT accounts.user_ID, \'World 1\',
                    COALESCE(player_dungeon_progress.highest_unlocked_dungeon, 1), 1
             FROM accounts
             LEFT JOIN player_dungeon_progress
                ON player_dungeon_progress.user_ID = accounts.user_ID
             LEFT JOIN player_worlds AS existing_world
                ON existing_world.user_ID = accounts.user_ID
             WHERE existing_world.world_ID IS NULL'
        );
    } else {
        $conn->exec(
            'INSERT IGNORE INTO player_worlds (user_ID, world_name, highest_unlocked_dungeon, is_active)
             SELECT accounts.user_ID, \'World 1\', 1, 1
             FROM accounts
             LEFT JOIN player_worlds AS existing_world
                ON existing_world.user_ID = accounts.user_ID
             WHERE existing_world.world_ID IS NULL'
        );
    }

    if ($addedDungeonWorldColumn) {
        $conn->exec(
            'INSERT INTO dungeon_progress
                (world_ID, progress_ID, dungeon_name, level, highest_unlocked_dungeon)
             SELECT player_worlds.world_ID, NULL, completed_dungeons.dungeon_name,
                    completed_dungeons.dungeon_level, player_worlds.highest_unlocked_dungeon
             FROM player_worlds
             JOIN (
                SELECT 1 AS dungeon_level, \'The haunted vault\' AS dungeon_name
                UNION ALL SELECT 2, \'The Crystal Sanctum\'
                UNION ALL SELECT 3, \'The Ember Depths\'
             ) AS completed_dungeons
                ON completed_dungeons.dungeon_level <= player_worlds.completed_dungeon_count
             ON DUPLICATE KEY UPDATE
                level = GREATEST(level, VALUES(level)),
                highest_unlocked_dungeon = GREATEST(
                    highest_unlocked_dungeon,
                    VALUES(highest_unlocked_dungeon)
                )'
        );
    }

    return $conn;
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>