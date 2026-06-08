<?php
declare(strict_types=1);

namespace CartPreset\Service;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Tiny INI-like parser used until we build a richer Symfony BO form.
 * Format:
 * [group key]
 * type = single_choice
 * label = Robinet tur
 *
 * [item item_key]
 * group = robinet_tur
 * id_product = 123
 * default_quantity = 1
 *
 * [rule rule_key]
 * condition = input:obstacle_count > 0
 * effect = item:cot_mf_90 += input:obstacle_count * 4
 */
final class ConfigurationTextParser
{
    /** @return array{groups:list<array<string,mixed>>, items:list<array<string,mixed>>, rules:list<array<string,mixed>>, errors:list<string>} */
    public function parse(string $source): array
    {
        $sections = [];
        $currentType = null;
        $currentKey = null;
        $currentGroup = null;
        $position = 0;

        $lines = preg_split('/\R/u', $source) ?: [];
        foreach ($lines as $lineNumber => $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, ';')) {
                continue;
            }

            if (preg_match('/^\[(group|item|rule)\s+([A-Za-z0-9_\-]+)\]$/', $line, $m)) {
                $currentType = $m[1];
                $currentKey = $m[2];
                $position++;

                $sections[] = [
                    'type' => $currentType,
                    'key' => $currentKey,
                    'position' => $position,
                    'values' => [],
                    'line' => $lineNumber + 1,
                ];

                if ($currentType === 'group') {
                    $currentGroup = $currentKey;
                }

                continue;
            }

            if ($currentType === null || $currentKey === null || $sections === []) {
                continue;
            }

            if (!str_contains($line, '=')) {
                continue;
            }

            [$name, $value] = array_map('trim', explode('=', $line, 2));
            $value = trim($value, " \t\n\r\0\x0B\"'");
            $index = array_key_last($sections);
            $sections[$index]['values'][$name] = $value;

            if ($currentType === 'item' && !isset($sections[$index]['values']['group']) && $currentGroup !== null) {
                $sections[$index]['values']['group'] = $currentGroup;
            }
        }

        $groups = [];
        $items = [];
        $rules = [];
        $errors = [];

        foreach ($sections as $section) {
            $values = $section['values'];
            if ($section['type'] === 'group') {
                $groups[] = [
                    'group_key' => $section['key'],
                    'type' => $this->string($values, 'type', 'fixed_components'),
                    'label' => $this->string($values, 'label', $section['key']),
                    'description' => $this->string($values, 'description', ''),
                    'required' => $this->bool($values, 'required', false),
                    'min_selected' => $this->int($values, 'min_selected', 0),
                    'max_selected' => $this->int($values, 'max_selected', 0),
                    'source_category' => $this->int($values, 'source_category', 0),
                    'quantity_key' => $this->string($values, 'quantity_key', $section['key']),
                    'default_value' => $this->int($values, 'default_value', 0),
                    'min_quantity' => $this->int($values, 'min_quantity', 0),
                    'max_quantity' => $this->int($values, 'max_quantity', 9999),
                    'step_quantity' => max(1, $this->int($values, 'step_quantity', 1)),
                    'position' => (int) $section['position'],
                    'config_json' => json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ];
            } elseif ($section['type'] === 'item') {
                $group = $this->string($values, 'group', '');
                if ($group === '') {
                    $errors[] = sprintf('Item "%s" has no group.', $section['key']);
                    continue;
                }

                $items[] = [
                    'item_key' => $section['key'],
                    'group_key' => $group,
                    'label' => $this->string($values, 'label', $section['key']),
                    'id_product' => $this->int($values, 'id_product', 0),
                    'id_product_attribute' => $this->int($values, 'id_product_attribute', 0),
                    'id_category_source' => $this->int($values, 'id_category_source', 0),
                    'default_quantity' => $this->int($values, 'default_quantity', 1),
                    'min_quantity' => $this->int($values, 'min_quantity', 0),
                    'max_quantity' => $this->int($values, 'max_quantity', 9999),
                    'step_quantity' => max(1, $this->int($values, 'step_quantity', 1)),
                    'allow_zero' => $this->bool($values, 'allow_zero', true),
                    'editable_quantity' => $this->bool($values, 'editable_quantity', true),
                    'required' => $this->bool($values, 'required', false),
                    'position' => (int) $section['position'],
                    'config_json' => json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                ];
            } elseif ($section['type'] === 'rule') {
                $rules[] = [
                    'rule_key' => $section['key'],
                    'priority' => $this->int($values, 'priority', 0),
                    'condition_expression' => $this->string($values, 'condition', ''),
                    'effect_expression' => $this->string($values, 'effect', ''),
                    'active' => $this->bool($values, 'active', true),
                ];
            }
        }

        return [
            'groups' => $groups,
            'items' => $items,
            'rules' => $rules,
            'errors' => $errors,
        ];
    }

    /** @param array<string,string> $values */
    private function string(array $values, string $key, string $default): string
    {
        return trim((string) ($values[$key] ?? $default));
    }

    /** @param array<string,string> $values */
    private function int(array $values, string $key, int $default): int
    {
        return isset($values[$key]) && is_numeric($values[$key]) ? (int) $values[$key] : $default;
    }

    /** @param array<string,string> $values */
    private function bool(array $values, string $key, bool $default): bool
    {
        if (!isset($values[$key])) {
            return $default;
        }

        return in_array(strtolower((string) $values[$key]), ['1', 'true', 'yes', 'on'], true);
    }
}
