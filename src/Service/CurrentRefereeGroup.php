<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\RefereeGroup;
use App\Entity\User;
use App\Repository\RefereeGroupRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * The group the signed-in user works in: the group of a referee, null for an
 * administrator, who works in every group and picks one on what they create.
 */
final readonly class CurrentRefereeGroup
{
    public function __construct(
        private Security $security,
        private RefereeGroupRepository $groups,
    ) {
    }

    public function get(): ?RefereeGroup
    {
        $user = $this->security->getUser();

        return $user instanceof User ? $user->getRefereeGroup() : null;
    }

    /**
     * The group an action applies to: the referee's own group, whatever is asked;
     * for an administrator, the group asked for, null when it does not exist.
     */
    public function forAction(int $requestedGroupId): ?RefereeGroup
    {
        if (!$this->isAdmin()) {
            return $this->get();
        }

        return $requestedGroupId > 0 ? $this->groups->find($requestedGroupId) : null;
    }

    public function isAdmin(): bool
    {
        return $this->security->isGranted('ROLE_ADMIN');
    }
}
