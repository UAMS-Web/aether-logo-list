# Logo List

A Statamic add-on (`uams-web/aether-logo-list`) for logo lists. It holds the logo list items collection and the two taxonomies that classify them, categories and labels, so every UAMS site that shows a logo list shares one definition.

## Requirements

PHP 8.4 or later and Statamic 6.35 or later, matching `composer.json`. `tests/Unit/ReadmeTest.php` fails when these drift from it.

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
