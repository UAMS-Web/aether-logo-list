<?php

declare(strict_types=1);

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use UAMSWeb\Aether\LogoList\Scopes\LogoItemsWithLabels;

uses(MockeryPHPUnitIntegration::class);

covers(LogoItemsWithLabels::class);

/**
 * The label filter reads its own `labels` and `label_logic` parameters, so it chains after the
 * category scope on one `collection` tag.
 *
 * @command  vendor/bin/pest tests/Unit/Scopes/LogoItemsWithLabelsScopeTest.php
 */
it('applies no constraint when no labels are selected', function (): void {
    $query = logoQueryBuilderMock();
    $query->shouldNotReceive('where');
    $query->shouldNotReceive('whereJsonContains');
    $query->shouldNotReceive('whereJsonDoesntContain');

    (new LogoItemsWithLabels)->apply($query, []);
});

it('reads the labels and label logic parameters, not the category ones', function (): void {
    $query = logoQueryBuilderMock();
    $query->shouldReceive('whereJsonDoesntContain')->once()->with('logos_item_labels', 'lbl-1')->andReturnSelf();
    $query->shouldNotReceive('whereJsonContains');

    (new LogoItemsWithLabels)->apply($query, [
        'categories' => ['cat-1'],
        'logic' => 'all',
        'labels' => ['lbl-1'],
        'label_logic' => 'not',
    ]);
});

it('requires every label under all logic on logos_item_labels', function (): void {
    $query = logoQueryBuilderMock();
    $query->shouldReceive('whereJsonContains')->once()->with('logos_item_labels', 'a')->andReturnSelf();
    $query->shouldReceive('whereJsonContains')->once()->with('logos_item_labels', 'b')->andReturnSelf();

    (new LogoItemsWithLabels)->apply($query, ['labels' => ['a', 'b'], 'label_logic' => 'all']);
});

it('matches any label by default', function (): void {
    $query = logoQueryBuilderMock();
    $query->shouldReceive('where')->once()->with(Mockery::type(Closure::class))->andReturnSelf();

    (new LogoItemsWithLabels)->apply($query, ['labels' => ['a']]);
});
