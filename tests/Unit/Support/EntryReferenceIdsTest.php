<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Statamic\Entries\Entry;
use Statamic\Query\Builder;
use UAMSWeb\Aether\LogoList\Support\EntryReferenceIds;

covers(EntryReferenceIds::class);

/**
 * The shapes an `entries` field arrives in, reduced to a list of entry ids.
 *
 * @command  vendor/bin/pest tests/Unit/Support/EntryReferenceIdsTest.php
 */
it('returns no ids for null', function (): void {
    expect(EntryReferenceIds::from(null))->toBe([]);
});

it('reads ids from an array, a collection and a single value', function (mixed $value): void {
    expect(EntryReferenceIds::from($value))->toBe(['a', 'b']);
})->with([
    'array' => [['a', 'b']],
    'collection' => [new Collection(['a', 'b'])],
    'duplicates' => [['a', 'a', 'b']],
]);

it('wraps a single value and drops empty and unreadable items', function (): void {
    expect(EntryReferenceIds::from('a'))->toBe(['a'])
        ->and(EntryReferenceIds::from(['a', '', null, 5, new stdClass]))->toBe(['a']);
});

it('reads the id of an entry and the string form of a stringable', function (): void {
    $entry = (new Entry)->id('entry-1');
    $stringable = new class implements Stringable
    {
        public function __toString(): string
        {
            return 'labeled';
        }
    };

    expect(EntryReferenceIds::from([$entry, $stringable]))->toBe(['entry-1', 'labeled']);
});

it('drops an entry that has no string id', function (): void {
    expect(EntryReferenceIds::from([new Entry]))->toBe([]);
});

it('refuses an augmented entries field and says how to pass it', function (): void {
    $builder = Mockery::mock(Builder::class);

    expect(fn (): array => EntryReferenceIds::from($builder))
        ->toThrow(RuntimeException::class, 'An entries-reference parameter arrived augmented (a query builder) rather than as ids. Pass the raw value instead (`{{ $ids = <field> | raw }}`), as the Logo List block does.');
});
