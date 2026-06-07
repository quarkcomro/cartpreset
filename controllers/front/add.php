<?php
declare(strict_types=1);

/**
 * Cart Preset front add controller.
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

use CartPreset\Service\CartPresetAddService;
use CartPreset\Service\TokenService;

class CartPresetAddModuleFrontController extends ModuleFrontController
{
    public $ajax = true;
    public $ssl = true;

    public function postProcess(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Method not allowed.',
                'errors' => ['Method not allowed.'],
            ], 405);
        }

        /** @var TokenService $tokenService */
        $tokenService = $this->module->service(TokenService::class);
        $token = (string) Tools::getValue('token', '');

        if (!$tokenService->isFrontTokenValid($token)) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Invalid security token.',
                'errors' => ['Invalid security token.'],
            ], 403);
        }

        $idProductShell = (int) Tools::getValue('id_product_shell');
        $quantity = (int) Tools::getValue('quantity', 1);
        $requestUuid = $tokenService->normalizeRequestUuid((string) Tools::getValue('request_uuid', ''));

        if ($idProductShell <= 0) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Missing cart preset product.',
                'errors' => ['Missing cart preset product.'],
            ], 400);
        }

        /** @var CartPresetAddService $service */
        $service = $this->module->service(CartPresetAddService::class);
        $result = $service->addByShellProduct($idProductShell, max(1, $quantity), $requestUuid, 'front');
        $result['redirect_url'] = (bool) Configuration::get('CARTPRESET_REDIRECT_TO_CART')
            ? $this->context->link->getPageLink('cart', true, null, ['action' => 'show'])
            : null;

        $this->jsonResponse($result, !empty($result['success']) ? 200 : 422);
    }

    /** @param array<string, mixed> $payload */
    private function jsonResponse(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
