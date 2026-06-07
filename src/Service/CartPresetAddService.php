<?php
declare(strict_types=1);

namespace CartPreset\Service;

use CartPreset\Repository\LoadEventRepository;
use CartPreset\Repository\PresetItemRepository;
use CartPreset\Repository\PresetRepository;
use CartPreset\Repository\ProcessedRequestRepository;

if (!defined('_PS_VERSION_')) {
    exit;
}

final class CartPresetAddService
{
    private PresetRepository $presetRepository;
    private PresetItemRepository $itemRepository;
    private ProcessedRequestRepository $requestRepository;
    private LoadEventRepository $eventRepository;
    private bool $cartSaveGuard = false;

    public function __construct(
        PresetRepository $presetRepository,
        PresetItemRepository $itemRepository,
        ProcessedRequestRepository $requestRepository,
        LoadEventRepository $eventRepository
    ) {
        $this->presetRepository = $presetRepository;
        $this->itemRepository = $itemRepository;
        $this->requestRepository = $requestRepository;
        $this->eventRepository = $eventRepository;
    }

    /** @return array<string, mixed> */
    public function addByShellProduct(
        int $idProductShell,
        int $quantityMultiplier,
        string $requestUuid,
        string $source = 'front'
    ): array {
        $context = \Context::getContext();
        $cart = $this->ensureCart($context);
        $shopId = (int) $context->shop->id;
        $customer = $context->customer instanceof \Customer ? $context->customer : null;
        $quantityMultiplier = max(1, min(99, $quantityMultiplier));

        $preset = $this->presetRepository->findActiveByShellProduct($idProductShell, $shopId, $customer);
        if ($preset === null) {
            return [
                'success' => false,
                'result' => 'failed',
                'message' => 'This cart preset is not available.',
                'added' => [],
                'errors' => ['This cart preset is not available.'],
            ];
        }

        $idCart = (int) $cart->id;
        if ($this->requestRepository->exists($idCart, $requestUuid)) {
            return [
                'success' => true,
                'duplicate' => true,
                'result' => 'duplicate',
                'message' => 'This request was already processed.',
                'added' => [],
                'errors' => [],
            ];
        }

        if (!$this->requestRepository->start($idCart, (int) $preset['id_cartpreset'], $requestUuid)) {
            return [
                'success' => true,
                'duplicate' => true,
                'result' => 'duplicate',
                'message' => 'This request was already processed.',
                'added' => [],
                'errors' => [],
            ];
        }

        $result = $this->addPresetToCart($cart, $preset, $quantityMultiplier, $source, $requestUuid);
        $this->requestRepository->finish($idCart, $requestUuid, (string) $result['result']);

        return $result;
    }

    public function replaceShellProductsInCart(\Cart $cart, int $shopId): void
    {
        if ($this->cartSaveGuard || !\Validate::isLoadedObject($cart)) {
            return;
        }

        $this->cartSaveGuard = true;

        try {
            $products = $cart->getProducts();
            if (!is_array($products) || $products === []) {
                return;
            }

            $context = \Context::getContext();
            $customer = $context->customer instanceof \Customer ? $context->customer : null;

            foreach ($products as $productRow) {
                $idProduct = (int) ($productRow['id_product'] ?? 0);
                $preset = $this->presetRepository->findActiveByShellProduct($idProduct, $shopId, $customer);

                if ($preset === null) {
                    continue;
                }

                $quantity = max(1, (int) ($productRow['cart_quantity'] ?? $productRow['quantity'] ?? 1));
                $idProductAttribute = (int) ($productRow['id_product_attribute'] ?? 0);
                $idCustomization = (int) ($productRow['id_customization'] ?? 0);

                $cart->deleteProduct($idProduct, $idProductAttribute, $idCustomization);
                $this->addPresetToCart($cart, $preset, $quantity, 'native_cart_hook', null);
            }
        } finally {
            $this->cartSaveGuard = false;
        }
    }

    /**
     * @param array<string, mixed> $preset
     * @return array<string, mixed>
     */
    private function addPresetToCart(
        \Cart $cart,
        array $preset,
        int $quantityMultiplier,
        string $source,
        ?string $requestUuid
    ): array {
        $context = \Context::getContext();
        $shopId = (int) $context->shop->id;
        $idCartPreset = (int) $preset['id_cartpreset'];
        $items = $this->itemRepository->getItemsForCartAdd($idCartPreset);
        $added = [];
        $errors = [];

        if ($items === []) {
            $errors[] = 'This cart preset does not contain products.';
        }

        if (($preset['add_mode'] ?? 'add') === 'replace') {
            $this->emptyCart($cart);
        }

        foreach ($items as $item) {
            $idProduct = (int) $item['id_product'];
            $idProductAttribute = (int) $item['id_product_attribute'];
            $quantity = max(1, (int) $item['quantity']) * $quantityMultiplier;

            if ($this->presetRepository->isShellProduct($idProduct, $shopId)) {
                $errors[] = sprintf('Nested cart presets are not supported. Component product %d is a preset shell.', $idProduct);
                continue;
            }

            $product = new \Product($idProduct, false, (int) $context->language->id, $shopId);
            if (!\Validate::isLoadedObject($product)) {
                $errors[] = sprintf('Product %d could not be loaded.', $idProduct);
                continue;
            }

            if (!(bool) $product->active || !(bool) $product->available_for_order) {
                $errors[] = sprintf('Product %d is not available for order.', $idProduct);
                continue;
            }

            if ($idProductAttribute > 0) {
                $combination = new \Combination($idProductAttribute);
                if (!\Validate::isLoadedObject($combination) || (int) $combination->id_product !== $idProduct) {
                    $errors[] = sprintf('Combination %d does not belong to product %d.', $idProductAttribute, $idProduct);
                    continue;
                }
            }

            try {
                $updated = $cart->updateQty(
                    $quantity,
                    $idProduct,
                    $idProductAttribute,
                    false,
                    'up',
                    0,
                    new \Shop($shopId)
                );
            } catch (\Throwable $exception) {
                $updated = false;
                $errors[] = sprintf('Product %d could not be added: %s', $idProduct, $exception->getMessage());
            }

            if ($updated) {
                $added[] = [
                    'id_product' => $idProduct,
                    'id_product_attribute' => $idProductAttribute,
                    'quantity' => $quantity,
                ];
            } else {
                $errors[] = sprintf('Product %d could not be added to cart.', $idProduct);
            }
        }

        if ((int) ($preset['id_cart_rule'] ?? 0) > 0 && \Validate::isUnsignedId((int) $preset['id_cart_rule'])) {
            try {
                $cart->addCartRule((int) $preset['id_cart_rule']);
            } catch (\Throwable $exception) {
                $errors[] = sprintf('Cart rule %d could not be applied.', (int) $preset['id_cart_rule']);
            }
        }

        $result = $errors === [] ? 'success' : ($added === [] ? 'failed' : 'partial');
        $idCustomer = $context->customer instanceof \Customer && \Validate::isLoadedObject($context->customer)
            ? (int) $context->customer->id
            : 0;

        $payload = [
            'added' => $added,
            'errors' => $errors,
        ];

        $this->eventRepository->add(
            (int) $cart->id,
            $idCartPreset,
            $idCustomer,
            $source,
            $requestUuid,
            $quantityMultiplier,
            $result,
            $payload
        );

        return [
            'success' => $added !== [],
            'result' => $result,
            'message' => $this->buildMessage($result, count($added), count($errors)),
            'id_cartpreset' => $idCartPreset,
            'added' => $added,
            'errors' => $errors,
        ];
    }

    private function ensureCart(\Context $context): \Cart
    {
        if ($context->cart instanceof \Cart && \Validate::isLoadedObject($context->cart)) {
            return $context->cart;
        }

        $cart = new \Cart();
        $cart->id_shop = (int) $context->shop->id;
        $cart->id_shop_group = (int) $context->shop->id_shop_group;
        $cart->id_lang = (int) $context->language->id;
        $cart->id_currency = (int) $context->currency->id;
        $cart->id_guest = isset($context->cookie->id_guest) ? (int) $context->cookie->id_guest : 0;
        if ($context->customer instanceof \Customer && \Validate::isLoadedObject($context->customer)) {
            $cart->id_customer = (int) $context->customer->id;
            $cart->secure_key = (string) $context->customer->secure_key;
        } else {
            $cart->id_customer = 0;
        }

        $cart->add();

        $context->cart = $cart;
        $context->cookie->id_cart = (int) $cart->id;
        $context->cookie->write();

        return $cart;
    }

    private function emptyCart(\Cart $cart): void
    {
        $products = $cart->getProducts();
        if (!is_array($products)) {
            return;
        }

        foreach ($products as $productRow) {
            $cart->deleteProduct(
                (int) ($productRow['id_product'] ?? 0),
                (int) ($productRow['id_product_attribute'] ?? 0),
                (int) ($productRow['id_customization'] ?? 0)
            );
        }
    }

    private function buildMessage(string $result, int $addedCount, int $errorCount): string
    {
        if ($result === 'success') {
            return sprintf('%d product line(s) were added to the cart.', $addedCount);
        }

        if ($result === 'partial') {
            return sprintf('%d product line(s) were added. %d issue(s) were detected.', $addedCount, $errorCount);
        }

        return 'No products were added to the cart.';
    }
}
