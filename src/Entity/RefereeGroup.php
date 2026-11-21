<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\RefereeGroupRepository;
use Doctrine\ORM\Mapping as ORM;
use Stringable;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Group of organizers: its referees prepare and referee their own teams,
 * bingos, games and scoring rules together, and see nothing of the other groups.
 */
#[ORM\Entity(repositoryClass: RefereeGroupRepository::class)]
#[ORM\UniqueConstraint(fields: ['name'])]
#[UniqueEntity(fields: ['name'], message: 'group.name_taken')]
class RefereeGroup implements Stringable
{
    public const int NAME_MAX_LENGTH = 100;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: self::NAME_MAX_LENGTH)]
    #[Assert\NotBlank(message: 'group.name_required')]
    #[Assert\Length(max: self::NAME_MAX_LENGTH, maxMessage: 'group.name_max_length')]
    private string $name = '';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = trim($name);

        return $this;
    }

    public function __toString(): string
    {
        return $this->name;
    }
}
