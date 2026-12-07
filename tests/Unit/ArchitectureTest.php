<?php

declare(strict_types=1);

use UAMSWeb\Aether\LogoList\ServiceProvider;
use UAMSWeb\Aether\LogoList\Tests\Fixtures\Arch\KnownViolations;

/**
 * Structural rules on `src/`, each paired with a control showing its matcher sees a known use.
 *
 * The matcher keeps only names that resolve to a function, class, interface, trait or enum
 * defined in this tree, so a rule naming something absent here passes whatever `src/` holds.
 * That is why there is no rule against the host site's `App\` namespace: none of its classes
 * exist in this repository. The tests namespace shares the add-on's prefix and is excluded.
 *
 * @command  vendor/bin/pest tests/Unit/ArchitectureTest.php
 */
arch('only the service provider touches the filesystem or the network')
    ->expect('UAMSWeb\Aether\LogoList')
    ->not->toUse(['file_get_contents', 'file_put_contents', 'fopen', 'fsockopen', 'stream_socket_client', 'curl_init'])
    ->ignoring(['UAMSWeb\Aether\LogoList\Tests', ServiceProvider::class]);

// Control: the matcher sees a filesystem call where one is made
arch('the filesystem rule sees the service provider read its shipped file')
    ->expect(ServiceProvider::class)
    ->toUse('file_get_contents');

arch('src calls no debugging function')
    ->expect('UAMSWeb\Aether\LogoList')
    ->not->toUse(['dd', 'dump', 'var_dump'])
    ->ignoring('UAMSWeb\Aether\LogoList\Tests');

// Control: the matcher sees a debugging call where one is made
arch('the debugging rule sees a dump where one is made')
    ->expect(KnownViolations::class)
    ->toUse('var_dump');
