<?php

/*
 * This file is part of the OpenIDConnectFlarum package.
 *
 * Copyright (C) 2021-2027 Guillaume Kulakowski <guillaume@kulakowski.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace OpenIDConnectFlarum;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use JsonException;
use MediaWiki\Logger\LoggerFactory;
use MediaWiki\MediaWikiServices;

/**
 * Class FlarumApiService
 * @package OpenIDConnectFlarum
 */
class FlarumApiService {

	/**
	 * Flarum API URI.
	 * @var string
	 */
	private string $flarumApiUri;
	/**
	 * Flarum API token.
	 * @var string
	 */
	private string $flarumApiToken;
	/**
	 * The HttpRequestFactory component.
	 * @var GuzzleClient
	 */
	private GuzzleClient $guzzleClient;

	/**
	 * FlarumApiService constructor.
	 */
	public function __construct() {
		$services = MediaWikiServices::getInstance();
		$config = $services->getMainConfig();

		$this->flarumApiUri = rtrim( $config->get( 'OpenIDConnectFlarumUri' ), '/' );
		$this->flarumApiToken = (string)$config->get( 'OpenIDConnectFlarumApiKey' );
		$this->guzzleClient = $services->getHttpRequestFactory()->createGuzzleClient();
	}

	/**
	 * Get user info from Flarum API.
	 *
	 * @param int $uid
	 * @return array|null
	 */
	public function getUserInfo( int $uid ): ?array {
		$logger = LoggerFactory::getInstance( 'OpenIDConnectFlarum' );

		if ( $this->flarumApiToken === '' ) {
			$logger->error( 'Missing Flarum API key.' );
			return null;
		}

		try {
			$response = $this->guzzleClient->request(
				'GET',
				$this->flarumApiUri . '/api/users/' . $uid,
				[
					'headers' => [
						'Accept' => 'application/vnd.api+json',
						'Authorization' => 'Token ' . $this->flarumApiToken . '; userId=' . $uid,
					],
					'connect_timeout' => 1,
					'timeout' => 3,
					'allow_redirects' => false,
					'http_errors' => false,
				]
			);

			if ( $response->getStatusCode() !== 200 ) {
				$logger->error( 'Flarum API request failed with HTTP {status}.', [
					'status' => $response->getStatusCode(),
				] );
				return null;
			}

			$json = json_decode( (string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR );
		} catch ( GuzzleException | JsonException $e ) {
			$logger->error( 'OpenIDConnectFlarum', 'Flarum API request failed: ' . get_class( $e ) );
			return null;
		}

		$data = $json['data'] ?? [];
		$attributes = $data['attributes'] ?? null;

		if ( !is_array( $attributes ) || (string)( $data['id'] ?? '' ) !== (string)$uid ) {
			$logger->error( 'OpenIDConnectFlarum', 'Flarum API data mismatch: ' . $data['id'] . ' !== ' . $uid );
			return null;
		}

		$attributes['userGroups'] = [];
		foreach ( $data['relationships']['groups']['data'] ?? [] as $group ) {
			if ( ( $group['type'] ?? null ) === 'groups' && isset( $group['id'] ) ) {
				$attributes['userGroups'][] = $group['id'];
			}
		}

		return $attributes;
	}
}
