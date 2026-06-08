<?php
declare(strict_types=1);

namespace CartPreset\Service;

use CartPreset\Repository\LoadEventRepository;
use CartPreset\Repository\PresetGroupRepository;
use CartPreset\Repository\PresetInstanceRepository;
use CartPreset\Repository\PresetRepository;
use CartPreset\Repository\ProcessedRequestRepository;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class CartPresetCartService
{
    private PresetRepository $presets;
    private PresetGroupRepository $groups;
    private ProcessedRequestRepository $requests;
    private PresetInstanceRepository $instances;
    private LoadEventRepository $events;
    private ConfigurationResolver $resolver;

    public function __construct(
        PresetRepository $presets,
        PresetGroupRepository $groups,
        ProcessedRequestRepository $requests,
        PresetInstanceRepository $instances,
        LoadEventRepository $events,
        ConfigurationResolver $resolver
    ) {
        $this->presets = $presets;
        $this->groups = $groups;
        $this->requests = $requests;
        $this->instances = $instances;
        $this->events = $events;
        $this->resolver = $resolver;
    }

    /**
     * @param array<string,mixed> $request
     * @return array{success:bool, errors:list<string>, id_instance:int|null}
     */
    public function addConfiguredPreset(
        \Cart $cart,
        int $idCartPreset,
        int $idShop,
        int $idLang,
        ?\Customer $customer,
        array $request,
        string $requestUuid,
        int $instanceQuantity = 1
    ): array {
        $preset = $this->presets->findById($idCartPreset, $idShop, $customer);
        if ($preset === null) {
            return ['success' => false, 'errors' => ['Cart preset is not available.'], 'id_instance' => null];
        }

        $idCart = (int) $cart->id;
        if (!$this->requests->begin($idCart, $idCartPreset, $requestUuid)) {
            return ['success' => true, 'errors' => [], 'id_instance' => null];
        }

        $resolved = $this->resolver->resolve($preset, $request, $idLang, $idShop);
        if ($resolved['errors'] !== []) {
            $this->requests->finish($idCart, $requestUuid, 'failed');
            $this->events->log($idCart, $idCartPreset, $this->customerId($customer), 'front', $requestUuid, $instanceQuantity, 'failed', ['errors' => $resolved['errors']]);
            return ['success' => false, 'errors' => $resolved['errors'], 'id_instance' => null];
        }

        if ((string) $preset['add_mode'] === 'replace') {
            foreach ($cart->getProducts() as $product) {
                $cart->deleteProduct((int) $product['id_product'], (int) $product['id_product_attribute'], (int) $product['id_customization']);
            }
        }

        $shell = new \Product((int) $preset['id_product_shell'], false, $idLang, $idShop);
        $label = \Validate::isLoadedObject($shell) ? (string) $shell->name : 'Cart Preset #' . $idCartPreset;
        $snapshotJson = (string) json_encode($resolved['snapshot'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $idInstance = $this->instances->createInstance([
            'id_cart' => $idCart,
            'id_cartpreset' => $idCartPreset,
            'id_product_shell' => (int) $preset['id_product_shell'],
            'configuration_hash' => $resolved['hash'],
            'instance_quantity' => $instanceQuantity,
            'label_snapshot' => $label,
            'configuration_snapshot' => $snapshotJson,
        ]);

        $errors = [];
        foreach ($resolved['components'] as $component) {
            $quantityPerInstance = (int) $component['quantity_per_instance'];
            $totalQuantity = $quantityPerInstance * $instanceQuantity;
            if ($totalQuantity <= 0) {
                $this->instances->addInstanceItem($idInstance, [
                    'id_cartpreset_item' => (int) ($component['id_cartpreset_item'] ?? 0),
                    'item_key' => (string) $component['item_key'],
                    'id_product' => (int) $component['id_product'],
                    'id_product_attribute' => (int) ($component['id_product_attribute'] ?? 0),
                    'id_customization' => 0,
                    'quantity_per_instance' => 0,
                    'total_quantity' => 0,
                    'included' => 0,
                    'source' => (string) $component['source'],
                    'label_snapshot' => (string) $component['label'],
                ]);
                continue;
            }

            $idCustomization = $this->createCustomization(
                $cart,
                (int) $component['id_product'],
                (int) ($component['id_product_attribute'] ?? 0),
                $idInstance,
                (string) $label,
                (string) $component['label'],
                $totalQuantity
            );

            $result = $cart->updateQty(
                $totalQuantity,
                (int) $component['id_product'],
                (int) ($component['id_product_attribute'] ?? 0),
                $idCustomization,
                'up',
                0,
                null,
                true,
                false
            );

            if ($result !== true) {
                $errors[] = sprintf('Could not add component "%s" to cart.', (string) $component['label']);
                continue;
            }

            $this->instances->addInstanceItem($idInstance, [
                'id_cartpreset_item' => (int) ($component['id_cartpreset_item'] ?? 0),
                'item_key' => (string) $component['item_key'],
                'id_product' => (int) $component['id_product'],
                'id_product_attribute' => (int) ($component['id_product_attribute'] ?? 0),
                'id_customization' => $idCustomization,
                'quantity_per_instance' => $quantityPerInstance,
                'total_quantity' => $totalQuantity,
                'included' => 1,
                'source' => (string) $component['source'],
                'label_snapshot' => (string) $component['label'],
            ]);
        }

        if ((int) $preset['id_cart_rule'] > 0) {
            $cart->addCartRule((int) $preset['id_cart_rule']);
        }

        $status = $errors === [] ? 'success' : 'partial';
        $this->requests->finish($idCart, $requestUuid, $status);
        $this->events->log($idCart, $idCartPreset, $this->customerId($customer), 'front', $requestUuid, $instanceQuantity, $status, [
            'id_instance' => $idInstance,
            'errors' => $errors,
        ]);

        return ['success' => $errors === [], 'errors' => $errors, 'id_instance' => $idInstance];
    }

    /** @return list<array<string,mixed>> */
    public function getCartInstances(int $idCart): array
    {
        return $this->instances->getActiveInstances($idCart);
    }

    public function removeInstance(\Cart $cart, int $idInstance): bool
    {
        $instance = $this->instances->getInstance($idInstance, (int) $cart->id);
        if ($instance === null) {
            return false;
        }

        foreach ($instance['items'] as $item) {
            if ((int) $item['id_customization'] <= 0 || (int) $item['total_quantity'] <= 0) {
                continue;
            }
            $cart->deleteProduct((int) $item['id_product'], (int) $item['id_product_attribute'], (int) $item['id_customization']);
        }

        $this->instances->markRemoved($idInstance);
        return true;
    }

    public function updateInstanceQuantity(\Cart $cart, int $idInstance, int $newQuantity): bool
    {
        $newQuantity = max(1, $newQuantity);
        $instance = $this->instances->getInstance($idInstance, (int) $cart->id);
        if ($instance === null) {
            return false;
        }

        foreach ($instance['items'] as $item) {
            $oldTotal = (int) $item['total_quantity'];
            $newTotal = (int) $item['quantity_per_instance'] * $newQuantity;
            $delta = $newTotal - $oldTotal;
            if ((int) $item['id_customization'] <= 0 || $delta === 0) {
                $this->instances->updateItemTotal((int) $item['id_cartpreset_cart_instance_item'], $newTotal);
                continue;
            }

            if ($delta > 0) {
                $cart->updateQty($delta, (int) $item['id_product'], (int) $item['id_product_attribute'], (int) $item['id_customization'], 'up');
            } else {
                $cart->updateQty(abs($delta), (int) $item['id_product'], (int) $item['id_product_attribute'], (int) $item['id_customization'], 'down');
            }
            $this->instances->updateItemTotal((int) $item['id_cartpreset_cart_instance_item'], $newTotal);
        }

        $this->instances->updateInstanceQuantity($idInstance, $newQuantity);
        return true;
    }

    public function markShellProductsForReplacement(\Cart $cart, int $idShop): void
    {
        $shellIds = $this->presets->getActiveShellProductIds($idShop);
        if ($shellIds === []) {
            return;
        }

        foreach ($cart->getProducts() as $product) {
            $idProduct = (int) $product['id_product'];
            if (!in_array($idProduct, $shellIds, true)) {
                continue;
            }
            $cart->deleteProduct($idProduct, (int) $product['id_product_attribute'], (int) $product['id_customization']);
        }
    }

    public function getComponentInfoByCustomization(int $idCustomization): ?array
    {
        return $this->instances->findItemByCustomization($idCustomization);
    }

    public function copyOrderSnapshot(int $idCart, int $idOrder): void
    {
        $this->instances->copyCartInstancesToOrder($idCart, $idOrder);
    }

    private function createCustomization(
        \Cart $cart,
        int $idProduct,
        int $idProductAttribute,
        int $idInstance,
        string $instanceLabel,
        string $componentLabel,
        int $quantity
    ): int {
        $value = sprintf('Cart Preset #%d: %s / %s', $idInstance, $instanceLabel, $componentLabel);
        $idCustomization = $cart->_addCustomization(
            $idProduct,
            $idProductAttribute,
            0,
            \Product::CUSTOMIZE_TEXTFIELD,
            $value,
            $quantity,
            true
        );

        return is_numeric($idCustomization) ? (int) $idCustomization : 0;
    }

    private function customerId(?\Customer $customer): int
    {
        return $customer instanceof \Customer && \Validate::isLoadedObject($customer) ? (int) $customer->id : 0;
    }
}
