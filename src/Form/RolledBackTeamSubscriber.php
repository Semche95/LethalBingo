<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\GameRound;
use App\Entity\Team;
use App\Entity\TeamMember;
use App\Service\CurrentRefereeGroup;
use App\Service\RolledBackEntities;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

/**
 * Demo mode (docs/DEMO.md): the game form may submit the id of a team created from it
 * and rolled back since. It is replaced by a new team, created in the transaction of the
 * request that is rolled back too, so the form validates like with the real team.
 */
final readonly class RolledBackTeamSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private RolledBackEntities $rolledBack,
        private EntityManagerInterface $em,
        private CurrentRefereeGroup $currentGroup,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [FormEvents::PRE_SUBMIT => 'onPreSubmit'];
    }

    public function onPreSubmit(FormEvent $event): void
    {
        $data = $event->getData();
        $teamId = \is_array($data) ? $data['team'] ?? null : null;
        if (!\is_string($teamId) || !ctype_digit($teamId) || !$this->rolledBack->isRolledBack(Team::class, (int) $teamId)) {
            return;
        }

        $roundId = $data['round'] ?? null;
        $round = \is_string($roundId) && ctype_digit($roundId) ? $this->em->find(GameRound::class, (int) $roundId) : null;
        $group = $round?->getRefereeGroup() ?? $this->currentGroup->get();
        if ($group === null) {
            return;
        }

        $team = new Team()
            ->setRefereeGroup($group)
            ->setName('Équipe de démo ' . bin2hex(random_bytes(6)))
            ->addMember(new TeamMember()->setName('Capitaine')->setCaptain(true));
        $this->em->persist($team);
        $this->em->flush();

        $data['team'] = (string) $team->getId();
        $event->setData($data);
    }
}
