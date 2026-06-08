<?php
declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'cartpreset/classes/CartPresetModel.php';

use CartPreset\Service\PresetDefinitionSynchronizer;

class AdminCartPresetController extends ModuleAdminController
{
    public function __construct()
    {
        $this->table = 'cartpreset';
        $this->className = 'CartPresetModel';
        $this->identifier = 'id_cartpreset';
        $this->bootstrap = true;
        $this->lang = false;
        $this->addRowAction('edit');
        $this->addRowAction('delete');
        $this->module = Module::getInstanceByName('cartpreset');

        $this->fields_list = [
            'id_cartpreset' => [
                'title' => $this->trans('ID', [], 'Admin.Global'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
            ],
            'id_product_shell' => [
                'title' => $this->trans('Shell product ID', [], 'Modules.Cartpreset.Admin'),
                'align' => 'center',
            ],
            'active' => [
                'title' => $this->trans('Enabled', [], 'Admin.Global'),
                'active' => 'status',
                'type' => 'bool',
                'align' => 'center',
            ],
            'add_mode' => [
                'title' => $this->trans('Add mode', [], 'Modules.Cartpreset.Admin'),
            ],
            'date_upd' => [
                'title' => $this->trans('Updated', [], 'Admin.Global'),
                'type' => 'datetime',
            ],
        ];

        parent::__construct();
    }

    public function renderForm()
    {
        if (!($obj = $this->loadObject(true))) {
            return false;
        }

        $this->fields_form = [
            'legend' => [
                'title' => $this->trans('Cart Preset', [], 'Modules.Cartpreset.Admin'),
                'icon' => 'icon-cubes',
            ],
            'input' => [
                [
                    'type' => 'switch',
                    'label' => $this->trans('Active', [], 'Admin.Global'),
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
                    'desc' => $this->trans('This product is displayed in catalog. Its native add-to-cart is replaced by the preset configurator.', [], 'Modules.Cartpreset.Admin'),
                ],
                [
                    'type' => 'select',
                    'label' => $this->trans('Add mode', [], 'Modules.Cartpreset.Admin'),
                    'name' => 'add_mode',
                    'options' => [
                        'query' => [
                            ['id' => 'add', 'name' => $this->trans('Add to existing cart', [], 'Modules.Cartpreset.Admin')],
                            ['id' => 'replace', 'name' => $this->trans('Replace existing cart contents', [], 'Modules.Cartpreset.Admin')],
                        ],
                        'id' => 'id',
                        'name' => 'name',
                    ],
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('Cart rule ID', [], 'Modules.Cartpreset.Admin'),
                    'name' => 'id_cart_rule',
                    'desc' => $this->trans('Optional. Applied after components are added.', [], 'Modules.Cartpreset.Admin'),
                ],
                [
                    'type' => 'datetime',
                    'label' => $this->trans('Valid from', [], 'Modules.Cartpreset.Admin'),
                    'name' => 'valid_from',
                    'required' => false,
                ],
                [
                    'type' => 'datetime',
                    'label' => $this->trans('Valid to', [], 'Modules.Cartpreset.Admin'),
                    'name' => 'valid_to',
                    'required' => false,
                ],
                [
                    'type' => 'textarea',
                    'label' => $this->trans('Preset configuration', [], 'Modules.Cartpreset.Admin'),
                    'name' => 'configuration_source',
                    'rows' => 24,
                    'cols' => 100,
                    'desc' => $this->configurationHelp(),
                ],
            ],
            'submit' => [
                'title' => $this->trans('Save', [], 'Admin.Actions'),
            ],
        ];

        if (!$obj->id_shop) {
            $this->fields_value['id_shop'] = (int) Context::getContext()->shop->id;
        }

        return parent::renderForm();
    }

    public function postProcess()
    {
        $result = parent::postProcess();

        if (Tools::isSubmit('submitAddcartpreset') || Tools::isSubmit('submitAddcartpresetAndStay')) {
            $idCartPreset = (int) Tools::getValue('id_cartpreset');
            if ($idCartPreset <= 0 && isset($this->object) && Validate::isLoadedObject($this->object)) {
                $idCartPreset = (int) $this->object->id;
            }

            if ($idCartPreset > 0) {
                /** @var CartPreset $module */
                $module = $this->module;
                /** @var PresetDefinitionSynchronizer $sync */
                $sync = $module->service(PresetDefinitionSynchronizer::class);
                $errors = $sync->synchronize($idCartPreset, (string) Tools::getValue('configuration_source'));
                foreach ($errors as $error) {
                    $this->errors[] = $error;
                }
            }
        }

        return $result;
    }

    private function configurationHelp(): string
    {
        return '<pre>' . htmlspecialchars(<<<'HELP'
Example:
[group radiator]
type = category_selector
label = Radiator
required = 1
source_category = 12
max_quantity = 10

[group valve_flow]
type = single_choice
label = Flow valve
required = 1

[item valve_simple]
group = valve_flow
id_product = 123
label = Simple flow valve
default_quantity = 1

[item valve_thermostatic]
group = valve_flow
id_product = 124
label = Thermostatic flow valve
default_quantity = 1

[group fittings]
type = fixed_components
label = Straight route fittings

[item elbow_mf_90]
group = fittings
id_product = 200
label = Elbow MF 90
default_quantity = 2
min_quantity = 0
max_quantity = 99
allow_zero = 1
editable_quantity = 1

[group obstacles]
type = quantity_input
label = Obstacles to bypass
quantity_key = obstacle_count
default_value = 0
min_quantity = 0
max_quantity = 10

[rule extra_elbows_for_obstacle]
priority = 10
condition = input:obstacle_count > 0
effect = item:elbow_mf_90 += input:obstacle_count * 4
HELP, ENT_QUOTES, 'UTF-8') . '</pre>';
    }
}
