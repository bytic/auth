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

## Permissions

Permissions work as in Symfony: ask for a role, or for an attribute that a
[voter](https://symfony.com/doc/current/security/voters.html) decides about.

```php
auth()->isGranted('ROLE_ADMIN');
auth()->isGranted('edit', $post);

// In a controller that extends Nip\Controllers\AbstractController
$this->denyAccessUnlessGranted('edit', $post);

#[IsGranted('ROLE_ADMIN')]
public function index() {}
```

The user is the one of the authenticator (a sign in or a JWT), or else the
current user of the `users` manager. The roles come from `getRoles()` of the
user class, which returns no roles until you override it. Denied access gives
a 403 response.

```php
// config/auth.php
'authorization' => [
    'users' => 'users',                                // the manager of the signed in user
    'role_hierarchy' => ['ROLE_ADMIN' => ['ROLE_USER']],
    'voters' => [App\Security\PostVoter::class],       // classes or service ids
    'strategy' => 'affirmative',                       // or consensus, unanimous, priority
],
```

`IS_AUTHENTICATED_FULLY` is not granted to a user who came back with the
remember-me cookie, until the next sign in with a password.

The services have the ids of Symfony's SecurityBundle:
`security.authorization_checker`, `security.token_storage` and
`security.access.decision_manager`. An application that registers its own
keeps them, and with SecurityBundle installed this package adds none.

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
