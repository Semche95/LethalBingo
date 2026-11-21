<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Repository\GameRoundRepository;
use App\Repository\RefereeGroupRepository;
use App\Service\CurrentRefereeGroup;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
#[IsGranted('ROLE_REFEREE')]
final class BingoList
{
    use DefaultActionTrait;

    /** @var list<array{group_id: int, season: int, rounds: string}> */
    #[LiveProp]
    public array $bingosBySeason = [];

    /** @var array<int, array{square_count: int, incomplete_content: bool}> roundId => completeness info */
    #[LiveProp]
    public array $completenessIndex = [];

    /** @var list<array{id: int, name: string, referees: int, teams: int, bingos: int, games: int, rules: int}> groups listed one after the other for an administrator, empty for a referee (a single list) */
    #[LiveProp]
    public array $groups = [];

    public function __construct(
        private readonly GameRoundRepository $gameRoundRepository,
        private readonly RefereeGroupRepository $refereeGroupRepository,
        private readonly CurrentRefereeGroup $currentGroup,
    ) {
    }

    public function mount(): void
    {
        $this->groups = $this->currentGroup->isAdmin() ? $this->refereeGroupRepository->findAllWithCounts() : [];
        $this->bingosBySeason = $this->gameRoundRepository->findGroupedBySeason();

        $completenessData = $this->gameRoundRepository->findSquareCompleteness();
        foreach ($completenessData as $row) {
            $this->completenessIndex[$row['round_id']] = [
                'square_count' => (int) $row['square_count'],
                'incomplete_content' => (int) $row['incomplete_count'] > 0,
            ];
        }
    }
}
