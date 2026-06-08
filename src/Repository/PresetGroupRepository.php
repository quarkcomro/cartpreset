<?php
declare(strict_types=1);

namespace CartPreset\Repository;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class PresetGroupRepository
{
    /** @return list<array<string, mixed>> */
    public function getDefinition(int $idCartPreset, int $idLang, int $idShop): array
    {
        $groups = \Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'cartpreset_group`
             WHERE `id_cartpreset` = ' . (int) $idCartPreset . '
             ORDER BY `position`, `id_cartpreset_group`'
        );

        if (!is_array($groups)) {
            return [];
        }

        foreach ($groups as &$group) {
            $items = \Db::getInstance()->executeS(
                'SELECT i.*, pl.`name` AS product_name, pl.`link_rewrite`, p.`reference`, p.`active`, product_shop.`available_for_order`
                 FROM `' . _DB_PREFIX_ . 'cartpreset_item` i
                 LEFT JOIN `' . _DB_PREFIX_ . 'product` p ON p.`id_product` = i.`id_product`
                 LEFT JOIN `' . _DB_PREFIX_ . 'product_shop` product_shop ON product_shop.`id_product` = i.`id_product` AND product_shop.`id_shop` = ' . (int) $idShop . '
                 LEFT JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON pl.`id_product` = i.`id_product` AND pl.`id_lang` = ' . (int) $idLang . ' AND pl.`id_shop` = ' . (int) $idShop . '
                 WHERE i.`id_cartpreset_group` = ' . (int) $group['id_cartpreset_group'] . '
                 ORDER BY i.`position`, i.`id_cartpreset_item`'
            );
            $group['items'] = is_array($items) ? $items : [];

            if ((string) $group['type'] === 'category_selector' && (int) $group['source_category'] > 0) {
                $group['category_products'] = $this->getCategoryProducts((int) $group['source_category'], $idLang, $idShop);
            } else {
                $group['category_products'] = [];
            }
        }
        unset($group);

        return $groups;
    }

    /** @return list<array<string, mixed>> */
    public function getRules(int $idCartPreset): array
    {
        $rows = \Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'cartpreset_rule`
             WHERE `id_cartpreset` = ' . (int) $idCartPreset . ' AND `active` = 1
             ORDER BY `priority`, `id_cartpreset_rule`'
        );

        return is_array($rows) ? $rows : [];
    }

    /** @return list<array<string, mixed>> */
    public function getCategoryProducts(int $idCategory, int $idLang, int $idShop): array
    {
        $rows = \Db::getInstance()->executeS(
            'SELECT p.`id_product`, pl.`name`, pl.`link_rewrite`, p.`reference`, product_shop.`cache_default_attribute` AS id_product_attribute
             FROM `' . _DB_PREFIX_ . 'category_product` cp
             INNER JOIN `' . _DB_PREFIX_ . 'product` p ON p.`id_product` = cp.`id_product`
             INNER JOIN `' . _DB_PREFIX_ . 'product_shop` product_shop ON product_shop.`id_product` = p.`id_product` AND product_shop.`id_shop` = ' . (int) $idShop . '
             INNER JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON pl.`id_product` = p.`id_product` AND pl.`id_lang` = ' . (int) $idLang . ' AND pl.`id_shop` = ' . (int) $idShop . '
             WHERE cp.`id_category` = ' . (int) $idCategory . '
             AND product_shop.`active` = 1
             AND product_shop.`available_for_order` = 1
             ORDER BY cp.`position`, pl.`name`
             LIMIT 200'
        );

        return is_array($rows) ? $rows : [];
    }

    public function productBelongsToCategory(int $idProduct, int $idCategory): bool
    {
        return (bool) \Db::getInstance()->getValue(
            'SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'category_product`
             WHERE `id_product` = ' . (int) $idProduct . ' AND `id_category` = ' . (int) $idCategory
        );
    }
}
