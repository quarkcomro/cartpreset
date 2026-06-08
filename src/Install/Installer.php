<?php
declare(strict_types=1);

namespace CartPreset\Install;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class Installer
{
    private \Module $module;

    public function __construct(\Module $module)
    {
        $this->module = $module;
    }

    public function install(): bool
    {
        return $this->installDatabase()
            && $this->installTab()
            && \Configuration::updateValue('CARTPRESET_REDIRECT_TO_CART', '1')
            && \Configuration::updateValue('CARTPRESET_HIDE_COMPONENT_LINES', '1');
    }

    public function uninstall(): bool
    {
        return $this->uninstallTab()
            && $this->uninstallDatabase()
            && \Configuration::deleteByName('CARTPRESET_REDIRECT_TO_CART')
            && \Configuration::deleteByName('CARTPRESET_HIDE_COMPONENT_LINES');
    }

    private function installDatabase(): bool
    {
        $engine = _MYSQL_ENGINE_ ?: 'InnoDB';
        $prefix = _DB_PREFIX_;

        $queries = [
            "CREATE TABLE IF NOT EXISTS `{$prefix}cartpreset` (
                `id_cartpreset` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_product_shell` INT UNSIGNED NOT NULL,
                `id_shop` INT UNSIGNED NOT NULL,
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `add_mode` VARCHAR(16) NOT NULL DEFAULT 'add',
                `id_cart_rule` INT UNSIGNED NOT NULL DEFAULT 0,
                `valid_from` DATETIME NULL DEFAULT NULL,
                `valid_to` DATETIME NULL DEFAULT NULL,
                `configuration_source` LONGTEXT NULL DEFAULT NULL,
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_cartpreset`),
                UNIQUE KEY `uniq_cartpreset_shell_shop` (`id_product_shell`, `id_shop`),
                KEY `idx_cartpreset_active_shop` (`active`, `id_shop`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}cartpreset_group` (
                `id_cartpreset_group` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_cartpreset` INT UNSIGNED NOT NULL,
                `group_key` VARCHAR(64) NOT NULL,
                `type` VARCHAR(32) NOT NULL DEFAULT 'fixed_components',
                `label` VARCHAR(255) NOT NULL DEFAULT '',
                `description` TEXT NULL DEFAULT NULL,
                `required` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `min_selected` INT UNSIGNED NOT NULL DEFAULT 0,
                `max_selected` INT UNSIGNED NOT NULL DEFAULT 0,
                `source_category` INT UNSIGNED NOT NULL DEFAULT 0,
                `quantity_key` VARCHAR(64) DEFAULT NULL,
                `default_value` INT NOT NULL DEFAULT 0,
                `min_quantity` INT NOT NULL DEFAULT 0,
                `max_quantity` INT UNSIGNED NOT NULL DEFAULT 9999,
                `step_quantity` INT UNSIGNED NOT NULL DEFAULT 1,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                `config_json` LONGTEXT NULL DEFAULT NULL,
                PRIMARY KEY (`id_cartpreset_group`),
                UNIQUE KEY `uniq_cartpreset_group_key` (`id_cartpreset`, `group_key`),
                KEY `idx_cartpreset_group_preset` (`id_cartpreset`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}cartpreset_item` (
                `id_cartpreset_item` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_cartpreset_group` INT UNSIGNED NOT NULL,
                `id_cartpreset` INT UNSIGNED NOT NULL,
                `item_key` VARCHAR(64) NOT NULL,
                `label` VARCHAR(255) NOT NULL DEFAULT '',
                `id_product` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_product_attribute` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_category_source` INT UNSIGNED NOT NULL DEFAULT 0,
                `default_quantity` INT NOT NULL DEFAULT 1,
                `min_quantity` INT NOT NULL DEFAULT 0,
                `max_quantity` INT UNSIGNED NOT NULL DEFAULT 9999,
                `step_quantity` INT UNSIGNED NOT NULL DEFAULT 1,
                `allow_zero` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `editable_quantity` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `required` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                `config_json` LONGTEXT NULL DEFAULT NULL,
                PRIMARY KEY (`id_cartpreset_item`),
                UNIQUE KEY `uniq_cartpreset_item_key` (`id_cartpreset`, `item_key`),
                KEY `idx_cartpreset_item_group` (`id_cartpreset_group`),
                KEY `idx_cartpreset_item_product` (`id_product`, `id_product_attribute`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}cartpreset_rule` (
                `id_cartpreset_rule` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_cartpreset` INT UNSIGNED NOT NULL,
                `rule_key` VARCHAR(64) NOT NULL,
                `priority` INT NOT NULL DEFAULT 0,
                `condition_expression` VARCHAR(255) NOT NULL DEFAULT '',
                `effect_expression` VARCHAR(255) NOT NULL DEFAULT '',
                `active` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (`id_cartpreset_rule`),
                KEY `idx_cartpreset_rule_preset` (`id_cartpreset`, `active`, `priority`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}cartpreset_access_group` (
                `id_cartpreset` INT UNSIGNED NOT NULL,
                `id_group` INT UNSIGNED NOT NULL,
                PRIMARY KEY (`id_cartpreset`, `id_group`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}cartpreset_request` (
                `id_cartpreset_request` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_cart` INT UNSIGNED NOT NULL,
                `id_cartpreset` INT UNSIGNED NOT NULL DEFAULT 0,
                `request_uuid` VARCHAR(64) NOT NULL,
                `status` VARCHAR(16) NOT NULL DEFAULT 'processing',
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_cartpreset_request`),
                UNIQUE KEY `uniq_cartpreset_request` (`id_cart`, `request_uuid`),
                KEY `idx_cartpreset_request_preset` (`id_cartpreset`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}cartpreset_cart_instance` (
                `id_cartpreset_cart_instance` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_cart` INT UNSIGNED NOT NULL,
                `id_cartpreset` INT UNSIGNED NOT NULL,
                `id_product_shell` INT UNSIGNED NOT NULL,
                `configuration_hash` CHAR(64) NOT NULL,
                `instance_quantity` INT UNSIGNED NOT NULL DEFAULT 1,
                `status` VARCHAR(16) NOT NULL DEFAULT 'active',
                `label_snapshot` VARCHAR(255) NOT NULL DEFAULT '',
                `configuration_snapshot` LONGTEXT NULL DEFAULT NULL,
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_cartpreset_cart_instance`),
                KEY `idx_cartpreset_cart_instance_cart` (`id_cart`, `status`),
                KEY `idx_cartpreset_cart_instance_preset` (`id_cartpreset`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}cartpreset_cart_instance_item` (
                `id_cartpreset_cart_instance_item` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_cartpreset_cart_instance` INT UNSIGNED NOT NULL,
                `id_cartpreset_item` INT UNSIGNED NOT NULL DEFAULT 0,
                `item_key` VARCHAR(64) NOT NULL DEFAULT '',
                `id_product` INT UNSIGNED NOT NULL,
                `id_product_attribute` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_customization` INT UNSIGNED NOT NULL DEFAULT 0,
                `quantity_per_instance` INT NOT NULL DEFAULT 0,
                `total_quantity` INT NOT NULL DEFAULT 0,
                `included` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `source` VARCHAR(32) NOT NULL DEFAULT 'default',
                `label_snapshot` VARCHAR(255) NOT NULL DEFAULT '',
                PRIMARY KEY (`id_cartpreset_cart_instance_item`),
                KEY `idx_cartpreset_instance_item_instance` (`id_cartpreset_cart_instance`),
                KEY `idx_cartpreset_instance_item_customization` (`id_customization`),
                KEY `idx_cartpreset_instance_item_product` (`id_product`, `id_product_attribute`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}cartpreset_load_event` (
                `id_cartpreset_load_event` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_cart` INT UNSIGNED NOT NULL,
                `id_cartpreset` INT UNSIGNED NOT NULL,
                `id_customer` INT UNSIGNED NOT NULL DEFAULT 0,
                `source` VARCHAR(32) NOT NULL,
                `request_uuid` VARCHAR(64) DEFAULT NULL,
                `quantity_multiplier` INT UNSIGNED NOT NULL DEFAULT 1,
                `result` VARCHAR(16) NOT NULL,
                `payload` LONGTEXT NULL DEFAULT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_cartpreset_load_event`),
                KEY `idx_cartpreset_load_event_cart` (`id_cart`),
                KEY `idx_cartpreset_load_event_preset` (`id_cartpreset`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}cartpreset_order_instance` (
                `id_cartpreset_order_instance` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_order` INT UNSIGNED NOT NULL,
                `id_cart` INT UNSIGNED NOT NULL,
                `id_cartpreset` INT UNSIGNED NOT NULL,
                `label_snapshot` VARCHAR(255) NOT NULL DEFAULT '',
                `configuration_snapshot` LONGTEXT NULL DEFAULT NULL,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_cartpreset_order_instance`),
                KEY `idx_cartpreset_order_instance_order` (`id_order`),
                KEY `idx_cartpreset_order_instance_cart` (`id_cart`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        ];

        foreach ($queries as $query) {
            if (!\Db::getInstance()->execute($query)) {
                return false;
            }
        }

        return true;
    }

    private function uninstallDatabase(): bool
    {
        $tables = [
            'cartpreset_order_instance',
            'cartpreset_load_event',
            'cartpreset_cart_instance_item',
            'cartpreset_cart_instance',
            'cartpreset_request',
            'cartpreset_access_group',
            'cartpreset_rule',
            'cartpreset_item',
            'cartpreset_group',
            'cartpreset',
        ];

        foreach ($tables as $table) {
            if (!\Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . bqSQL($table) . '`')) {
                return false;
            }
        }

        return true;
    }

    private function installTab(): bool
    {
        if ((int) \Tab::getIdFromClassName('AdminCartPreset') > 0) {
            return true;
        }

        $tab = new \Tab();
        $tab->active = 1;
        $tab->class_name = 'AdminCartPreset';
        $tab->module = $this->module->name;
        $tab->id_parent = (int) \Tab::getIdFromClassName('AdminCatalog');

        foreach (\Language::getLanguages(false) as $language) {
            $tab->name[(int) $language['id_lang']] = 'Cart Presets';
        }

        return (bool) $tab->add();
    }

    private function uninstallTab(): bool
    {
        $idTab = (int) \Tab::getIdFromClassName('AdminCartPreset');

        if ($idTab <= 0) {
            return true;
        }

        $tab = new \Tab($idTab);

        return (bool) $tab->delete();
    }
}
