<?php

namespace App\Repository;

use App\Entity\Game;
use App\Entity\Team;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<Team>
 */
class TeamRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Team::class);
    }

    /**
     * Find teams with their members aggregated as JSON, optionally filtered by search term.
     *
     * @return list<array{id: int, name: string, group_name: string, members: string}>
     */
    public function findWithMembers(?string $search = null): array
    {
        $qb = $this->createQueryBuilder('t')
            ->select('t.id AS id, t.name AS name, g.name AS group_name')
            ->addSelect("JSON_AGG(JSON_BUILD_OBJECT('name', m.name, 'captain', m.captain) ORDER BY m.captain DESC, m.name ASC) FILTER (WHERE m.id IS NOT NULL) AS members")
            ->join('t.refereeGroup', 'g')
            ->leftJoin('t.members', 'm')
            ->groupBy('t.id, t.name, g.name')
            ->orderBy('t.name', SortDirection::Ascending);

        if ($search !== null && $search !== '') {
            $normalizedTerm = '%' . mb_strtolower($search) . '%';

            $subDql = $this->createQueryBuilder('t2')
                ->select('t2.id')
                ->leftJoin('t2.members', 'm2')
                ->where('unaccent(LOWER(t2.name)) LIKE unaccent(:term)')
                ->orWhere('unaccent(LOWER(m2.name)) LIKE unaccent(:term)')
                ->getDQL();

            $qb->andWhere("t.id IN ($subDql)")
                ->setParameter('term', $normalizedTerm);
        }

        return $qb->getQuery()->getScalarResult();
    }

    /**
     * Rounds each team already has a game on, indexed by team id and
     * aggregated as JSON, leaving out the $except game so that its own round
     * stays available when it is edited.
     *
     * @return array<int, array{team_id: int, round_ids: string}>
     */
    public function findPlayedRoundIdsIndexedById(?Game $except = null): array
    {
        $qb = $this->createQueryBuilder('t', 't.id')
            ->select('t.id AS team_id', 'JSON_AGG(IDENTITY(g.round)) AS round_ids')
            ->join('t.games', 'g')
            ->groupBy('t.id');

        if ($except?->getId() !== null) {
            $qb->where('g.id != :except')
                ->setParameter('except', $except->getId());
        }

        return $qb->getQuery()->getArrayResult();
    }

    /**
     * Find the most recently created teams.
     *
     * @return Team[]
     */
    public function findRecent(int $limit = 5): array
    {
        return $this->createQueryBuilder('t')
            ->orderBy('t.id', SortDirection::Descending)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
