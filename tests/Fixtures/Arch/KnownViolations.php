<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\LogoList\Tests\Fixtures\Arch;

/**
 * Holds a known call to a debugging function, so the architecture rule that forbids one in
 * `src/` has a control showing the matcher sees such a call. Nothing loads it; the rule reads
 * it statically.
 */
class KnownViolations
{
    /**
     * Dump a value, the call the debugging rule forbids in `src/`.
     */
    public function dumps(): void
    {
        // Make the forbidden call
        var_dump(self::class);
    }
}
