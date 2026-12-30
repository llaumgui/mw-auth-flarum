<?php

// phpcs:ignoreFile MediaWiki.Files.ClassMatchesFilename.NotMatch
namespace MediaWiki\Logger {
	class LoggerFactory {
		public static function getInstance( string $channel ): LoggerFactory {
			return new self();
		}

		public function error( string $message, $context = [] ): void {
		}
	}
}

namespace MediaWiki {
	class MediaWikiServices {
		private static ?MediaWikiServices $instance = null;
		private object $config;
		private object $authManager;
		private object $httpRequestFactory;

		public static function getInstance(): MediaWikiServices {
			return self::$instance ??= new self();
		}

		public function setDependencies( object $config, object $authManager, object $httpRequestFactory ): void {
			$this->config = $config;
			$this->authManager = $authManager;
			$this->httpRequestFactory = $httpRequestFactory;
		}

		public function getMainConfig(): object {
			return $this->config;
		}

		public function getAuthManager(): object {
			return $this->authManager;
		}

		public function getHttpRequestFactory(): object {
			return $this->httpRequestFactory;
		}

		public function getService( string $name ): object {
			if ( $name !== 'FlarumApiService' ) {
				throw new \InvalidArgumentException( 'Unknown service: ' . $name );
			}

			return new \OpenIDConnectFlarum\FlarumApiService( $this );
		}
	}
}

namespace MediaWiki\User {
	interface UserIdentity {
		public function getId(): int;
	}
}

namespace OpenIDConnectFlarum {
	function wfDebugLog( string $channel, string $message ): void {
	}
}
