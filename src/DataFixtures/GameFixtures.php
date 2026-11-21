<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\BingoSquare;
use App\Entity\BingoSquareRevealed;
use App\Entity\BingoSquareValidated;
use App\Entity\Game;
use App\Entity\GameHighlight;
use App\Entity\GameRound;
use App\Entity\GameRuleValue;
use App\Entity\GameSquareAction;
use App\Entity\SquareActionType;
use App\Entity\Team;
use App\Entity\TimerMode;
use DateTimeImmutable;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Generator;

/**
 * Fixture for loading games data.
 */
class GameFixtures extends DefaultFixture implements DependentFixtureInterface
{
    public function __construct(private readonly FixtureTexts $texts)
    {
    }

    /**
     * Load games data.
     */
    public function load(ObjectManager $manager): void
    {
        $faker = $this->texts->faker();
        $teams = $manager->getRepository(Team::class)->findAll();

        $groupIndexes = array_flip($this->texts->groupNames());
        foreach ($teams as $team) {
            // The games of a team use the bingos of its group.
            $groupIndex = $groupIndexes[(string) $team->getRefereeGroup()];
            // Create a game for each team in each round of the first season
            for ($round = 1; $round <= GameRoundFixtures::ROUND_COUNT; ++$round) {
                $gameRound = $this->getReference(GameRoundFixtures::reference($groupIndex, 1, $round), GameRound::class);

                $game = new Game();
                // Same format as Game::generateSlug(), but stable across fixture loads.
                $game->setSlug($faker->regexify(Game::SLUG_PATTERN));
                $game->setTeam($team);
                $game->setRound($gameRound);
                // Some games have no time limit: their timer counts the elapsed time.
                if ($faker->boolean(20)) {
                    $game->setTimerMode(TimerMode::Stopwatch);
                }

                $startedAt = null;
                $finishedAt = null;

                // Randomly set some games as started or finished
                if ($faker->boolean(70)) { // 70% chance of being started
                    $startedAt = DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-3 months', '-1 week'));
                    // The countdown of a game still in progress is up long ago.
                    $countdownZeroAt = $game->isStopwatch() ? null : $startedAt->modify('+' . $game->getCountdownDurationSeconds() . ' seconds');
                    $game->resetTimer($startedAt, $countdownZeroAt);

                    // 50% chance of being finished if started, at the latest when its time is up
                    if ($faker->boolean(50)) {
                        $finishedAt = DateTimeImmutable::createFromMutable(
                            $faker->dateTimeBetween(
                                $startedAt->format('Y-m-d H:i:s'),
                                ($countdownZeroAt ?? $startedAt->modify('+2 hours'))->format('Y-m-d H:i:s'),
                            )
                        );
                        $game->setFinishedAt($finishedAt);
                        $this->enterRuleValues($manager, $faker, $game);
                    }
                }

                $manager->persist($game);

                if ($startedAt !== null) {
                    $this->playSquares($manager, $faker, $game, $startedAt, $finishedAt ?? new DateTimeImmutable());
                    $this->markHighlights($manager, $faker, $game, $startedAt, $finishedAt ?? new DateTimeImmutable());
                }
            }
        }

        $manager->flush();
    }

    /**
     * Reveals and validates some squares of the game, with the dated history
     * of these actions, some of them repeated (revealed, concealed, then
     * revealed again).
     */
    private function playSquares(ObjectManager $manager, Generator $faker, Game $game, DateTimeImmutable $from, DateTimeImmutable $to): void
    {
        $squares = $manager->getRepository(BingoSquare::class)->findBy(['round' => $game->getRound()]);
        $hidden = array_values(array_filter($squares, static fn (BingoSquare $square): bool => !$square->isVisible()));
        $visible = array_values(array_filter($squares, static fn (BingoSquare $square): bool => $square->isVisible()));

        // Squares that can be validated, with the date from which they can be.
        $playable = array_map(static fn (BingoSquare $square): array => [$square, $from], $visible);
        foreach ($faker->randomElements($hidden, 6) as $square) {
            $revealedAt = $this->playActions($manager, $faker, $game, $square, $from, $to, SquareActionType::Reveal, SquareActionType::Conceal, new BingoSquareRevealed());
            if ($revealedAt !== null) {
                $playable[] = [$square, $revealedAt];
            }
        }

        foreach ($faker->randomElements($playable, 3) as [$square, $playableFrom]) {
            $this->playActions($manager, $faker, $game, $square, $playableFrom, $to, SquareActionType::Validate, SquareActionType::Invalidate, new BingoSquareValidated());
        }
    }

    /**
     * Enters a value for each free rule of the round of a finished game.
     */
    private function enterRuleValues(ObjectManager $manager, Generator $faker, Game $game): void
    {
        foreach ($game->getRound()->getRules() as $rule) {
            if (!$rule->isComputed()) {
                $manager->persist(new GameRuleValue($game, $rule)->setValue($faker->numberBetween(0, 10)));
            }
        }
    }

    /**
     * Marks up to five highlights during the game, some of them with a note.
     */
    private function markHighlights(ObjectManager $manager, Generator $faker, Game $game, DateTimeImmutable $from, DateTimeImmutable $to): void
    {
        for ($i = $faker->numberBetween(0, 5); $i > 0; --$i) {
            $markedAt = DateTimeImmutable::createFromMutable($faker->dateTimeBetween($from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')));
            $manager->persist(new GameHighlight($game, $markedAt)->setNote($faker->boolean() ? $faker->realText(60) : null));
        }
    }

    /**
     * Records one to three alternating actions (mark, unmark, mark) on the
     * square and keeps the mark when the last action is a mark.
     *
     * @return DateTimeImmutable|null date of the mark the square keeps, null if it is left unmarked
     */
    private function playActions(
        ObjectManager $manager,
        Generator $faker,
        Game $game,
        BingoSquare $square,
        DateTimeImmutable $from,
        DateTimeImmutable $to,
        SquareActionType $markAction,
        SquareActionType $unmarkAction,
        BingoSquareRevealed|BingoSquareValidated $mark,
    ): ?DateTimeImmutable {
        $dates = [];
        for ($i = $faker->numberBetween(1, 3); $i > 0; --$i) {
            $dates[] = DateTimeImmutable::createFromMutable($faker->dateTimeBetween($from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')));
        }
        sort($dates);

        foreach ($dates as $i => $date) {
            $action = $i % 2 === 0 ? $markAction : $unmarkAction;
            $manager->persist(new GameSquareAction($game, $square, $action)->setOccurredAt($date));
        }

        if (count($dates) % 2 === 0) {
            return null;
        }

        $markedAt = end($dates);
        $mark instanceof BingoSquareRevealed ? $mark->setRevealedAt($markedAt) : $mark->setValidatedAt($markedAt);
        $manager->persist($mark->setGame($game)->setBingoSquare($square));

        return $markedAt;
    }

    /**
     * This fixture depends on TeamFixtures, GameRoundFixtures and BingoSquareFixtures.
     *
     * @return string[]
     */
    public function getDependencies(): array
    {
        return [
            TeamFixtures::class,
            GameRoundFixtures::class,
            BingoSquareFixtures::class,
        ];
    }
}
