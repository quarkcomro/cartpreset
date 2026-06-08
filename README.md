# Cart Preset for PrestaShop 9

`cartpreset` is a PrestaShop 9 module that turns a normal catalog product into a configurable preset/bundle shell. The customer configures the preset before adding it to cart. The resulting components are added as real PrestaShop products so prices, taxes, stock, weight, carriers, cart rules and order creation stay native.

## Version

MVP `0.2.0`.

## Core concept

- **Shell product**: the catalog product shown in categories and product lists.
- **Cart Preset**: the configurable template attached to a shell product.
- **Groups**: logical areas such as radiator, flow valve, fittings, obstacles.
- **Items/components**: real PrestaShop products or category-based selections.
- **Rules**: simple conditional quantity effects, such as adding 4 elbows for each obstacle.
- **Configured instance**: the exact configuration added by a customer to a cart.
- **Ledger**: module-owned tables that keep component lines mapped to their configured instance.

## Supported MVP group types

- `fixed_components`: real products with editable/default quantities.
- `single_choice`: exactly one selected option, useful for mutually exclusive products.
- `category_selector`: customer selects one product from a category.
- `quantity_input`: numeric input used by rules.

## Example configuration

```ini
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

[item copper_tee]
group = fittings
id_product = 201
label = Copper tee
default_quantity = 1
editable_quantity = 1
allow_zero = 1

[item threaded_connector]
group = fittings
id_product = 202
label = Threaded connector
default_quantity = 1
editable_quantity = 1
allow_zero = 1

[item elbow_mf_90]
group = fittings
id_product = 200
label = Elbow MF 90
default_quantity = 2
min_quantity = 0
max_quantity = 99
allow_zero = 1
editable_quantity = 1

[item equal_tee]
group = fittings
id_product = 203
label = Equal tee
default_quantity = 2
editable_quantity = 1
allow_zero = 1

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
```

## Cart behavior

Components are inserted as real products. Each component line is linked to a configured preset instance through the module ledger and a PrestaShop customization ID. This keeps identical products from different preset instances separable.

The module displays a configured-preset summary in the cart footer and marks component lines. By default, component line controls are visually disabled so changes are made at configured-preset level.

## Current limitations

- The Back Office editor is a text-based MVP format, not a full visual rule builder.
- Category selector supports product selection; advanced combination selection UI is not yet implemented.
- Visual grouping depends on theme hooks. Classic-compatible hooks are included, but custom themes may need template integration.
- Runtime was not tested inside a real PrestaShop 9 shop in this generation environment.
