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

namespace Nexus\Mcp\Tests\Core\Extension;

use Nexus\Mcp\Core\Exception\LogicException;
use Nexus\Mcp\Core\Extension\ExtensionCollection;
use Nexus\Mcp\Core\Handler\RequestHandlerInterface;
use Nexus\Mcp\Core\Schema\Notification\ProgressNotification;
use Nexus\Mcp\Core\Schema\Request\CallToolRequest;
use Nexus\Mcp\Core\Schema\Result\EmptyResult;
use Nexus\Mcp\Tests\AbstractMcpTestCase;
use Nexus\Mcp\Tests\Fixtures\Core\Extension\StubExtension;
use Nexus\Mcp\Tests\Fixtures\Core\Handler\ClosureNotificationHandler;
use Nexus\Mcp\Tests\Fixtures\Core\Handler\ClosureRequestHandler;
use Nexus\Mcp\Tests\Fixtures\Core\TestClientRequest;
use Nexus\Mcp\Tests\Fixtures\Core\TestNotification;
use Nexus\Mcp\Tests\Fixtures\Core\TestRequest;
use Nexus\Mcp\Tests\Fixtures\Core\TestSecondNotification;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\Group;

/**
 * @internal
 */
#[CoversClass(ExtensionCollection::class)]
#[Group('unit-tests')]
#[Group('core-tests')]
final class ExtensionCollectionTest extends AbstractMcpTestCase
{
    public function testRefuseDuplicateDeclarationNamesTheIdentifier(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs('Extension "com.example/feature" is declared more than once.');

        ExtensionCollection::refuseDuplicateDeclaration('com.example/feature');
    }

    public function testAddSnapshotsTheDeclarationAndItsOwnership(): void
    {
        $requestHandler = $this->buildRequestHandler();
        $notificationHandler = $this->buildNotificationHandler();
        $collection = new ExtensionCollection();
        $collection->add(
            new StubExtension(
                identifier: 'com.example/feature',
                settings: ['flags' => ['beta']],
                requests: [TestRequest::class],
                notifications: [TestNotification::class],
                requestHandlers: [TestRequest::getMethod() => $requestHandler],
                notificationHandlers: [TestNotification::getMethod() => $notificationHandler],
            ),
            outboundRequests: ['acme/lookup'],
        );

        self::assertSame('com.example/feature', $collection->findRequestOwner(TestRequest::getMethod()));
        self::assertSame('com.example/feature', $collection->findNotificationOwner(TestNotification::getMethod()));
        self::assertNull($collection->findRequestOwner('acme/unclaimed'));
        self::assertNull($collection->findNotificationOwner('acme/unclaimed'));
        self::assertSame(['com.example/feature' => ['flags' => ['beta']]], $collection->buildCapabilitySlot());
        self::assertSame([TestRequest::getMethod() => TestRequest::class], $collection->buildRequestClasses());
        self::assertSame([
            TestNotification::getMethod() => TestNotification::class,
        ], $collection->buildNotificationClasses());
        self::assertSame([TestRequest::getMethod() => $requestHandler], $collection->buildRequestHandlers());
        self::assertSame([
            TestNotification::getMethod() => $notificationHandler,
        ], $collection->buildNotificationHandlers());
        self::assertSame(['com.example/feature' => [
            TestRequest::getMethod() => $requestHandler,
        ]], $collection->getRequestHandlerGroups());
        self::assertSame(['acme/lookup' => 'com.example/feature'], $collection->getOutboundOwners());
        self::assertSame([], $collection->getRequestDecoratorGroups());
    }

    public function testAnEmptyCollectionBuildsNothing(): void
    {
        $collection = new ExtensionCollection();

        self::assertNull($collection->buildCapabilitySlot());
        self::assertSame([], $collection->buildRequestClasses());
        self::assertSame([], $collection->buildNotificationClasses());
        self::assertSame([], $collection->buildRequestHandlers());
        self::assertSame([], $collection->buildNotificationHandlers());
        self::assertSame([], $collection->getRequestHandlerGroups());
        self::assertSame([], $collection->getOutboundOwners());
        self::assertSame([], $collection->getRequestDecoratorGroups());
    }

    public function testAddStoresDecoratorGroupsInEnableOrder(): void
    {
        $first = static fn(RequestHandlerInterface $handler): RequestHandlerInterface => $handler;
        $second = static fn(RequestHandlerInterface $handler): RequestHandlerInterface => $handler;
        $collection = new ExtensionCollection();
        $collection->add(
            new StubExtension(identifier: 'com.example/first'),
            requestDecorators: [CallToolRequest::getMethod() => $first],
        );
        $collection->add(
            new StubExtension(identifier: 'com.example/second'),
            requestDecorators: [CallToolRequest::getMethod() => $second],
        );

        self::assertSame(
            [
                'com.example/first' => [CallToolRequest::getMethod() => $first],
                'com.example/second' => [CallToolRequest::getMethod() => $second],
            ],
            $collection->getRequestDecoratorGroups(),
        );
    }

    public function testAddRejectsADecoratorOnANonRegistryMethod(): void
    {
        $collection = new ExtensionCollection();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'Extension "com.example/feature" may only decorate spec-registry request methods, not \'acme/lookup\'.',
        );

        $collection->add(new StubExtension(identifier: 'com.example/feature'), requestDecorators: [
            'acme/lookup' => static fn(RequestHandlerInterface $handler): RequestHandlerInterface => $handler,
        ]);
    }

    public function testTwoExtensionsMergeTheirDeclarations(): void
    {
        $firstHandler = $this->buildRequestHandler();
        $secondHandler = $this->buildRequestHandler();
        $collection = new ExtensionCollection();
        $collection->add(new StubExtension(
            identifier: 'com.example/feature',
            requests: [TestRequest::class],
            notifications: [TestNotification::class],
            requestHandlers: [TestRequest::getMethod() => $firstHandler],
            notificationHandlers: [TestNotification::getMethod() => $this->buildNotificationHandler()],
        ));
        $collection->add(new StubExtension(
            identifier: 'com.example/other',
            requests: [TestClientRequest::class],
            notifications: [TestSecondNotification::class],
            requestHandlers: [TestClientRequest::getMethod() => $secondHandler],
            notificationHandlers: [TestSecondNotification::getMethod() => $this->buildNotificationHandler()],
        ));

        self::assertSame([
            'com.example/feature' => [],
            'com.example/other' => [],
        ], $collection->buildCapabilitySlot());
        self::assertSame([
            TestRequest::getMethod() => TestRequest::class,
            TestClientRequest::getMethod() => TestClientRequest::class,
        ], $collection->buildRequestClasses());
        self::assertSame([
            TestNotification::getMethod() => TestNotification::class,
            TestSecondNotification::getMethod() => TestSecondNotification::class,
        ], $collection->buildNotificationClasses());
        self::assertSame([
            TestRequest::getMethod() => $firstHandler,
            TestClientRequest::getMethod() => $secondHandler,
        ], $collection->buildRequestHandlers());
        self::assertCount(2, $collection->buildNotificationHandlers());
        self::assertSame(
            ['com.example/feature', 'com.example/other'],
            array_keys($collection->getRequestHandlerGroups()),
        );
    }

    #[DoesNotPerformAssertions]
    public function testDeclarationOrderDoesNotAffectKeyPairing(): void
    {
        (new ExtensionCollection())->add(new StubExtension(
            identifier: 'com.example/feature',
            requests: [
                TestRequest::class,
                TestClientRequest::class,
            ],
            notifications: [
                TestSecondNotification::class,
                TestNotification::class,
            ],
            requestHandlers: [
                TestRequest::getMethod() => $this->buildRequestHandler(),
                TestClientRequest::getMethod() => $this->buildRequestHandler(),
            ],
            notificationHandlers: [
                TestSecondNotification::getMethod() => $this->buildNotificationHandler(),
                TestNotification::getMethod() => $this->buildNotificationHandler(),
            ],
        ));
    }

    /**
     * @param non-empty-string $identifier
     */
    #[DataProvider('provideAddAcceptsAWellFormedIdentifierCases')]
    public function testAddAcceptsAWellFormedIdentifier(string $identifier): void
    {
        $collection = new ExtensionCollection();

        $collection->add(new StubExtension(identifier: $identifier));

        self::assertArrayHasKey($identifier, $collection->buildCapabilitySlot() ?? []);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideAddAcceptsAWellFormedIdentifierCases(): iterable
    {
        yield 'official tasks identifier' => ['io.modelcontextprotocol/tasks'];

        yield 'official oauth identifier' => ['io.modelcontextprotocol/oauth-client-credentials'];

        yield 'single-char prefix and name' => ['a/b'];

        yield 'name starting with a digit' => ['a/1abc'];

        yield 'prefix label ending with a digit' => ['a1/b'];

        yield 'hyphenated prefix labels' => ['a-b.c-d/feature'];

        yield 'name with inner dots, hyphens, and underscores' => ['com.example/x_y.z-1'];

        yield 'uppercase letters' => ['Com.Example/Feature'];
    }

    /**
     * @param non-empty-string $identifier
     */
    #[DataProvider('provideAddRejectsAMalformedIdentifierCases')]
    public function testAddRejectsAMalformedIdentifier(string $identifier, string $exported): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIs(\sprintf(
            'Extension identifier must be "{vendor-prefix}/{name}" in the "_meta" key grammar, %s given.',
            $exported,
        ));

        (new ExtensionCollection())->add(new StubExtension(identifier: $identifier));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideAddRejectsAMalformedIdentifierCases(): iterable
    {
        yield 'no prefix' => ['tasks', '\'tasks\''];

        yield 'empty prefix' => ['/tasks', '\'/tasks\''];

        yield 'empty name' => ['a/', '\'a/\''];

        yield 'prefix label starting with a digit' => ['1a/b', '\'1a/b\''];

        yield 'prefix label ending with a hyphen' => ['a-/b', '\'a-/b\''];

        yield 'empty prefix label' => ['a..b/c', '\'a..b/c\''];

        yield 'leading dot in prefix' => ['.a/b', '\'.a/b\''];

        yield 'trailing dot in prefix' => ['a./b', '\'a./b\''];

        yield 'name ending with a hyphen' => ['a/b-', '\'a/b-\''];

        yield 'second slash' => ['a/b/c', '\'a/b/c\''];

        yield 'whitespace in name' => ['a/b c', '\'a/b c\''];

        yield 'underscore in prefix' => ['a_b/c', '\'a_b/c\''];
    }

    public function testAddRejectsADuplicateIdentifier(): void
    {
        $collection = new ExtensionCollection();
        $collection->add(new StubExtension(identifier: 'com.example/feature'));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs('Extension "com.example/feature" is declared more than once.');

        $collection->add(new StubExtension(identifier: 'com.example/feature'));
    }

    public function testADuplicateIdentifierWithOutboundMethodsIsStillReportedAsADuplicate(): void
    {
        $collection = new ExtensionCollection();
        $collection->add(new StubExtension(identifier: 'com.example/feature'), outboundRequests: ['acme/lookup']);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs('Extension "com.example/feature" is declared more than once.');

        $collection->add(new StubExtension(identifier: 'com.example/feature'), outboundRequests: ['acme/lookup']);
    }

    public function testAddRejectsListShapedSettings(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIs('Extension "com.example/feature" settings must be a string-keyed object.');

        (new ExtensionCollection())->add(new StubExtension(
            identifier: 'com.example/feature',
            settings: ['fast', 'safe'], // @phpstan-ignore argument.type (drives the list into the runtime shape guard)
        ));
    }

    public function testAddRejectsARequestClassWithoutTheClientMarkerWhenRequired(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'Extension "com.example/feature" request class "Nexus\Mcp\Tests\Fixtures\Core\TestRequest" must implement "Nexus\Mcp\Core\Schema\Request\ClientRequest" for the server to dispatch it.',
        );

        (new ExtensionCollection())->add(
            new StubExtension(
                identifier: 'com.example/feature',
                requests: [TestRequest::class],
                requestHandlers: [TestRequest::getMethod() => $this->buildRequestHandler()],
            ),
            requireClientRequests: true,
        );
    }

    #[DoesNotPerformAssertions]
    public function testAMarkerlessRequestClassIsAcceptedWhenNotRequired(): void
    {
        (new ExtensionCollection())->add(new StubExtension(
            identifier: 'com.example/feature',
            requests: [TestRequest::class],
            requestHandlers: [TestRequest::getMethod() => $this->buildRequestHandler()],
        ));
    }

    public function testAddRejectsARequestClassWithoutAHandler(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'Extension "com.example/feature" request classes and request handlers must share method keys.',
        );

        (new ExtensionCollection())->add(new StubExtension(
            identifier: 'com.example/feature',
            requests: [TestRequest::class],
        ));
    }

    public function testAddRejectsARequestHandlerWithoutAClass(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'Extension "com.example/feature" request classes and request handlers must share method keys.',
        );

        (new ExtensionCollection())->add(new StubExtension(
            identifier: 'com.example/feature',
            requestHandlers: [TestRequest::getMethod() => $this->buildRequestHandler()],
        ));
    }

    public function testAddRejectsANotificationClassWithoutAHandler(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'Extension "com.example/feature" notification classes and notification handlers must share method keys.',
        );

        (new ExtensionCollection())->add(new StubExtension(
            identifier: 'com.example/feature',
            notifications: [TestNotification::class],
        ));
    }

    public function testAddRejectsANotificationHandlerWithoutAClass(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIs(
            'Extension "com.example/feature" notification classes and notification handlers must share method keys.',
        );

        (new ExtensionCollection())->add(new StubExtension(
            identifier: 'com.example/feature',
            notificationHandlers: [TestNotification::getMethod() => $this->buildNotificationHandler()],
        ));
    }

    public function testAddRejectsARequestMethodTheSpecOwns(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(
            'Extension "com.example/feature" cannot claim request method "tools/call" owned by the MCP specification.',
        );

        (new ExtensionCollection())->add(new StubExtension(
            identifier: 'com.example/feature',
            requests: [CallToolRequest::class],
            requestHandlers: ['tools/call' => $this->buildRequestHandler()],
        ));
    }

    public function testAddRejectsANotificationMethodTheSpecOwns(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(
            'Extension "com.example/feature" cannot claim notification method "notifications/progress" owned by the MCP specification.',
        );

        (new ExtensionCollection())->add(new StubExtension(
            identifier: 'com.example/feature',
            notifications: [ProgressNotification::class],
            notificationHandlers: ['notifications/progress' => $this->buildNotificationHandler()],
        ));
    }

    public function testAddRejectsARequestMethodAnotherExtensionOwns(): void
    {
        $collection = new ExtensionCollection();
        $collection->add(new StubExtension(
            identifier: 'com.example/feature',
            requests: [TestRequest::class],
            requestHandlers: [TestRequest::getMethod() => $this->buildRequestHandler()],
        ));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(\sprintf(
            'Extension "com.example/other" cannot claim request method "%s" owned by extension "com.example/feature".',
            TestRequest::getMethod(),
        ));

        $collection->add(new StubExtension(
            identifier: 'com.example/other',
            requests: [TestRequest::class],
            requestHandlers: [TestRequest::getMethod() => $this->buildRequestHandler()],
        ));
    }

    public function testAddRejectsANotificationMethodAnotherExtensionOwns(): void
    {
        $collection = new ExtensionCollection();
        $collection->add(new StubExtension(
            identifier: 'com.example/feature',
            notifications: [TestNotification::class],
            notificationHandlers: [TestNotification::getMethod() => $this->buildNotificationHandler()],
        ));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(\sprintf(
            'Extension "com.example/other" cannot claim notification method "%s" owned by extension "com.example/feature".',
            TestNotification::getMethod(),
        ));

        $collection->add(new StubExtension(
            identifier: 'com.example/other',
            notifications: [TestNotification::class],
            notificationHandlers: [TestNotification::getMethod() => $this->buildNotificationHandler()],
        ));
    }

    public function testAddRejectsARequestMethodABuilderHandlerClaimed(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(\sprintf(
            'Extension "com.example/feature" cannot claim request method "%s" owned by a builder-registered handler.',
            TestRequest::getMethod(),
        ));

        (new ExtensionCollection())->add(
            new StubExtension(
                identifier: 'com.example/feature',
                requests: [TestRequest::class],
                requestHandlers: [TestRequest::getMethod() => $this->buildRequestHandler()],
            ),
            claimedRequests: [TestRequest::getMethod()],
        );
    }

    public function testAddRejectsANotificationMethodABuilderHandlerClaimed(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(\sprintf(
            'Extension "com.example/feature" cannot claim notification method "%s" owned by a builder-registered handler.',
            TestNotification::getMethod(),
        ));

        (new ExtensionCollection())->add(
            new StubExtension(
                identifier: 'com.example/feature',
                notifications: [TestNotification::class],
                notificationHandlers: [TestNotification::getMethod() => $this->buildNotificationHandler()],
            ),
            claimedNotifications: [TestNotification::getMethod()],
        );
    }

    public function testAddRejectsAnOutboundSpecMethod(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(
            'Extension "com.example/feature" cannot claim request method "tools/call" owned by the MCP specification.',
        );

        (new ExtensionCollection())->add(
            new StubExtension(identifier: 'com.example/feature'),
            outboundRequests: ['tools/call'],
        );
    }

    public function testAddRejectsAnOutboundMethodAnotherExtensionOwns(): void
    {
        $collection = new ExtensionCollection();
        $collection->add(new StubExtension(identifier: 'com.example/feature'), outboundRequests: ['acme/lookup']);

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(
            'Extension "com.example/other" cannot claim request method "acme/lookup" owned by extension "com.example/feature".',
        );

        $collection->add(new StubExtension(identifier: 'com.example/other'), outboundRequests: ['acme/lookup']);
    }

    public function testAssertNotOwnedThrowsForAnExtensionOwnedRequestMethod(): void
    {
        $collection = new ExtensionCollection();
        $collection->add(new StubExtension(
            identifier: 'com.example/feature',
            requests: [TestRequest::class],
            requestHandlers: [TestRequest::getMethod() => $this->buildRequestHandler()],
        ));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(\sprintf(
            'A builder-registered handler cannot claim request method "%s" owned by extension "com.example/feature".',
            TestRequest::getMethod(),
        ));

        $collection->assertNotOwned(TestRequest::getMethod());
    }

    public function testAssertNotOwnedThrowsForAnExtensionOwnedNotificationMethod(): void
    {
        $collection = new ExtensionCollection();
        $collection->add(new StubExtension(
            identifier: 'com.example/feature',
            notifications: [TestNotification::class],
            notificationHandlers: [TestNotification::getMethod() => $this->buildNotificationHandler()],
        ));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(\sprintf(
            'A builder-registered handler cannot claim notification method "%s" owned by extension "com.example/feature".',
            TestNotification::getMethod(),
        ));

        $collection->assertNotOwned(TestNotification::getMethod(), isNotification: true);
    }

    #[DoesNotPerformAssertions]
    public function testAssertNotOwnedPassesAnUnownedMethod(): void
    {
        $collection = new ExtensionCollection();
        $collection->assertNotOwned('acme/unclaimed');
        $collection->assertNotOwned('acme/unclaimed', isNotification: true);
    }

    public function testAddRejectsAnExtensionDeclaringARequestMethodTwice(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(
            'Extension "com.example/feature" declares the request method "tests/test-request" twice.',
        );

        (new ExtensionCollection())->add(new StubExtension(
            identifier: 'com.example/feature',
            requests: [TestRequest::class, TestRequest::class],
            requestHandlers: [TestRequest::getMethod() => $this->buildRequestHandler()],
        ));
    }

    public function testAddRejectsAnExtensionDeclaringANotificationMethodTwice(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(
            'Extension "com.example/feature" declares the notification method "tests/test-notification" twice.',
        );

        (new ExtensionCollection())->add(new StubExtension(
            identifier: 'com.example/feature',
            notifications: [TestNotification::class, TestNotification::class],
            notificationHandlers: [TestNotification::getMethod() => $this->buildNotificationHandler()],
        ));
    }

    public function testARejectedExtensionLeavesNoOwnershipBehind(): void
    {
        $collection = new ExtensionCollection();

        try {
            $collection->add(
                new StubExtension(
                    identifier: 'com.example/feature',
                    requests: [
                        TestRequest::class,
                        CallToolRequest::class,
                    ],
                    requestHandlers: [
                        TestRequest::getMethod() => $this->buildRequestHandler(),
                        'tools/call' => $this->buildRequestHandler(),
                    ],
                ),
                outboundRequests: ['acme/lookup'],
            );
            self::fail('The spec-owned method must be rejected.');
        } catch (LogicException) {
        }

        self::assertNull($collection->findRequestOwner(TestRequest::getMethod()));
        self::assertNull($collection->buildCapabilitySlot());
        self::assertSame([], $collection->getOutboundOwners());
        self::assertSame([], $collection->getRequestHandlerGroups());
    }

    private function buildRequestHandler(): ClosureRequestHandler
    {
        return new ClosureRequestHandler(static fn(): EmptyResult => new EmptyResult());
    }

    private function buildNotificationHandler(): ClosureNotificationHandler
    {
        return new ClosureNotificationHandler(static function (): void {});
    }
}
