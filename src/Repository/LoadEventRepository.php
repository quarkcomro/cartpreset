<?php
declare(strict_types=1);

namespace CartPreset\Repository;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class LoadEventRepository
{
    /** @param array<string, mixed> $payload */
    public function log(
        int $idCart,
        int $idCartPreset,
        int $idCustomer,
        string $source,
        ?string $requestUuid,
        int $quantityMultiplier,
        string $result,
        array $payload = []
    ): void {
        \Db::getInstance()->insert('cartpreset_load_event', [
            'id_cart' => $idCart,
            'id_cartpreset' => $idCartPreset,
            'id_customer' => $idCustomer,
            'source' => pSQL($source),
            'request_uuid' => $requestUuid !== null ? pSQL($requestUuid) : null,
            'quantity_multiplier' => $quantityMultiplier,
            'result' => pSQL($result),
            'payload' => pSQL((string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
            'date_add' => date('Y-m-d H:i:s'),
        ]);
    }
}
