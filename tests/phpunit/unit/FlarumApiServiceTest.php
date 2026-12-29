<?php

namespace OpenIDConnectFlarum\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use MediaWiki\MediaWikiServices;
use OpenIDConnectFlarum\FlarumApiService;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use ReflectionClass;

/** @covers \OpenIDConnectFlarum\FlarumApiService */
class FlarumApiServiceTest extends TestCase {

	public function testConstructorUsesMediaWikiConfiguration(): void {
		$client = new Client( [
			'handler' => HandlerStack::create( new MockHandler( [
				new Response( 200, [], '{"data":{"id":"42","attributes":{"username":"alice"}}}' ),
			] ) ),
		] );
		$config = new class {
			public function get( string $key ): string {
				return $key === 'OpenIDConnectFlarumUri'
					? 'https://forum.example.test/'
					: 'secret-token';
			}
		};
		$httpFactory = new class( $client ) {
			public function __construct( private Client $client ) {
			}

			public function createGuzzleClient(): Client {
				return $this->client;
			}
		};
		MediaWikiServices::getInstance()->setDependencies( $config, new \stdClass(), $httpFactory );

		$this->assertSame(
			[ 'username' => 'alice', 'userGroups' => [] ],
			( new FlarumApiService() )->getUserInfo( 42 )
		);
	}

	/**
	 * @param Response[] $responses
	 * @param array &$history
	 * @param bool $httpErrors
	 * @return FlarumApiService
	 */
	private function newService( array $responses, array &$history = [], bool $httpErrors = true ): FlarumApiService {
		$handler = HandlerStack::create( new MockHandler( $responses ) );
		$handler->push( Middleware::history( $history ) );
		$client = new Client( [
			'handler' => $handler,
			'http_errors' => $httpErrors,
		] );

		$reflection = new ReflectionClass( FlarumApiService::class );
		$service = $reflection->newInstanceWithoutConstructor();

		$uri = $reflection->getProperty( 'flarumApiUri' );
		$uri->setAccessible( true );
		$uri->setValue( $service, 'https://forum.example.test' );

		$token = $reflection->getProperty( 'flarumApiToken' );
		$token->setAccessible( true );
		$token->setValue( $service, 'secret-token' );

		$guzzle = $reflection->getProperty( 'guzzleClient' );
		$guzzle->setAccessible( true );
		$guzzle->setValue( $service, $client );

		return $service;
	}

	public function testGetUserInfoReturnsAttributesAndGroupIds(): void {
		$history = [];
		$service = $this->newService( [
			new Response( 200, [], json_encode( [
				'data' => [
					'id' => '42',
					'attributes' => [
						'username' => 'alice',
						'displayName' => 'Alice',
						'email' => 'alice@example.test',
						'commentCount' => 125,
					],
					'relationships' => [
						'groups' => [
							'data' => [
								[ 'type' => 'groups', 'id' => '2' ],
								[ 'type' => 'groups', 'id' => '5' ],
							],
						],
					],
				],
			] ) ),
		], $history );

		$this->assertSame( [
			'username' => 'alice',
			'displayName' => 'Alice',
			'email' => 'alice@example.test',
			'commentCount' => 125,
			'userGroups' => [ '2', '5' ],
		], $service->getUserInfo( 42 ) );

		/** @var RequestInterface $request */
		$request = $history[0]['request'];
		$this->assertSame( 'GET', $request->getMethod() );
		$this->assertSame( 'https://forum.example.test/api/users/42', (string)$request->getUri() );
		$this->assertSame( 'Token secret-token; userId=42', $request->getHeaderLine( 'Authorization' ) );
	}

	public function testGetUserInfoReturnsNullOnUnexpectedStatus(): void {
		$history = [];
		$service = $this->newService( [ new Response( 404 ) ], $history, false );

		$this->assertNull( $service->getUserInfo( 99 ) );
	}

	public function testGetUserInfoReturnsNullWhenApiKeyIsMissing(): void {
		$service = $this->newService( [] );
		$reflection = new ReflectionClass( $service );
		$token = $reflection->getProperty( 'flarumApiToken' );
		$token->setAccessible( true );
		$token->setValue( $service, '' );

		$this->assertNull( $service->getUserInfo( 42 ) );
	}

	public function testGetUserInfoReturnsNullForDataMismatch(): void {
		$service = $this->newService( [
			new Response( 200, [], '{"data":{"id":"43","attributes":{"username":"alice"}}}' ),
		] );

		$this->assertNull( $service->getUserInfo( 42 ) );
	}

	public function testGetUserInfoReturnsNullForMalformedJson(): void {
		$service = $this->newService( [
			new Response( 200, [], '{invalid' ),
		] );

		$this->assertNull( $service->getUserInfo( 42 ) );
	}

	public function testGetUserInfoReturnsNullOnConnectionError(): void {
		$service = $this->newService( [
			new ConnectException( 'Connection failed', new Request( 'GET', '/api/users/42' ) ),
		] );

		$this->assertNull( $service->getUserInfo( 42 ) );
	}
}
