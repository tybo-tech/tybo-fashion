-- ============================================================================
-- Migration: 20261219_order_integrity.sql
-- Server-authoritative numbering, idempotent order placement and a verified
-- PayFast payment ledger.
--
-- Apply: mysql -u <user> -p <db> < 20261219_order_integrity.sql
-- ============================================================================

-- 1. Atomic document numbers (one row per company, issued inside a tx) ------
CREATE TABLE IF NOT EXISTS `document_counter` (
  `Scope` varchar(255) NOT NULL,
  `NextValue` bigint NOT NULL DEFAULT 0,
  `UpdatedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`Scope`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Seed from the highest JOB / INV number already used per company.
INSERT INTO `document_counter` (`Scope`, `NextValue`)
SELECT CONCAT('job:', CompanyId), MAX(n) FROM (
  SELECT CompanyId, CAST(NULLIF(REGEXP_REPLACE(JobNo, '[^0-9]', ''), '') AS UNSIGNED) AS n
  FROM job
  WHERE CompanyId IS NOT NULL AND CompanyId <> '' AND JobNo <> ''
  UNION ALL
  SELECT CompanyId, CAST(NULLIF(REGEXP_REPLACE(JSON_UNQUOTE(JSON_EXTRACT(Metadata, '$.InvoiceNo')), '[^0-9]', ''), '') AS UNSIGNED)
  FROM job
  WHERE CompanyId IS NOT NULL AND CompanyId <> '' AND Metadata IS NOT NULL
    AND JSON_VALID(Metadata) AND JSON_EXTRACT(Metadata, '$.InvoiceNo') IS NOT NULL
) x
GROUP BY CompanyId
ON DUPLICATE KEY UPDATE NextValue = GREATEST(NextValue, VALUES(NextValue));

-- 2. Idempotency: one placed order per checkout key --------------------------
CREATE TABLE IF NOT EXISTS `order_request` (
  `RequestKey` varchar(255) NOT NULL,
  `JobId` varchar(225) NOT NULL,
  `CreatedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`RequestKey`),
  KEY `idx_order_request_job` (`JobId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- 3. Verified payment notifications (idempotent by provider payment id) ------
CREATE TABLE IF NOT EXISTS `payment_notification` (
  `NotificationId` char(36) NOT NULL,
  `Provider` varchar(30) NOT NULL,
  `ProviderPaymentId` varchar(100) NOT NULL,
  `MerchantPaymentId` varchar(225) DEFAULT NULL,
  `Amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `Status` varchar(30) NOT NULL,
  `JobId` varchar(225) DEFAULT NULL,
  `AppliedAt` datetime DEFAULT NULL,
  `RawPayload` text,
  `CreatedAt` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`NotificationId`),
  UNIQUE KEY `uq_payment_notification` (`Provider`, `ProviderPaymentId`),
  KEY `idx_payment_notification_merchant` (`MerchantPaymentId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ----------------------------------------------------------------------------
-- Rollback
-- ----------------------------------------------------------------------------
-- DROP TABLE IF EXISTS `payment_notification`;
-- DROP TABLE IF EXISTS `order_request`;
-- DROP TABLE IF EXISTS `document_counter`;