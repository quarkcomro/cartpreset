<?php
declare(strict_types=1);

namespace CartPreset\Repository;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class ProcessedRequestRepository
{
    public function start(int $idCart, int $idCartPreset, string $requestUuid): bool
    {
        if ($idCart <= 0 || $requestUuid === '') {
            return false;
        }

        return (bool) \Db::getInstance()->insert('cartpreset_request', [
            'id_cart' => $idCart,
            'id_cartpreset' => $idCartPreset,
            'request_uuid' => pSQL($requestUuid),
            'status' => 'processing',
            'date_add' => date('Y-m-d H:i:s'),
            'date_upd' => date('Y-m-d H:i:s'),
        ], false, true, \Db::INSERT_IGNORE);
    }

    public function exists(int $idCart, string $requestUuid): bool
    {
        return (bool) \Db::getInstance()->getValue(
            'SELECT 1
             FROM `' . _DB_PREFIX_ . 'cartpreset_request`
             WHERE `id_cart` = ' . (int) $idCart . '
               AND `request_uuid` = \'' . pSQL($requestUuid) . '\''
        );
    }

    public function finish(int $idCart, string $requestUuid, string $status): void
    {
        \Db::getInstance()->update(
            'cartpreset_request',
            [
                'status' => pSQL($status),
                'date_upd' => date('Y-m-d H:i:s'),
            ],
            '`id_cart` = ' . (int) $idCart . ' AND `request_uuid` = \'' . pSQL($requestUuid) . '\''
        );
    }
}
