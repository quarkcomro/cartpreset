<?php
declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Legacy ObjectModel used by ModuleAdminController for a pragmatic MVP BO.
 * Domain logic is kept in services/repositories, not here.
 */
class CartPresetModel extends ObjectModel
{
    public int $id_product_shell = 0;
    public int $id_shop = 0;
    public int $active = 1;
    public string $add_mode = 'add';
    public int $id_cart_rule = 0;
    public ?string $valid_from = null;
    public ?string $valid_to = null;
    public ?string $configuration_source = null;
    public ?string $date_add = null;
    public ?string $date_upd = null;

    /** @var array<string, mixed> */
    public static $definition = [
        'table' => 'cartpreset',
        'primary' => 'id_cartpreset',
        'fields' => [
            'id_product_shell' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId', 'required' => true],
            'id_shop' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId'],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'add_mode' => ['type' => self::TYPE_STRING, 'validate' => 'isGenericName', 'size' => 16],
            'id_cart_rule' => ['type' => self::TYPE_INT, 'validate' => 'isUnsignedId'],
            'valid_from' => ['type' => self::TYPE_DATE, 'validate' => 'isDateFormat', 'allow_null' => true],
            'valid_to' => ['type' => self::TYPE_DATE, 'validate' => 'isDateFormat', 'allow_null' => true],
            'configuration_source' => ['type' => self::TYPE_HTML, 'validate' => 'isString', 'allow_null' => true],
            'date_add' => ['type' => self::TYPE_DATE, 'validate' => 'isDateFormat'],
            'date_upd' => ['type' => self::TYPE_DATE, 'validate' => 'isDateFormat'],
        ],
    ];

    public function add($autoDate = true, $nullValues = false): bool
    {
        if (!$this->id_shop) {
            $this->id_shop = (int) Context::getContext()->shop->id;
        }

        return (bool) parent::add($autoDate, $nullValues);
    }
}
