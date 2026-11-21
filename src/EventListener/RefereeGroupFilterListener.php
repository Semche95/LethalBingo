<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Doctrine\RefereeGroupFilter;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\FinishRequestEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Enables the group filter for a referee, once the firewall has authenticated
 * the request; an administrator and an anonymous visitor are not filtered.
 * A referee without group (not supposed to exist) sees nothing.
 * The filter is disabled again when the request finishes.
 */
final readonly class RefereeGroupFilterListener
{
    private const int NO_GROUP_ID = 0;

    public function __construct(
        private EntityManagerInterface $em,
        private Security $security,
    ) {
    }

    #[AsEventListener]
    public function enable(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $filters = $this->em->getFilters();
        $user = $this->security->getUser();
        if (!$user instanceof User || $this->security->isGranted('ROLE_ADMIN')) {
            if ($filters->isEnabled(RefereeGroupFilter::NAME)) {
                $filters->disable(RefereeGroupFilter::NAME);
            }

            return;
        }

        $filters->enable(RefereeGroupFilter::NAME)
            ->setParameter(RefereeGroupFilter::PARAMETER, $user->getRefereeGroup()?->getId() ?? self::NO_GROUP_ID, 'integer');
    }

    // Nothing outlives the request: the next one authenticates its user before enabling the filter again.
    #[AsEventListener]
    public function disable(FinishRequestEvent $event): void
    {
        if ($event->isMainRequest() && $this->em->getFilters()->isEnabled(RefereeGroupFilter::NAME)) {
            $this->em->getFilters()->disable(RefereeGroupFilter::NAME);
        }
    }
}
