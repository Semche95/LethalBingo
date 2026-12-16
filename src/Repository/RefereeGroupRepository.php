<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Game;
use App\Entity\GameRound;
use App\Entity\RefereeGroup;
use App\Entity\Rule;
use App\Entity\Team;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<RefereeGroup>
 */
class RefereeGroupRepository extends ServiceEntityRepository
{
    // What a group holds, by result alias: the entity and an extra condition (free rules only).
    private const array CONTENT = [
        'referees' => [User::class, ''],
        'teams' => [Team::class, ''],
        'bingos' => [GameRound::class, ''],
        'games' => [Game::class, ''],
        'rules' => [Rule::class, ' AND %s.computedMeasure IS NULL'],
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RefereeGroup::class);
    }

    /**
     * Groups by name, each with what it holds (free rules only, computed rules go with the group) and whether it is empty: only an empty group can be deleted.
     *
     * @return list<array{id: int, name: string, referees: int, teams: int, bingos: int, games: int, rules: int, isEmpty: bool}>
     */
    public function findAllWithCounts(): array
    {
        return $this->countsQuery()
            ->orderBy('g.name', SortDirection::Ascending)
            ->getQuery()
            ->getScalarResult();
    }

    public function isEmpty(RefereeGroup $group): bool
    {
        $counts = $this->countsQuery()
            ->where('g.id = :id')
            ->setParameter('id', $group->getId())
            ->getQuery()
            ->getSingleResult();

        return $counts['isEmpty'];
    }

    // One subquery per content instead of joins, whose rows would multiply between them.
    private function countsQuery(): QueryBuilder
    {
        $query = $this->createQueryBuilder('g')->select('g.id AS id', 'g.name AS name');
        $empty = [];
        foreach (array_keys(self::CONTENT) as $content) {
            $query->addSelect(\sprintf('(%s) AS %s', $this->contentSubquery($content, 'COUNT(%s.id)', 'c_'), $content));
            $empty[] = \sprintf('NOT EXISTS (%s)', $this->contentSubquery($content, '%s.id', 'e_'));
        }

        return $query->addSelect(\sprintf('CASE WHEN %s THEN true ELSE false END AS isEmpty', implode(' AND ', $empty)));
    }

    // DQL of the subquery that selects $select (with %s for its alias) from a content of the group g.
    private function contentSubquery(string $content, string $select, string $prefix): string
    {
        [$entity, $condition] = self::CONTENT[$content];
        $alias = $prefix . $content;

        return \sprintf('SELECT %s FROM %s %s WHERE %s.refereeGroup = g', \sprintf($select, $alias), $entity, $alias, $alias) . \sprintf($condition, $alias);
    }
}
