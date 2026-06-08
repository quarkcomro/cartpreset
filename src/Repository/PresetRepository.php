<?php
declare(strict_types=1);

namespace CartPreset\Repository;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class PresetRepository
{
    /** @return list<int> */
    public function getActiveShellProductIds(int $idShop): array
    {
        $rows = \Db::getInstance()->executeS(
            'SELECT `id_product_shell` FROM `' . _DB_PREFIX_ . 'cartpreset`
             WHERE `active` = 1 AND `id_shop` = ' . (int) $idShop
        );

        if (!is_array($rows)) {
            return [];
        }

        return array_map('intval', array_column($rows, 'id_product_shell'));
    }

    /** @return array<string, mixed>|null */
    public function findActiveByShellProduct(int $idProductShell, int $idShop, ?\Customer $customer = null): ?array
    {
        $preset = \Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'cartpreset`
             WHERE `id_product_shell` = ' . (int) $idProductShell . '
             AND `id_shop` = ' . (int) $idShop . '
             AND `active` = 1'
        );

        if (!is_array($preset) || empty($preset['id_cartpreset'])) {
            return null;
        }

        if (!$this->isWithinValidity($preset)) {
            return null;
        }

        if (!$this->customerCanAccess((int) $preset['id_cartpreset'], $customer)) {
            return null;
        }

        return $preset;
    }

    /** @return array<string, mixed>|null */
    public function findById(int $idCartPreset, int $idShop, ?\Customer $customer = null): ?array
    {
        $preset = \Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'cartpreset`
             WHERE `id_cartpreset` = ' . (int) $idCartPreset . '
             AND `id_shop` = ' . (int) $idShop . '
             AND `active` = 1'
        );

        if (!is_array($preset) || empty($preset['id_cartpreset'])) {
            return null;
        }

        if (!$this->isWithinValidity($preset)) {
            return null;
        }

        if (!$this->customerCanAccess((int) $preset['id_cartpreset'], $customer)) {
            return null;
        }

        return $preset;
    }

    /** @return array<string, mixed>|null */
    public function findByIdWithoutAccessCheck(int $idCartPreset): ?array
    {
        $preset = \Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'cartpreset`
             WHERE `id_cartpreset` = ' . (int) $idCartPreset
        );

        return is_array($preset) && !empty($preset['id_cartpreset']) ? $preset : null;
    }

    /** @param array<string, mixed> $preset */
    private function isWithinValidity(array $preset): bool
    {
        $now = time();
        if (!empty($preset['valid_from']) && strtotime((string) $preset['valid_from']) > $now) {
            return false;
        }

        if (!empty($preset['valid_to']) && strtotime((string) $preset['valid_to']) < $now) {
            return false;
        }

        return true;
    }

    private function customerCanAccess(int $idCartPreset, ?\Customer $customer): bool
    {
        $rows = \Db::getInstance()->executeS(
            'SELECT `id_group` FROM `' . _DB_PREFIX_ . 'cartpreset_access_group`
             WHERE `id_cartpreset` = ' . (int) $idCartPreset
        );

        if (!is_array($rows) || $rows === []) {
            return true;
        }

        if (!$customer instanceof \Customer || !\Validate::isLoadedObject($customer)) {
            $customerGroups = [(int) \Configuration::get('PS_UNIDENTIFIED_GROUP')];
        } else {
            $customerGroups = array_map('intval', $customer->getGroups());
        }

        $allowed = array_map('intval', array_column($rows, 'id_group'));

        return count(array_intersect($allowed, $customerGroups)) > 0;
    }
}
