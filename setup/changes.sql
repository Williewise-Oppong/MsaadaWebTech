-- setup/changes.sql
-- Brings an older Msaada database up to date (admin approval, log in limit, no duplicate columns).
-- Only needed for a database made before these changes.
--
-- HOW TO USE IT
--   Select the msaada database in phpMyAdmin, open the Import tab and choose this file.
--   (Or, in a terminal:  mysql -u root msaada < setup/changes.sql)
--
-- RUNNING IT AGAIN IS SAFE: each change is skipped if it is already there.
-- Works on MySQL and MariaDB.
--
-- @author Ewurakua Amoah

-- 1. Wrong passwords, for the log in limit -----------------------------------------------------------

CREATE TABLE IF NOT EXISTS `Login_Attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `attempt_key` char(64) NOT NULL,
  `attempted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `attempt_key` (`attempt_key`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Every admin decision, shown on the admin's user page --------------------------------------------

CREATE TABLE IF NOT EXISTS `Admin_History` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `change_text` varchar(255) NOT NULL,
  `reason` varchar(255) NOT NULL DEFAULT '',
  `changed_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. New columns in Users ----------------------------------------------------------------------------
--   status     'pending' (new NGO), 'allowed' or 'blocked'
--   verified   1 = NGO has the "Verified by Msaada" badge
--   note       the admin's private note
--   created_at sign up date

-- Are the columns there already? (1 = yes, 0 = no)
SET @has_columns = (SELECT COUNT(*) FROM information_schema.COLUMNS
                    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Users' AND COLUMN_NAME = 'verified');

-- Add them only if they are missing
SET @sql = IF(@has_columns = 0,
    'ALTER TABLE `Users`
        ADD COLUMN `status` varchar(20) NOT NULL DEFAULT ''allowed'',
        ADD COLUMN `verified` tinyint(1) NOT NULL DEFAULT 0,
        ADD COLUMN `note` text DEFAULT NULL,
        ADD COLUMN `created_at` datetime DEFAULT NULL',
    'DO 0');
PREPARE step FROM @sql;
EXECUTE step;
DEALLOCATE PREPARE step;

-- The NGOs that were already here start verified (only the first time)
SET @sql = IF(@has_columns = 0, 'UPDATE `Users` SET `verified` = 1 WHERE `role` = 1', 'DO 0');
PREPARE step FROM @sql;
EXECUTE step;
DEALLOCATE PREPARE step;

-- 4. The first admin ---------------------------------------------------------------------------------
--   Log in: admin@msaada.org.gh   password: msaadaadmin123

INSERT INTO `Users` (`email`, `password`, `role`, `status`, `created_at`)
SELECT 'admin@msaada.org.gh', '$2y$10$7R9LnG/8eTVLIr3saeHOrOHsz5WGP72D/nmhiRnnkt9tpYcPzU9oq', 2, 'allowed', NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `Users` WHERE `email` = 'admin@msaada.org.gh');

-- 5. Remove the two columns stored twice ---------------------------------------------------------------
--   opportunities_dets.deadline  (same as Opportunities.deadline)
--   opportunities_dets.overview  (same as Opportunities.description)

-- Is the overview column still there? (1 = yes)
SET @has_overview = (SELECT COUNT(*) FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'opportunities_dets' AND COLUMN_NAME = 'overview');

-- Keep the text: copy the overview into an empty description first
SET @sql = IF(@has_overview = 1,
    'UPDATE `Opportunities` o JOIN `opportunities_dets` d ON d.id = o.id
     SET o.description = d.overview
     WHERE (o.description IS NULL OR o.description = '''') AND d.overview <> ''''',
    'DO 0');
PREPARE step FROM @sql;
EXECUTE step;
DEALLOCATE PREPARE step;

-- Drop the overview column
SET @sql = IF(@has_overview = 1, 'ALTER TABLE `opportunities_dets` DROP COLUMN `overview`', 'DO 0');
PREPARE step FROM @sql;
EXECUTE step;
DEALLOCATE PREPARE step;

-- Drop the deadline column (if it is still there)
SET @has_deadline = (SELECT COUNT(*) FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'opportunities_dets' AND COLUMN_NAME = 'deadline');
SET @sql = IF(@has_deadline = 1, 'ALTER TABLE `opportunities_dets` DROP COLUMN `deadline`', 'DO 0');
PREPARE step FROM @sql;
EXECUTE step;
DEALLOCATE PREPARE step;
