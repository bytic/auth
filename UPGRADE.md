# Upgrade guide

## Unreleased

- The minimum supported PHP version is now 8.2. Applications running PHP 8.1
  or earlier must upgrade PHP before installing this version. Symfony 6.x
  versions supported by this package must also run on PHP 8.2 or newer.
- Symfony Guard is no longer a required production dependency. Applications
  still using Guard on Symfony 5.x must install `symfony/security-guard`
  themselves. The legacy Guard factories and service remain available when
  that component is installed.
- The `auth.guard_handler` service remains registered but requires the optional
  Guard component when resolved. Use the modern authenticator manager APIs
  instead on Symfony versions without Guard.
- The package now declares its direct Symfony Security, HttpFoundation,
  Contracts, and PSR logging dependencies. Existing package configuration and
  the `auth()` helper do not require migration.
- Symfony 8 cannot currently be installed with this package: required ByTIC
  dependencies constrain Symfony components to version 7 or earlier. Those
  upstream packages must be updated before Symfony 8 support can be claimed.
- Symfony 7.4 and 8 require native return types on several Security contracts.
  Custom `AuthenticationEntryPointInterface::start()` implementations and
  `IdentifierUserProvider` subclasses overriding `refreshUser()` or
  `supportsClass()` must declare the corresponding `Response`,
  `UserInterface`, or `bool` return type.
- User classes overriding `AbstractUserTrait::eraseCredentials()` must declare
  the `void` return type required by current Symfony user interfaces.
- The default authentication entry points now return a 401 response, and the
  identifier provider's `supportsClass()` returns `false` rather than `null`,
  as required by current Symfony interfaces.
- The legacy `AuthenticationUserTrait::getPasswordHelper()` method remains
  available but is deprecated; use the corresponding helper on the users
  manager instead.

No public class or service identifier has been intentionally removed. The
planned removals and their conditions are tracked in
[`docs/NEXT_MAJOR.md`](docs/NEXT_MAJOR.md).
