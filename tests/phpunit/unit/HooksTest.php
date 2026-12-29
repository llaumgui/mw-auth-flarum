<?php

// phpcs:ignoreFile MediaWiki.Commenting.MissingCovers.MissingCovers
namespace OpenIDConnectFlarum\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Response;
use MediaWiki\MediaWikiServices;
use MediaWiki\User\UserIdentity;
use OpenIDConnectFlarum\FlarumAutoCreateHooks;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

#[CoversClass( FlarumAutoCreateHooks::class )]
class HooksTest extends TestCase {

	protected function setUp(): void {
		$reflection = new ReflectionClass( FlarumAutoCreateHooks::class );
		$key = $reflection->getProperty( 'denialMessageKey' );
		$key->setValue( null, null );
	}

	public function testMessageCacheOverrideUsesDenialMessageWhenSet(): void {
		$keys = [];

		FlarumAutoCreateHooks::onMessageCacheFetchOverrides( $keys );

		$this->assertArrayHasKey( 'pluggableauth-not-authorized', $keys );
		$this->assertIsCallable( $keys['pluggableauth-not-authorized'] );
		$this->assertSame(
			'pluggableauth-not-authorized',
			$keys['pluggableauth-not-authorized']( 'pluggableauth-not-authorized' )
		);
	}

	public function testAuthorizationReturnsNullWhenUserAlreadyExists(): void {
		$this->configureServices( 100, 'https://forum.example.test', '42', 'https://forum.example.test' );
		$user = $this->createStub( UserIdentity::class );
		$user->method( 'getId' )->willReturn( 42 );
		$authorized = true;

		$this->assertNull(
			FlarumAutoCreateHooks::onPluggableAuthUserAuthorization( $user, $authorized )
		);
		$this->assertTrue( $authorized );
	}

	public function testAuthorizationReturnsNullWhenMinimumIsDisabled(): void {
		$this->configureServices( 0, 'https://forum.example.test', '42', 'https://forum.example.test' );
		$user = $this->createStub( UserIdentity::class );
		$user->method( 'getId' )->willReturn( 0 );
		$authorized = true;

		$this->assertNull(
			FlarumAutoCreateHooks::onPluggableAuthUserAuthorization( $user, $authorized )
		);
	}

	public function testAuthorizationDeniesInvalidFlarumSubject(): void {
		$this->configureServices( 100, 'https://forum.example.test', 'invalid', 'https://forum.example.test' );
		$user = $this->createStub( UserIdentity::class );
		$user->method( 'getId' )->willReturn( 0 );
		$authorized = true;

		$this->assertFalse(
			FlarumAutoCreateHooks::onPluggableAuthUserAuthorization( $user, $authorized )
		);
		$this->assertFalse( $authorized );
	}

	public function testAuthorizationSkipsWhenAuthenticationIsAlreadyDenied(): void {
		$this->configureServices( 100, 'https://forum.example.test', '42', 'https://forum.example.test' );
		$user = $this->createStub( UserIdentity::class );
		$user->method( 'getId' )->willReturn( 0 );
		$authorized = false;

		$this->assertNull(
			FlarumAutoCreateHooks::onPluggableAuthUserAuthorization( $user, $authorized )
		);
		$this->assertFalse( $authorized );
	}

	public function testAuthorizationSkipsWhenIssuerIsMissingOrDoesNotMatch(): void {
		$user = $this->createStub( UserIdentity::class );
		$user->method( 'getId' )->willReturn( 0 );

		foreach ( [ null, 'https://other.example.test' ] as $issuer ) {
			$this->configureServices( 100, 'https://forum.example.test', '42', $issuer );
			$authorized = true;

			$this->assertNull(
				FlarumAutoCreateHooks::onPluggableAuthUserAuthorization( $user, $authorized )
			);
			$this->assertTrue( $authorized );
		}
	}

	public function testAuthorizationDeniesWhenPostCountIsBelowMinimum(): void {
		$this->configureServices(
			100,
			'https://forum.example.test',
			'42',
			'https://forum.example.test',
			[ new Response( 200, [], '{"data":{"id":"42","attributes":{"commentCount":99}}}' ) ]
		);
		$user = $this->createStub( UserIdentity::class );
		$user->method( 'getId' )->willReturn( 0 );
		$authorized = true;

		$this->assertFalse(
			FlarumAutoCreateHooks::onPluggableAuthUserAuthorization( $user, $authorized )
		);
		$this->assertFalse( $authorized );
	}

	public function testAuthorizationDeniesWhenPostCountIsUnavailable(): void {
		$this->configureServices(
			100,
			'https://forum.example.test',
			'42',
			'https://forum.example.test',
			[ new Response( 200, [], '{"data":{"id":"42","attributes":{"username":"alice"}}}' ) ]
		);
		$user = $this->createStub( UserIdentity::class );
		$user->method( 'getId' )->willReturn( 0 );
		$authorized = true;

		$this->assertFalse(
			FlarumAutoCreateHooks::onPluggableAuthUserAuthorization( $user, $authorized )
		);
		$this->assertFalse( $authorized );
	}

	public function testAuthorizationAllowsWhenPostCountMeetsMinimum(): void {
		$this->configureServices(
			100,
			'https://forum.example.test',
			'42',
			'https://forum.example.test',
			[ new Response( 200, [], '{"data":{"id":"42","attributes":{"commentCount":100}}}' ) ]
		);
		$user = $this->createStub( UserIdentity::class );
		$user->method( 'getId' )->willReturn( 0 );
		$authorized = true;

		$this->assertNull(
			FlarumAutoCreateHooks::onPluggableAuthUserAuthorization( $user, $authorized )
		);
		$this->assertTrue( $authorized );
	}

	private function configureServices(
		int $minPosts,
		string $uri,
		?string $subject,
		?string $issuer,
		array $responses = []
	): void {
		$config = new class( $minPosts, $uri ) {
			public function __construct( private int $minPosts, private string $uri ) {
			}

			public function get( string $key ) {
				return match ( $key ) {
					'OpenIDConnectFlarumAutoCreateMinPost' => $this->minPosts,
					'OpenIDConnectFlarumUri' => $this->uri,
					'OpenIDConnectFlarumApiKey' => 'secret-token',
					default => null,
				};
			}
		};
		$authManager = new class( $subject, $issuer ) {
			public function __construct( private ?string $subject, private ?string $issuer ) {
			}

			public function getAuthenticationSessionData( string $key ) {
				return $key === 'OpenIDConnectSubject' ? $this->subject : $this->issuer;
			}
		};
		$httpFactory = new class( $responses ) {
			public function __construct( private array $responses ) {
			}

			public function createGuzzleClient(): Client {
				return new Client( [
					'handler' => new MockHandler( $this->responses ),
					'http_errors' => false,
				] );
			}
		};

		$services = MediaWikiServices::getInstance();
		$services->setDependencies( $config, $authManager, $httpFactory );
	}
}
