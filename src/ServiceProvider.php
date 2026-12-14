<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\LogoList;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\View;
use Statamic\Facades\Blueprint;
use Statamic\Providers\AddonServiceProvider;
use UAMSWeb\Aether\PageBuilder\BlockRegistry;

/**
 * Service provider for the add-on.
 *
 * The host application discovers it through `extra.laravel.providers` in
 * `composer.json`. Statamic finds the `Scopes` classes under this namespace by
 * itself, and serves `resources/fieldsets/` as `aether-logo-list::<handle>`.
 * `bootAddon()` serves the three collections' blueprints, the block's views, and
 * registers the Logo List block with the page builder.
 */
class ServiceProvider extends AddonServiceProvider
{
    /**
     * The collection that holds the logo list items.
     */
    public const string ITEMS = 'logo_list_items';

    /**
     * The collection that holds the categories an item is filed under.
     */
    public const string CATEGORIES = 'logos_item_categories';

    /**
     * The collection that holds the labels an item can carry.
     */
    public const string LABELS = 'logos_item_labels';

    /**
     * The block this add-on adds to the page builder replicator.
     */
    public const string BLOCK = 'uamsweb_block_logo_list';

    /**
     * The Vite build of the Control Panel assets. `input` and `publicDirectory`
     * must match `vite.config.js`; the built files are committed under
     * `resources/dist`.
     *
     * @var array{input: list<string>, publicDirectory: string}
     */
    protected $vite;

    /**
     * Set the Vite build in the constructor rather than as a property default: a
     * default holds no executable line, so coverage cannot select a test for a
     * mutant in it, while this line runs whenever the provider is built and
     * `tests/Unit/ViteBuildTest.php` reads the result.
     *
     * @param  Application  $app  The application the provider belongs to.
     */
    public function __construct($app)
    {
        parent::__construct($app);

        $this->vite = [
            'input' => [
                'resources/js/cp.js',
                'resources/css/cp.css',
            ],
            'publicDirectory' => 'resources/dist',
        ];
    }

    /**
     * Boot the add-on once Statamic has booted.
     */
    public function bootAddon(): void
    {
        // Serve each collection's blueprints as its own, with their handles unchanged
        foreach ([self::ITEMS, self::CATEGORIES, self::LABELS] as $collection) {
            Blueprint::addNamespace('collections.'.$collection, self::collectionBlueprintPath($collection));
        }

        // Serve the block's views under the names the templates call, after the host's views:
        // a host that still carries a copy keeps its copy
        View::addLocation(__DIR__.'/../resources/views');

        // Offer the block in the page builder
        self::registerWithPageBuilder($this->app->make(BlockRegistry::class));
    }

    /**
     * The directory holding one collection's blueprints in this add-on.
     *
     * The blueprints are read from here in place of the host's
     * `resources/blueprints/collections/<collection>/`, which Statamic then no
     * longer reads. Saving one in the Control Panel writes an override to the host's
     * `resources/blueprints/vendor/collections/<collection>/`, which wins.
     *
     * Listing them needs the `statamic/cms` patch UAMS-Web/patches-statamic-cms#6 adds:
     * unpatched, a collection listing its blueprints from an added namespace fails with
     * "Undefined array key 0".
     *
     * @param  string  $collection  The collection handle.
     */
    public static function collectionBlueprintPath(string $collection): string
    {
        return __DIR__.'/../resources/collection-blueprints/'.$collection;
    }

    /**
     * Register the block on the page builder's registry.
     *
     * The page builder releases `composer.json` allows do not ship this block, so the
     * handle is this add-on's to register.
     *
     * @param  BlockRegistry  $registry  The registry the page builder binds.
     */
    public static function registerWithPageBuilder(BlockRegistry $registry): void
    {
        // The Logo List block, in the page builder's Interactive group (the registry's default group)
        $registry->registerBlock(self::BLOCK, 'aether-logo-list::'.self::BLOCK, [
            'display' => 'Logo List',
            'instructions' => 'List of logos with optional links',
            'icon' => 'dashboard-layout',
            'order' => 90,
        ]);
    }
}
