<?php

declare(strict_types=1);

use Statamic\Entries\Entry;
use Statamic\Events\EntrySaving;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry as EntryFacade;
use UAMSWeb\Aether\LogoList\Listeners\FlattenLogoOrderValues;

/**
 * On save, a logo list item's nested `order_values` pairs are mirrored to sortable top-level
 * `order_value__<key>` fields, and stale mirrors are pruned.
 *
 * @command  vendor/bin/pest tests/Integration/FlattenLogoOrderValuesTest.php
 */

/**
 * Build an unsaved entry in a collection that exists for the test.
 *
 * @param  string  $handle  The collection handle.
 * @param  array<string, mixed>  $data  The entry data.
 */
function logoListEntryIn(string $handle, array $data): Entry
{
    // Make the collection findable without saving anything to disk
    Collection::make($handle)->save();

    /** @var Entry $entry */
    $entry = EntryFacade::make();
    $entry->collection($handle);
    $entry->data($data);

    return $entry;
}

it('mirrors order_values to prefixed top-level fields and prunes stale ones', function (): void {
    // Save an item with a leftover mirror from a since-removed order key
    $entry = logoListEntryIn('logo_list_items', [
        'order_values' => ['priority' => '5', 'alpha' => '2'],
        'order_value__stale' => '9',
    ]);

    (new FlattenLogoOrderValues)->handle(new EntrySaving($entry));

    // Expect the two mirrors written, the stale one gone and the nested source intact
    expect($entry->get('order_value__priority'))->toBe('5')
        ->and($entry->get('order_value__alpha'))->toBe('2')
        ->and($entry->get('order_value__stale'))->toBeNull()
        ->and($entry->get('order_values'))->toBe(['priority' => '5', 'alpha' => '2']);
});

it('prunes every mirror when the order values are emptied', function (): void {
    $entry = logoListEntryIn('logo_list_items', ['order_value__old' => '1']);

    (new FlattenLogoOrderValues)->handle(new EntrySaving($entry));

    // Expect the orphaned mirror removed
    expect($entry->has('order_value__old'))->toBeFalse();
});

it('ignores an order key that is not a non-empty string', function (): void {
    $entry = logoListEntryIn('logo_list_items', ['order_values' => [0 => 'x', '' => 'y']]);

    (new FlattenLogoOrderValues)->handle(new EntrySaving($entry));

    // Expect nothing mirrored
    expect($entry->get('order_values'))->toBe([0 => 'x', '' => 'y'])
        ->and($entry->has('order_value__0'))->toBeFalse()
        ->and($entry->has('order_value__'))->toBeFalse();
});

it('ignores entries in other collections', function (): void {
    $entry = logoListEntryIn('posts', ['order_values' => ['priority' => '5'], 'order_value__stale' => '9']);

    (new FlattenLogoOrderValues)->handle(new EntrySaving($entry));

    // Expect the entry untouched
    expect($entry->get('order_value__priority'))->toBeNull()
        ->and($entry->get('order_value__stale'))->toBe('9');
});

it('runs when an item is saved through Statamic', function (): void {
    $entry = logoListEntryIn('logo_list_items', ['order_values' => ['priority' => '5']]);
    $entry->slug('acme');

    // Dispatch the event Statamic fires before a save
    event(new EntrySaving($entry));

    // Expect the listener this add-on registered to have mirrored the value
    expect($entry->get('order_value__priority'))->toBe('5');
});
