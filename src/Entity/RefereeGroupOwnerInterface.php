<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Something that belongs to a group of referees: an entity (team, bingo, game, rule) or the form data of one.
 */
interface RefereeGroupOwnerInterface
{
    public function getRefereeGroup(): ?RefereeGroup;

    public function setRefereeGroup(?RefereeGroup $refereeGroup): static;
}
