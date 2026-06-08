# TESTED

Generated package: `cartpreset` MVP `0.2.0`.

Checks performed in the generation environment:

- PHP syntax lint on all `.php` files.
- Composer JSON syntax validation.
- ZIP integrity validation.
- Static scan for legacy patterns from the old Cart Loader module: `addJquery`, `Tools::displayPrice`, `Tools::stripslashes`, `Tools::link_rewrite`, `eval`, `base64_decode`.

Not performed here:

- Real installation in PrestaShop 9.
- Functional browser test in Classic/Hummingbird/custom themes.
- Order placement test with real products, stock and carriers.

Recommended first manual tests:

1. Install module in a clean PrestaShop 9 shop.
2. Create a shell product.
3. Create a Cart Preset linked to the shell product.
4. Paste the radiator example config and replace product/category IDs.
5. Open shell product page and configure preset.
6. Add to cart.
7. Add another preset with overlapping component products.
8. Change preset instance quantity in cart.
9. Remove one preset instance and verify other component lines remain.
10. Place an order and verify component products are present and the preset snapshot is saved.
