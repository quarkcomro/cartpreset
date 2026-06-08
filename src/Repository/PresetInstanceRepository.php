<?php
declare(strict_types=1);

namespace CartPreset\Repository;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class PresetInstanceRepository
{
    /** @param array<string, mixed> $data */
    public function createInstance(array $data): int
    {
        $now = date('Y-m-d H:i:s');
        \Db::getInstance()->insert('cartpreset_cart_instance', [
            'id_cart' => (int) $data['id_cart'],
            'id_cartpreset' => (int) $data['id_cartpreset'],
            'id_product_shell' => (int) $data['id_product_shell'],
            'configuration_hash' => pSQL((string) $data['configuration_hash']),
            'instance_quantity' => (int) $data['instance_quantity'],
            'status' => 'active',
            'label_snapshot' => pSQL((string) ($data['label_snapshot'] ?? '')),
            'configuration_snapshot' => pSQL((string) ($data['configuration_snapshot'] ?? '')),
            'date_add' => $now,
            'date_upd' => $now,
        ]);

        return (int) \Db::getInstance()->Insert_ID();
    }

    /** @param array<string, mixed> $data */
    public function addInstanceItem(int $idInstance, array $data): void
    {
        \Db::getInstance()->insert('cartpreset_cart_instance_item', [
            'id_cartpreset_cart_instance' => $idInstance,
            'id_cartpreset_item' => (int) ($data['id_cartpreset_item'] ?? 0),
            'item_key' => pSQL((string) ($data['item_key'] ?? '')),
            'id_product' => (int) $data['id_product'],
            'id_product_attribute' => (int) ($data['id_product_attribute'] ?? 0),
            'id_customization' => (int) ($data['id_customization'] ?? 0),
            'quantity_per_instance' => (int) ($data['quantity_per_instance'] ?? 0),
            'total_quantity' => (int) ($data['total_quantity'] ?? 0),
            'included' => (int) ($data['included'] ?? 1),
            'source' => pSQL((string) ($data['source'] ?? 'default')),
            'label_snapshot' => pSQL((string) ($data['label_snapshot'] ?? '')),
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function getActiveInstances(int $idCart): array
    {
        $instances = \Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'cartpreset_cart_instance`
             WHERE `id_cart` = ' . (int) $idCart . ' AND `status` = "active"
             ORDER BY `date_add`, `id_cartpreset_cart_instance`'
        );

        if (!is_array($instances)) {
            return [];
        }

        foreach ($instances as &$instance) {
            $items = \Db::getInstance()->executeS(
                'SELECT i.*, pl.`name` AS product_name, pl.`link_rewrite`
                 FROM `' . _DB_PREFIX_ . 'cartpreset_cart_instance_item` i
                 LEFT JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON pl.`id_product` = i.`id_product`
                    AND pl.`id_lang` = ' . (int) \Context::getContext()->language->id . '
                    AND pl.`id_shop` = ' . (int) \Context::getContext()->shop->id . '
                 WHERE i.`id_cartpreset_cart_instance` = ' . (int) $instance['id_cartpreset_cart_instance'] . '
                 ORDER BY i.`id_cartpreset_cart_instance_item`'
            );
            $instance['items'] = is_array($items) ? $items : [];
        }
        unset($instance);

        return $instances;
    }

    /** @return array<string, mixed>|null */
    public function getInstance(int $idInstance, int $idCart): ?array
    {
        $instance = \Db::getInstance()->getRow(
            'SELECT * FROM `' . _DB_PREFIX_ . 'cartpreset_cart_instance`
             WHERE `id_cartpreset_cart_instance` = ' . (int) $idInstance . '
             AND `id_cart` = ' . (int) $idCart . '
             AND `status` = "active"'
        );

        if (!is_array($instance) || empty($instance['id_cartpreset_cart_instance'])) {
            return null;
        }

        $items = \Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'cartpreset_cart_instance_item`
             WHERE `id_cartpreset_cart_instance` = ' . (int) $idInstance
        );
        $instance['items'] = is_array($items) ? $items : [];

        return $instance;
    }

    public function updateInstanceQuantity(int $idInstance, int $newQuantity): void
    {
        \Db::getInstance()->update('cartpreset_cart_instance', [
            'instance_quantity' => $newQuantity,
            'date_upd' => date('Y-m-d H:i:s'),
        ], '`id_cartpreset_cart_instance` = ' . (int) $idInstance);
    }

    public function updateItemTotal(int $idInstanceItem, int $totalQuantity): void
    {
        \Db::getInstance()->update('cartpreset_cart_instance_item', [
            'total_quantity' => $totalQuantity,
        ], '`id_cartpreset_cart_instance_item` = ' . (int) $idInstanceItem);
    }

    public function markRemoved(int $idInstance): void
    {
        \Db::getInstance()->update('cartpreset_cart_instance', [
            'status' => 'removed',
            'date_upd' => date('Y-m-d H:i:s'),
        ], '`id_cartpreset_cart_instance` = ' . (int) $idInstance);
    }

    /** @return array<string, mixed>|null */
    public function findItemByCustomization(int $idCustomization): ?array
    {
        if ($idCustomization <= 0) {
            return null;
        }

        $row = \Db::getInstance()->getRow(
            'SELECT item.*, inst.`label_snapshot` AS instance_label, inst.`id_cartpreset`, inst.`id_cartpreset_cart_instance`
             FROM `' . _DB_PREFIX_ . 'cartpreset_cart_instance_item` item
             INNER JOIN `' . _DB_PREFIX_ . 'cartpreset_cart_instance` inst
                ON inst.`id_cartpreset_cart_instance` = item.`id_cartpreset_cart_instance`
             WHERE item.`id_customization` = ' . (int) $idCustomization . '
             AND inst.`status` = "active"'
        );

        return is_array($row) && !empty($row['id_cartpreset_cart_instance_item']) ? $row : null;
    }

    public function copyCartInstancesToOrder(int $idCart, int $idOrder): void
    {
        $instances = $this->getActiveInstances($idCart);
        foreach ($instances as $instance) {
            \Db::getInstance()->insert('cartpreset_order_instance', [
                'id_order' => $idOrder,
                'id_cart' => $idCart,
                'id_cartpreset' => (int) $instance['id_cartpreset'],
                'label_snapshot' => pSQL((string) $instance['label_snapshot']),
                'configuration_snapshot' => pSQL((string) $instance['configuration_snapshot']),
                'date_add' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
