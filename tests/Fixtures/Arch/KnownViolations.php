<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\LogoList\Tests\Fixtures\Arch;

/**
 * Holds a known call to a debugging function and to a filesystem function, so each architecture
 * rule that forbids one in `src/` has a control showing the matcher sees such a call. Nothing
 * loads it; the rules read it statically.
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

    /**
     * Read a file, a call the filesystem rule forbids in `src/`.
     *
     * @return string|false The file's content, or false when it cannot be read.
     */
    public function reads(): string|false
    {
        // Make the forbidden call
        return file_get_contents(__FILE__);
    }
}
