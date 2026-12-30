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

use MediaWiki\MediaWikiServices;
use MediaWiki\User\UserIdentity;

/**
 * Class Hooks
 * @package OpenIDConnectFlarum
 */
final class Hooks {

	/** @var string|null */
	private static ?string $denialMessageKey = null;

	/**
	 * Hook handler for MessageCacheFetchOverrides.
	 *
	 * @param array &$keys
	 * @return void
	 */
	public static function onMessageCacheFetchOverrides( array &$keys ): void {
		$keys['pluggableauth-not-authorized'] = static function ( string $key ): string {
			return self::$denialMessageKey ?? $key;
		};
	}

	/**
	 * Hook handler for PluggableAuthUserAuthorization.
	 *
	 * @param UserIdentity $user
	 * @param bool &$authorized
	 * @return bool|null
	 * @throws \GuzzleHttp\Exception\GuzzleException
	 */
	public static function onPluggableAuthUserAuthorization( UserIdentity $user, bool &$authorized ): ?bool {
		if ( !$authorized || $user->getId() !== 0 ) {
			wfDebugLog( 'OpenIDConnectFlarum', 'Not authorized or user already exists: ' . $user->getId() );
			return null;
		}

		// Get config
		$services = MediaWikiServices::getInstance();
		$config = $services->getMainConfig();
		$minPosts = (int)$config->get( 'OpenIDConnectFlarumAutoCreateMinPost' );
		$expectedIssuer = rtrim( $config->get( 'OpenIDConnectFlarumUri' ), '/' );

		if ( $minPosts <= 0 ) {
			wfDebugLog( 'OpenIDConnectFlarum', 'Minimum posts not set.' );
			return null;
		}

		// Get OpenID Connect session data
		$authManager = $services->getAuthManager();
		$issuer = $authManager->getAuthenticationSessionData( 'OpenIDConnectIssuer' );
		$subject = $authManager->getAuthenticationSessionData( 'OpenIDConnectSubject' );
		if ( !is_string( $issuer ) ) {
			wfDebugLog( 'OpenIDConnectFlarum', 'Invalid OpenID Connect issuer: ' . $issuer );
			return null;
		}
		if ( rtrim( $issuer, '/' ) !== $expectedIssuer ) {
			wfDebugLog( 'OpenIDConnectFlarum', 'Issuer not match expected: ' . $issuer . ' !== ' . $expectedIssuer );
			return null;
		}

		// Get uid from subject
		$uid = filter_var( $subject, FILTER_VALIDATE_INT, [
			'options' => [ 'min_range' => 1 ],
		] );

		if ( $uid === false ) {
			self::$denialMessageKey = 'openidconnectflarum-forum-unavailable';
			$authorized = false;
			return false;
		}

		// Get user info from Flarum API
		wfDebugLog( 'OpenIDConnectFlarum', 'Get flarum user info for UID: ' . $uid );
		$userInfo = MediaWikiServices::getInstance()
						->getService( 'FlarumApiService' )
						->getUserInfo( $uid );
		$postCount = $userInfo['commentCount'] ?? null;

		// Test if user has enough posts
		if ( !is_int( $postCount ) ) {
			self::$denialMessageKey = 'openidconnectflarum-forum-unavailable';
			$authorized = false;
			return false;
		}
		if ( $postCount < $minPosts ) {
			self::$denialMessageKey = 'openidconnectflarum-not-enough-posts';
			$authorized = false;
			return false;
		}

		return null;
	}

	/**
	 * Remove change password for preferences.
	 *
	 * @param User $user
	 * @param array &$preferences
	 * @return bool
	 */
	public static function getPreferences( $user, &$preferences ) {
		unset( $preferences['password'] );
		return true;
	}

	/**
	 * Hook for SpecialPage_initList, remove some SpecialPage.
	 *
	 * @param array &$list
	 */
	public static function specialPageInitList( &$list ) {
		unset( $list['ChangeCredentials'] );
		unset( $list['PasswordReset'] );
	}

	/**
	 * Hook for onAuthChangeFormFields. Remove some fields.
	 * @param array $requests
	 * @param array $fieldInfo
	 * @param array &$formDescriptor
	 * @param array $action
	 */
	public static function onAuthChangeFormFields( $requests, $fieldInfo, &$formDescriptor, $action ) {
		unset( $formDescriptor['linkcontainer'] );
		unset( $formDescriptor['passwordReset'] );
		unset( $formDescriptor['username'] );
		unset( $formDescriptor['password'] );
		unset( $formDescriptor['rememberMe'] );
		unset( $formDescriptor['createOrLogin'] );
	}
}
