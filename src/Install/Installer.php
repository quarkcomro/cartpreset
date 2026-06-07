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
            && \Configuration::updateValue('CARTPRESET_REDIRECT_TO_CART', '1');
    }

    public function uninstall(): bool
    {
        return $this->uninstallTab()
            && $this->uninstallDatabase()
            && \Configuration::deleteByName('CARTPRESET_REDIRECT_TO_CART');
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
                `date_add` DATETIME NOT NULL,
                `date_upd` DATETIME NOT NULL,
                PRIMARY KEY (`id_cartpreset`),
                UNIQUE KEY `uniq_cartpreset_shell_shop` (`id_product_shell`, `id_shop`),
                KEY `idx_cartpreset_active_shop` (`active`, `id_shop`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}cartpreset_item` (
                `id_cartpreset_item` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_cartpreset` INT UNSIGNED NOT NULL,
                `id_product` INT UNSIGNED NOT NULL,
                `id_product_attribute` INT UNSIGNED NOT NULL DEFAULT 0,
                `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                `required` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `allow_quantity_change` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_cartpreset_item`),
                UNIQUE KEY `uniq_cartpreset_item` (`id_cartpreset`, `id_product`, `id_product_attribute`),
                KEY `idx_cartpreset_item_preset` (`id_cartpreset`)
            ) ENGINE={$engine} DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

            "CREATE TABLE IF NOT EXISTS `{$prefix}cartpreset_group` (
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
            'cartpreset_load_event',
            'cartpreset_request',
            'cartpreset_group',
            'cartpreset_item',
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
