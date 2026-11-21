<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * For an entity owned by a group of referees (team, bingo, game, rule): the
 * RefereeGroupFilter hides it from the referees of the other groups.
 */
trait BelongsToRefereeGroupTrait
{
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Veuillez choisir un groupe')]
    // Null only before the group is chosen (form data): the column is not nullable.
    // @phpstan-ignore doctrine.associationType
    private ?RefereeGroup $refereeGroup = null;

    public function getRefereeGroup(): ?RefereeGroup
    {
        return $this->refereeGroup;
    }

    public function setRefereeGroup(?RefereeGroup $refereeGroup): static
    {
        $this->refereeGroup = $refereeGroup;

        return $this;
    }
}
