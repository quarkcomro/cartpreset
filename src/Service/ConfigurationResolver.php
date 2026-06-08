<?php
declare(strict_types=1);

namespace CartPreset\Service;

use CartPreset\Repository\PresetGroupRepository;

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Converts a submitted configurable preset into concrete component lines.
 */
final class ConfigurationResolver
{
    private PresetGroupRepository $groups;

    public function __construct(PresetGroupRepository $groups)
    {
        $this->groups = $groups;
    }

    /**
     * @param array<string, mixed> $preset
     * @param array<string, mixed> $request
     * @return array{components:list<array<string,mixed>>, inputs:array<string,int>, errors:list<string>, snapshot:array<string,mixed>, hash:string}
     */
    public function resolve(array $preset, array $request, int $idLang, int $idShop): array
    {
        $definition = $this->groups->getDefinition((int) $preset['id_cartpreset'], $idLang, $idShop);
        $rules = $this->groups->getRules((int) $preset['id_cartpreset']);
        $components = [];
        $errors = [];
        $inputs = [];
        $selected = [];

        foreach ($definition as $group) {
            $type = (string) $group['type'];
            $groupKey = (string) $group['group_key'];
            if ($type === 'quantity_input') {
                $key = (string) ($group['quantity_key'] ?: $groupKey);
                $value = $this->requestInt($request, ['inputs', $key], (int) $group['default_value']);
                $value = $this->clamp($value, (int) $group['min_quantity'], (int) $group['max_quantity']);
                $inputs[$key] = $value;
                continue;
            }

            if ($type === 'category_selector') {
                $idProduct = $this->requestInt($request, ['category', $groupKey, 'id_product'], 0);
                $idAttribute = $this->requestInt($request, ['category', $groupKey, 'id_product_attribute'], 0);
                $quantity = $this->requestInt($request, ['category', $groupKey, 'quantity'], 1);
                $quantity = $this->clamp($quantity, 1, max(1, (int) $group['max_quantity']));
                if ($idProduct <= 0) {
                    $errors[] = sprintf('Please select a product for group "%s".', (string) $group['label']);
                    continue;
                }
                if ((int) $group['source_category'] > 0 && !$this->groups->productBelongsToCategory($idProduct, (int) $group['source_category'])) {
                    $errors[] = sprintf('Selected product is not allowed for group "%s".', (string) $group['label']);
                    continue;
                }
                $components[] = $this->componentFromDynamicSelection($group, $idProduct, $idAttribute, $quantity, 'user_selected');
                continue;
            }

            if ($type === 'single_choice') {
                $selectedKey = (string) $this->requestString($request, ['choice', $groupKey], '');
                if ($selectedKey === '' && !empty($group['items'][0]['item_key'])) {
                    $selectedKey = (string) $group['items'][0]['item_key'];
                }
                $selected[$groupKey] = [$selectedKey];
                foreach ($group['items'] as $item) {
                    if ((string) $item['item_key'] !== $selectedKey) {
                        continue;
                    }
                    $components[] = $this->componentFromItem($item, (int) $item['default_quantity'], 'user_selected');
                }
                continue;
            }

            // fixed_components and multi_choice fall back to explicit quantities.
            foreach ($group['items'] as $item) {
                $default = (int) $item['default_quantity'];
                $quantity = $default;
                if ((int) $item['editable_quantity']) {
                    $quantity = $this->requestInt($request, ['items', (string) $item['item_key']], $default);
                }
                $quantity = $this->normalizeItemQuantity($item, $quantity);
                $components[] = $this->componentFromItem($item, $quantity, $quantity === $default ? 'default' : 'user_selected');
            }
        }

        $components = $this->applyRules($components, $inputs, $rules);
        $components = $this->mergeComponents($components);

        foreach ($components as $component) {
            if ((int) $component['quantity_per_instance'] <= 0 && (int) $component['required'] && !(int) $component['allow_zero']) {
                $errors[] = sprintf('Required component "%s" can not be zero.', (string) $component['label']);
            }
        }

        $snapshot = [
            'preset' => [
                'id_cartpreset' => (int) $preset['id_cartpreset'],
                'id_product_shell' => (int) $preset['id_product_shell'],
            ],
            'inputs' => $inputs,
            'selected' => $selected,
            'components' => $components,
        ];
        $snapshotJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        $hash = hash('sha256', (string) $snapshotJson);

        return [
            'components' => $components,
            'inputs' => $inputs,
            'errors' => $errors,
            'snapshot' => $snapshot,
            'hash' => $hash,
        ];
    }

    /** @param array<string,mixed> $item */
    private function normalizeItemQuantity(array $item, int $quantity): int
    {
        $quantity = $this->clamp($quantity, (int) $item['min_quantity'], (int) $item['max_quantity']);
        if ($quantity === 0 && !(int) $item['allow_zero']) {
            $quantity = max(1, (int) $item['min_quantity'], (int) $item['default_quantity']);
        }
        return $quantity;
    }

    /** @param array<string,mixed> $item */
    private function componentFromItem(array $item, int $quantity, string $source): array
    {
        return [
            'id_cartpreset_item' => (int) $item['id_cartpreset_item'],
            'item_key' => (string) $item['item_key'],
            'label' => (string) ($item['label'] ?: $item['product_name'] ?: $item['item_key']),
            'id_product' => (int) $item['id_product'],
            'id_product_attribute' => (int) $item['id_product_attribute'],
            'quantity_per_instance' => $quantity,
            'required' => (int) $item['required'],
            'allow_zero' => (int) $item['allow_zero'],
            'source' => $source,
        ];
    }

    /** @param array<string,mixed> $group */
    private function componentFromDynamicSelection(array $group, int $idProduct, int $idAttribute, int $quantity, string $source): array
    {
        return [
            'id_cartpreset_item' => 0,
            'item_key' => (string) $group['group_key'] . '_selected_product',
            'label' => (string) $group['label'],
            'id_product' => $idProduct,
            'id_product_attribute' => $idAttribute,
            'quantity_per_instance' => $quantity,
            'required' => (int) $group['required'],
            'allow_zero' => 0,
            'source' => $source,
        ];
    }

    /** @param list<array<string,mixed>> $components @param list<array<string,mixed>> $rules @return list<array<string,mixed>> */
    private function applyRules(array $components, array $inputs, array $rules): array
    {
        foreach ($rules as $rule) {
            if (!$this->conditionMatches((string) $rule['condition_expression'], $inputs)) {
                continue;
            }
            $components = $this->applyEffect((string) $rule['effect_expression'], $components, $inputs);
        }

        return $components;
    }

    /** @param array<string,int> $inputs */
    private function conditionMatches(string $condition, array $inputs): bool
    {
        $condition = trim($condition);
        if ($condition === '') {
            return true;
        }

        if (preg_match('/^input:([A-Za-z0-9_\-]+)\s*(>=|<=|>|<|==|=)\s*(-?\d+)$/', $condition, $m)) {
            $value = (int) ($inputs[$m[1]] ?? 0);
            $target = (int) $m[3];
            return match ($m[2]) {
                '>' => $value > $target,
                '<' => $value < $target,
                '>=' => $value >= $target,
                '<=' => $value <= $target,
                '=', '==' => $value === $target,
                default => false,
            };
        }

        return false;
    }

    /** @param list<array<string,mixed>> $components @param array<string,int> $inputs @return list<array<string,mixed>> */
    private function applyEffect(string $effect, array $components, array $inputs): array
    {
        $effect = trim($effect);
        if (!preg_match('/^item:([A-Za-z0-9_\-]+)\s*(\+=|-=|=)\s*(.+)$/', $effect, $m)) {
            return $components;
        }

        $itemKey = $m[1];
        $operator = $m[2];
        $amount = $this->evaluateNumericExpression(trim($m[3]), $inputs);

        foreach ($components as &$component) {
            if ((string) $component['item_key'] !== $itemKey) {
                continue;
            }
            $current = (int) $component['quantity_per_instance'];
            $new = match ($operator) {
                '+=' => $current + $amount,
                '-=' => $current - $amount,
                '=' => $amount,
                default => $current,
            };
            $component['quantity_per_instance'] = max(0, $new);
            $component['source'] = 'rule_added';
        }
        unset($component);

        return $components;
    }

    /** @param array<string,int> $inputs */
    private function evaluateNumericExpression(string $expression, array $inputs): int
    {
        if (preg_match('/^input:([A-Za-z0-9_\-]+)\s*\*\s*(-?\d+)$/', $expression, $m)) {
            return (int) ($inputs[$m[1]] ?? 0) * (int) $m[2];
        }

        if (preg_match('/^(-?\d+)\s*\*\s*input:([A-Za-z0-9_\-]+)$/', $expression, $m)) {
            return (int) $m[1] * (int) ($inputs[$m[2]] ?? 0);
        }

        if (preg_match('/^input:([A-Za-z0-9_\-]+)$/', $expression, $m)) {
            return (int) ($inputs[$m[1]] ?? 0);
        }

        return is_numeric($expression) ? (int) $expression : 0;
    }

    /** @param list<array<string,mixed>> $components @return list<array<string,mixed>> */
    private function mergeComponents(array $components): array
    {
        $merged = [];
        foreach ($components as $component) {
            $key = $component['item_key'] . '|' . $component['id_product'] . '|' . $component['id_product_attribute'];
            if (!isset($merged[$key])) {
                $merged[$key] = $component;
                continue;
            }
            $merged[$key]['quantity_per_instance'] += (int) $component['quantity_per_instance'];
            if ($component['source'] === 'rule_added') {
                $merged[$key]['source'] = 'rule_added';
            }
        }

        return array_values($merged);
    }

    /** @param array<string,mixed> $request @param list<string> $path */
    private function requestInt(array $request, array $path, int $default): int
    {
        $value = $this->requestValue($request, $path, $default);
        return is_numeric($value) ? (int) $value : $default;
    }

    /** @param array<string,mixed> $request @param list<string> $path */
    private function requestString(array $request, array $path, string $default): string
    {
        $value = $this->requestValue($request, $path, $default);
        return is_scalar($value) ? (string) $value : $default;
    }

    /** @param array<string,mixed> $request @param list<string> $path */
    private function requestValue(array $request, array $path, mixed $default): mixed
    {
        $cursor = $request;
        foreach ($path as $part) {
            if (!is_array($cursor) || !array_key_exists($part, $cursor)) {
                return $default;
            }
            $cursor = $cursor[$part];
        }
        return $cursor;
    }

    private function clamp(int $value, int $min, int $max): int
    {
        if ($value < $min) {
            return $min;
        }
        if ($value > $max) {
            return $max;
        }
        return $value;
    }
}
