<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Statamic\Entries\Entry;
use Statamic\Events\EntrySaving;
use Statamic\Facades\Addon;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry as EntryFacade;
use Statamic\Facades\Fieldset;
use Statamic\Facades\Scope;
use Symfony\Component\Yaml\Yaml;
use UAMSWeb\Aether\LogoList\ServiceProvider;
use UAMSWeb\Aether\PageBuilder\BlockRegistry;

/**
 * The add-on boots inside a minimal Statamic.
 *
 * @command  vendor/bin/pest tests/Integration/ServiceProviderTest.php
 */
it('is discovered by Statamic as an add-on', function (): void {
    // Expect the add-on among those Statamic booted
    expect(Addon::all()->map->package()->all())->toContain('uams-web/aether-logo-list');
});

it('publishes its config file under the tag the README names', function (): void {
    // Read the paths published under the config tag
    $paths = ServiceProvider::pathsToPublish(null, 'aether-logo-list-config');

    // Expect the package config to publish to the app's config directory
    expect(array_map(realpath(...), array_keys($paths)))->toBe([realpath(__DIR__.'/../../config/aether-logo-list.php')])
        ->and(array_values($paths))->toBe([config_path('aether-logo-list.php')]);
});

it('serves the three collections blueprints as their own, handles unchanged', function (): void {
    // Read the blueprints each collection lists, which needs the statamic/cms namespace patch
    $handles = fn (string $collection): array => Blueprint::in('collections/'.$collection)->keys()->sort()->values()->all();

    // Expect the one blueprint handle each collection used on the site
    expect($handles('logo_list_items'))->toBe(['logo_list_item'])
        ->and($handles('logos_item_categories'))->toBe(['logos_item_category'])
        ->and($handles('logos_item_labels'))->toBe(['logos_item_label']);
});

it('points the item blueprint at the categories and labels collections by handle', function (): void {
    // Expect each relation field to pick entries from the collection of the same name
    expect(logoBlueprintFieldConfig('logo_list_items', 'logo_list_item', 'logos_item_categories')['collections'])->toBe(['logos_item_categories'])
        ->and(logoBlueprintFieldConfig('logo_list_items', 'logo_list_item', 'logos_item_labels')['collections'])->toBe(['logos_item_labels']);
});

it('serves the block fieldset under its own namespace, with the page builder fields by their namespaced handles', function (): void {
    // Find the fieldset by its namespaced handle
    $fieldset = Fieldset::find('aether-logo-list::uamsweb_block_logo_list');
    /** @var array{fields: list<array{field: string}>} $source */
    $source = Yaml::parseFile(\dirname(__DIR__, 2).'/resources/fieldsets/uamsweb_block_logo_list.yaml');

    // Expect it to resolve and to import the common block fields from the page builder add-on
    expect($fieldset)->not->toBeNull()
        ->and($source['fields'][0]['field'])->toBe('aether-page-builder::uamsweb_common_block.block_heading');
});

it('serves the taxonomy query modifiers field from this add-on, and the block fieldset reads it from there', function (): void {
    // Find the add-on's shared fieldset and read both fieldsets' sources
    $fieldset = Fieldset::find('aether-logo-list::uamsweb_common');
    /** @var array{fields: list<array{handle: string, field: array{default: string, options: list<array{key: string}>}}>} $common */
    $common = Yaml::parseFile(\dirname(__DIR__, 2).'/resources/fieldsets/uamsweb_common.yaml');
    /** @var array{fields: list<array{field: string|array<string, mixed>}>} $source */
    $source = Yaml::parseFile(\dirname(__DIR__, 2).'/resources/fieldsets/uamsweb_block_logo_list.yaml');
    $references = array_values(array_filter(
        array_column($source['fields'], 'field'),
        static fn (string|array $field): bool => \is_string($field) && str_ends_with($field, '.taxonomy_query_modifiers'),
    ));

    // Expect the field under its unchanged handle with the three options, and both category and label logic reading it here
    expect($fieldset?->field('taxonomy_query_modifiers'))->not->toBeNull()
        ->and($common['fields'][0]['handle'])->toBe('taxonomy_query_modifiers')
        ->and($common['fields'][0]['field']['default'])->toBe('any')
        ->and(array_column($common['fields'][0]['field']['options'], 'key'))->toBe(['any', 'not', 'all'])
        ->and($references)->toBe(['aether-logo-list::uamsweb_common.taxonomy_query_modifiers', 'aether-logo-list::uamsweb_common.taxonomy_query_modifiers']);
});

it('reads each shared field from aether-shared, and every such reference resolves to a field with a type', function (): void {
    // Collect every field reference the block fieldset and the item blueprint make
    $sources = [
        \dirname(__DIR__, 2).'/resources/fieldsets/uamsweb_block_logo_list.yaml',
        \dirname(__DIR__, 2).'/resources/collection-blueprints/logo_list_items/logo_list_item.yaml',
    ];
    $references = [];
    foreach ($sources as $path) {
        preg_match_all('/^\s*(?:-\s*)?field:\s*[\'"]?(aether-shared::[a-z_]+\.[a-z_]+)[\'"]?\s*$/m', (string) file_get_contents($path), $matches);
        array_push($references, ...$matches[1]);
    }
    $references = array_values(array_unique($references));
    $unprefixed = array_filter($sources, static fn (string $path): bool => preg_match('/^\s*(?:-\s*)?field:\s*[\'"]?uamsweb_(?:common|common_images|common_block_footer_link|common_status)\./m', (string) file_get_contents($path)) === 1);

    // Resolve each one from the aether-shared namespace
    $types = [];
    foreach ($references as $reference) {
        [$fieldsetHandle, $fieldHandle] = explode('.', $reference);
        $type = Fieldset::find($fieldsetHandle)?->field($fieldHandle)?->type();
        $types[$reference] = \is_string($type) ? $type : null;
    }

    // Expect the thirteen shared fields (eight page-builder and five status), none left unprefixed, and a type on each
    expect($references)->toHaveCount(13)
        ->and($unprefixed)->toBe([])
        ->and($types['aether-shared::uamsweb_common.true_false'])->toBe('true_false')
        ->and($types['aether-shared::uamsweb_common.article'])->toBe('bard')
        ->and(array_filter($types, static fn (?string $type): bool => $type === null || $type === ''))->toBe([]);
});

it('offers the Editors Only switch and the publish date in place of the removed status fields', function (): void {
    // Read the sidebar fields of the item blueprint
    /** @var array{tabs: array{sidebar: array{sections: list<array{fields: list<array{handle: string, field: string|array<string, mixed>}>}>}}} $blueprint */
    $blueprint = Yaml::parseFile(\dirname(__DIR__, 2).'/resources/collection-blueprints/logo_list_items/logo_list_item.yaml');
    $fields = array_column($blueprint['tabs']['sidebar']['sections'][0]['fields'], 'field', 'handle');

    // Expect both fields to be read from the shared status fieldset, and neither removed handle to remain
    expect($fields['editors_only'] ?? null)->toBe('aether-shared::uamsweb_common_status.editors_only')
        ->and($fields['date'] ?? null)->toBe('aether-shared::uamsweb_common_status.date')
        ->and($fields)->not->toHaveKey('status_and_visibility')
        ->and($fields)->not->toContain('aether-shared::uamsweb_common_status.date_scheduled');
});

it('serves the block view and its item view under the names the templates call', function (): void {
    // Expect each view to resolve from this add-on's directory
    expect(app('view')->getFinder()->find('page_builder._uamsweb_block_logo_list'))->not->toBeEmpty()
        ->and(app('view')->getFinder()->find('page_builder._uamsweb_block_logo_list_item'))->not->toBeEmpty()
        ->and(\dirname(__DIR__, 2).'/resources/views/page_builder/_uamsweb_block_logo_list.antlers.html')->toBeFile()
        ->and(\dirname(__DIR__, 2).'/resources/views/page_builder/_uamsweb_block_logo_list_item.antlers.html')->toBeFile();
});

it('registers the two query scopes under the handles the block view names', function (): void {
    // Expect the scopes Statamic discovered
    expect(Scope::find('logo_items_in_categories'))->not->toBeNull()
        ->and(Scope::find('logo_items_with_labels'))->not->toBeNull();
});

it('discovers the order-values listener and runs it when an item is saved', function (): void {
    // Dispatch the event Statamic raises on save
    Collection::make('logo_list_items')->save();
    /** @var Entry $entry */
    $entry = EntryFacade::make();
    $entry->collection('logo_list_items');
    $entry->data(['order_values' => ['prio' => '3']]);
    Event::dispatch(new EntrySaving($entry));

    // Expect the mirrored field the listener writes
    expect($entry->get('order_value__prio'))->toBe('3');
});

/**
 * Write a page builder block list to a scratch file and return its path.
 *
 * @param  string  $json  The file's content.
 */
function logoListShippedBlocksFile(string $json): string
{
    $path = sys_get_temp_dir().'/logo-list-blocks-'.uniqid('', true).'.json';
    file_put_contents($path, $json);

    return $path;
}

it('registers the block with the page builder in its Interactive group once the page builder no longer ships it', function (): void {
    // Register on a fresh registry, against a page builder list that does not name the block
    $registry = new BlockRegistry;
    ServiceProvider::registerWithPageBuilder($registry, logoListShippedBlocksFile('{"uamsweb_block_map": {}}'));

    /** @var array<string, array{sets: array<string, array<string, mixed>>}> $groups */
    $groups = $registry->grouped(BlockRegistry::BLOCK);

    // Expect the block under the picker options the site used
    expect($registry->handles(BlockRegistry::BLOCK))->toBe(['uamsweb_block_logo_list'])
        ->and($groups['interactive']['sets']['uamsweb_block_logo_list'])
        ->toMatchArray(['display' => 'Logo List', 'instructions' => 'List of logos with optional links', 'icon' => 'dashboard-layout'])
        ->and($groups['interactive']['sets']['uamsweb_block_logo_list']['fields'])->toBe([['import' => 'aether-logo-list::uamsweb_block_logo_list']]);
});

it('lists the block at order 90 among its group', function (): void {
    // Register neighbors at orders 89 and 91 first, then the block. Equal orders fall back to the handle,
    // so the neighbors' handles sit on the sides that make a one-step shift of the block's order visible.
    $registry = new BlockRegistry;
    $registry->registerBlock('zbefore', 'x::zbefore', ['group' => 'interactive', 'order' => 89]);
    $registry->registerBlock('after', 'x::after', ['group' => 'interactive', 'order' => 91]);
    ServiceProvider::registerWithPageBuilder($registry, logoListShippedBlocksFile('{}'));

    // Expect the block between them
    /** @var array<string, array{sets: array<string, mixed>}> $groups */
    $groups = $registry->grouped(BlockRegistry::BLOCK);
    expect(array_keys($groups['interactive']['sets']))->toBe(['zbefore', 'uamsweb_block_logo_list', 'after']);
});

it('reads the page builder list it ships by default, which names the block while v0.1.0 serves it', function (): void {
    // Register with no list given, so the page builder's own file is read
    $registry = new BlockRegistry;
    ServiceProvider::registerWithPageBuilder($registry);

    // Expect nothing registered while that file names the block
    $shipped = (string) file_get_contents(\dirname((string) new ReflectionClass(BlockRegistry::class)->getFileName(), 2).'/resources/registry/blocks.json');
    expect($registry->handles(BlockRegistry::BLOCK))->toBe(str_contains($shipped, '"uamsweb_block_logo_list"') ? [] : ['uamsweb_block_logo_list']);
});

it('treats a list file that does not exist as naming no block', function (): void {
    // Register against a path with no file
    $registry = new BlockRegistry;
    ServiceProvider::registerWithPageBuilder($registry, sys_get_temp_dir().'/logo-list-no-such-file.json');

    // Expect the block registered
    expect($registry->handles(BlockRegistry::BLOCK))->toBe(['uamsweb_block_logo_list']);
});

it('leaves the block to the page builder while the page builder still ships it', function (): void {
    // Register against a list that names the block, whichever add-on boots first
    $registry = new BlockRegistry;
    ServiceProvider::registerWithPageBuilder($registry, logoListShippedBlocksFile('{"uamsweb_block_logo_list": {}}'));

    // Expect nothing registered, so the page builder's own registration cannot be refused
    expect($registry->handles(BlockRegistry::BLOCK))->toBe([]);
});

it('treats a missing or unreadable page builder list as naming no block', function (string $contents): void {
    // Register against a list that is not a JSON object
    $registry = new BlockRegistry;
    ServiceProvider::registerWithPageBuilder($registry, logoListShippedBlocksFile($contents));

    // Expect the block registered
    expect($registry->handles(BlockRegistry::BLOCK))->toBe(['uamsweb_block_logo_list']);
})->with(['not json' => ['not json'], 'a scalar' => ['5']]);

it('finds the page builder list it reads by default', function (): void {
    // Expect the page builder's own list next to its registry class, which the default path points at
    $registryFile = (string) new ReflectionClass(BlockRegistry::class)->getFileName();

    expect(\dirname($registryFile, 2).'/resources/registry/blocks.json')->toBeFile();
});

it('boots without a refusal when the page builder registers the same handle before or after it', function (): void {
    // Register the page builder's copy on a registry both orders share
    $registry = new BlockRegistry;
    $registry->registerBlock('uamsweb_block_logo_list', 'aether-page-builder::uamsweb_block_logo_list');
    ServiceProvider::registerWithPageBuilder($registry, logoListShippedBlocksFile('{"uamsweb_block_logo_list": {}}'));

    // Expect the page builder's fieldset kept
    expect($registry->handles(BlockRegistry::BLOCK))->toBe(['uamsweb_block_logo_list']);
});
