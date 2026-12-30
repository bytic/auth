# Changelog

All notable changes to this project are documented in this file.

## 2.2.0

### Added

- Permission checks with Symfony's authorization checker, role hierarchy and voters, configured in
  `auth.authorization`. See the README.
- `auth()->isGranted()`, and support for the `#[IsGranted]` attribute on controllers. The attribute did
  nothing before.
- Symfony 8 in the test workflow.

### Fixed

- After a sign out, `getCurrent()` in the same request returned the user again and saved them back in
  the session. It returns a guest now.
- The token of the authenticator is removed on sign out, and when another user becomes the current one.
- `authenticateWithToken()` marks the user as authenticated in the same request too.

### Changed

- An `AccessDeniedException` of Symfony's security component gives a 403 response instead of a 500.
  Listeners with a priority above 1 still get the original exception.

## 2.1.0

### Security

- The session gets a new id when a user signs in.
- The remember-me cookie is signed with HMAC-SHA256, expires on the server too, and is HttpOnly. Cookies
  from earlier versions are not accepted, so remembered users sign in once more. Set `APP_SECRET`.
- Generated passwords and salts use PHP's secure random functions. Generated passwords have 12 characters.

### Added

- Symfony 8 support.
- Preparatory compatibility for changes in Symfony's authenticator manager.
- Composer classmap regression coverage for root-level legacy classes.
- A GitHub Actions compatibility workflow for maintained Symfony release
  lines.

### Changed

- Declared directly used Symfony components, Contracts, and PSR logging, and
  raised the minimum PHP requirement to 8.2.
- Replaced the development QA metapackage with direct PHPUnit, PHPStan,
  Mockery, and PHP-CS-Fixer dependencies.
- Allowed Lexik JWT Authentication Bundle 3.x while retaining 2.x
  compatibility for older Symfony combinations.
- Removed the legacy PSR-4 mapping; files in `legacy/` are loaded through
  Composer classmap while retaining their namespaces.
- Moved the Symfony Guard factories to `legacy/` without changing their FQCNs.
- The Guard handler service now reports a clear error when its optional
  Symfony Guard dependency is unavailable.
- The legacy `AuthManager` boolean option is mapped to Symfony's
  `ExposeSecurityLevel` enum where required.
- Authentication entry points now return an HTTP 401 response when challenged.

### Deprecated

- No new runtime deprecations were introduced.

### Removed

- Nothing.

### Fixed

- Implemented the required boolean return from `IdentifierUserProvider::supportsClass()`.
- Added return types required by current Symfony user-provider contracts.
- Kept credential listener registration compatible with older ByTIC event
  dispatchers and JWT validation compatible with Lcobucci clock 2.x and 3.x.

### Security

- No security controls were weakened.
