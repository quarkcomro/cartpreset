<?php
declare(strict_types=1);

namespace CartPreset\Service;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class PresetDefinitionSynchronizer
{
    private ConfigurationTextParser $parser;

    public function __construct(ConfigurationTextParser $parser)
    {
        $this->parser = $parser;
    }

    /** @return list<string> */
    public function synchronize(int $idCartPreset, string $source): array
    {
        $parsed = $this->parser->parse($source);
        if ($parsed['errors'] !== []) {
            return $parsed['errors'];
        }

        \Db::getInstance()->delete('cartpreset_rule', '`id_cartpreset` = ' . (int) $idCartPreset);
        \Db::getInstance()->delete('cartpreset_item', '`id_cartpreset` = ' . (int) $idCartPreset);
        \Db::getInstance()->delete('cartpreset_group', '`id_cartpreset` = ' . (int) $idCartPreset);

        $groupIds = [];
        foreach ($parsed['groups'] as $group) {
            \Db::getInstance()->insert('cartpreset_group', [
                'id_cartpreset' => $idCartPreset,
                'group_key' => pSQL((string) $group['group_key']),
                'type' => pSQL((string) $group['type']),
                'label' => pSQL((string) $group['label']),
                'description' => pSQL((string) $group['description']),
                'required' => (int) $group['required'],
                'min_selected' => (int) $group['min_selected'],
                'max_selected' => (int) $group['max_selected'],
                'source_category' => (int) $group['source_category'],
                'quantity_key' => pSQL((string) $group['quantity_key']),
                'default_value' => (int) $group['default_value'],
                'min_quantity' => (int) $group['min_quantity'],
                'max_quantity' => (int) $group['max_quantity'],
                'step_quantity' => (int) $group['step_quantity'],
                'position' => (int) $group['position'],
                'config_json' => pSQL((string) $group['config_json']),
            ]);
            $groupIds[(string) $group['group_key']] = (int) \Db::getInstance()->Insert_ID();
        }

        foreach ($parsed['items'] as $item) {
            $groupKey = (string) $item['group_key'];
            if (!isset($groupIds[$groupKey])) {
                continue;
            }

            \Db::getInstance()->insert('cartpreset_item', [
                'id_cartpreset_group' => $groupIds[$groupKey],
                'id_cartpreset' => $idCartPreset,
                'item_key' => pSQL((string) $item['item_key']),
                'label' => pSQL((string) $item['label']),
                'id_product' => (int) $item['id_product'],
                'id_product_attribute' => (int) $item['id_product_attribute'],
                'id_category_source' => (int) $item['id_category_source'],
                'default_quantity' => (int) $item['default_quantity'],
                'min_quantity' => (int) $item['min_quantity'],
                'max_quantity' => (int) $item['max_quantity'],
                'step_quantity' => (int) $item['step_quantity'],
                'allow_zero' => (int) $item['allow_zero'],
                'editable_quantity' => (int) $item['editable_quantity'],
                'required' => (int) $item['required'],
                'position' => (int) $item['position'],
                'config_json' => pSQL((string) $item['config_json']),
            ]);
        }

        foreach ($parsed['rules'] as $rule) {
            \Db::getInstance()->insert('cartpreset_rule', [
                'id_cartpreset' => $idCartPreset,
                'rule_key' => pSQL((string) $rule['rule_key']),
                'priority' => (int) $rule['priority'],
                'condition_expression' => pSQL((string) $rule['condition_expression']),
                'effect_expression' => pSQL((string) $rule['effect_expression']),
                'active' => (int) $rule['active'],
            ]);
        }

        return [];
    }
}
