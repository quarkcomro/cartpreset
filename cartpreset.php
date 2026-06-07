<?php
declare(strict_types=1);

/**
 * Cart Preset
 *
 * @author    QuarkComRO
 * @copyright 2026 QuarkComRO
 * @license   MIT
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/src/autoload.php';
require_once __DIR__ . '/classes/CartPresetModel.php';

use CartPreset\Install\Installer;
use CartPreset\Repository\LoadEventRepository;
use CartPreset\Repository\PresetItemRepository;
use CartPreset\Repository\PresetRepository;
use CartPreset\Repository\ProcessedRequestRepository;
use CartPreset\Service\AdminItemsTextParser;
use CartPreset\Service\CartPresetAddService;
use CartPreset\Service\TokenService;

class CartPreset extends Module
{
    /** @var array<string, object> */
    private array $services = [];

    /** @var list<string> */
    private array $hooks = [
        'displayHeader',
        'displayProductAdditionalInfo',
        'actionCartSave',
    ];

    public function __construct()
    {
        $this->name = 'cartpreset';
        $this->tab = 'front_office_features';
        $this->version = '0.1.0';
        $this->author = 'QuarkComRO';
        $this->controllers = ['add'];
        $this->bootstrap = true;
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '9.0.0',
            'max' => '9.99.99',
        ];

        parent::__construct();

        $this->displayName = $this->trans('Cart Preset', [], 'Modules.Cartpreset.Admin');
        $this->description = $this->trans(
            'Display preconfigured carts as catalog products and add their component products to the shopping cart.',
            [],
            'Modules.Cartpreset.Admin'
        );
    }

    public function install(): bool
    {
        return parent::install()
            && $this->installer()->install()
            && $this->registerHooks();
    }

    public function uninstall(): bool
    {
        return $this->installer()->uninstall()
            && parent::uninstall();
    }

    public function getContent(): void
    {
        Tools::redirectAdmin($this->context->link->getAdminLink('AdminCartPreset'));
    }

    /** @param array<string, mixed> $params */
    public function hookDisplayHeader(array $params): string
    {
        unset($params);

        if (!$this->context->controller instanceof FrontController) {
            return '';
        }

        /** @var PresetRepository $repository */
        $repository = $this->service(PresetRepository::class);
        /** @var TokenService $tokenService */
        $tokenService = $this->service(TokenService::class);

        $shellProductIds = $repository->getActiveShellProductIds((int) $this->context->shop->id);
        if ($shellProductIds === []) {
            return '';
        }

        Media::addJsDef([
            'cartpresetShellProductIds' => $shellProductIds,
            'cartpresetAddUrl' => $this->context->link->getModuleLink($this->name, 'add', [], true),
            'cartpresetFrontToken' => $tokenService->getFrontToken(),
            'cartpresetRedirectToCart' => (bool) Configuration::get('CARTPRESET_REDIRECT_TO_CART'),
            'cartpresetCartUrl' => $this->context->link->getPageLink('cart', true, null, ['action' => 'show']),
        ]);

        $this->context->controller->registerJavascript(
            'module-cartpreset-front',
            'modules/' . $this->name . '/views/js/front.js',
            ['position' => 'bottom', 'priority' => 150]
        );

        $this->context->controller->registerStylesheet(
            'module-cartpreset-front',
            'modules/' . $this->name . '/views/css/front.css',
            ['media' => 'all', 'priority' => 150]
        );

        return '';
    }

    /** @param array<string, mixed> $params */
    public function hookDisplayProductAdditionalInfo(array $params): string
    {
        $idProduct = $this->extractProductId($params);
        if ($idProduct <= 0) {
            return '';
        }

        /** @var PresetRepository $presetRepository */
        $presetRepository = $this->service(PresetRepository::class);
        $preset = $presetRepository->findActiveByShellProduct(
            $idProduct,
            (int) $this->context->shop->id,
            $this->context->customer instanceof Customer ? $this->context->customer : null
        );

        if ($preset === null) {
            return '';
        }

        /** @var PresetItemRepository $itemRepository */
        $itemRepository = $this->service(PresetItemRepository::class);
        $items = $itemRepository->getItemsForPreset(
            (int) $preset['id_cartpreset'],
            (int) $this->context->language->id,
            (int) $this->context->shop->id
        );

        $this->context->smarty->assign([
            'cartpreset' => $preset,
            'cartpreset_items' => $items,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/product_preset_info.tpl');
    }

    /** @param array<string, mixed> $params */
    public function hookActionCartSave(array $params): void
    {
        if (empty($params['cart']) || !$params['cart'] instanceof Cart) {
            return;
        }

        /** @var CartPresetAddService $service */
        $service = $this->service(CartPresetAddService::class);
        $service->replaceShellProductsInCart($params['cart'], (int) $this->context->shop->id);
    }

    public function service(string $id): object
    {
        if (isset($this->services[$id])) {
            return $this->services[$id];
        }

        $this->services[$id] = match ($id) {
            PresetRepository::class => new PresetRepository(),
            PresetItemRepository::class => new PresetItemRepository(),
            ProcessedRequestRepository::class => new ProcessedRequestRepository(),
            LoadEventRepository::class => new LoadEventRepository(),
            TokenService::class => new TokenService(),
            AdminItemsTextParser::class => new AdminItemsTextParser(),
            CartPresetAddService::class => new CartPresetAddService(
                $this->service(PresetRepository::class),
                $this->service(PresetItemRepository::class),
                $this->service(ProcessedRequestRepository::class),
                $this->service(LoadEventRepository::class)
            ),
            default => throw new InvalidArgumentException(sprintf('Unknown service "%s".', $id)),
        };

        return $this->services[$id];
    }

    private function installer(): Installer
    {
        /** @var Installer $installer */
        $installer = $this->services[Installer::class] ??= new Installer($this);

        return $installer;
    }

    private function registerHooks(): bool
    {
        foreach ($this->hooks as $hook) {
            if (!$this->registerHook($hook)) {
                return false;
            }
        }

        return true;
    }

    /** @param array<string, mixed> $params */
    private function extractProductId(array $params): int
    {
        if (isset($params['product'])) {
            $product = $params['product'];

            if (is_array($product)) {
                return (int) ($product['id_product'] ?? $product['id'] ?? 0);
            }

            if (is_object($product)) {
                if (isset($product->id_product)) {
                    return (int) $product->id_product;
                }

                if (isset($product->id)) {
                    return (int) $product->id;
                }
            }
        }

        return (int) Tools::getValue('id_product');
    }
}
