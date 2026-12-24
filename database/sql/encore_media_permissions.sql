-- Encore Media hierarchical access permissions
-- Run this only when Laravel migrations cannot be executed.

CREATE TABLE IF NOT EXISTS `encore_media_permissions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `relative_path` TEXT NOT NULL,
    `path_hash` CHAR(64) NOT NULL,
    `can_view` TINYINT(1) NOT NULL DEFAULT 1,
    `can_edit` TINYINT(1) NOT NULL DEFAULT 0,
    `can_delete` TINYINT(1) NOT NULL DEFAULT 0,
    `granted_by` INT UNSIGNED NOT NULL,
    `expires_at` TIMESTAMP NULL DEFAULT NULL,
    `active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `encore_media_user_path_unique` (`user_id`, `path_hash`),
    KEY `encore_media_permissions_user_id_index` (`user_id`),
    KEY `encore_media_permissions_granted_by_index` (`granted_by`),
    KEY `encore_media_permissions_expires_at_index` (`expires_at`),
    KEY `encore_media_permissions_active_index` (`active`),
    KEY `encore_media_user_active_index` (`user_id`, `active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @encore_media_batch = (
    SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`
);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_09_16_000000_create_encore_media_permissions_table', @encore_media_batch
WHERE NOT EXISTS (
    SELECT 1 FROM `migrations`
    WHERE `migration` = '2026_09_16_000000_create_encore_media_permissions_table'
);
