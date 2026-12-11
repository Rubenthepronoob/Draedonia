SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE TABLE IF NOT EXISTS `accounts` (
  `user_ID` int(9) NOT NULL AUTO_INCREMENT,
  `username` varchar(15) NOT NULL,
  `email` varchar(254) NOT NULL,
  `password` varchar(255) NOT NULL,
  `date` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  PRIMARY KEY (`user_ID`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `player_character` (
  `Character_ID` int(9) NOT NULL AUTO_INCREMENT,
  `user_ID` int(9) NOT NULL,
  `name` varchar(15) NOT NULL,
  `Level` tinyint(3) NOT NULL,
  `hp` int(4) NOT NULL,
  `dmg` int(4) NOT NULL,
  PRIMARY KEY (`Character_ID`),
  KEY `user_ID` (`user_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `progress` (
  `progress_ID` int(9) NOT NULL AUTO_INCREMENT,
  `character_ID` int(9) NOT NULL,
  `score` int(9) NOT NULL,
  `current_dungeon` tinyint(3) NOT NULL,
  PRIMARY KEY (`progress_ID`),
  KEY `character_ID` (`character_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `dungeon_progress` (
  `dungeon_progress_ID` int(9) NOT NULL AUTO_INCREMENT,
  `progress_ID` int(9) DEFAULT NULL,
  `world_ID` int(9) DEFAULT NULL,
  `dungeon_name` varchar(40) NOT NULL,
  `level` tinyint(3) unsigned NOT NULL,
  `highest_unlocked_dungeon` tinyint(3) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`dungeon_progress_ID`),
  UNIQUE KEY `dungeon_progress_world_name` (`world_ID`, `dungeon_name`),
  KEY `progress_ID` (`progress_ID`),
  KEY `dungeon_progress_world_ID` (`world_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `player_worlds` (
  `world_ID` int(9) NOT NULL AUTO_INCREMENT,
  `user_ID` int(9) NOT NULL,
  `world_name` varchar(40) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`world_ID`),
  UNIQUE KEY `player_worlds_user_name` (`user_ID`, `world_name`),
  KEY `player_worlds_user_active` (`user_ID`, `is_active`),
  CONSTRAINT `player_worlds_ibfk_1`
    FOREIGN KEY (`user_ID`) REFERENCES `accounts` (`user_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


ALTER TABLE `player_character`
  ADD CONSTRAINT `player_character_ibfk_1` FOREIGN KEY (`user_ID`) REFERENCES `accounts` (`user_ID`);

ALTER TABLE `progress`
  ADD CONSTRAINT `progress_ibfk_1` FOREIGN KEY (`character_ID`) REFERENCES `player_character` (`Character_ID`);

ALTER TABLE `dungeon_progress`
  ADD CONSTRAINT `dungeon_progress_ibfk_1` FOREIGN KEY (`progress_ID`) REFERENCES `progress` (`progress_ID`);

ALTER TABLE `dungeon_progress`
  ADD CONSTRAINT `dungeon_progress_world_ibfk_1` FOREIGN KEY (`world_ID`) REFERENCES `player_worlds` (`world_ID`) ON DELETE CASCADE;

COMMIT;
