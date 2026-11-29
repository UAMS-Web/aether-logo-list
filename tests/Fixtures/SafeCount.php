<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\LogoList\Tests\Fixtures;

use Statamic\Modifiers\Modifier;

/**
 * Stand-in for the host application's `safe_count` modifier, which the block view calls and which the
 * host owns: it counts an array or a countable and reads a single value as one.
 */
class SafeCount extends Modifier
{
    /**
     * Count the value the way the host's modifier does for the arrays this block passes.
     *
     * @param  mixed  $value  The value to count.
     * @param  array<int, string>  $params  Unused.
     * @param  array<string, mixed>  $context  Unused.
     * @return int The count, or 1 for a single value.
     */
    public function index($value, array $params, array $context): int
    {
        // Count what can be counted, and read anything else as one value
        return is_countable($value) ? \count($value) : 1;
    }
}
