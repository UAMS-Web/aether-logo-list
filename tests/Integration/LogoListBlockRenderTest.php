<?php

declare(strict_types=1);

use Illuminate\Support\Facades\View;
use Statamic\Assets\AssetContainer;
use Statamic\Facades\Antlers;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;
use UAMSWeb\Aether\LogoList\Tests\Fixtures\SafeCount;
use UAMSWeb\Aether\PageBuilder\BlockRegistry;
use UAMSWeb\Aether\PageBuilder\Tags\PageBuilderBlockAutoId;

uses(PreventsSavingStacheItemsToDisk::class);

/**
 * The block view renders the seeded logo list items, which needs the page builder's own views and the
 * host's `safe_count` modifier (stubbed here), neither of which this add-on ships.
 *
 * @command  vendor/bin/pest tests/Integration/LogoListBlockRenderTest.php
 */

/**
 * Save one entry in the in-memory Stache.
 *
 * @param  array<string, mixed>  $data  The entry data.
 */
function saveLogoEntry(string $collection, string $id, string $slug, array $data): void
{
    /** @var Statamic\Entries\Entry $entry */
    $entry = Entry::make();
    $entry->collection($collection);
    $entry->id($id);
    $entry->slug($slug);
    $entry->data($data);
    $entry->save();
}

/**
 * Seed one category, one label and two items in the in-memory Stache.
 */
function seedLogoList(): void
{
    // Make the host's logo asset container findable: the item blueprint's logo field, read from aether-shared, names it
    $container = new AssetContainer;
    $container->handle('logos_unrestricted');
    $container->disk('local');
    $container->save();

    // Make the three collections findable
    foreach (['logo_list_items', 'logos_item_categories', 'logos_item_labels'] as $handle) {
        Collection::make($handle)->save();
    }

    // Save a category, a label and two items filed under them
    saveLogoEntry('logos_item_categories', 'cat-1', 'colleges', ['title' => 'Colleges']);
    saveLogoEntry('logos_item_labels', 'lbl-1', 'industry', ['title' => 'Industry']);
    saveLogoEntry('logo_list_items', 'item-1', 'zeta', [
        'title' => 'Zeta entry',
        'logo_title' => 'Zeta Corp',
        'logos_item_categories' => ['cat-1'],
        'logos_item_labels' => ['lbl-1'],
        'logo_shortdescr' => 'Makes zeta things.',
    ]);
    saveLogoEntry('logo_list_items', 'item-2', 'acme', [
        'title' => 'Acme entry',
        'logo_title' => 'Acme Corp',
        'logos_item_categories' => ['cat-1'],
    ]);
}

/**
 * Render the block view with a block configuration.
 *
 * @param  array<string, mixed>  $overrides  Block fields that replace the defaults.
 */
function renderLogoListBlock(array $overrides = []): string
{
    // Give the view the page builder's partials and the host's modifier
    SafeCount::register();
    PageBuilderBlockAutoId::register();
    View::addLocation(\dirname((string) new ReflectionClass(BlockRegistry::class)->getFileName(), 2).'/resources/views');

    // Render the view from this add-on with the block's fields in scope
    $block = array_merge([
        'block_heading' => 'Our Partners',
        'background_color' => 'bg-white',
        'logo_list_layout' => 'grid',
        'logo_list_labels' => false,
        'logo_list_links' => false,
        'more_query' => false,
        'logo_list_filter_category' => ['cat-1'],
        'logo_list_filter_category_logic' => 'any',
        'logo_list_width' => 'alignfull',
        'logo_list_titles' => true,
        'logo_list_shortdescr' => false,
        'logo_list_sort' => [['sort_by' => 'title', 'sort_order' => 'asc']],
    ], $overrides);

    // Read the text the way a visitor does: widont joins a title's last two words with a non-breaking space
    return str_replace('&nbsp;', ' ', (string) Antlers::parse('{{ partial:page_builder/uamsweb_block_logo_list }}', ['block' => $block] + $block, true));
}

it('lists the items of the selected category in the requested order', function (): void {
    seedLogoList();

    // Render the block sorted by entry title, ascending
    $html = renderLogoListBlock();

    // Expect both items, Acme before Zeta
    expect($html)->toContain('Acme Corp')->toContain('Zeta Corp')
        ->and((int) strpos($html, 'Acme Corp'))->toBeLessThan((int) strpos($html, 'Zeta Corp'));
});

it('narrows the list to the selected label', function (): void {
    seedLogoList();

    // Render the block filtered to the one label, which only the Zeta item carries
    $html = renderLogoListBlock(['logo_list_filter_label' => ['lbl-1'], 'logo_list_filter_label_logic' => 'any']);

    // Expect the Zeta item alone
    expect($html)->toContain('Zeta Corp')->not->toContain('Acme Corp');
});

it('leaves an Editors Only item out of the list', function (): void {
    seedLogoList();

    // Add one item with the switch on and one with it off; the two seeded items never had it set
    saveLogoEntry('logo_list_items', 'item-3', 'hidden', [
        'title' => 'Hidden entry',
        'logo_title' => 'Hidden Corp',
        'logos_item_categories' => ['cat-1'],
        'editors_only' => true,
    ]);
    saveLogoEntry('logo_list_items', 'item-4', 'shown', [
        'title' => 'Shown entry',
        'logo_title' => 'Shown Corp',
        'logos_item_categories' => ['cat-1'],
        'editors_only' => false,
    ]);

    // Render the block as a signed-out visitor
    $html = renderLogoListBlock();

    // Expect every item but the Editors Only one
    expect($html)->toContain('Acme Corp')->toContain('Zeta Corp')->toContain('Shown Corp')
        ->not->toContain('Hidden Corp');
});

it('renders nothing when the block is missing a required field', function (): void {
    seedLogoList();

    // Render the block without a heading, which the validity check requires
    $html = renderLogoListBlock(['block_heading' => '']);

    // Expect no items rendered
    expect(trim($html))->toBe('');
});

it("prints an item's plain text fields as text", function (): void {
    seedLogoList();

    // Add an item whose plain text fields hold typed markup and an entity
    saveLogoEntry('logo_list_items', 'item-3', 'marked', [
        'title' => 'Marked entry',
        'logo_title' => 'Title<b>x</b>&amp;',
        'logo_shortdescr' => 'Short<b>x</b>',
        'logo_link' => '/marked',
        'logo_link_text' => 'Link<b>x</b>',
        'logos_item_categories' => ['cat-1'],
    ]);

    // Render the grid with short descriptions and links on
    $html = renderLogoListBlock(['logo_list_shortdescr' => true, 'logo_list_links' => true, 'logo_list_links_target' => false]);

    // Expect each value escaped once, and no typed tag in the page
    expect($html)->toContain('Title&lt;b&gt;x&lt;/b&gt;&amp;')
        ->toContain('Short&lt;b&gt;x&lt;/b&gt;')
        ->toContain('Link&lt;b&gt;x&lt;/b&gt;')
        ->not->toContain('<b>')
        ->not->toContain('&amp;amp;');
});

it("prints the block's heading in an h2 that the section's aria-labelledby names", function (): void {
    seedLogoList();

    // Render the block with its default heading
    $html = renderLogoListBlock();

    // Expect the heading text in an h2, and the section labelled by that h2's id
    expect(preg_match('/<h2[^>]*\sid="([^"]+)"[^>]*>.*?Our Partners.*?<\/h2>/s', $html, $heading))->toBe(1)
        ->and($html)->toContain('aria-labelledby="'.($heading[1] ?? '').'"');
});

it('keeps the heading in the page but hides it visually when the block hides it', function (): void {
    seedLogoList();

    // Render the block with its heading hidden and no description
    $html = renderLogoListBlock(['hide_block_heading' => true]);

    // Expect the h2 present and screen-reader-only, and no visible module title
    expect($html)->toMatch('/<h2[^>]*class="sr-only"[^>]*>.*?Our Partners.*?<\/h2>/s')
        ->not->toContain('module-title');
});

it('prints the description under the heading, and no empty element without one', function (): void {
    seedLogoList();

    // Render the block with a description, then without one
    $with = renderLogoListBlock(['block_description' => 'The groups we work with.']);
    $without = renderLogoListBlock();

    // Expect the description after the heading when set, and no description element when not
    expect($with)->toContain('module-description')->toContain('The groups we work with.')
        ->and((int) strpos($with, 'The groups we work with.'))->toBeGreaterThan((int) strpos($with, 'Our Partners'))
        ->and($without)->not->toContain('module-description');
});

/**
 * Add two items to the seeded two, filed under the same category, so four match.
 */
function seedTwoMoreLogoItems(): void
{
    foreach ([['item-3', 'beta', 'Beta'], ['item-4', 'delta', 'Delta']] as [$id, $slug, $name]) {
        saveLogoEntry('logo_list_items', $id, $slug, [
            'title' => $name.' entry',
            'logo_title' => $name.' Corp',
            'logos_item_categories' => ['cat-1'],
        ]);
    }
}

it('prints no more items than the maximum, after sorting', function (): void {
    seedLogoList();
    seedTwoMoreLogoItems();

    // Render four matching items sorted by entry title with a maximum of two
    $html = renderLogoListBlock(['logo_list_max' => 2]);

    // Expect the first two in the chosen order and neither of the others
    expect($html)->toContain('Acme Corp')->toContain('Beta Corp')
        ->not->toContain('Delta Corp')->not->toContain('Zeta Corp');
});

it('prints every matching item when the block has no maximum', function (): void {
    seedLogoList();
    seedTwoMoreLogoItems();

    // Render four matching items with no maximum
    $html = renderLogoListBlock();

    // Expect all four
    expect($html)->toContain('Acme Corp')->toContain('Beta Corp')->toContain('Delta Corp')->toContain('Zeta Corp');
});

it('prints at most three items in Featured mode, also with a larger maximum', function (): void {
    seedLogoList();
    seedTwoMoreLogoItems();

    // Render four matching items in Featured mode with no maximum, then with a maximum of five
    $unlimited = renderLogoListBlock(['logo_list_featured' => true]);
    $larger = renderLogoListBlock(['logo_list_featured' => true, 'logo_list_max' => 5]);

    // Expect the first three only in both, and a smaller maximum to still apply
    expect($unlimited)->toContain('Delta Corp')->not->toContain('Zeta Corp')
        ->and($larger)->toContain('Delta Corp')->not->toContain('Zeta Corp')
        ->and(renderLogoListBlock(['logo_list_featured' => true, 'logo_list_max' => 1]))
        ->toContain('Acme Corp')->not->toContain('Beta Corp');
});

it("prints the title of each of an item's labels when labels are on, and no label element otherwise", function (): void {
    seedLogoList();

    // Render with labels on, then off
    $on = renderLogoListBlock(['logo_list_labels' => true]);
    $off = renderLogoListBlock();

    // Expect the label title once, for the one item that has a label, and no label element with labels off
    expect(substr_count($on, 'class="item-label"'))->toBe(1)
        ->and($on)->toContain('Industry')
        ->and($off)->not->toContain('item-label"')->not->toContain('Industry');
});

/**
 * Add one item that has a link and a long description to the seeded two.
 */
function seedLinkedLogoItem(): void
{
    saveLogoEntry('logo_list_items', 'item-3', 'linked', [
        'title' => 'Linked entry',
        'logo_title' => 'Linked Corp',
        'logo_link' => '/linked',
        'logo_longdescr' => '<p>The long story.</p>',
        'logos_item_categories' => ['cat-1'],
    ]);
}

it('sets item-has-link on a linked item only when the links switch is on, in either layout', function (): void {
    seedLogoList();
    seedLinkedLogoItem();

    // Render each layout with the links switch on and off
    $gridOn = renderLogoListBlock(['logo_list_links' => true, 'logo_list_links_target' => false]);
    $gridOff = renderLogoListBlock(['logo_list_links' => false, 'logo_list_links_target' => false]);
    $verticalOn = renderLogoListBlock(['logo_list_layout' => 'vertical', 'logo_list_links' => true, 'logo_list_links_target' => false]);
    $verticalOff = renderLogoListBlock(['logo_list_layout' => 'vertical', 'logo_list_links' => false, 'logo_list_links_target' => false]);

    // Expect the class once, on the one item with a link, and never with the switch off
    expect(substr_count($gridOn, 'item-has-link'))->toBe(1)
        ->and(substr_count($verticalOn, 'item-has-link'))->toBe(1)
        ->and($gridOff)->not->toContain('item-has-link')
        ->and($verticalOff)->not->toContain('item-has-link');
});

it('sets item-has-longdescr on a vertical item with a long description, and nowhere else', function (): void {
    seedLogoList();
    seedLinkedLogoItem();

    // Render the vertical and the grid layout
    $vertical = renderLogoListBlock(['logo_list_layout' => 'vertical']);
    $grid = renderLogoListBlock();

    // Expect the class once in the vertical layout, for the one item with the text, and never in the grid
    expect(substr_count($vertical, 'item-has-longdescr'))->toBe(1)
        ->and($grid)->not->toContain('item-has-longdescr');
});

it('colors the vertical layout button from the block background', function (string $background, string $button): void {
    seedLogoList();
    seedLinkedLogoItem();

    // Render the vertical layout with links on over the background
    $html = renderLogoListBlock(['logo_list_layout' => 'vertical', 'logo_list_links' => true, 'logo_list_links_target' => false, 'background_color' => $background]);

    // Expect the one button to carry the color class, and not the other
    expect($html)->toContain('btn btn-'.$button)
        ->not->toContain('btn btn-'.($button === 'primary' ? 'white' : 'primary'));
})->with([
    'white background' => ['bg-white', 'primary'],
    'gray background' => ['bg-gray', 'primary'],
    'automatic background' => ['bg-auto', 'primary'],
    'any other background' => ['bg-primary', 'white'],
]);

it('links a grid item only when the links switch is on and the item has a link', function (): void {
    seedLogoList();
    seedLinkedLogoItem();

    // Render the grid with the switch on, then off
    $on = renderLogoListBlock(['logo_list_links' => true, 'logo_list_links_target' => false]);
    $off = renderLogoListBlock(['logo_list_links' => false, 'logo_list_links_target' => false]);

    // Expect one anchor, on the one item with a link, and none with the switch off
    expect(substr_count($on, '<a'))->toBe(1)
        ->and($on)->toContain('href="/linked"')->toContain('stretched-link')
        ->and($off)->not->toContain('<a')->not->toContain('href=')->not->toContain('stretched-link');
});

it('prints no hidden link text in a grid with the links switch off', function (): void {
    seedLogoList();
    saveLogoEntry('logo_list_items', 'item-3', 'linked', [
        'title' => 'Linked entry',
        'logo_title' => 'Linked Corp',
        'logo_link' => '/linked',
        'logo_link_text' => 'Learn About Our Relationship',
        'logos_item_categories' => ['cat-1'],
    ]);

    // Render the grid with the switch on, then off
    $on = renderLogoListBlock(['logo_list_links' => true, 'logo_list_links_target' => false]);
    $off = renderLogoListBlock(['logo_list_links' => false, 'logo_list_links_target' => false]);

    // Expect the text with the switch on, and neither the text nor its container with it off
    expect($on)->toContain('Learn About Our Relationship')
        ->and($off)->not->toContain('Learn About Our Relationship')->not->toContain('link-container');
});

it('links a vertical item as before, only when the links switch is on', function (): void {
    seedLogoList();
    seedLinkedLogoItem();

    // Render the vertical layout with the switch on, then off
    $on = renderLogoListBlock(['logo_list_layout' => 'vertical', 'logo_list_links' => true, 'logo_list_links_target' => false]);
    $off = renderLogoListBlock(['logo_list_layout' => 'vertical', 'logo_list_links' => false, 'logo_list_links_target' => false]);

    // Expect one button link with the switch on, and no anchor with it off
    expect(substr_count($on, 'href="/linked"'))->toBe(1)->and($on)->toContain('btn btn-primary')
        ->and($off)->not->toContain('<a')->not->toContain('href=');
});
