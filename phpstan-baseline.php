<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
	'rawMessage' => 'Property Nexus\\Mcp\\Core\\Dispatch\\PendingOutboundRequests::$map (array<non-empty-string, array{deferred: Amp\\DeferredFuture<Nexus\\Mcp\\Core\\Schema\\JsonRpc\\JsonRpcResultResponse>, response: class-string<Nexus\\Mcp\\Core\\Schema\\JsonRpc\\JsonRpcResultResponse>, request: Nexus\\Mcp\\Core\\Schema\\JsonRpc\\JsonRpcRequest<non-empty-string, array<string, mixed>>|null, context: Nexus\\Mcp\\Core\\Transport\\SendContext|null}>) does not accept non-empty-array<non-empty-string, array{deferred: Amp\\DeferredFuture<Nexus\\Mcp\\Core\\Schema\\JsonRpc\\JsonRpcResultResponse>, response: class-string<Nexus\\Mcp\\Core\\Schema\\JsonRpc\\JsonRpcResultResponse>, request: Nexus\\Mcp\\Core\\Schema\\JsonRpc\\JsonRpcRequest<non-empty-string, array<string, mixed>>|null, context: Nexus\\Mcp\\Core\\Transport\\SendContext|null}|array{deferred: Amp\\DeferredFuture<TResponse of Nexus\\Mcp\\Core\\Schema\\JsonRpc\\JsonRpcResultResponse = Nexus\\Mcp\\Core\\Schema\\JsonRpc\\JsonRpcResultResponse>, response: class-string<TResponse of Nexus\\Mcp\\Core\\Schema\\JsonRpc\\JsonRpcResultResponse = Nexus\\Mcp\\Core\\Schema\\JsonRpc\\JsonRpcResultResponse>, request: Nexus\\Mcp\\Core\\Schema\\JsonRpc\\JsonRpcRequest<non-empty-string, array<string, mixed>>|null, context: Nexus\\Mcp\\Core\\Transport\\SendContext|null}>.',
	'identifier' => 'assign.propertyType',
	'count' => 1,
	'path' => __DIR__ . '/src/Core/Dispatch/PendingOutboundRequests.php',
];
$ignoreErrors[] = [
	'rawMessage' => 'Parameter #2 $message of static method Nexus\\Mcp\\Core\\JsonRpc\\ErrorFactory::create() expects non-empty-string, string given.',
	'identifier' => 'argument.type',
	'count' => 1,
	'path' => __DIR__ . '/src/Core/Dispatch/ResponseSender.php',
];
$ignoreErrors[] = [
	'rawMessage' => 'Method Nexus\\Mcp\\Core\\Schema\\ServerCapabilities::extractListChangedOnly() should return array{listChanged?: bool, ...<string, mixed>}|null but returns array<string, mixed>.',
	'identifier' => 'return.type',
	'count' => 1,
	'path' => __DIR__ . '/src/Core/Schema/ServerCapabilities.php',
];
$ignoreErrors[] = [
	'rawMessage' => 'Method Nexus\\Mcp\\Core\\Schema\\ServerCapabilities::extractResources() should return array{listChanged?: bool, subscribe?: bool, ...<string, mixed>}|null but returns array<string, mixed>.',
	'identifier' => 'return.type',
	'count' => 1,
	'path' => __DIR__ . '/src/Core/Schema/ServerCapabilities.php',
];
$ignoreErrors[] = [
	'rawMessage' => 'Strict comparison using === between Nexus\\Mcp\\Core\\Transport\\TransportState::Closed and Nexus\\Mcp\\Core\\Transport\\TransportState::Running will always evaluate to false.',
	'identifier' => 'identical.alwaysFalse',
	'count' => 1,
	'path' => __DIR__ . '/src/Core/Transport/LineDuplex.php',
];
$ignoreErrors[] = [
	'rawMessage' => 'Offset 1 might not exist on non-empty-list<string>.',
	'identifier' => 'offsetAccess.notFound',
	'count' => 1,
	'path' => __DIR__ . '/src/Core/Transport/LineReader.php',
];
$ignoreErrors[] = [
	'rawMessage' => 'Parameter $name of class Nexus\\Mcp\\Core\\Schema\\Resource\\Resource constructor expects non-empty-string, string given.',
	'identifier' => 'argument.type',
	'count' => 1,
	'path' => __DIR__ . '/src/Extension/Skills/Server/Store/SkillStore.php',
];
$ignoreErrors[] = [
	'rawMessage' => 'Comparison operation ">" between int<1, max> and int<1, max> is always false.',
	'identifier' => 'greater.alwaysFalse',
	'count' => 1,
	'path' => __DIR__ . '/src/Extension/Tasks/Server/Store/InMemoryTaskStore.php',
];
$ignoreErrors[] = [
	'rawMessage' => 'Parameter #2 $message of static method Nexus\\Mcp\\Core\\JsonRpc\\ErrorFactory::create() expects non-empty-string, string given.',
	'identifier' => 'argument.type',
	'count' => 2,
	'path' => __DIR__ . '/src/Extension/Tasks/Server/ToolTaskRunner.php',
];
$ignoreErrors[] = [
	'rawMessage' => 'Dead catch - Nexus\\Mcp\\Server\\Exception\\AccessTokenValidationUnavailableException is never thrown in the try block.',
	'identifier' => 'catch.neverThrown',
	'count' => 1,
	'path' => __DIR__ . '/src/Server/Auth/JwksAccessTokenValidator.php',
];
$ignoreErrors[] = [
	'rawMessage' => 'Dead catch - TypeError is never thrown in the try block.',
	'identifier' => 'catch.neverThrown',
	'count' => 1,
	'path' => __DIR__ . '/src/Server/Auth/JwksAccessTokenValidator.php',
];
$ignoreErrors[] = [
	'rawMessage' => 'Offset non-empty-string might not exist on array<non-empty-string, int>.',
	'identifier' => 'offsetAccess.notFound',
	'count' => 1,
	'path' => __DIR__ . '/src/Server/Subscription/SubscriptionStore.php',
];
$ignoreErrors[] = [
	'rawMessage' => 'Offset 1 might not exist on array<0|1|2, resource>.',
	'identifier' => 'offsetAccess.notFound',
	'count' => 1,
	'path' => __DIR__ . '/src/Server/Transport/RelayedStdinStream.php',
];
$ignoreErrors[] = [
	'rawMessage' => 'Access to an uninitialized readonly property Nexus\\Mcp\\Server\\Transport\\StdioServerTransport::$duplex.',
	'identifier' => 'property.uninitializedReadonly',
	'count' => 1,
	'path' => __DIR__ . '/src/Server/Transport/StdioServerTransport.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
