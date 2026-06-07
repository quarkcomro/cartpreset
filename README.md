# Cart Preset

`cartpreset` is a PrestaShop 9-only module that represents a predefined shopping cart as a normal catalog product.

## Concept

A Cart Preset is linked to a normal PrestaShop product called a **shell product**. The shell product appears in categories, product lists, search results and product pages. When the customer adds the shell product to the cart, the module removes/ignores the shell product and adds the preset's real component products instead.

Multiple Cart Presets can be added successively to the same shopping cart. Quantities are cumulative. The module uses a request UUID to prevent accidental double-submit from the same browser action.

## PrestaShop compatibility

- Target: PrestaShop 9.x
- PHP: 8.1+
- Backward compatibility with the legacy Silbersaiten module: intentionally not provided

## MVP features

- Product shell approach: presets are shown as normal products in categories and product lists.
- Admin page under Catalog > Cart Presets.
- Component products configured as text lines in the first MVP.
- Add modes:
  - add to existing cart
  - replace cart contents
- Optional Cart Rule ID applied after adding the components.
- Optional validity interval.
- Optional customer group restrictions.
- Product page block showing the component products.
- Front JavaScript intercepts shell product add-to-cart forms.
- `actionCartSave` fallback converts shell products added by native themes/modules.
- Load events are logged in `cartpreset_load_event`.

## First setup

1. Install the module ZIP in PrestaShop 9.
2. Create a normal product in Catalog > Products. This product is the shell product.
3. Put the shell product in the desired categories.
4. Go to Catalog > Cart Presets.
5. Create a Cart Preset and enter the shell product ID.
6. Add component product lines.

Component line format:

```text
id_product,id_product_attribute,quantity,position,required,allow_quantity_change
```

Examples:

```text
42,0,1,0,1,0
51,123,2,1,1,0
```

Use `0` for `id_product_attribute` when the component product has no combination.

## Important constraints in v0.1.0

- Nested presets are intentionally rejected: a preset component cannot itself be a shell product.
- The shell product should not be used as a real orderable item. It is a catalog representation of the preset.
- Component management UI is intentionally simple in this first version; a Symfony Grid/Form implementation is planned for the next iteration.
- Runtime tests require a PrestaShop 9 installation. The ZIP was generated with static PHP syntax checks, but not with a live PrestaShop runtime.

## Recommended next iterations

- Symfony back-office controller, Grid and Form.
- Product autocomplete for component selection.
- Automatic shell product creation.
- Preset price strategy: manual, component sum, or "from" price.
- Better stock preview and availability diagnostics.
- CSV/JSON import/export.
- QR code for shell product/preset URLs.
- BO action to validate component products and combinations.
