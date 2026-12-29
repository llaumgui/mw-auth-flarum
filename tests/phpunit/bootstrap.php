<?php

require_once dirname( __DIR__, 2 ) . '/vendor/autoload.php';

if ( !class_exists( 'Message' ) ) {
	require_once __DIR__ . '/Message.php';
}

if ( !class_exists( 'MediaWiki\\Logger\\LoggerFactory' ) ) {
	require_once __DIR__ . '/MediaWikiStubs.php';
}
