# Aether Logo Lists

A Statamic add-on (`uams-web/aether-logo-list`) for logo lists. It holds the logo list items collection and the two collections that classify them, categories and labels, so every UAMS site that shows a logo list shares one definition.

## What it holds

- The three collections, with their blueprints served from the add-on under the handles the site used: `logo_list_items` (`logo_list_item`), `logos_item_categories` (`logos_item_category`) and `logos_item_labels` (`logos_item_label`). A host's own copy of a blueprint, or a Control Panel edit, wins over the add-on's. Collection definitions, routes and entries stay in the host's content, so every handle and route is unchanged.
- The Logo List page builder block, `uamsweb_block_logo_list`: its fieldset, served as `aether-logo-list::uamsweb_block_logo_list`, and its two views under `page_builder`. The add-on registers the block with [the page builder](https://github.com/UAMS-Web/aether-page-builder) in the Interactive group. A page builder release that still ships the block registers it first and the add-on leaves it to that registration, which renders the same output.
- The query scopes `logo_items_in_categories` and `logo_items_with_labels`, which the block's `collection` tag chains to filter by category and label under any, not and all logic, and the listener that mirrors an item's `order_values` pairs to sortable `order_value__<key>` fields on save.

A host's `resources/views` is read before the add-on's views, so a host that still carries a copy of a view keeps using its copy.

Footer logos, the schema logo tags, the conversion of logos to raster images and the logo asset blueprints and upload commands are site-wide asset code, not collection code, and stay in the site. `uamsweb_common_status` stays in the host under its own handle. The shared fields the blueprints and the block use (`uamsweb_common`, `uamsweb_common_images` and `uamsweb_common_block_footer_link`) are read from [`aether-shared`](https://github.com/UAMS-Web/aether-shared) as `aether-shared::<fieldset>.<handle>` (UAMS-Web/uams-statamic#1646). The add-on's tests use a stub copy of the host's `uamsweb_common_status` under `tests/Fixtures/host-fieldsets`.

## Requirements

PHP 8.4 or later and Statamic 6.35 or later, matching `composer.json`. `tests/Unit/ReadmeTest.php` fails when these drift from it.

The add-on also requires [`uams-web/aether-page-builder`](https://github.com/UAMS-Web/aether-page-builder), [`uams-web/aether-fieldtypes`](https://github.com/UAMS-Web/aether-fieldtypes) and [`uams-web/aether-shared`](https://github.com/UAMS-Web/aether-shared). A host serves the collections' blueprints from the add-on only with the `statamic/cms` patch in [`uams-web/patches-statamic-cms`](https://github.com/UAMS-Web/patches-statamic-cms) (UAMS-Web/patches-statamic-cms#6) until the upstream fix (statamic/cms#15881) ships.

## Installation

```bash
composer require uams-web/aether-logo-list
```

The service provider is discovered through `extra.laravel.providers`. To change the add-on's settings, publish its config file:

```bash
php artisan vendor:publish --tag=aether-logo-list-config
```

## License

MIT. See [`LICENSE`](LICENSE).

## Development

Developing against a host application is covered in [the development guide](docs/DEVELOPMENT.md), and the Packagist and Marketplace steps in [the submission checklist](docs/SUBMISSION.md). `composer ci` runs the whole gate.

## Namespace

The add-on owns the `UAMSWeb\Aether\LogoList` prefix, mapped to `src/`.
