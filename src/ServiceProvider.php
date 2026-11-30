<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\LogoList;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\View;
use ReflectionClass;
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

        // Offer the block in the page builder. Against a page builder that still ships the block the call
        // registers nothing, so no test can see it missing; the registration itself is tested directly.
        // @pest-mutate-ignore: RemoveMethodCall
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
     * A page builder release that still ships this block registers the handle with its
     * own copy of the fieldset, and the registry refuses a second fieldset for a handle.
     * Which add-on boots first depends on the order Composer lists them, and this add-on
     * sorts before the page builder, so the registry cannot be asked whether the page
     * builder has registered the handle yet. The page builder's shipped list is read
     * instead: while it names the block, the block is left to the page builder, which
     * renders the same output, and this add-on takes it over from the first page builder
     * release whose list no longer names it.
     *
     * @param  BlockRegistry  $registry  The registry the page builder binds.
     * @param  string|null  $shippedBlocksFile  The page builder's list of the blocks it ships; its own file by default.
     */
    public static function registerWithPageBuilder(BlockRegistry $registry, ?string $shippedBlocksFile = null): void
    {
        // Leave the block to the page builder while the page builder still ships it
        if (self::pageBuilderShips(self::BLOCK, $shippedBlocksFile)) {
            return;
        }

        // The Logo List block, in the page builder's Interactive group (the registry's default group)
        $registry->registerBlock(self::BLOCK, 'aether-logo-list::'.self::BLOCK, [
            'display' => 'Logo List',
            'instructions' => 'List of logos with optional links',
            'icon' => 'dashboard-layout',
            'order' => 90,
        ]);
    }

    /**
     * Whether the page builder's shipped list of blocks names a handle.
     *
     * @param  string  $handle  The block handle.
     * @param  string|null  $file  The list to read; the page builder's own `resources/registry/blocks.json` by default.
     * @return bool True when the list names the handle. A list that cannot be read names nothing.
     */
    private static function pageBuilderShips(string $handle, ?string $file): bool
    {
        // Find the page builder's list next to its registry class. A class loaded from a file always has a
        // file name, so the string cast guards only the type.
        // @pest-mutate-ignore: RemoveStringCast
        $file ??= \dirname((string) new ReflectionClass(BlockRegistry::class)->getFileName(), 2).'/resources/registry/blocks.json';

        // Read the handles it names, treating an absent or unreadable list as naming none.
        // A file that is_file() found cannot fail to read here, so the string cast guards only the types.
        // @pest-mutate-ignore: RemoveStringCast
        $shipped = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return \is_array($shipped) && \array_key_exists($handle, $shipped);
    }
}
