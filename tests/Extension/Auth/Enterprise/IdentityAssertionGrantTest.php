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

use Amp\Cancellation;
use Amp\Http\Client\Request;
use Amp\NullCancellation;
use Firebase\JWT\JWT;
use Nexus\Clock\FrozenClock;
use Nexus\Mcp\Client\Auth\AuthorizationOptions;
use Nexus\Mcp\Client\Auth\ClientRegistrar;
use Nexus\Mcp\Client\Auth\ClientRegistration;
use Nexus\Mcp\Client\Auth\DiscoveredResource;
use Nexus\Mcp\Client\Auth\GrantContext;
use Nexus\Mcp\Client\Auth\InMemoryClientRegistrationStore;
use Nexus\Mcp\Client\Auth\TokenEndpoint;
use Nexus\Mcp\Client\Exception\AuthorizationServerMismatchException;
use Nexus\Mcp\Client\Exception\UntrustedAuthorizationMetadataException;
use Nexus\Mcp\Core\Auth\AuthorizationServerMetadata;
use Nexus\Mcp\Core\Auth\ProtectedResourceMetadata;
use Nexus\Mcp\Core\Auth\ResourceIdentifier;
use Nexus\Mcp\Core\Auth\ScopeSet;
use Nexus\Mcp\Core\Auth\TokenEndpointAuthMethod;
use Nexus\Mcp\Core\Exception\LogicException;
use Nexus\Mcp\Core\Exception\RuntimeException;
use Nexus\Mcp\Extension\Auth\ClientCredentials\ClientSecretCredential;
use Nexus\Mcp\Extension\Auth\ClientCredentials\PrivateKeyJwtCredential;
use Nexus\Mcp\Extension\Auth\Enterprise\IdentityAssertion;
use Nexus\Mcp\Extension\Auth\Enterprise\IdentityAssertionGrant;
use Nexus\Mcp\Extension\Auth\Enterprise\IdentityAssertionProviderInterface;
use Nexus\Mcp\Extension\Auth\Enterprise\IdentityAssertionType;
use Nexus\Mcp\Tests\AbstractMcpTestCase;
use Nexus\Mcp\Tests\Fixtures\Client\Http\RecordingHttpClient;
use Nexus\Mcp\Tests\Fixtures\Core\ArrayLogger;
use Nexus\Mcp\Tests\Fixtures\Core\EcPrivateKey;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\Group;
use Psr\Log\LogLevel;

use function Amp\ByteStream\buffer;

/**
 * @internal
 */
#[CoversClass(IdentityAssertionGrant::class)]
#[Group('unit-tests')]
#[Group('extension-tests')]
final class IdentityAssertionGrantTest extends AbstractMcpTestCase
{
    private const string IDP_ENDPOINT = 'https://idp.example.com/token';
    private const string RESOURCE = 'https://mcp.example.com/mcp';
    private const string ISSUER = 'https://auth.example.com';

    public function testGrantExchangesTheAssertionAndRedeemsTheIdJag(): void
    {
        $http = (new RecordingHttpClient())
            ->willAnswerJson($this->exchangeResponse())
            ->willAnswerJson($this->buildTokenResponse())
        ;
        $logger = new ArrayLogger();
        $grant = new IdentityAssertionGrant(self::IDP_ENDPOINT, $this->buildProvider(), 'the-idp-client');

        $token = $grant->grant(
            $this->buildContext($http, $this->buildMetadata(), $this->buildPreRegisteredOptions(), logger: $logger),
            new NullCancellation(),
        );

        self::assertSame('the-access-token', $token->value);
        self::assertSame(self::ISSUER, $token->issuer);

        $exchange = $http->readRequest(0);
        self::assertSame(self::IDP_ENDPOINT, (string) $exchange->getUri());
        self::assertSame([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:token-exchange',
            'requested_token_type' => 'urn:ietf:params:oauth:token-type:id-jag',
            'subject_token' => 'the-id-token',
            'subject_token_type' => 'urn:ietf:params:oauth:token-type:id_token',
            'audience' => self::ISSUER,
            'resource' => self::RESOURCE,
            'client_id' => 'the-idp-client',
        ], $this->readForm($exchange));

        $redemption = $http->readRequest(1);
        self::assertSame('https://auth.example.com/token', (string) $redemption->getUri());
        self::assertSame('Basic '.base64_encode('the-client:the-secret'), $redemption->getHeader('Authorization'));
        self::assertSame([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => 'the-id-jag',
            'resource' => self::RESOURCE,
        ], $this->readForm($redemption));

        $records = $logger->recordsMatching(
            LogLevel::INFO,
            'Server {issuer} publishes no grant profiles, so ID-JAG support is taken on trust.',
        );
        self::assertCount(1, $records);
        self::assertSame(['issuer' => self::ISSUER], $records[0]['context']);
    }

    public function testGrantAsksForTheSelectedScopes(): void
    {
        $http = (new RecordingHttpClient())
            ->willAnswerJson($this->exchangeResponse())
            ->willAnswerJson($this->buildTokenResponse())
        ;
        $grant = new IdentityAssertionGrant(self::IDP_ENDPOINT, $this->buildProvider());

        $token = $grant->grant(
            $this->buildContext(
                $http,
                $this->buildMetadata(),
                $this->buildPreRegisteredOptions(),
                new ScopeSet(['files:read']),
            ),
            new NullCancellation(),
        );

        self::assertSame(['files:read'], $token->scopes);
        self::assertSame('files:read', $this->readForm($http->readRequest(0))['scope'] ?? null);
        self::assertSame('files:read', $this->readForm($http->readRequest(1))['scope'] ?? null);
    }

    public function testGrantAuthenticatesTheExchangeWithTheIdpCredential(): void
    {
        $http = (new RecordingHttpClient())
            ->willAnswerJson($this->exchangeResponse())
            ->willAnswerJson($this->buildTokenResponse())
        ;
        $grant = new IdentityAssertionGrant(
            self::IDP_ENDPOINT,
            $this->buildProvider(),
            idpCredential: new ClientSecretCredential('the-idp-client', 'the-idp-secret'),
        );

        $grant->grant(
            $this->buildContext($http, $this->buildMetadata(), $this->buildPreRegisteredOptions()),
            new NullCancellation(),
        );

        $exchange = $http->readRequest(0);
        self::assertSame(
            'Basic '.base64_encode('the-idp-client:the-idp-secret'),
            $exchange->getHeader('Authorization'),
        );
        self::assertArrayNotHasKey('client_id', $this->readForm($exchange));
        self::assertSame(
            'Basic '.base64_encode('the-client:the-secret'),
            $http->readRequest(1)->getHeader('Authorization'),
        );
    }

    public function testGrantSignsTheExchangeAssertionWithItsClock(): void
    {
        $http = (new RecordingHttpClient())
            ->willAnswerJson($this->exchangeResponse())
            ->willAnswerJson($this->buildTokenResponse())
        ;
        $grant = new IdentityAssertionGrant(
            self::IDP_ENDPOINT,
            $this->buildProvider(),
            idpCredential: new PrivateKeyJwtCredential('the-idp-client', EcPrivateKey::generatePem(), 'ES256'),
            clock: new FrozenClock('@1800000000'),
        );

        $grant->grant(
            $this->buildContext($http, $this->buildMetadata(), $this->buildPreRegisteredOptions()),
            new NullCancellation(),
        );

        $assertion = $this->readForm($http->readRequest(0))['client_assertion'] ?? '';
        $parts = explode('.', $assertion, 3);
        self::assertArrayHasKey(1, $parts);

        $claims = json_decode(JWT::urlsafeB64Decode($parts[1]), associative: true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($claims);
        self::assertSame(1_800_000_000, $claims['iat'] ?? null);
        self::assertSame(1_800_000_300, $claims['exp'] ?? null);
        self::assertSame(self::IDP_ENDPOINT, $claims['aud'] ?? null);
    }

    #[DataProvider('provideAnIdpCredentialBoundToAnotherIssuerIsRefusedCases')]
    public function testAnIdpCredentialBoundToAnotherIssuerIsRefused(string $kind): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs(
            'The IdP credential is registered with "https://trusted.example" and cannot be used at "https://other.example".',
        );

        new IdentityAssertionGrant(
            'https://other.example/token',
            $this->buildProvider(),
            idpCredential: $this->buildBoundCredential($kind),
            idpIssuer: 'https://other.example',
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideAnIdpCredentialBoundToAnotherIssuerIsRefusedCases(): iterable
    {
        yield 'a client secret' => ['secret'];

        yield 'a private key' => ['key'];
    }

    #[DataProvider('provideAnIdpCredentialBoundToAnotherIssuerIsRefusedCases')]
    public function testAnIdpCredentialBoundToAnIssuerNeedsTheIdpIssuer(string $kind): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(
            'The IdP credential is bound to "https://trusted.example", so "idpIssuer" must name the IdP to verify it.',
        );

        new IdentityAssertionGrant(
            self::IDP_ENDPOINT,
            $this->buildProvider(),
            idpCredential: $this->buildBoundCredential($kind),
        );
    }

    #[DataProvider('provideAnIdpCredentialBoundToAnotherIssuerIsRefusedCases')]
    #[DoesNotPerformAssertions]
    public function testAnIdpCredentialBoundToTheIdpIssuerIsAccepted(string $kind): void
    {
        new IdentityAssertionGrant(
            self::IDP_ENDPOINT,
            $this->buildProvider(),
            idpCredential: $this->buildBoundCredential($kind),
            idpIssuer: 'https://trusted.example',
        );
    }

    public function testAnEmptyIdpIssuerIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIs('"idpIssuer" must be a non-empty string or null.');

        // @phpstan-ignore argument.type (deliberately malformed to exercise the runtime guard)
        new IdentityAssertionGrant(self::IDP_ENDPOINT, $this->buildProvider(), idpIssuer: '');
    }

    public function testGrantSignsTheClientAssertionAtTheResourceAuthorizationServer(): void
    {
        $http = (new RecordingHttpClient())
            ->willAnswerJson($this->exchangeResponse())
            ->willAnswerJson($this->buildTokenResponse())
        ;
        $grant = new IdentityAssertionGrant(
            self::IDP_ENDPOINT,
            $this->buildProvider(),
            resourceCredential: new PrivateKeyJwtCredential(
                'the-client',
                EcPrivateKey::generatePem(),
                'ES256',
                issuer: self::ISSUER,
            ),
            clock: new FrozenClock('@1800000000'),
        );

        $grant->grant(
            $this->buildContext($http, $this->buildMetadata(), new AuthorizationOptions('Example MCP Client')),
            new NullCancellation(),
        );

        $redemption = $http->readRequest(1);
        self::assertNull($redemption->getHeader('Authorization'));

        $form = $this->readForm($redemption);
        self::assertSame(
            ['grant_type', 'assertion', 'resource', 'client_assertion_type', 'client_assertion'],
            array_keys($form),
        );
        self::assertSame(
            'urn:ietf:params:oauth:client-assertion-type:jwt-bearer',
            $form['client_assertion_type'] ?? null,
        );

        $parts = explode('.', $form['client_assertion'] ?? '', 3);
        self::assertArrayHasKey(1, $parts);

        $claims = json_decode(JWT::urlsafeB64Decode($parts[1]), associative: true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($claims);
        self::assertSame('the-client', $claims['iss'] ?? null);
        self::assertSame('the-client', $claims['sub'] ?? null);
        self::assertSame(self::ISSUER, $claims['aud'] ?? null);
        self::assertSame(1_800_000_000, $claims['iat'] ?? null);
    }

    /**
     * @param \Closure(self): AuthorizationOptions $buildOptions
     */
    #[DataProvider('provideAResourceCredentialAlongsideAnotherRegistrationIsRefusedCases')]
    public function testAResourceCredentialAlongsideAnotherRegistrationIsRefused(\Closure $buildOptions): void
    {
        $http = new RecordingHttpClient();
        $grant = new IdentityAssertionGrant(
            self::IDP_ENDPOINT,
            $this->buildProvider(),
            resourceCredential: new PrivateKeyJwtCredential('the-client', 'pem', 'ES256'),
        );

        try {
            $grant->grant(
                $this->buildContext($http, $this->buildMetadata(), $buildOptions($this)),
                new NullCancellation(),
            );
            self::fail('The grant should have been refused.');
        } catch (RuntimeException $e) {
            self::assertSame(
                'The resource credential is the client, so the options must not pre-register one or name a metadata document.',
                $e->getMessage(),
            );
            self::assertSame([], $http->requests);
        }
    }

    /**
     * @return iterable<string, array{\Closure(self): AuthorizationOptions}>
     */
    public static function provideAResourceCredentialAlongsideAnotherRegistrationIsRefusedCases(): iterable
    {
        yield 'pre-registered' => [static fn(self $test): AuthorizationOptions => $test->buildPreRegisteredOptions()];

        yield 'a metadata document' => [static fn(self $test): AuthorizationOptions => $test->buildCimdOptions()];
    }

    public function testAResourceCredentialBoundToAnotherAuthorizationServerIsRefused(): void
    {
        $http = new RecordingHttpClient();
        $grant = new IdentityAssertionGrant(
            self::IDP_ENDPOINT,
            $this->buildProvider(),
            resourceCredential: new PrivateKeyJwtCredential(
                'the-client',
                'pem',
                'ES256',
                issuer: 'https://login.example.com',
            ),
        );

        try {
            $grant->grant(
                $this->buildContext($http, $this->buildMetadata(), new AuthorizationOptions('Example MCP Client')),
                new NullCancellation(),
            );
            self::fail('The grant should have been refused.');
        } catch (AuthorizationServerMismatchException $e) {
            self::assertSame(
                'Client credentials registered with "https://login.example.com" cannot be used: the resource now names "https://auth.example.com".',
                $e->getMessage(),
            );
            self::assertSame([], $http->requests);
        }
    }

    public function testAnIdpClientIdAlongsideAnIdpCredentialIsRefused(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessageIs(
            '"idpClientId" and "idpCredential" are mutually exclusive.',
        );

        new IdentityAssertionGrant(
            self::IDP_ENDPOINT,
            $this->buildProvider(),
            'the-idp-client',
            idpCredential: new ClientSecretCredential('the-idp-client', 'the-idp-secret'),
        );
    }

    public function testAGrantTypeListWithoutJwtBearerIsRefused(): void
    {
        $grant = new IdentityAssertionGrant(self::IDP_ENDPOINT, $this->buildProvider());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs(
            'The authorization server "https://auth.example.com" does not advertise the "urn:ietf:params:oauth:grant-type:jwt-bearer" grant type.',
        );

        $grant->grant(
            $this->buildContext(
                new RecordingHttpClient(),
                $this->buildMetadata(grantTypes: ['client_credentials']),
                $this->buildPreRegisteredOptions(),
            ),
            new NullCancellation(),
        );
    }

    public function testAProfileListWithoutIdJagIsRefused(): void
    {
        $grant = new IdentityAssertionGrant(self::IDP_ENDPOINT, $this->buildProvider());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs(
            'The authorization server "https://auth.example.com" does not advertise the "urn:ietf:params:oauth:grant-profile:id-jag" authorization grant profile.',
        );

        $grant->grant(
            $this->buildContext(
                new RecordingHttpClient(),
                $this->buildMetadata(profiles: ['urn:example:other-profile']),
                $this->buildPreRegisteredOptions(),
            ),
            new NullCancellation(),
        );
    }

    public function testAProfileListNamingIdJagProceedsWithoutLogging(): void
    {
        $http = (new RecordingHttpClient())
            ->willAnswerJson($this->exchangeResponse())
            ->willAnswerJson($this->buildTokenResponse())
        ;
        $logger = new ArrayLogger();
        $grant = new IdentityAssertionGrant(self::IDP_ENDPOINT, $this->buildProvider());

        $token = $grant->grant(
            $this->buildContext(
                $http,
                $this->buildMetadata(profiles: [
                    'urn:ietf:params:oauth:grant-profile:id-jag',
                ]),
                $this->buildPreRegisteredOptions(),
                logger: $logger,
            ),
            new NullCancellation(),
        );

        self::assertSame('the-access-token', $token->value);
        self::assertSame([], $logger->records);
    }

    public function testMissingCredentialsAreRefusedBeforeAnythingIsSent(): void
    {
        $http = new RecordingHttpClient();
        $grant = new IdentityAssertionGrant(self::IDP_ENDPOINT, $this->buildProvider());

        try {
            $grant->grant(
                $this->buildContext($http, $this->buildMetadata(), new AuthorizationOptions('Example MCP Client')),
                new NullCancellation(),
            );
            self::fail('The grant should have been refused.');
        } catch (RuntimeException $e) {
            self::assertSame(
                'Enterprise-managed authorization needs pre-registered credentials or a metadata document URL.',
                $e->getMessage(),
            );
            self::assertSame([], $http->requests);
        }
    }

    public function testACimdUrlNeedsTheServersSupport(): void
    {
        $grant = new IdentityAssertionGrant(self::IDP_ENDPOINT, $this->buildProvider());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessageIs(
            'The authorization server "https://auth.example.com" does not support Client ID Metadata Documents.',
        );

        $grant->grant(
            $this->buildContext(new RecordingHttpClient(), $this->buildMetadata(), $this->buildCimdOptions()),
            new NullCancellation(),
        );
    }

    public function testACimdUrlServesAsTheClientId(): void
    {
        $http = (new RecordingHttpClient())
            ->willAnswerJson($this->exchangeResponse())
            ->willAnswerJson($this->buildTokenResponse())
        ;
        $grant = new IdentityAssertionGrant(self::IDP_ENDPOINT, $this->buildProvider());

        $token = $grant->grant(
            $this->buildContext(
                $http,
                $this->buildMetadata(clientIdMetadataDocumentSupported: true),
                $this->buildCimdOptions(),
            ),
            new NullCancellation(),
        );

        self::assertSame('the-access-token', $token->value);

        $redemption = $http->readRequest(1);
        self::assertNull($redemption->getHeader('Authorization'));
        self::assertSame([
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => 'the-id-jag',
            'resource' => self::RESOURCE,
            'client_id' => 'https://app.example.com/client.json',
        ], $this->readForm($redemption));
    }

    public function testItRenewsByAFreshGrant(): void
    {
        self::assertTrue((new IdentityAssertionGrant(
            self::IDP_ENDPOINT,
            $this->buildProvider(),
        ))->renewsByFreshGrant());
    }

    public function testAnEmptyIdpTokenEndpointIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIs('"idpTokenEndpoint" must be a non-empty string.');

        // @phpstan-ignore argument.type (deliberately malformed to exercise the runtime guard)
        new IdentityAssertionGrant('', $this->buildProvider());
    }

    public function testACleartextIdpEndpointIsRefusedAtConstruction(): void
    {
        $this->expectException(UntrustedAuthorizationMetadataException::class);
        $this->expectExceptionMessageIs(
            'Untrusted authorization metadata: the IdP token endpoint "http://idp.example.com/token" is not an absolute HTTPS URL.',
        );

        new IdentityAssertionGrant('http://idp.example.com/token', $this->buildProvider());
    }

    #[DoesNotPerformAssertions]
    public function testACleartextLoopbackIdpEndpointIsAdmittedOnlyByOptingIn(): void
    {
        new IdentityAssertionGrant('http://127.0.0.1:1/token', $this->buildProvider(), allowInsecureLoopback: true);
    }

    public function testACleartextLoopbackIdpEndpointIsRefusedWithoutOptingIn(): void
    {
        $this->expectException(UntrustedAuthorizationMetadataException::class);
        $this->expectExceptionMessageIs(
            'Untrusted authorization metadata: the IdP token endpoint "http://127.0.0.1:1/token" is not an absolute HTTPS URL.',
        );

        new IdentityAssertionGrant('http://127.0.0.1:1/token', $this->buildProvider());
    }

    public function testAnEmptyIdpClientIdIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIs('"idpClientId" must be a non-empty string or null.');

        // @phpstan-ignore argument.type (deliberately malformed to exercise the runtime guard)
        new IdentityAssertionGrant(self::IDP_ENDPOINT, $this->buildProvider(), '');
    }

    private function buildBoundCredential(string $kind): ClientSecretCredential|PrivateKeyJwtCredential
    {
        return 'key' === $kind
            ? new PrivateKeyJwtCredential('c', 'pem', 'ES256', issuer: 'https://trusted.example')
            : new ClientSecretCredential('c', 's', 'https://trusted.example');
    }

    private function buildProvider(): IdentityAssertionProviderInterface
    {
        return new class implements IdentityAssertionProviderInterface {
            #[\Override]
            public function provideAssertion(Cancellation $cancellation): IdentityAssertion
            {
                return new IdentityAssertion('the-id-token', IdentityAssertionType::IdToken);
            }
        };
    }

    private function buildPreRegisteredOptions(): AuthorizationOptions
    {
        return new AuthorizationOptions(
            'Example MCP Client',
            preRegistered: new ClientRegistration(
                'the-client',
                null,
                'the-secret',
                TokenEndpointAuthMethod::ClientSecretBasic,
            ),
        );
    }

    private function buildCimdOptions(): AuthorizationOptions
    {
        return new AuthorizationOptions(
            'Example MCP Client',
            clientIdMetadataDocumentUrl: 'https://app.example.com/client.json',
        );
    }

    /**
     * @param null|list<non-empty-string> $grantTypes
     * @param null|list<non-empty-string> $profiles
     */
    private function buildMetadata(
        ?array $grantTypes = null,
        ?array $profiles = null,
        ?bool $clientIdMetadataDocumentSupported = null,
    ): AuthorizationServerMetadata {
        return new AuthorizationServerMetadata(
            self::ISSUER,
            tokenEndpoint: 'https://auth.example.com/token',
            clientIdMetadataDocumentSupported: $clientIdMetadataDocumentSupported,
            grantTypesSupported: $grantTypes,
            authorizationGrantProfilesSupported: $profiles,
        );
    }

    private function buildContext(
        RecordingHttpClient $http,
        AuthorizationServerMetadata $server,
        AuthorizationOptions $options,
        ScopeSet $scopes = new ScopeSet(),
        ?ArrayLogger $logger = null,
    ): GrantContext {
        $resource = new ResourceIdentifier(self::RESOURCE);

        return new GrantContext(
            new DiscoveredResource(new ProtectedResourceMetadata($resource, [self::ISSUER]), $server),
            $resource,
            $scopes,
            $options,
            $http,
            $logger ?? new ArrayLogger(),
            new ClientRegistrar($http, new InMemoryClientRegistrationStore()),
            new TokenEndpoint($http),
        );
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function exchangeResponse(array $overrides = []): array
    {
        return [
            'access_token' => 'the-id-jag',
            'issued_token_type' => 'urn:ietf:params:oauth:token-type:id-jag',
            'token_type' => 'N_A',
            ...$overrides,
        ];
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function buildTokenResponse(array $overrides = []): array
    {
        return ['access_token' => 'the-access-token', 'token_type' => 'Bearer', ...$overrides];
    }

    /**
     * @return array<array-key, string>
     */
    private function readForm(Request $request): array
    {
        parse_str(buffer($request->getBody()->getContent()), $parsed);

        $parameters = [];

        foreach ($parsed as $name => $value) {
            if (\is_string($value)) {
                $parameters[$name] = $value;
            }
        }

        return $parameters;
    }
}
