<?php

/*
 * This file is part of the OpenIDConnectFlarum package.
 *
 * Copyright (C) 2021-2027 Guillaume Kulakowski <guillaume@kulakowski.fr>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use MediaWiki\MediaWikiServices;
use OpenIDConnectFlarum\FlarumApiService;

return [
	'FlarumApiService' => static function ( MediaWikiServices $services ): FlarumApiService {
		return new FlarumApiService( $services );
	}
];
