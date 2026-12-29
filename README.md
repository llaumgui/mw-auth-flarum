# OpenIDConnectFlarum

[![Author][ico-bluesky]][link-bluesky]
[![Software License][ico-license]](LICENSE)
[![Build Status][ico-ghactions]][link-ghactions]
[![MediaWiki Version][ico-mediawiki]][link-mediawiki]
[![Latest Version][ico-version]][link-packagist]

[![Quality Gate Status][ico-sonarcloud-gate]][link-sonarcloud-gate]
[![Maintainability Rating][ico-sonarcloud-maintainability]][link-sonarcloud-maintainability]
[![Reliability Rating][ico-sonarcloud-reliability]][link-sonarcloud-reliability]
[![Security Rating][ico-sonarcloud-security]][link-sonarcloud-security]

Older versions of this extension allowed MediaWiki users to authenticate against [Flarum](https://flarum.org/). From v2.0, it uses [OAuth Provider](https://docs.flarum.org/extensions/oauth-provider/) to connect and checks the number of posts to allow or deny the login.

## Requirements

- MediaWiki 1.47 or newer,
- PHP 8.4 or newer,
- A reachable Flarum 2.1 or newer instance,
- [OAuth Provider](https://docs.flarum.org/extensions/oauth-provider/) working on Flarum,
- [Flarum API access](https://docs.flarum.org/rest-api/),
- [OpenID Connect](https://www.mediawiki.org/wiki/Extension:OpenID_Connect) working on MediaWiki,

Authentication data is provided by Flarum's OAuth provider.

## Installation

### From Git

Clone the extension into MediaWiki's `extensions` directory:

```bash
cd extensions
git clone https://github.com/llaumgui/mw-auth-flarum.git OpenIDConnectFlarum
```

Then load the extension from `LocalSettings.php`:

```php
wfLoadExtension( 'OpenIDConnectFlarum' );
```

## Configuration

First, configure [OAuth Provider](https://docs.flarum.org/extensions/oauth-provider/) and [OpenID Connect](https://www.mediawiki.org/wiki/Extension:OpenID_Connect).

### `$wgOpenIDConnectFlarumUri`

The base URI of the Flarum instance.

```php
$wgOpenIDConnectFlarumUri = 'https://forum.example.org';
```

### `$wgOpenIDConnectFlarumApiKey`

The Flarum API key used by the extension.

```php
$wgOpenIDConnectFlarumApiKey = 'api_6AuEvknczMSTdjSmctxmR6bnOM20XnoG';
```

### `$wgOpenIDConnectFlarumAutoCreateMinPost`

Sets the minimum number of Flarum comments required before MediaWiki can create an account. The default is `100`.

```php
$wgOpenIDConnectFlarumAutoCreateMinPost = 100;
```

Set this to `0` to allow account creation without a minimum comment count.

## Example configuration

```php
wfLoadExtension( 'PluggableAuth' );
wfLoadExtension( 'OpenIDConnect' );
$wgGroupPermissions['*']['createaccount'] = false; // Remove create account link.
$wgOpenIDConnect_MigrateUsersByUserName = true; // Use Flarum's user to link account.
$wgPluggableAuth_Config[] = [
  'plugin' => 'OpenIDConnect',
  'data' => [
    'providerURL' => 'https://forum.example.org',
    'clientID' => 'MySecretClientID',
    'clientSecret' => 'MySecretClientSecret',
    'scope' => 'openid profile email',
    'preferred_username' => 'preferred_username',
    'issuerValidator' =>  true,
  ],
];

wfLoadExtension( 'OpenIDConnectFlarum' );
$wgOpenIDConnectFlarumUri = 'https://forum.example.org';
$wgOpenIDConnectFlarumAutoCreateMinPost = 50;
$wgOpenIDConnectFlarumApiKey = 'MySecretApiKey';
```

## Development

Install development dependencies and run the project checks:

```bash
composer install
composer test
composer phpunit
composer phan
```

`composer phpunit` displays the code coverage summary and generates the HTML
report in `coverage/index.html`.

## License

OpenIDConnectFlarum is licensed under the [GNU General Public License v2.0 or later](LICENSE).

[ico-bluesky]: https://img.shields.io/static/v1?label=Author&message=llaumgui&color=208bfe&logo=bluesky&style=flat-square
[link-bluesky]: https://bsky.app/profile/llaumgui.kulakowski.fr
[ico-mediawiki]: https://img.shields.io/static/v1?label=mediawiki&message=%E2%89%A51.47.0&color=cd1f44&logo=wikipedia&style=flat-square
[link-mediawiki]: https://www.mediawiki.org/
[ico-ghactions]: https://img.shields.io/github/actions/workflow/status/llaumgui/mw-auth-flarum/devops.yml?branch=main&style=flat-square&logo=github&label=Tests
[link-ghactions]: https://github.com/llaumgui/mw-auth-flarum/actions
[ico-version]: https://img.shields.io/packagist/v/llaumgui/mw-auth-flarum.svg?include_prereleases&label=Package%20version&style=flat-square&logo=packagist
[link-packagist]: https://packagist.org/packages/llaumgui/mw-auth-flarum
[ico-license]: https://img.shields.io/github/license/llaumgui/mw-auth-flarum?style=flat-square
[ico-sonarcloud-gate]: https://sonarcloud.io/api/project_badges/measure?branch=main&project=llaumgui_mw-auth-flarum&metric=alert_status
[link-sonarcloud-gate]: https://sonarcloud.io/dashboard?id=llaumgui_mw-auth-flarum&branch=main
[ico-sonarcloud-maintainability]: https://sonarcloud.io/api/project_badges/measure?project=llaumgui_mw-auth-flarum&metric=sqale_rating
[link-sonarcloud-maintainability]: https://sonarcloud.io/dashboard?id=llaumgui_mw-auth-flarum
[ico-sonarcloud-reliability]: https://sonarcloud.io/api/project_badges/measure?project=llaumgui_mw-auth-flarum&metric=reliability_rating
[link-sonarcloud-reliability]: https://sonarcloud.io/dashboard?id=llaumgui_mw-auth-flarum
[ico-sonarcloud-security]: https://sonarcloud.io/api/project_badges/measure?project=llaumgui_mw-auth-flarum&metric=security_rating
[link-sonarcloud-security]: https://sonarcloud.io/dashboard?id=llaumgui_mw-auth-flarum
