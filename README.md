# ByTIC Auth

Authentication helpers for applications built with the ByTIC framework and
Symfony Security.

## Requirements

- PHP 8.2 or newer. Individual Symfony releases enforce their own PHP minimum.
- Symfony Security Core and Security Http 5.3, 6.x, 7.x, or 8.x.
- The package's ByTIC dependencies and `lcobucci/jwt`.

The Symfony Guard integration is optional and is only applicable to Symfony 5.x.
Modern installations use Symfony's authenticator system.
Symfony 8 requires PHP 8.4 and releases of `bytic/controllers`, `bytic/cookie`,
and `bytic/event-dispatcher` that accept it.

## Installation

```sh
composer require bytic/auth
```

Configure authentication in the application's `auth` configuration. The
package's defaults are in [`config/auth.php`](config/auth.php); applications
can provide their own user provider and authenticator configuration.

```php
use ByTIC\Auth\Security\Authenticator\JwtAuthenticator;

$authenticator = auth()->authenticator(JwtAuthenticator::class);
```

The `auth()` helper returns the registered `ByTIC\Auth\Manager\AuthManager`.
User models can implement `ByTIC\Auth\Users\UserInterface` and use the user
traits provided under `ByTIC\Auth\Models\Users\Traits`.

## Compatibility policy

Existing namespaces, service identifiers, configuration defaults, and public
extension points are retained, subject to the PHP minimum and override notes in
the upgrade guide. Symfony Guard-specific classes remain available
through Composer's classmap for consumers that still install Guard on Symfony
5.x. Their removal conditions and migration paths are described in
[`legacy/README.md`](legacy/README.md) and [`docs/NEXT_MAJOR.md`](docs/NEXT_MAJOR.md).

## Development

Install development dependencies and run the test suite and static analysis:

```sh
composer install
composer test
composer test:legacy
composer analyse
composer check
```

The package intentionally does not commit `composer.lock`, as it is a reusable
library. Supported Symfony versions are constrained in `composer.json` and
targeted by the GitHub Actions compatibility workflow.

## Upgrade notes

See [`UPGRADE.md`](UPGRADE.md) for compatibility notes and
[`CHANGELOG.md`](CHANGELOG.md) for unreleased changes.

## Remember-me cookie

The cookie is signed with the `APP_SECRET` environment variable and the stored password. Set `APP_SECRET`
to a long random value: without it, only the stored password protects the cookie.
