<?php
declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

use CartPreset\Service\CartPresetCartService;
use CartPreset\Service\TokenService;

class CartPresetInstanceModuleFrontController extends ModuleFrontController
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

        if (!$this->context->cart instanceof Cart || !Validate::isLoadedObject($this->context->cart)) {
            $this->json(['success' => false, 'errors' => [$this->trans('Cart is not available.', [], 'Modules.Cartpreset.Shop')]]);
        }

        $action = (string) Tools::getValue('instance_action');
        $idInstance = (int) Tools::getValue('id_instance');

        /** @var CartPresetCartService $service */
        $service = $module->service(CartPresetCartService::class);

        if ($action === 'remove') {
            $success = $service->removeInstance($this->context->cart, $idInstance);
            $this->json(['success' => $success, 'refresh' => true]);
        }

        if ($action === 'update_quantity') {
            $newQuantity = max(1, (int) Tools::getValue('quantity', 1));
            $success = $service->updateInstanceQuantity($this->context->cart, $idInstance, $newQuantity);
            $this->json(['success' => $success, 'refresh' => true]);
        }

        $this->json(['success' => false, 'errors' => [$this->trans('Unsupported action.', [], 'Modules.Cartpreset.Shop')]]);
    }

    /** @param array<string,mixed> $payload */
    private function json(array $payload): void
    {
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
