<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\GameHighlight;
use App\Repository\GameHighlightRepository;
use App\Tests\Controller\ControllerTestCase;

class GameHighlightRepositoryTest extends ControllerTestCase
{
    public function testFindsTheHighlightWithItsGame(): void
    {
        $game = $this->createGame();
        $highlight = new GameHighlight($game);
        $this->em->persist($highlight);
        $this->em->flush();
        $this->em->clear();

        $found = self::getContainer()->get(GameHighlightRepository::class)->findOneWithGame($highlight->getId());

        self::assertNotNull($found);
        self::assertSame($game->getId(), $found->getGame()->getId());
    }

    public function testFindsNothingForAnUnknownHighlight(): void
    {
        self::assertNull(self::getContainer()->get(GameHighlightRepository::class)->findOneWithGame(0));
    }

    public function testFindsNothingWhenTheGroupFilterExcludesTheGame(): void
    {
        $other = $this->createGroup();
        $game = $this->createGame($this->createRound(9, 1, group: $other));
        $highlight = new GameHighlight($game);
        $this->em->persist($highlight);
        $this->em->flush();
        $ownGroupId = $this->defaultGroup()->getId();
        $this->em->clear();

        $this->em->getFilters()->enable('referee_group')->setParameter('group_id', $ownGroupId, 'integer');
        try {
            self::assertNull(self::getContainer()->get(GameHighlightRepository::class)->findOneWithGame($highlight->getId()));
        } finally {
            $this->em->getFilters()->disable('referee_group');
        }
    }
}
