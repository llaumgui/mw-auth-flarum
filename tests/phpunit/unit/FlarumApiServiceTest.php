<?php

// phpcs:ignoreFile MediaWiki.Commenting.MissingCovers.MissingCovers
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
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

#[CoversClass( FlarumApiService::class )]
class FlarumApiServiceTest extends TestCase {

	public function testConstructorUsesMediaWikiConfiguration(): void {
		$history = [];
		$service = $this->newService( [
				new Response( 200, [], '{"data":{"id":"42","attributes":{"username":"alice"}}}' ),
		], $history, 'secret-token', 'https://forum.example.test/' );

		$this->assertSame(
			[ 'username' => 'alice', 'userGroups' => [] ],
			$service->getUserInfo( 42 )
		);
		$this->assertSame(
			'https://forum.example.test/api/users/42',
			(string)$history[0]['request']->getUri()
		);
	}

	/**
	 * @param Response[] $responses
	 * @param array &$history
	 * @param string $apiKey
	 * @param string $uri
	 * @return FlarumApiService
	 */
	private function newService(
		array $responses,
		array &$history = [],
		string $apiKey = 'secret-token',
		string $uri = 'https://forum.example.test/'
	): FlarumApiService {
		$handler = HandlerStack::create( new MockHandler( $responses ) );
		$handler->push( Middleware::history( $history ) );
		$client = new Client( [
			'handler' => $handler,
		] );
		$config = new class( $apiKey, $uri ) {
			public function __construct( private string $apiKey, private string $uri ) {
			}

			public function get( string $key ): string {
				return $key === 'OpenIDConnectFlarumUri' ? $this->uri : $this->apiKey;
			}
		};
		$httpFactory = new class( $client ) {
			public function __construct( private Client $client ) {
			}

			public function createGuzzleClient(): Client {
				return $this->client;
			}
		};
		$services = MediaWikiServices::getInstance();
		$services->setDependencies( $config, new \stdClass(), $httpFactory );

		return new FlarumApiService( $services );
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
		$service = $this->newService( [ new Response( 404 ) ], $history );

		$this->assertNull( $service->getUserInfo( 99 ) );
	}

	public function testGetUserInfoReturnsNullWhenApiKeyIsMissing(): void {
		$history = [];
		$service = $this->newService( [], $history, '' );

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
