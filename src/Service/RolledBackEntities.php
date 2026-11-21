<?php

declare(strict_types=1);

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Demo mode (docs/DEMO.md): tells whether an id points to an entity created by an
 * earlier request, which the demo mode rolled back. Ids come from a sequence that a
 * rollback never rewinds, so an id found nowhere in the table cannot be reused.
 *
 * The lookup is a plain SQL query on purpose: it must see the rows of every group, to
 * tell an entity out of reach of the referee (still a 404) from one that no longer exists.
 * It answers only whether the row exists, never what it holds. Always false outside demo mode.
 */
final readonly class RolledBackEntities
{
    public function __construct(
        private EntityManagerInterface $em,
        #[Autowire(env: 'bool:DEMO_MODE')]
        private bool $demoMode,
    ) {
    }

    /**
     * @param class-string $class
     */
    public function isRolledBack(string $class, int $id): bool
    {
        if (!$this->demoMode) {
            return false;
        }

        $connection = $this->em->getConnection();
        $table = $connection->quoteSingleIdentifier($this->em->getClassMetadata($class)->getTableName());

        return $connection->fetchOne('SELECT 1 FROM ' . $table . ' WHERE id = ?', [$id]) === false;
    }
}
