SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `debt_acknowledgements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `document_no` varchar(50) NOT NULL,
  `hn` varchar(9) NOT NULL,
  `patient_name` varchar(255) DEFAULT NULL,
  `citizen_id` varchar(13) DEFAULT NULL,
  `acknowledged_date` date NOT NULL,
  `acknowledged_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('ACTIVE','PAID','CANCELLED') NOT NULL DEFAULT 'ACTIVE',
  `note` text DEFAULT NULL,
  `document_file_path` varchar(255) DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_by` varchar(100) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `cancelled_by` varchar(100) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancel_reason` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_debt_ack_document_no` (`document_no`),
  KEY `idx_debt_ack_hn` (`hn`),
  KEY `idx_debt_ack_date` (`acknowledged_date`),
  KEY `idx_debt_ack_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `debt_acknowledgement_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `acknowledgement_id` int NOT NULL,
  `finance_number` varchar(50) DEFAULT NULL,
  `vn` varchar(20) DEFAULT NULL,
  `an` varchar(20) DEFAULT NULL,
  `hn` varchar(9) NOT NULL,
  `patient_type` enum('OPD','IPD') DEFAULT NULL,
  `bill_date` date DEFAULT NULL,
  `original_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `accepted_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_debt_ack_item_ack` (`acknowledgement_id`),
  KEY `idx_debt_ack_item_hn` (`hn`),
  KEY `idx_debt_ack_item_vn` (`vn`),
  KEY `idx_debt_ack_item_finance` (`finance_number`),
  CONSTRAINT `fk_debt_ack_item_ack`
    FOREIGN KEY (`acknowledgement_id`)
    REFERENCES `debt_acknowledgements` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `debt_acknowledgement_payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `acknowledgement_id` int NOT NULL,
  `payment_date` date NOT NULL,
  `payment_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `receipt_no` varchar(100) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cancelled_by` varchar(100) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancel_reason` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_debt_ack_payment_ack` (`acknowledgement_id`),
  KEY `idx_debt_ack_payment_date` (`payment_date`),
  CONSTRAINT `fk_debt_ack_payment_ack`
    FOREIGN KEY (`acknowledgement_id`)
    REFERENCES `debt_acknowledgements` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
