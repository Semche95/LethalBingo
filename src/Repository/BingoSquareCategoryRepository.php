<?php

namespace App\Repository;

use App\Entity\BingoSquareCategory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SortDirection;

/**
 * @extends ServiceEntityRepository<BingoSquareCategory>
 */
class BingoSquareCategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BingoSquareCategory::class);
    }

    /**
     * @return list<BingoSquareCategory>
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.position', SortDirection::Ascending)
            ->addOrderBy('c.label', SortDirection::Ascending)
            ->getQuery()
            ->getResult();
    }
}
