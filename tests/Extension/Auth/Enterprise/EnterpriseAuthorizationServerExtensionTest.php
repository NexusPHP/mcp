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

namespace Nexus\Mcp\Tests\Extension\Auth\Enterprise;

use Nexus\Mcp\Extension\Auth\Enterprise\EnterpriseAuthorizationServerExtension;
use Nexus\Mcp\Server\ServerBuilder;
use Nexus\Mcp\Tests\AbstractMcpTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\Group;

/**
 * @internal
 */
#[CoversClass(EnterpriseAuthorizationServerExtension::class)]
#[Group('unit-tests')]
#[Group('extension-tests')]
final class EnterpriseAuthorizationServerExtensionTest extends AbstractMcpTestCase
{
    public function testDeclaresTheOfficialIdentifierWithEmptySettings(): void
    {
        $extension = new EnterpriseAuthorizationServerExtension();

        self::assertSame('io.modelcontextprotocol/enterprise-managed-authorization', $extension->getIdentifier());
        self::assertSame([], $extension->getSettings());
        self::assertSame([], $extension->getRequests());
        self::assertSame([], $extension->getNotifications());
        self::assertSame([], $extension->getRequestHandlers());
        self::assertSame([], $extension->getNotificationHandlers());
    }

    #[DoesNotPerformAssertions]
    public function testBuildsWithNoMethodsOfItsOwn(): void
    {
        (new ServerBuilder())
            ->setServerInfo('demo', '1.0.0')
            ->enableExtension(new EnterpriseAuthorizationServerExtension())
            ->build()
        ;
    }
}
