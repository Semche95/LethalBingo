<?php

declare(strict_types=1);

namespace App\Twig\Components;

use App\Repository\GameRepository;
use App\Repository\RefereeGroupRepository;
use App\Service\CurrentRefereeGroup;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
#[IsGranted('ROLE_REFEREE')]
final class GameList
{
    use DefaultActionTrait;

    private const string COOKIE_NAME = 'referee_game_seasons_open';

    /** @var list<array{group_id: int, season: int, round_number: int, team_id: int, team_name: string, game_id: int, startedAt: ?string, finishedAt: ?string}> */
    #[LiveProp]
    public array $games = [];

    /** @var list<array{id: int, name: string, referees: int, teams: int, bingos: int, games: int, rules: int, isEmpty: bool}> groups listed one after the other for an administrator, empty for a referee (a single list) */
    #[LiveProp]
    public array $groups = [];

    /** @var list<string> keys ("<group id>-<season>") of the open seasons */
    public array $seasonsOpen = [];

    public function __construct(
        private readonly GameRepository $gameRepository,
        private readonly RefereeGroupRepository $refereeGroupRepository,
        private readonly CurrentRefereeGroup $currentGroup,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function mount(): void
    {
        $this->groups = $this->currentGroup->isAdmin() ? $this->refereeGroupRepository->findAllWithCounts() : [];
        $this->games = $this->gameRepository->findGamesForGrid();
        $this->seasonsOpen = $this->resolveOpenSeasons();
    }

    /**
     * Seasons left open in the cookie; without it, the latest season of each group.
     *
     * @return list<string>
     */
    private function resolveOpenSeasons(): array
    {
        $latestByGroup = [];
        foreach ($this->games as $game) {
            $latestByGroup[$game['group_id']] = max($latestByGroup[$game['group_id']] ?? 0, $game['season']);
        }

        $cookie = $this->requestStack->getCurrentRequest()?->cookies->get(self::COOKIE_NAME);
        if ($cookie === null) {
            return array_map(self::seasonKey(...), array_keys($latestByGroup), $latestByGroup);
        }

        $existing = array_map(self::seasonKey(...), array_column($this->games, 'group_id'), array_column($this->games, 'season'));

        return array_values(array_intersect(array_values(array_filter(explode(',', $cookie))), $existing));
    }

    // Same key as the data-season attribute of the template.
    private static function seasonKey(int $groupId, int $season): string
    {
        return $groupId . '-' . $season;
    }
}
