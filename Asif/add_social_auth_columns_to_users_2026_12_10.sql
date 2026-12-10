-- Social Auth (Google & Facebook) columns for users table
-- Date: 2026-12-10
-- Makes email, phone, and password nullable for social login users,
-- and adds avatar, google_id, and facebook_id (unique, nullable).

ALTER TABLE `users`
    MODIFY COLUMN `email` VARCHAR(255) NULL,
    MODIFY COLUMN `phone` VARCHAR(50) NULL,
    MODIFY COLUMN `password` VARCHAR(255) NULL,
    ADD COLUMN `avatar` VARCHAR(500) NULL AFTER `name`,
    ADD COLUMN `google_id` VARCHAR(191) NULL AFTER `email`,
    ADD COLUMN `facebook_id` VARCHAR(191) NULL AFTER `google_id`,
    ADD UNIQUE INDEX `users_google_id_unique` (`google_id`),
    ADD UNIQUE INDEX `users_facebook_id_unique` (`facebook_id`);
