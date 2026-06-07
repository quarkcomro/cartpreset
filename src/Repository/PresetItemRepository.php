<?php
declare(strict_types=1);

namespace CartPreset\Repository;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class PresetItemRepository
{
    /** @return list<array<string, mixed>> */
    public function getItemsForPreset(int $idCartPreset, int $idLang, int $idShop): array
    {
        if ($idCartPreset <= 0) {
            return [];
        }

        $rows = \Db::getInstance()->executeS(
            'SELECT cpi.*, pl.`name`, p.`reference`, product_shop.`active`, product_shop.`available_for_order`
             FROM `' . _DB_PREFIX_ . 'cartpreset_item` cpi
             INNER JOIN `' . _DB_PREFIX_ . 'product` p ON p.`id_product` = cpi.`id_product`
             INNER JOIN `' . _DB_PREFIX_ . 'product_shop` product_shop
                ON product_shop.`id_product` = p.`id_product` AND product_shop.`id_shop` = ' . (int) $idShop . '
             LEFT JOIN `' . _DB_PREFIX_ . 'product_lang` pl
                ON pl.`id_product` = p.`id_product`
               AND pl.`id_lang` = ' . (int) $idLang . '
               AND pl.`id_shop` = ' . (int) $idShop . '
             WHERE cpi.`id_cartpreset` = ' . (int) $idCartPreset . '
             ORDER BY cpi.`position` ASC, cpi.`id_cartpreset_item` ASC'
        );

        return is_array($rows) ? $rows : [];
    }

    /** @return list<array<string, int>> */
    public function getItemsForCartAdd(int $idCartPreset): array
    {
        if ($idCartPreset <= 0) {
            return [];
        }

        $rows = \Db::getInstance()->executeS(
            'SELECT `id_product`, `id_product_attribute`, `quantity`, `required`, `position`
             FROM `' . _DB_PREFIX_ . 'cartpreset_item`
             WHERE `id_cartpreset` = ' . (int) $idCartPreset . '
             ORDER BY `position` ASC, `id_cartpreset_item` ASC'
        );

        if (!is_array($rows)) {
            return [];
        }

        return array_map(static fn (array $row): array => [
            'id_product' => (int) $row['id_product'],
            'id_product_attribute' => (int) $row['id_product_attribute'],
            'quantity' => (int) $row['quantity'],
            'required' => (int) $row['required'],
            'position' => (int) $row['position'],
        ], $rows);
    }

    /** @param list<array<string, int>> $items */
    public function replaceItems(int $idCartPreset, array $items): bool
    {
        \Db::getInstance()->delete('cartpreset_item', '`id_cartpreset` = ' . (int) $idCartPreset);

        foreach ($items as $index => $item) {
            $inserted = \Db::getInstance()->insert('cartpreset_item', [
                'id_cartpreset' => (int) $idCartPreset,
                'id_product' => (int) $item['id_product'],
                'id_product_attribute' => (int) $item['id_product_attribute'],
                'quantity' => max(1, (int) $item['quantity']),
                'position' => isset($item['position']) ? (int) $item['position'] : $index,
                'required' => isset($item['required']) ? (int) $item['required'] : 1,
                'allow_quantity_change' => isset($item['allow_quantity_change']) ? (int) $item['allow_quantity_change'] : 0,
                'date_add' => date('Y-m-d H:i:s'),
            ]);

            if (!$inserted) {
                return false;
            }
        }

        return true;
    }

    public function toTextLines(int $idCartPreset): string
    {
        $rows = \Db::getInstance()->executeS(
            'SELECT `id_product`, `id_product_attribute`, `quantity`, `position`, `required`, `allow_quantity_change`
             FROM `' . _DB_PREFIX_ . 'cartpreset_item`
             WHERE `id_cartpreset` = ' . (int) $idCartPreset . '
             ORDER BY `position` ASC, `id_cartpreset_item` ASC'
        );

        if (!is_array($rows)) {
            return '';
        }

        $lines = [];
        foreach ($rows as $row) {
            $lines[] = implode(',', [
                (int) $row['id_product'],
                (int) $row['id_product_attribute'],
                (int) $row['quantity'],
                (int) $row['position'],
                (int) $row['required'],
                (int) $row['allow_quantity_change'],
            ]);
        }

        return implode("\n", $lines);
    }
}
