<?php

declare(strict_types=1);

/**
 * This file is part of the Nexus MCP SDK package.
 *
 * (c) 2026 John Paul E. Balandan, CPA <paulbalandan@gmail.com>
 *
 * For the full copyright and license information, please view
 * the LICENSE file that was distributed with this source code.
 */

namespace Nexus\Mcp\Tests\Core\Validation;

use Nexus\Mcp\Core\Exception\LogicException;
use Nexus\Mcp\Core\Validation\SuggestedDependencyGuard;
use Nexus\Mcp\Tests\AbstractMcpTestCase;
use Nexus\Mcp\Tests\Fixtures\Core\Validation\StubPackageBackedConsumer;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\Group;

/**
 * @internal
 */
#[CoversClass(SuggestedDependencyGuard::class)]
#[Group('unit-tests')]
#[Group('core-tests')]
final class SuggestedDependencyGuardTest extends AbstractMcpTestCase
{
    #[DoesNotPerformAssertions]
    public function testAnInstalledPackagePassesSilently(): void
    {
        SuggestedDependencyGuard::verify(StubPackageBackedConsumer::class, \stdClass::class, 'acme/jwt', '^1.0');
    }

    public function testAMissingPackageNamesTheConsumerAndTheInstallCommand(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(
            'Nexus\Mcp\Tests\Fixtures\Core\Validation\StubPackageBackedConsumer requires the suggested "acme/jwt" package. Install it with "composer require acme/jwt:^1.0".',
        );

        SuggestedDependencyGuard::verify(StubPackageBackedConsumer::class, 'Acme\Jwt\DoesNotExist', 'acme/jwt', '^1.0');
    }

    public function testAMissingPackageWithoutAConstraintIsInstalledByNameAlone(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(
            'Nexus\Mcp\Tests\Fixtures\Core\Validation\StubPackageBackedConsumer requires the suggested "acme/jwt" package. Install it with "composer require acme/jwt".',
        );

        SuggestedDependencyGuard::verify(StubPackageBackedConsumer::class, 'Acme\Jwt\DoesNotExist', 'acme/jwt');
    }

    #[DoesNotPerformAssertions]
    public function testALoadedExtensionPassesSilently(): void
    {
        SuggestedDependencyGuard::verifyExtension(StubPackageBackedConsumer::class, 'json');
    }

    public function testAMissingExtensionNamesTheConsumerAndTheExtension(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(
            'Nexus\Mcp\Tests\Fixtures\Core\Validation\StubPackageBackedConsumer requires the "acme_ext" PHP extension. Enable it in php.ini or install a build that bundles it.',
        );

        SuggestedDependencyGuard::verifyExtension(StubPackageBackedConsumer::class, 'acme_ext');
    }
}
