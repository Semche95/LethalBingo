<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\GameHighlight;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GameHighlight>
 */
class GameHighlightRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GameHighlight::class);
    }

    /**
     * The highlight with its game, null when the game is out of the group of
     * the referee (the group filter applies to the join): a highlight has no
     * group of its own and is protected by its game.
     */
    public function findOneWithGame(int $id): ?GameHighlight
    {
        return $this->createQueryBuilder('h')
            ->addSelect('g')
            ->join('h.game', 'g')
            ->where('h.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
