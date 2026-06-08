<?php
declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

use CartPreset\Service\CartPresetCartService;
use CartPreset\Service\TokenService;

class CartPresetAddModuleFrontController extends ModuleFrontController
{
    public $ajax = true;

    public function postProcess(): void
    {
        header('Content-Type: application/json');

        /** @var CartPreset $module */
        $module = $this->module;
        /** @var TokenService $tokenService */
        $tokenService = $module->service(TokenService::class);

        if (!$tokenService->isFrontTokenValid(Tools::getValue('token'))) {
            $this->json(['success' => false, 'errors' => [$this->trans('Invalid security token.', [], 'Modules.Cartpreset.Shop')]]);
        }

        $idCartPreset = (int) Tools::getValue('id_cartpreset');
        $requestUuid = (string) Tools::getValue('request_uuid');
        if ($requestUuid === '') {
            $requestUuid = bin2hex(random_bytes(16));
        }

        $quantity = max(1, (int) Tools::getValue('instance_quantity', 1));

        if (!$this->context->cart instanceof Cart || !Validate::isLoadedObject($this->context->cart)) {
            $this->context->cart = new Cart();
            $this->context->cart->id_lang = (int) $this->context->language->id;
            $this->context->cart->id_currency = (int) $this->context->currency->id;
            $this->context->cart->id_customer = (int) $this->context->customer->id;
            $this->context->cart->id_shop_group = (int) $this->context->shop->id_shop_group;
            $this->context->cart->id_shop = (int) $this->context->shop->id;
            $this->context->cart->add();
            $this->context->cookie->id_cart = (int) $this->context->cart->id;
        }

        $configuration = Tools::getValue('cartpreset_config');
        if (!is_array($configuration)) {
            $configuration = [];
        }

        /** @var CartPresetCartService $service */
        $service = $module->service(CartPresetCartService::class);
        $result = $service->addConfiguredPreset(
            $this->context->cart,
            $idCartPreset,
            (int) $this->context->shop->id,
            (int) $this->context->language->id,
            $this->context->customer instanceof Customer ? $this->context->customer : null,
            $configuration,
            $requestUuid,
            $quantity
        );

        $this->json([
            'success' => $result['success'],
            'errors' => $result['errors'],
            'id_instance' => $result['id_instance'],
            'cart_url' => $this->context->link->getPageLink('cart', true, null, ['action' => 'show']),
        ]);
    }

    /** @param array<string,mixed> $payload */
    private function json(array $payload): void
    {
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
