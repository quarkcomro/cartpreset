<?php
declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

class CartPresetModel extends ObjectModel
{
    public $id_product_shell = 0;
    public $id_shop = 0;
    public $active = true;
    public $add_mode = 'add';
    public $id_cart_rule = 0;
    public $valid_from = null;
    public $valid_to = null;
    public $date_add = null;
    public $date_upd = null;

    /** @var array<string, mixed> */
    public static $definition = [
        'table' => 'cartpreset',
        'primary' => 'id_cartpreset',
        'fields' => [
            'id_product_shell' => [
                'type' => self::TYPE_INT,
                'validate' => 'isUnsignedId',
                'required' => true,
            ],
            'id_shop' => [
                'type' => self::TYPE_INT,
                'validate' => 'isUnsignedId',
                'required' => true,
            ],
            'active' => [
                'type' => self::TYPE_BOOL,
                'validate' => 'isBool',
            ],
            'add_mode' => [
                'type' => self::TYPE_STRING,
                'validate' => 'isGenericName',
                'required' => true,
                'size' => 16,
            ],
            'id_cart_rule' => [
                'type' => self::TYPE_INT,
                'validate' => 'isUnsignedId',
            ],
            'valid_from' => [
                'type' => self::TYPE_DATE,
                'validate' => 'isDateFormat',
                'allow_null' => true,
            ],
            'valid_to' => [
                'type' => self::TYPE_DATE,
                'validate' => 'isDateFormat',
                'allow_null' => true,
            ],
            'date_add' => [
                'type' => self::TYPE_DATE,
                'validate' => 'isDateFormat',
                'allow_null' => true,
            ],
            'date_upd' => [
                'type' => self::TYPE_DATE,
                'validate' => 'isDateFormat',
                'allow_null' => true,
            ],
        ],
    ];

    public function add($autoDate = true, $nullValues = false)
    {
        if (!$this->id_shop) {
            $this->id_shop = (int) Context::getContext()->shop->id;
        }

        if (!$this->date_add) {
            $this->date_add = date('Y-m-d H:i:s');
        }

        $this->date_upd = date('Y-m-d H:i:s');

        return parent::add($autoDate, $nullValues);
    }

    public function update($nullValues = false)
    {
        $this->date_upd = date('Y-m-d H:i:s');

        return parent::update($nullValues);
    }

    public function delete()
    {
        $idPreset = (int) $this->id;
        $deleted = parent::delete();

        if ($deleted && $idPreset > 0) {
            Db::getInstance()->delete('cartpreset_item', '`id_cartpreset` = ' . $idPreset);
            Db::getInstance()->delete('cartpreset_group', '`id_cartpreset` = ' . $idPreset);
        }

        return $deleted;
    }
}
