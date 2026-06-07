<?php
declare(strict_types=1);

namespace CartPreset\Repository;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class PresetRepository
{
    /** @return list<int> */
    public function getActiveShellProductIds(int $shopId): array
    {
        $rows = \Db::getInstance()->executeS(
            'SELECT `id_product_shell`
             FROM `' . _DB_PREFIX_ . 'cartpreset`
             WHERE `active` = 1
               AND `id_shop` = ' . (int) $shopId . '
               AND (`valid_from` IS NULL OR `valid_from` <= NOW())
               AND (`valid_to` IS NULL OR `valid_to` >= NOW())'
        );

        if (!is_array($rows)) {
            return [];
        }

        return array_map(static fn (array $row): int => (int) $row['id_product_shell'], $rows);
    }

    /** @return array<string, mixed>|null */
    public function findActiveByShellProduct(int $idProductShell, int $shopId, ?\Customer $customer = null): ?array
    {
        if ($idProductShell <= 0 || $shopId <= 0) {
            return null;
        }

        $row = \Db::getInstance()->getRow(
            'SELECT *
             FROM `' . _DB_PREFIX_ . 'cartpreset`
             WHERE `id_product_shell` = ' . (int) $idProductShell . '
               AND `id_shop` = ' . (int) $shopId . '
               AND `active` = 1
               AND (`valid_from` IS NULL OR `valid_from` <= NOW())
               AND (`valid_to` IS NULL OR `valid_to` >= NOW())'
        );

        if (!is_array($row) || empty($row['id_cartpreset'])) {
            return null;
        }

        if (!$this->customerHasAccess((int) $row['id_cartpreset'], $customer)) {
            return null;
        }

        return $row;
    }

    /** @return array<string, mixed>|null */
    public function findById(int $idCartPreset): ?array
    {
        if ($idCartPreset <= 0) {
            return null;
        }

        $row = \Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'cartpreset` WHERE `id_cartpreset` = ' . (int) $idCartPreset
        );

        return is_array($row) && !empty($row['id_cartpreset']) ? $row : null;
    }

    public function isShellProduct(int $idProduct, int $shopId): bool
    {
        if ($idProduct <= 0 || $shopId <= 0) {
            return false;
        }

        return (bool) \Db::getInstance()->getValue(
            'SELECT 1
             FROM `' . _DB_PREFIX_ . 'cartpreset`
             WHERE `id_product_shell` = ' . (int) $idProduct . '
               AND `id_shop` = ' . (int) $shopId . '
               AND `active` = 1'
        );
    }

    /** @return list<int> */
    public function getPresetGroups(int $idCartPreset): array
    {
        $rows = \Db::getInstance()->executeS(
            'SELECT `id_group`
             FROM `' . _DB_PREFIX_ . 'cartpreset_group`
             WHERE `id_cartpreset` = ' . (int) $idCartPreset
        );

        if (!is_array($rows)) {
            return [];
        }

        return array_map(static fn (array $row): int => (int) $row['id_group'], $rows);
    }

    public function customerHasAccess(int $idCartPreset, ?\Customer $customer): bool
    {
        $presetGroups = $this->getPresetGroups($idCartPreset);

        if ($presetGroups === []) {
            return true;
        }

        $customerGroups = [];

        if ($customer instanceof \Customer && \Validate::isLoadedObject($customer)) {
            $customerGroups = array_map('intval', $customer->getGroups());
        } else {
            $currentGroup = \Group::getCurrent();
            if ($currentGroup instanceof \Group && \Validate::isLoadedObject($currentGroup)) {
                $customerGroups[] = (int) $currentGroup->id;
            }
        }

        if ($customerGroups === []) {
            return false;
        }

        return count(array_intersect($presetGroups, $customerGroups)) > 0;
    }

    public function replaceGroups(int $idCartPreset, array $groupIds): bool
    {
        \Db::getInstance()->delete('cartpreset_group', '`id_cartpreset` = ' . (int) $idCartPreset);

        foreach ($groupIds as $groupId) {
            $groupId = (int) $groupId;
            if ($groupId <= 0) {
                continue;
            }

            if (!\Db::getInstance()->insert('cartpreset_group', [
                'id_cartpreset' => (int) $idCartPreset,
                'id_group' => $groupId,
            ])) {
                return false;
            }
        }

        return true;
    }
}
