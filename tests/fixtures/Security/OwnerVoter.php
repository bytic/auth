<?php

namespace ByTIC\Auth\Tests\Fixtures\Security;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Only the owner may edit
 */
class OwnerVoter extends Voter
{
    protected function supports(string $attribute, $subject): bool
    {
        return $attribute === 'edit' && $subject instanceof \stdClass;
    }

    protected function voteOnAttribute(string $attribute, $subject, TokenInterface $token, $vote = null): bool
    {
        $user = $token->getUser();

        return $user !== null && $user->id === $subject->owner;
    }
}
