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
use CartPreset\Repository\PresetGroupRepository;
use CartPreset\Repository\PresetInstanceRepository;
use CartPreset\Repository\PresetRepository;
use CartPreset\Repository\ProcessedRequestRepository;
use CartPreset\Service\CartPresetCartService;
use CartPreset\Service\ConfigurationResolver;
use CartPreset\Service\ConfigurationTextParser;
use CartPreset\Service\PresetDefinitionSynchronizer;
use CartPreset\Service\TokenService;

class CartPreset extends Module
{
    /** @var array<string, object> */
    private array $services = [];

    /** @var list<string> */
    private array $hooks = [
        'displayHeader',
        'displayProductAdditionalInfo',
        'displayShoppingCartFooter',
        'displayCartExtraProductInfo',
        'displayCartExtraProductActions',
        'actionCartSave',
        'actionValidateOrder',
    ];

    public function __construct()
    {
        $this->name = 'cartpreset';
        $this->tab = 'front_office_features';
        $this->version = '0.2.0';
        $this->author = 'QuarkComRO';
        $this->controllers = ['add', 'instance'];
        $this->bootstrap = true;
        $this->need_instance = 0;
        $this->ps_versions_compliancy = [
            'min' => '9.0.0',
            'max' => '9.99.99',
        ];

        parent::__construct();

        $this->displayName = $this->trans('Cart Preset', [], 'Modules.Cartpreset.Admin');
        $this->description = $this->trans(
            'Configurable product presets displayed as catalog products and added as real component products to the cart.',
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

        Media::addJsDef([
            'cartpresetShellProductIds' => $shellProductIds,
            'cartpresetAddUrl' => $this->context->link->getModuleLink($this->name, 'add', [], true),
            'cartpresetInstanceUrl' => $this->context->link->getModuleLink($this->name, 'instance', [], true),
            'cartpresetFrontToken' => $tokenService->getFrontToken(),
            'cartpresetRedirectToCart' => (bool) Configuration::get('CARTPRESET_REDIRECT_TO_CART'),
            'cartpresetCartUrl' => $this->context->link->getPageLink('cart', true, null, ['action' => 'show']),
            'cartpresetHideComponentLines' => (bool) Configuration::get('CARTPRESET_HIDE_COMPONENT_LINES'),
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

        /** @var PresetGroupRepository $groupRepository */
        $groupRepository = $this->service(PresetGroupRepository::class);
        /** @var TokenService $tokenService */
        $tokenService = $this->service(TokenService::class);

        $groups = $groupRepository->getDefinition(
            (int) $preset['id_cartpreset'],
            (int) $this->context->language->id,
            (int) $this->context->shop->id
        );

        $this->context->smarty->assign([
            'cartpreset' => $preset,
            'cartpreset_groups' => $groups,
            'cartpreset_token' => $tokenService->getFrontToken(),
            'cartpreset_add_url' => $this->context->link->getModuleLink($this->name, 'add', [], true),
        ]);

        return $this->display(__FILE__, 'views/templates/hook/configurator.tpl');
    }

    /** @param array<string, mixed> $params */
    public function hookDisplayShoppingCartFooter(array $params): string
    {
        unset($params);
        if (!$this->context->cart instanceof Cart || !Validate::isLoadedObject($this->context->cart)) {
            return '';
        }

        /** @var CartPresetCartService $service */
        $service = $this->service(CartPresetCartService::class);
        /** @var TokenService $tokenService */
        $tokenService = $this->service(TokenService::class);
        $instances = $service->getCartInstances((int) $this->context->cart->id);
        if ($instances === []) {
            return '';
        }

        $this->context->smarty->assign([
            'cartpreset_instances' => $instances,
            'cartpreset_instance_url' => $this->context->link->getModuleLink($this->name, 'instance', [], true),
            'cartpreset_token' => $tokenService->getFrontToken(),
        ]);

        return $this->display(__FILE__, 'views/templates/hook/cart_instances_summary.tpl');
    }

    /** @param array<string, mixed> $params */
    public function hookDisplayCartExtraProductInfo(array $params): string
    {
        $product = $params['product'] ?? null;
        if (!is_array($product)) {
            return '';
        }
        $idCustomization = (int) ($product['id_customization'] ?? 0);
        if ($idCustomization <= 0) {
            return '';
        }

        /** @var CartPresetCartService $service */
        $service = $this->service(CartPresetCartService::class);
        $info = $service->getComponentInfoByCustomization($idCustomization);
        if ($info === null) {
            return '';
        }

        $this->context->smarty->assign([
            'cartpreset_component_info' => $info,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/cart_component_info.tpl');
    }

    /** @param array<string, mixed> $params */
    public function hookDisplayCartExtraProductActions(array $params): string
    {
        // Reserved extension point. Component line controls are intentionally managed from the instance summary.
        unset($params);
        return '';
    }

    /** @param array<string, mixed> $params */
    public function hookActionCartSave(array $params): void
    {
        if (empty($params['cart']) || !$params['cart'] instanceof Cart) {
            return;
        }

        /** @var CartPresetCartService $service */
        $service = $this->service(CartPresetCartService::class);
        $service->markShellProductsForReplacement($params['cart'], (int) $this->context->shop->id);
    }

    /** @param array<string, mixed> $params */
    public function hookActionValidateOrder(array $params): void
    {
        if (empty($params['cart']) || empty($params['order']) || !$params['cart'] instanceof Cart || !$params['order'] instanceof Order) {
            return;
        }

        /** @var CartPresetCartService $service */
        $service = $this->service(CartPresetCartService::class);
        $service->copyOrderSnapshot((int) $params['cart']->id, (int) $params['order']->id);
    }

    public function service(string $id): object
    {
        if (isset($this->services[$id])) {
            return $this->services[$id];
        }

        $this->services[$id] = match ($id) {
            PresetRepository::class => new PresetRepository(),
            PresetGroupRepository::class => new PresetGroupRepository(),
            PresetInstanceRepository::class => new PresetInstanceRepository(),
            ProcessedRequestRepository::class => new ProcessedRequestRepository(),
            LoadEventRepository::class => new LoadEventRepository(),
            TokenService::class => new TokenService(),
            ConfigurationTextParser::class => new ConfigurationTextParser(),
            PresetDefinitionSynchronizer::class => new PresetDefinitionSynchronizer($this->service(ConfigurationTextParser::class)),
            ConfigurationResolver::class => new ConfigurationResolver($this->service(PresetGroupRepository::class)),
            CartPresetCartService::class => new CartPresetCartService(
                $this->service(PresetRepository::class),
                $this->service(PresetGroupRepository::class),
                $this->service(ProcessedRequestRepository::class),
                $this->service(PresetInstanceRepository::class),
                $this->service(LoadEventRepository::class),
                $this->service(ConfigurationResolver::class)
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
