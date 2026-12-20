-- ============================================================================
-- Migration: 20261219_auth_sessions_and_password_reset.sql
-- Auth foundation: server-side sessions, single-use password resets,
-- login throttling, and an email lookup index.
--
-- Apply:  mysql -u <user> -p <db> < 20261219_auth_sessions_and_password_reset.sql
-- ============================================================================

-- 1. Sessions (only SHA-256 hashes of tokens are stored) ----------------------
CREATE TABLE IF NOT EXISTS `user_session` (
  `SessionId` varchar(64) NOT NULL,
  `UserId` varchar(225) NOT NULL,
  `TokenHash` char(64) NOT NULL,
  `ExpiresAt` datetime NOT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `LastUsedAt` datetime DEFAULT NULL,
  `RevokedAt` datetime DEFAULT NULL,
  `UserAgent` varchar(500) DEFAULT NULL,
  `IpAddress` varchar(45) DEFAULT NULL,
  PRIMARY KEY (`SessionId`),
  UNIQUE KEY `uq_user_session_token` (`TokenHash`),
  KEY `idx_user_session_user` (`UserId`, `ExpiresAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 2. Single-use password resets ----------------------------------------------
CREATE TABLE IF NOT EXISTS `password_reset` (
  `ResetId` char(36) NOT NULL,
  `UserId` varchar(225) NOT NULL,
  `TokenHash` char(64) NOT NULL,
  `ExpiresAt` datetime NOT NULL,
  `UsedAt` datetime DEFAULT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ResetId`),
  UNIQUE KEY `uq_password_reset_token` (`TokenHash`),
  KEY `idx_password_reset_user` (`UserId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 3. Login / reset throttling ------------------------------------------------
CREATE TABLE IF NOT EXISTS `auth_attempt` (
  `Id` bigint NOT NULL AUTO_INCREMENT,
  `Action` varchar(40) NOT NULL,
  `Identifier` varchar(255) NOT NULL,
  `IpAddress` varchar(45) DEFAULT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`Id`),
  KEY `idx_auth_attempt_lookup` (`Action`, `Identifier`, `CreatedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 4. Email lookup index (skip if it already exists) ---------------------------
SET @idx_exists := (
  SELECT COUNT(*) FROM information_schema.statistics
  WHERE table_schema = DATABASE() AND table_name = 'user' AND index_name = 'idx_user_email'
);
SET @sql := IF(@idx_exists = 0,
  'CREATE INDEX idx_user_email ON user (Email)',
  'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- Rollback
-- ----------------------------------------------------------------------------
-- DROP TABLE IF EXISTS `auth_attempt`;
-- DROP TABLE IF EXISTS `password_reset`;
-- DROP TABLE IF EXISTS `user_session`;
-- DROP INDEX idx_user_email ON user;