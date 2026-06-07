<?php
declare(strict_types=1);

namespace CartPreset\Repository;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class LoadEventRepository
{
    /** @param array<string, mixed> $payload */
    public function add(
        int $idCart,
        int $idCartPreset,
        int $idCustomer,
        string $source,
        ?string $requestUuid,
        int $quantityMultiplier,
        string $result,
        array $payload
    ): bool {
        return (bool) \Db::getInstance()->insert('cartpreset_load_event', [
            'id_cart' => $idCart,
            'id_cartpreset' => $idCartPreset,
            'id_customer' => $idCustomer,
            'source' => pSQL($source),
            'request_uuid' => $requestUuid !== null ? pSQL($requestUuid) : null,
            'quantity_multiplier' => max(1, $quantityMultiplier),
            'result' => pSQL($result),
            'payload' => pSQL(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}'),
            'date_add' => date('Y-m-d H:i:s'),
        ]);
    }
}
