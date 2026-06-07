<?php
declare(strict_types=1);

namespace CartPreset\Service;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class AdminItemsTextParser
{
    /**
     * Supported line format:
     * id_product,id_product_attribute,quantity,position,required,allow_quantity_change
     *
     * @return array{items: list<array<string, int>>, errors: list<string>}
     */
    public function parse(string $rawLines): array
    {
        $items = [];
        $errors = [];
        $lines = preg_split('/\R/', $rawLines) ?: [];

        foreach ($lines as $lineNumber => $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $parts = array_map('trim', explode(',', $line));
            $idProduct = isset($parts[0]) ? (int) $parts[0] : 0;
            $idProductAttribute = isset($parts[1]) ? (int) $parts[1] : 0;
            $quantity = isset($parts[2]) ? (int) $parts[2] : 1;
            $position = isset($parts[3]) ? (int) $parts[3] : count($items);
            $required = isset($parts[4]) ? (int) $parts[4] : 1;
            $allowQuantityChange = isset($parts[5]) ? (int) $parts[5] : 0;

            if ($idProduct <= 0) {
                $errors[] = sprintf('Line %d: id_product must be a positive integer.', $lineNumber + 1);
                continue;
            }

            if ($idProductAttribute < 0) {
                $errors[] = sprintf('Line %d: id_product_attribute cannot be negative.', $lineNumber + 1);
                continue;
            }

            if ($quantity <= 0 || $quantity > 9999) {
                $errors[] = sprintf('Line %d: quantity must be between 1 and 9999.', $lineNumber + 1);
                continue;
            }

            $items[] = [
                'id_product' => $idProduct,
                'id_product_attribute' => $idProductAttribute,
                'quantity' => $quantity,
                'position' => max(0, $position),
                'required' => $required ? 1 : 0,
                'allow_quantity_change' => $allowQuantityChange ? 1 : 0,
            ];
        }

        if ($items === []) {
            $errors[] = 'The preset must contain at least one component product.';
        }

        return [
            'items' => $items,
            'errors' => $errors,
        ];
    }
}
