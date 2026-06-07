<?php
declare(strict_types=1);

/**
 * Cart Preset legacy admin controller used for the first PS9-only MVP.
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__DIR__, 2) . '/classes/CartPresetModel.php';

use CartPreset\Repository\PresetItemRepository;
use CartPreset\Repository\PresetRepository;
use CartPreset\Service\AdminItemsTextParser;

class AdminCartPresetController extends ModuleAdminController
{
    public function __construct()
    {
        $this->table = 'cartpreset';
        $this->identifier = 'id_cartpreset';
        $this->className = 'CartPresetModel';
        $this->bootstrap = true;
        $this->lang = false;
        $this->module = Module::getInstanceByName('cartpreset');

        $idLang = (int) Context::getContext()->language->id;
        $idShop = (int) Context::getContext()->shop->id;

        $this->_select = 'pl.`name` AS shell_name, p.`reference` AS shell_reference';
        $this->_join = '
            LEFT JOIN `' . _DB_PREFIX_ . 'product` p ON p.`id_product` = a.`id_product_shell`
            LEFT JOIN `' . _DB_PREFIX_ . 'product_lang` pl
                ON pl.`id_product` = p.`id_product`
               AND pl.`id_lang` = ' . $idLang . '
               AND pl.`id_shop` = ' . $idShop;
        $this->_where = ' AND a.`id_shop` = ' . $idShop;

        $this->addRowAction('edit');
        $this->addRowAction('delete');

        $this->fields_list = [
            'id_cartpreset' => [
                'title' => $this->trans('ID', [], 'Admin.Global'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
            ],
            'id_product_shell' => [
                'title' => $this->trans('Shell product ID', [], 'Modules.Cartpreset.Admin'),
                'align' => 'center',
                'class' => 'fixed-width-sm',
            ],
            'shell_name' => [
                'title' => $this->trans('Shell product', [], 'Modules.Cartpreset.Admin'),
                'filter_key' => 'pl!name',
            ],
            'add_mode' => [
                'title' => $this->trans('Mode', [], 'Modules.Cartpreset.Admin'),
            ],
            'active' => [
                'title' => $this->trans('Enabled', [], 'Admin.Global'),
                'active' => 'status',
                'type' => 'bool',
                'align' => 'center',
                'class' => 'fixed-width-sm',
                'filter_key' => 'a!active',
            ],
            'date_upd' => [
                'title' => $this->trans('Updated', [], 'Admin.Global'),
                'type' => 'datetime',
                'align' => 'right',
            ],
        ];

        parent::__construct();
    }

    public function renderForm()
    {
        /** @var CartPresetModel|false $obj */
        $obj = $this->loadObject(true);
        if (!$obj) {
            return false;
        }

        $this->fields_form = [
            'legend' => [
                'title' => $this->trans('Cart Preset', [], 'Modules.Cartpreset.Admin'),
                'icon' => 'icon-shopping-cart',
            ],
            'input' => [
                [
                    'type' => 'switch',
                    'label' => $this->trans('Enabled', [], 'Admin.Global'),
                    'name' => 'active',
                    'is_bool' => true,
                    'values' => [
                        ['id' => 'active_on', 'value' => 1, 'label' => $this->trans('Yes', [], 'Admin.Global')],
                        ['id' => 'active_off', 'value' => 0, 'label' => $this->trans('No', [], 'Admin.Global')],
                    ],
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('Shell product ID', [], 'Modules.Cartpreset.Admin'),
                    'name' => 'id_product_shell',
                    'required' => true,
                    'class' => 'fixed-width-sm',
                    'desc' => $this->trans('Create a normal PrestaShop product first. This product will appear in categories and product lists and will represent the preset.', [], 'Modules.Cartpreset.Admin'),
                ],
                [
                    'type' => 'select',
                    'label' => $this->trans('Add mode', [], 'Modules.Cartpreset.Admin'),
                    'name' => 'add_mode',
                    'options' => [
                        'query' => [
                            ['id' => 'add', 'name' => $this->trans('Add to existing cart', [], 'Modules.Cartpreset.Admin')],
                            ['id' => 'replace', 'name' => $this->trans('Replace cart contents', [], 'Modules.Cartpreset.Admin')],
                        ],
                        'id' => 'id',
                        'name' => 'name',
                    ],
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('Cart rule ID', [], 'Modules.Cartpreset.Admin'),
                    'name' => 'id_cart_rule',
                    'class' => 'fixed-width-sm',
                    'desc' => $this->trans('Optional. The cart rule is applied after the component products are added.', [], 'Modules.Cartpreset.Admin'),
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('Valid from', [], 'Modules.Cartpreset.Admin'),
                    'name' => 'valid_from',
                    'placeholder' => 'YYYY-MM-DD HH:MM:SS',
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('Valid to', [], 'Modules.Cartpreset.Admin'),
                    'name' => 'valid_to',
                    'placeholder' => 'YYYY-MM-DD HH:MM:SS',
                ],
                [
                    'type' => 'textarea',
                    'label' => $this->trans('Component products', [], 'Modules.Cartpreset.Admin'),
                    'name' => 'items_lines',
                    'rows' => 10,
                    'cols' => 80,
                    'desc' => $this->trans('One line per component: id_product,id_product_attribute,quantity,position,required,allow_quantity_change. Use 0 for id_product_attribute when the product has no combination.', [], 'Modules.Cartpreset.Admin'),
                ],
            ],
            'submit' => [
                'title' => $this->trans('Save', [], 'Admin.Actions'),
            ],
        ];

        if (Group::isFeatureActive()) {
            $groups = Group::getGroups($this->default_form_language, true);
            $this->fields_form['input'][] = [
                'type' => 'group',
                'label' => $this->trans('Group access', [], 'Modules.Cartpreset.Admin'),
                'name' => 'groupBox',
                'values' => $groups,
                'required' => false,
                'hint' => $this->trans('Leave all unchecked to allow all groups.', [], 'Modules.Cartpreset.Admin'),
            ];

            /** @var PresetRepository $presetRepository */
            $presetRepository = $this->module->service(PresetRepository::class);
            $selectedGroups = $obj->id ? $presetRepository->getPresetGroups((int) $obj->id) : [];
            foreach ($groups as $group) {
                $this->fields_value['groupBox_' . (int) $group['id_group']] = in_array((int) $group['id_group'], $selectedGroups, true);
            }
        }

        /** @var PresetItemRepository $itemRepository */
        $itemRepository = $this->module->service(PresetItemRepository::class);
        $this->fields_value['items_lines'] = $obj->id ? $itemRepository->toTextLines((int) $obj->id) : '';
        $this->fields_value['id_shop'] = (int) Context::getContext()->shop->id;

        return parent::renderForm();
    }

    public function processSave()
    {
        /** @var AdminItemsTextParser $parser */
        $parser = $this->module->service(AdminItemsTextParser::class);
        $parsed = $parser->parse((string) Tools::getValue('items_lines', ''));

        if ($parsed['errors'] !== []) {
            foreach ($parsed['errors'] as $error) {
                $this->errors[] = $error;
            }

            return false;
        }

        $object = parent::processSave();

        if ($object instanceof CartPresetModel && Validate::isLoadedObject($object)) {
            /** @var PresetItemRepository $itemRepository */
            $itemRepository = $this->module->service(PresetItemRepository::class);
            $itemRepository->replaceItems((int) $object->id, $parsed['items']);

            /** @var PresetRepository $presetRepository */
            $presetRepository = $this->module->service(PresetRepository::class);
            $groupIds = [];
            if (Group::isFeatureActive()) {
                $posted = Tools::getValue('groupBox', []);
                if (is_array($posted)) {
                    $groupIds = array_map('intval', $posted);
                }
            }
            $presetRepository->replaceGroups((int) $object->id, $groupIds);
        }

        return $object;
    }
}
