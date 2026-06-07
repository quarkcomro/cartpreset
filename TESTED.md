# Static checks performed

Generated on 2026-06-07.

Checks performed before ZIP packaging:

- PHP syntax lint with PHP 8.4 CLI on all PHP files: passed.
- Parser smoke test for `CartPreset\\Service\\AdminItemsTextParser`: passed.
- Composer JSON parsing: passed.
- Static scan of PHP/Smarty/JS/CSS source files for removed legacy APIs from the old module and unsafe patterns: no relevant matches.
- ZIP integrity check with `unzip -t`: passed.
- Structural check: ZIP root contains a single `cartpreset/` module directory.

Not performed in this environment:

- Live installation in a PrestaShop 9 shop.
- Database migration execution against a real PrestaShop database.
- Browser/AJAX tests with a real theme.
