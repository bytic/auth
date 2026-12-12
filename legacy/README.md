# Legacy code

This root-level directory contains compatibility implementations that cannot
be removed while existing consumers or supported Symfony versions still depend
on them. Composer loads these files through the `autoload.classmap` entry in
`composer.json`; the directory has no PSR-4 namespace mapping. Class and trait
namespaces remain unchanged, and optimized or classmap-authoritative autoloading
must continue to resolve them.

Modern authentication code belongs in `src/`. Legacy code should delegate to
modern implementations where that preserves behavior. Do not register every
class here as a service; the Guard handler service remains registered and
requires the optional Symfony Guard component when resolved.

| Component | Original FQCN | Replacement | Reason | Removal condition |
|-----------|---------------|-------------|--------|-------------------|
| Guard listener factory | `ByTIC\Auth\Security\Guard\Firewall\GuardListenerFactory` | Symfony's authenticator manager and `ByTIC\Auth\Manager\AuthManager` | Preserves the Symfony Guard integration for existing Symfony 5.x applications. | After Symfony 5.x / Guard support is dropped and consumers have migrated. |
| Guard provider factory | `ByTIC\Auth\Security\Guard\Provider\AuthenticationProviderFactory` | Symfony's authenticator manager and `ByTIC\Auth\Manager\AuthManager` | Preserves the Guard provider factory FQCN for existing consumers. | After Symfony 5.x / Guard support is dropped and consumers have migrated. |
| Guard authenticator invoker | `ByTIC\Auth\Legacy\Security\Guard\GuardAuthenticatorInvoker` | `ByTIC\Auth\Security\Authenticator\BaseAuthenticator` or another modern authenticator | Deprecated helper retained for consumers of the former Guard execution flow. | Next major release, after confirming no supported integration relies on it. |
| Persistent current trait | `ByTIC\Auth\Models\Traits\PersistentCurrent` | `ByTIC\PersistentData\PersistentManagerTrait` | Backward-compatible trait alias. | Next major release, after consumers migrate to the dependency's trait. |
| Authentication user helper trait | `ByTIC\Auth\Legacy\Models\Users\AuthenticationUserTrait` | `ByTIC\Auth\Models\Users\Traits\Authentication\AuthenticationUserTrait::checkSaltedPassword()` and `ByTIC\Auth\Models\Users\Traits\Authentication\AuthenticationUsersTrait::getPasswordHelper()` | Retains old password-helper methods for direct consumers. | Next major release, after direct consumers migrate. |
| JWT clock adapter | `ByTIC\Auth\Services\JwtClock` | `Lcobucci\Clock\SystemClock` from clock 3.x | Implements both clock interfaces so JWT 4 and 5 work with supported clock 2.x and 3.x combinations. | After support for clock 2.x and JWT versions requiring it is dropped. |

The modern authentication user trait retains the old helper method using the
same implementation, so modern production code does not depend on the legacy
trait. The old trait remains available for direct consumers. The Guard
factories and invoker require Symfony Guard to execute; the class files remain
autoloadable without Guard installed.

`JWTManager` depends on the clock adapter until all supported combinations use
a PSR-compatible Lcobucci clock implementation.

For migration guidance, see [`../UPGRADE.md`](../UPGRADE.md). The full cleanup
checklist is in [`../docs/NEXT_MAJOR.md`](../docs/NEXT_MAJOR.md).
