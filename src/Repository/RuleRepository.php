<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\GameRound;
use App\Entity\Rule;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<Rule>
 */
class RuleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Rule::class);
    }

    /**
     * By group, computed rules first, then the free rules in their creation order.
     *
     * @return list<Rule>
     */
    public function findAllOrdered(): array
    {
        /* @var list<Rule> */
        return $this->createQueryBuilder('r')
            ->addSelect('g', 'CASE WHEN r.computedMeasure IS NULL THEN 1 ELSE 0 END AS HIDDEN freeRule')
            ->join('r.refereeGroup', 'g')
            ->orderBy('g.name', SortDirection::Ascending)
            ->addOrderBy('freeRule', SortDirection::Ascending)
            ->addOrderBy('r.id', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }

    /**
     * Whether a round of a bingo applies the rule: such a rule stays in its group.
     */
    public function isAppliedByRound(Rule $rule): bool
    {
        return $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(gr.id)')
            ->from(GameRound::class, 'gr')
            ->where(':rule MEMBER OF gr.rules')
            ->setParameter('rule', $rule)
            ->getQuery()
            ->getSingleScalarResult() > 0;
    }
}
