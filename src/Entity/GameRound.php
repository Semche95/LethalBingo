<?php

namespace App\Entity;

use App\Repository\GameRoundRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Stringable;
use Symfony\Component\Translation\TranslatableMessage;

#[ORM\Entity(repositoryClass: GameRoundRepository::class)]
class GameRound implements Stringable, RefereeGroupOwnerInterface
{
    use BelongsToRefereeGroupTrait;
    use HasStartedGameTrait;

    public const int MAX_ROWS = 5;
    public const int MAX_COLS = 5;
    public const int EXPECTED_SQUARES = self::MAX_ROWS * self::MAX_COLS;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private int $number;

    /**
     * @var Collection<int, BingoSquare>
     */
    #[ORM\OneToMany(targetEntity: BingoSquare::class, mappedBy: 'round', cascade: ['remove'])]
    private Collection $bingoSquares;

    /**
     * @var Collection<int, Game>
     */
    #[ORM\OneToMany(targetEntity: Game::class, mappedBy: 'round')]
    private Collection $games;

    #[ORM\Column]
    private int $season = 1;

    /**
     * Scoring rules that apply to the games of this round; a deleted rule
     * leaves the rounds. Ordered as in the rules tab: the computed rules,
     * created by the migration, have the lowest ids.
     *
     * @var Collection<int, Rule>
     */
    #[ORM\ManyToMany(targetEntity: Rule::class)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    #[ORM\InverseJoinColumn(onDelete: 'CASCADE')]
    private Collection $rules;

    public function __construct()
    {
        $this->bingoSquares = new ArrayCollection();
        $this->games = new ArrayCollection();
        $this->rules = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function setNumber(int $number): static
    {
        $this->number = $number;

        return $this;
    }

    /**
     * @return Collection<int, BingoSquare>
     */
    public function getBingoSquares(): Collection
    {
        return $this->bingoSquares;
    }

    public function addBingoSquare(BingoSquare $bingoSquare): static
    {
        if (!$this->bingoSquares->contains($bingoSquare)) {
            $this->bingoSquares->add($bingoSquare);
            $bingoSquare->setRound($this);
        }

        return $this;
    }

    public function removeBingoSquare(BingoSquare $bingoSquare): static
    {
        // a square always has a round: attach it to another round or remove it
        $this->bingoSquares->removeElement($bingoSquare);

        return $this;
    }

    /**
     * @return Collection<int, Game>
     */
    public function getGames(): Collection
    {
        return $this->games;
    }

    public function addGame(Game $game): static
    {
        if (!$this->games->contains($game)) {
            $this->games->add($game);
            $game->setRound($this);
        }

        return $this;
    }

    public function removeGame(Game $game): static
    {
        // a game always has a round: attach it to another round or remove it
        $this->games->removeElement($game);

        return $this;
    }

    public function getSeason(): int
    {
        return $this->season;
    }

    /**
     * Title of the round, as « Round 3 Season 2 », translated where it is displayed.
     */
    public function getLabel(): TranslatableMessage
    {
        return new TranslatableMessage('round.label', ['%number%' => $this->number, '%season%' => $this->season]);
    }

    public function setSeason(int $season): static
    {
        $this->season = $season;

        return $this;
    }

    /**
     * @return Collection<int, Rule>
     */
    public function getRules(): Collection
    {
        return $this->rules;
    }

    public function addRule(Rule $rule): static
    {
        if (!$this->rules->contains($rule)) {
            $this->rules->add($rule);
        }

        return $this;
    }

    public function removeRule(Rule $rule): static
    {
        $this->rules->removeElement($rule);

        return $this;
    }

    public function isComplete(): bool
    {
        return $this->bingoSquares->count() === self::EXPECTED_SQUARES;
    }

    public function hasIncompleteContent(): bool
    {
        foreach ($this->bingoSquares as $square) {
            if ($square->getCategory() === null || trim($square->getLabel()) === '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public function getMissingSquares(): array
    {
        $existing = [];
        foreach ($this->bingoSquares as $square) {
            $existing[$square->getRow() . '-' . $square->getCol()] = true;
        }

        $missing = [];
        for ($row = 1; $row <= self::MAX_ROWS; ++$row) {
            for ($col = 1; $col <= self::MAX_COLS; ++$col) {
                if (!isset($existing[$row . '-' . $col])) {
                    $missing[] = BingoSquare::getRowLetter($row) . $col;
                }
            }
        }

        return $missing;
    }

    public function __toString(): string
    {
        if (isset($this->number)) {
            return 'Round ' . $this->number . ' Saison ' . $this->season;
        }

        return '';
    }
}
