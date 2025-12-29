<?php

use App\Database\Migrations\BaseMigration;
use Illuminate\Support\Collection;

/**
 * Version 2.14.0 migration.
 *
 * Stored procedure rewritten in PHP for better DB compatibility.
 */
return new class extends BaseMigration {
    public function up(): void
    {
        // Skip if the earlier implementation executed successfully.
        if ($this->schema->hasTable('store_package_action_executions'))
            return;

        if (!$this->schema->hasTable('store_package_actions'))
            $this->execUnprepared($this->getSqlBeforeDelimitedActions());

        $this->migrateDelimitedActions();

        $this->execUnprepared($this->getSqlAfterDelimitedActions());
    }

    private function getSqlBeforeDelimitedActions(): string
    {
        $sql = '';

        if ($this->db->table('information_schema.REFERENTIAL_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', $this->db->connection()->getDatabaseName())
            ->where('CONSTRAINT_NAME', 'FK_team_users')
            ->doesntExist()
        )
            $sql .= 'DELETE FROM `team` WHERE `team`.`user_id` NOT IN (SELECT `id` FROM `users`);
                ALTER TABLE `team`
                    ADD CONSTRAINT `FK_team_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE CASCADE;';

        if ($this->db->table('information_schema.STATISTICS')
            ->where('INDEX_SCHEMA', $this->db->connection()->getDatabaseName())
            ->where('TABLE_NAME', 'store_packages')
            ->where('INDEX_NAME', 'FK_store_packages_groups')
            ->exists()
        )
            $sql .= 'ALTER TABLE `store_packages`
                RENAME INDEX `FK_store_packages_groups` TO `FK_store_packages_roles`;';

        $legacyUserConstraints = $this->db->table('information_schema.REFERENTIAL_CONSTRAINTS')
            ->where('CONSTRAINT_SCHEMA', $this->db->connection()->getDatabaseName())
            ->where('REFERENCED_TABLE_NAME', 'users')
            ->where('UNIQUE_CONSTRAINT_NAME', 'steamid')
            ->select(['CONSTRAINT_NAME AS name', 'TABLE_NAME AS table'])
            ->get();

        foreach ($legacyUserConstraints as $constraint)
            $sql .= "ALTER TABLE `{$constraint->table}`
                DROP FOREIGN KEY `{$constraint->name}`;";

        return $sql . "ALTER TABLE `store_package_purchases`
            CHANGE COLUMN `package_id` `package_id` INT(10) UNSIGNED NULL DEFAULT NULL AFTER `id`,
            DROP FOREIGN KEY `FK_store_package_purchases_store_packages`;
        ALTER TABLE `store_packages`
            CHANGE COLUMN `id` `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT FIRST;
        ALTER TABLE `store_package_purchases`
            ADD CONSTRAINT `FK_store_package_purchases_store_packages` FOREIGN KEY (`package_id`) REFERENCES `store_packages` (`id`) ON UPDATE CASCADE ON DELETE SET NULL;

       CREATE TABLE IF NOT EXISTS `store_package_actions` (
            `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            `store_package_id` INT(10) UNSIGNED NOT NULL,
            `type` VARCHAR(255) NOT NULL,
            `payload` VARCHAR(10240) NULL DEFAULT NULL,
            `phase` ENUM('REDEEMABLE','ACTIVE','EXPIRING') NOT NULL DEFAULT 'REDEEMABLE',
            `user_presence_required` TINYINT(1) NULL DEFAULT '1',
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `FK_store_package_actions_store_packages` (`store_package_id`),
            CONSTRAINT `FK_store_package_actions_store_packages` FOREIGN KEY (`store_package_id`) REFERENCES `store_packages` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
        ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci;";
    }

    private function migrateDelimitedActions(): void
    {
        $this->migrateDelimitedAction('perma_weapons', ',', 'spawn_weapon', 'ACTIVE');
        $this->migrateDelimitedAction('commands', ';', 'command', 'REDEEMABLE');
        $this->migrateDelimitedAction('expiry_commands', ';', 'command', 'EXPIRING');
    }

    private function migrateDelimitedAction($legacyColumn, $delimiter, $type, $phase)
    {
        $packages = $this->db
            ->table('store_packages')
            ->whereNotNull($legacyColumn)
            ->chunkById(
                20,
                fn (Collection $packages) =>
                $packages->each(
                    fn (object $package) => (new Collection(
                        \explode($delimiter, $package->{$legacyColumn})
                    ))
                        ->each(
                            fn (string $payload) =>
                            $this->db->table('store_package_actions')
                                ->insert([
                                    'store_package_id' => $package->id,
                                    'type' => $type,
                                    'payload' => $payload,
                                    'phase' => $phase,
                                ])
                        )
                )
            );
    }

    private function getSqlAfterDelimitedActions(): string
    {
        return "INSERT INTO `store_package_actions` (`store_package_id`, `type`, `payload`, `user_presence_required`)
            SELECT `id`, 'role_grant', `rid`, NULL FROM `store_packages` WHERE `rid` IS NOT NULL;
        INSERT INTO `store_package_actions` (`store_package_id`, `type`, `payload`, `phase`, `user_presence_required`)
            SELECT `id`, 'role_revoke', `rid`, 'EXPIRING', NULL FROM `store_packages` WHERE `rid` IS NOT NULL;

        INSERT INTO `store_package_actions` (`store_package_id`, `type`, `payload`)
            SELECT `id`, 'darkrp_money', `darkrpmoney` FROM `store_packages` WHERE `darkrpmoney` IS NOT NULL;

        INSERT INTO `store_package_actions` (`store_package_id`, `type`, `payload`)
            SELECT `id`, 'pointshop_points', `pspoints` FROM `store_packages` WHERE `pspoints` IS NOT NULL;

        INSERT INTO `store_package_actions` (`store_package_id`, `type`, `payload`)
            SELECT `id`, 'pointshop2_standard_points', `ps2points` FROM `store_packages` WHERE `ps2points` IS NOT NULL;

        INSERT INTO `store_package_actions` (`store_package_id`, `type`, `payload`)
            SELECT `id`, 'pointshop2_premium_points', `ps2premiumpoints` FROM `store_packages` WHERE `ps2premiumpoints` IS NOT NULL;

        INSERT INTO `store_package_actions` (`store_package_id`, `type`, `payload`)
            SELECT `id`, 'glua', REPLACE(`lua`, 'ply', 'player.GetBySteamID64(\'{user.steamid64}\')') FROM `store_packages` WHERE `lua` IS NOT NULL;

        INSERT INTO `store_package_actions` (`store_package_id`, `type`, `payload`, `phase`)
            SELECT `id`, 'glua', REPLACE(`expiry_lua`, 'ply', 'player.GetBySteamID64(\'{user.steamid64}\')'), 'EXPIRING' FROM `store_packages` WHERE `expiry_lua` IS NOT NULL;

        ALTER TABLE `store_packages`
            DROP COLUMN `rid`,
            DROP COLUMN `darkrpmoney`,
            DROP COLUMN `pspoints`,
            DROP COLUMN `ps2points`,
            DROP COLUMN `ps2premiumpoints`,
            DROP COLUMN `perma_weapons`,
            DROP COLUMN `lua`,
            DROP COLUMN `expiry_lua`,
            DROP COLUMN `commands`,
            DROP COLUMN `expiry_commands`,
            DROP INDEX `FK_store_packages_roles`,
            DROP FOREIGN KEY `FK_store_packages_roles`;

        ALTER TABLE `servers`
            MODIFY COLUMN `address` VARCHAR(255) NULL DEFAULT NULL,
        	ADD COLUMN `metadata` JSON NULL DEFAULT NULL AFTER `featured`,
        	ADD COLUMN `token_restrict_address` TINYINT NULL DEFAULT NULL AFTER `role_sync_create`,
            ADD COLUMN `token_last_used_at` TIMESTAMP NULL DEFAULT NULL AFTER `order`,
            ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `token_last_used_at`,
            ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;

        ALTER TABLE `store_package_purchases`
            CHANGE COLUMN `id` `id` INT UNSIGNED NOT NULL AUTO_INCREMENT FIRST;

        CREATE TABLE `store_package_action_executions` (
            `id` INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            `store_package_action_id` INT(10) UNSIGNED NOT NULL,
            `store_package_purchase_id` INT(10) UNSIGNED NOT NULL,
            `status` ENUM('QUEUED','PENDING','SUCCEEDED','FAILED') NOT NULL DEFAULT 'PENDING',
            `error` TEXT NULL DEFAULT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `FK_store_package_action_executions_store_package_actions` (`store_package_action_id`),
            INDEX `FK_store_package_action_executions_store_package_purchases` (`store_package_purchase_id`),
            CONSTRAINT `FK_store_package_action_executions_store_package_actions` FOREIGN KEY (`store_package_action_id`) REFERENCES `store_package_actions` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
            CONSTRAINT `FK_store_package_action_executions_store_package_purchases` FOREIGN KEY (`store_package_purchase_id`) REFERENCES `store_package_purchases` (`id`) ON UPDATE CASCADE ON DELETE CASCADE
        ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci;

        INSERT INTO `store_package_action_executions` (`store_package_action_id`, `store_package_purchase_id`, `status`)
            SELECT `a`.`id`, `p`.`id`, 'SUCCEEDED'
                FROM `store_package_purchases` `p`
                JOIN `store_package_actions` `a`
                    ON `p`.`package_id` = `a`.`store_package_id` AND `a`.`phase` = 'REDEEMABLE'
                WHERE `p`.`redeemed` = 1;

        INSERT INTO `store_package_action_executions` (`store_package_action_id`, `store_package_purchase_id`, `status`)
            SELECT `a`.`id`, `p`.`id`, 'SUCCEEDED'
                FROM `store_package_purchases` `p`
                JOIN `store_package_actions` `a`
                    ON `p`.`package_id` = `a`.`store_package_id` AND `a`.`phase` = 'EXPIRING'
                WHERE `p`.`expired` = 1;

        ALTER TABLE `store_package_purchases`
            DROP COLUMN `redeemed`,
            DROP COLUMN `expired`;

        UPDATE `settings` SET `category` = 'appearance' WHERE `category` = 'general'
            AND `setting` IN ('background_img', 'color_scheme', 'community_logo', 'custom_css', 'favicon', 'steam_sign_in_btn');
        UPDATE `settings` SET `setting` = 'background_image'
            WHERE `category` = 'appearance' AND `setting` = 'background_img';
        UPDATE `settings` SET `setting` = 'modifier_auth_branding_uniform'
            WHERE `category` = 'appearance' AND `setting` = 'steam_sign_in_btn';
        REPLACE INTO `settings` (`setting`, `category`, `value`) SELECT 'modifier_blur', 'appearance', '0.8'
            WHERE EXISTS(SELECT * FROM `settings` WHERE `setting` = 'color_scheme' AND `value` = 'darkblurred');
        REPLACE INTO `settings` (`setting`, `category`, `value`) SELECT 'modifier_seasonal_winter', 'appearance', '1'
            WHERE EXISTS(SELECT * FROM `settings` WHERE `setting` = 'color_scheme' AND `value` = 'winter');
        REPLACE INTO `settings` (`setting`, `category`, `value`) SELECT 'modifier_box_shadow', 'appearance', '1'
            WHERE EXISTS(SELECT * FROM `settings` WHERE `setting` = 'color_scheme' AND `value` = 'light');
        REPLACE INTO `settings` (`setting`, `category`, `value`) SELECT 'modifier_gradient', 'appearance', '1'
            WHERE EXISTS(SELECT * FROM `settings` WHERE `setting` = 'color_scheme' AND `value` = 'light');
        REPLACE INTO `settings` (`setting`, `category`, `value`) SELECT 'modifier_slant', 'appearance', '1'
            WHERE EXISTS(SELECT * FROM `settings` WHERE `setting` = 'color_scheme' AND `value` = 'light');
        REPLACE INTO `settings` (`setting`, `category`, `value`) SELECT 'color_scheme', 'appearance', 'dark'
            WHERE EXISTS(SELECT * FROM `settings` WHERE `setting` = 'color_scheme' AND `value` IN ('darkblurred', 'winter'));
        REPLACE INTO `settings` (`setting`, `category`, `value`) SELECT 'modifier_uppercase', 'appearance', '1'
            WHERE EXISTS(SELECT * FROM `settings` WHERE `setting` = 'color_scheme' AND `value` = 'dark');
        REPLACE INTO `settings` (`setting`, `category`, `value`) SELECT 'modifier_navbar_wide', 'appearance', '1'
            WHERE EXISTS(SELECT * FROM `settings` WHERE `setting` = 'navbar_style' AND `value` = 'wide');

        DELETE `store_credits` FROM `store_credits`
            LEFT JOIN `users` ON `store_credits`.`user_id` = `users`.`id`
            WHERE `users`.`id` IS NULL;

        ALTER TABLE `store_credits`
            ADD COLUMN `id` INT UNSIGNED NOT NULL AUTO_INCREMENT FIRST,
            CHANGE COLUMN `credits` `balance` MEDIUMINT UNSIGNED NOT NULL DEFAULT 0 AFTER `user_id`,
            ADD COLUMN `actor_user_id` INT UNSIGNED NULL DEFAULT NULL AFTER `balance`,
            ADD COLUMN `metadata` JSON NULL DEFAULT NULL AFTER `actor_user_id`,
            ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `metadata`,
            DROP PRIMARY KEY,
            ADD PRIMARY KEY (`id`),
            ADD CONSTRAINT `FK_store_credits_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE CASCADE,
            ADD CONSTRAINT `FK_store_credits_users_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE ON DELETE SET NULL;

        ALTER TABLE `store_package_purchases`
            ADD COLUMN `store_credit_id` INT(10) UNSIGNED NULL DEFAULT NULL AFTER `payment_id`,
            ADD COLUMN `metadata` JSON NULL DEFAULT NULL AFTER `user_id`,
            ADD CONSTRAINT `FK_store_package_purchases_store_credits` FOREIGN KEY (`store_credit_id`) REFERENCES `store_credits` (`id`) ON UPDATE CASCADE ON DELETE SET NULL;

        UPDATE `store_package_purchases`
            SET `metadata` = JSON_SET(COALESCE(`metadata`, '{}'), '$.package_name', `package_name`)
            WHERE `package_name` IS NOT NULL;

        UPDATE `store_package_purchases`
            SET `metadata` = JSON_SET(COALESCE(`metadata`, '{}'), '$.package_cost_credits', `package_cost_credits`)
            WHERE `payment_id` IS NULL AND `package_cost_credits` > 0;

        UPDATE `store_package_purchases`
            SET `metadata` = JSON_SET(COALESCE(`metadata`, '{}'), '$.source', 'grant')
            WHERE `payment_id` IS NULL AND `package_cost_credits` IS NULL;

        ALTER TABLE `store_package_purchases`
            DROP COLUMN `package_name`,
            DROP COLUMN `package_cost_credits`;

        CREATE TABLE IF NOT EXISTS `user_external_accounts` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` INT UNSIGNED NOT NULL,
            `source_id` VARCHAR(255) NOT NULL,
            `external_account_id` VARCHAR(255) NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE INDEX `source_id_user_id` (`source_id`, `user_id`),
            UNIQUE INDEX `external_account_id` (`external_account_id`),
            CONSTRAINT `FK_user_external_accounts_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci;

        INSERT INTO `user_external_accounts` (`source_id`, `user_id`, `external_account_id`)
            SELECT 'steam', `id`, `steamid` FROM `users`
                WHERE `users`.`steamid` IS NOT NULL;

        INSERT INTO `user_external_accounts` (`source_id`, `user_id`, `external_account_id`)
            SELECT 'discord', `id`, `discordid` FROM `users`
                WHERE `users`.`discordid` IS NOT NULL;

        INSERT INTO `user_external_accounts` (`source_id`, `user_id`, `external_account_id`)
            SELECT 'minecraft', `id`, `minecraft_uuid` FROM `users`
                WHERE `users`.`minecraft_uuid` IS NOT NULL;

        ALTER TABLE `users`
            DROP COLUMN `steamid`,
            DROP COLUMN `discordid`,
            DROP COLUMN `minecraft_uuid`;

        ALTER TABLE `bans`
            ADD COLUMN `server_group_id` INT UNSIGNED NULL DEFAULT NULL AFTER `server_id`,
            ADD CONSTRAINT `FK_bans_server_groups` FOREIGN KEY (`server_group_id`) REFERENCES `server_groups` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

        ALTER TABLE `servers`
            ADD `default_ban_server_group_id` INT UNSIGNED NULL AFTER `ban_log`,
            ADD CONSTRAINT `FK_servers_server_groups` FOREIGN KEY (`default_ban_server_group_id`) REFERENCES `server_groups` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;";
    }
};
