# Next major version cleanup

No release number is assigned to these deferred changes. Each removal must
first follow the condition below and be announced in the major release upgrade
guide.

## Remove in the next major release

| Component | Location | Replacement | Reason | Removal condition |
|-----------|----------|-------------|--------|-------------------|
| `ByTIC\Auth\Legacy\Security\Guard\GuardAuthenticatorInvoker` | `legacy/Security/Guard/GuardAuthenticatorInvoker.php` | Symfony authenticator manager and package authenticators | The helper is deprecated and implements an obsolete execution path. | Consumers have migrated and the next major release is prepared. |
| `ByTIC\Auth\Models\Traits\PersistentCurrent` | `legacy/Models/Traits/PersistentCurrent.php` | `ByTIC\PersistentData\PersistentManagerTrait` | Compatibility alias for the dependency's trait. | Consumers use the replacement trait. |
| `ByTIC\Auth\Legacy\Models\Users\AuthenticationUserTrait` | `legacy/Models/Users/AuthenticationUserTraitTest.php` | `ByTIC\Auth\Models\Users\Traits\Authentication\AuthenticationUserTrait` | Old password-helper methods are retained for direct consumers. | No direct consumers remain. |

## Remove when dropping older Symfony versions

| Component | Location | Replacement | Reason | Removal condition |
|-----------|----------|-------------|--------|-------------------|
| `ByTIC\Auth\Security\Guard\Firewall\GuardListenerFactory` | `legacy/Security/Guard/GuardListenerFactory.php` | Modern Symfony authenticator manager | Symfony Guard is an older Symfony 5.x integration. | Symfony 5.x / Guard support is dropped and consumers have migrated. |
| `ByTIC\Auth\Security\Guard\Provider\AuthenticationProviderFactory` | `legacy/Security/Guard/AuthenticationProviderFactory.php` | Modern Symfony authenticator manager | Symfony Guard is an older Symfony 5.x integration. | Symfony 5.x / Guard support is dropped and consumers have migrated. |
| `auth.guard_handler` service | `src/AuthServiceProvider.php` | Modern authenticator manager | Resolving the legacy service requires `GuardAuthenticatorHandler`. | Symfony Guard support is dropped. |

After these implementations are removed, remove the `symfony/security-guard`
suggestion and the Composer classmap entry only when `legacy/` is empty.

## Remove when increasing the minimum PHP version

| Component | Location | Replacement | Reason | Removal condition |
|-----------|----------|-------------|--------|-------------------|
| PHP 8.2 baseline | `composer.json` and shared production code | A future PHP baseline | PHP 8.2 is now the minimum; future syntax modernization still requires a separately announced requirement change. | A future major or explicitly announced release raises the minimum further. |

## Remove when upgrading other dependencies

| Component | Location | Replacement | Reason | Removal condition |
|-----------|----------|-------------|--------|-------------------|
| Legacy password-helper dependency | `src/Models/Users/Traits/Authentication/AuthenticationUserTrait.php` and `legacy/Models/Users/AuthenticationUserTraitTest.php` | A supported password helper with the same consumer-visible API | Existing model traits expose the helper to applications. | A major release migrates consumers and removes the old methods. |
| JWT clock adapter | `legacy/JWT/JwtClock.php`; used by `src/Services/JWTManager.php` | `Lcobucci\Clock\SystemClock` from clock 3.x | JWT 4 and 5 accept different clock interfaces, and clock 2.x does not implement PSR Clock. | Supported dependency combinations no longer require clock 2.x or JWT versions that depend on it. |
| Credential listener closure | `src/Manager/Behaviours/HasEventDispatcher.php` | Register the Symfony subscriber directly | Older ByTIC event dispatchers mishandle object subscriber callables. | Support for affected ByTIC event-dispatcher releases is dropped. |
| Symfony 8 dependency blocker | `composer.json` | Symfony 8-compatible ByTIC dependencies | `bytic/controllers`, `bytic/cookie`, and `bytic/event-dispatcher` constrain directly or indirectly used Symfony components to version 7 or earlier. | Supported upstream releases allow Symfony 8, then resolve and test the full dependency matrix before widening the constraints. |

## Future API improvements

- Preserve `AuthManager::__construct()`'s boolean
  `$hideUserNotFoundExceptions` parameter while mapping it to Symfony's
  `ExposeSecurityLevel` enum on newer releases. Only change the public
  parameter in a major release with a migration path.
- Review whether public APIs can receive stricter native parameter and return
  types without breaking named arguments or third-party implementations.
- Review whether extensible classes can safely become `final`.
- Review mutable model properties for `readonly` suitability; do not make
  externally mutable properties readonly without a major-version migration.
- Review the `auth.guard_handler` service and obsolete Guard configuration for
  removal when Symfony Guard support ends.
- Remove the `legacy/` classmap entry only after all listed compatibility
  components have been removed.
- Keep the package's existing configuration file formats until a migration
  path has been provided.
