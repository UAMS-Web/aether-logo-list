<?php

declare(strict_types=1);

use Statamic\Facades\Antlers;

/**
 * A logo's alternative text is empty, because the item's heading already names it
 * (UAMS-Web/aether-logo-list#178).
 *
 * @command  vendor/bin/pest tests/Integration/LogoListItemAltTextTest.php
 */

/**
 * Render one item with the given image and the block's item titles on or off.
 */
function renderLogoListItemImage(string $extension, bool $titles): string
{
    return (string) Antlers::parse(
        (string) file_get_contents(\dirname(__DIR__, 2).'/resources/views/page_builder/_uamsweb_block_logo_list_item.antlers.html'),
        [
            'logo_title' => 'Acme Corp',
            'title' => 'Acme entry',
            'logo_image' => ['extension' => $extension, 'url' => '/assets/acme.'.$extension],
            'block' => ['logo_list_titles' => $titles, 'logo_list_layout' => 'grid'],
        ],
        true
    );
}

it('prints an empty alt on the logo and keeps the heading', function (string $extension, bool $titles): void {
    $html = renderLogoListItemImage($extension, $titles);

    // Expect one image, with its alt present and empty
    expect(substr_count($html, '<img'))->toBe(1)
        ->and($html)->toMatch('/<img\s[^>]*\salt=""/')
        ->not->toContain(' logo"');

    // Expect the heading to name the item, hidden from sight when titles are off
    expect($html)->toMatch('/<h3[^>]*class="'.($titles ? 'item-title' : 'item-title-hidden sr-only').'"[^>]*>\s*Acme(&nbsp;| )Corp\s*<\/h3>/');
})->with(['svg', 'png'])->with(['titles on' => true, 'titles off' => false]);
