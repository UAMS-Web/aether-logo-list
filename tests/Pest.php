<?php

/**
 * Pest configuration for the add-on.
 *
 * Integration tests boot a minimal Statamic through Orchestra Testbench via
 * `Tests\TestCase`; Unit tests stay on PHPUnit's own base class and boot
 * nothing. Shared helpers and custom expectations go here when the suite
 * grows them.
 */

declare(strict_types=1);

use Mockery\MockInterface;
use Statamic\Facades\Blueprint;
use Statamic\Fields\Field;
use Statamic\Query\Builder;
use UAMSWeb\Aether\LogoList\Tests\TestCase;

pest()->extend(TestCase::class)->in('Integration');

/**
 * A mock of Statamic's query builder, typed so the scopes and filter accept it.
 */
function logoQueryBuilderMock(): Builder&MockInterface
{
    /** @var Builder&MockInterface $query */
    $query = Mockery::mock(Builder::class);

    return $query;
}

/**
 * One field's config from a blueprint this add-on serves for a collection.
 *
 * Statamic's blueprint facade is untyped, so the narrowing lives here once.
 *
 * @param  string  $collection  The collection handle.
 * @param  string  $blueprint  The blueprint handle.
 * @param  string  $field  The field handle.
 * @return array<mixed> The field's config.
 */
function logoBlueprintFieldConfig(string $collection, string $blueprint, string $field): array
{
    /** @var Statamic\Fields\Blueprint $found */
    $found = Blueprint::in('collections/'.$collection)->get($blueprint);

    /** @var Field $fieldObject */
    $fieldObject = $found->field($field);

    return $fieldObject->config();
}
