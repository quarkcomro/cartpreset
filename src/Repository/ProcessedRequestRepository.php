<?php
declare(strict_types=1);

namespace CartPreset\Repository;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class ProcessedRequestRepository
{
    public function begin(int $idCart, int $idCartPreset, string $requestUuid): bool
    {
        $now = date('Y-m-d H:i:s');
        $inserted = \Db::getInstance()->insert('cartpreset_request', [
            'id_cart' => $idCart,
            'id_cartpreset' => $idCartPreset,
            'request_uuid' => pSQL($requestUuid),
            'status' => 'processing',
            'date_add' => $now,
            'date_upd' => $now,
        ]);

        return (bool) $inserted;
    }

    public function finish(int $idCart, string $requestUuid, string $status): void
    {
        \Db::getInstance()->update('cartpreset_request', [
            'status' => pSQL($status),
            'date_upd' => date('Y-m-d H:i:s'),
        ], '`id_cart` = ' . (int) $idCart . ' AND `request_uuid` = \'' . pSQL($requestUuid) . '\'');
    }
}
