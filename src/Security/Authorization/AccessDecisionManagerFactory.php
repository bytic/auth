<?php

namespace ByTIC\Auth\Security\Authorization;

use Symfony\Component\Security\Core\Authentication\AuthenticationTrustResolver;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManager;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Strategy\AccessDecisionStrategyInterface;
use Symfony\Component\Security\Core\Authorization\Strategy\AffirmativeStrategy;
use Symfony\Component\Security\Core\Authorization\Strategy\ConsensusStrategy;
use Symfony\Component\Security\Core\Authorization\Strategy\PriorityStrategy;
use Symfony\Component\Security\Core\Authorization\Strategy\UnanimousStrategy;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;
use Symfony\Component\Security\Core\Authorization\Voter\RoleHierarchyVoter;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use Symfony\Component\Security\Core\Role\RoleHierarchy;

/**
 * Creates Symfony's access decision manager from the "auth.authorization" configuration.
 */
class AccessDecisionManagerFactory
{
    protected const STRATEGIES = [
        'affirmative' => AffirmativeStrategy::class,
        'consensus' => ConsensusStrategy::class,
        'unanimous' => UnanimousStrategy::class,
        'priority' => PriorityStrategy::class,
    ];

    /**
     * @param array $config role_hierarchy, voters and strategy
     * @param callable(string): object $resolver Gets a voter from its service id or class
     */
    public static function create(array $config, callable $resolver): AccessDecisionManagerInterface
    {
        $voters = [
            new AuthenticatedVoter(new AuthenticationTrustResolver()),
            new RoleHierarchyVoter(new RoleHierarchy($config['role_hierarchy'] ?? [])),
        ];
        foreach ($config['voters'] ?? [] as $voter) {
            $voter = is_string($voter) ? $resolver($voter) : $voter;
            if (!$voter instanceof VoterInterface) {
                throw new \InvalidArgumentException(sprintf(
                    'The voters in "auth.authorization.voters" must implement "%s", "%s" given.',
                    VoterInterface::class,
                    get_debug_type($voter)
                ));
            }
            $voters[] = $voter;
        }

        return new AccessDecisionManager($voters, static::strategy($config['strategy'] ?? 'affirmative'));
    }

    protected static function strategy(string $name): AccessDecisionStrategyInterface
    {
        if (!isset(static::STRATEGIES[$name])) {
            throw new \InvalidArgumentException(sprintf(
                'Unknown strategy "%s" in "auth.authorization.strategy". Use one of: %s.',
                $name,
                implode(', ', array_keys(static::STRATEGIES))
            ));
        }
        $class = static::STRATEGIES[$name];

        return new $class();
    }
}
