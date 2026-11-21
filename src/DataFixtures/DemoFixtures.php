<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\BingoSquare;
use App\Entity\BingoSquareCategory;
use App\Entity\BingoSquareRevealed;
use App\Entity\BingoSquareValidated;
use App\Entity\ComputedMeasure;
use App\Entity\Game;
use App\Entity\GameHighlight;
use App\Entity\GameRound;
use App\Entity\GameRuleValue;
use App\Entity\GameSquareAction;
use App\Entity\RefereeGroup;
use App\Entity\Rule;
use App\Entity\SquareActionType;
use App\Entity\Team;
use App\Entity\TeamMember;
use App\Entity\TimerMode;
use App\Entity\User;
use App\Service\BingoService;
use DateTimeImmutable;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * The demo data set (`just demo-fixtures`, instance running with DEMO_MODE): a
 * group of its own with a referee and an administrator, three teams, three
 * bingos and four games, one of them in progress. Kept out of `just fixtures`.
 */
class DemoFixtures extends Fixture implements FixtureGroupInterface
{
    public const string SET = 'demo';

    // Links of the demo games, stable across loads so they can be bookmarked.
    public const string SLUG_FINISHED = 'DemoTermine1';
    public const string SLUG_IN_PROGRESS = 'DemoEnCours1';
    public const string SLUG_NOT_STARTED = 'DemoAVenir01';
    public const string SLUG_NEXT_ROUND = 'DemoManche02';

    // Index of the category of each square the bingos are drawn from, in the order of FixtureTexts::demoSquareLabels().
    private const array SQUARE_CATEGORIES = [1, 1, 0, 1, 1, 0, 3, 1, 1, 0, 3, 0, 0, 1, 1, 2, 4, 0, 4, 3, 0, 1, 2, 1, 1, 3, 4, 4, 1, 3, 1, 3, 2, 0, 0, 3, 0, 1, 4, 3];
    // Members of each team, in the order of FixtureTexts::demoTeamNames().
    private const array TEAM_MEMBERS = [
        ['Marmotte', 'Zinzin', 'Pixel', 'Vagabond'],
        ['Fennec', 'Tonnerre', 'Brume'],
        ['Chouette', 'Galet', 'Mirage', 'Orage'],
    ];
    private const int ROUND_COUNT = 3;

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly FixtureTexts $texts,
    ) {
    }

    public static function getGroups(): array
    {
        return FixtureLanguage::groups(self::SET);
    }

    public function load(ObjectManager $manager): void
    {
        $group = new RefereeGroup()->setName($this->texts->demoGroupName());
        $manager->persist($group);
        $this->createUser($manager, DemoAccounts::REFEREE_USERNAME, ['ROLE_REFEREE'], $group);
        $this->createUser($manager, DemoAccounts::ADMIN_USERNAME, ['ROLE_ADMIN'], null);

        $rules = $this->createRules($manager, $group);
        $rounds = $this->createRounds($manager, $group, $rules);
        [$finishedTeam, $inProgressTeam, $notStartedTeam] = $this->createTeams($manager, $group);

        $now = new DateTimeImmutable();

        $finished = $this->createGame($manager, self::SLUG_FINISHED, $finishedTeam, $rounds[0]);
        $startedAt = $now->modify('-3 days');
        $finished->resetTimer($startedAt, $startedAt->modify('+' . $finished->getCountdownDurationSeconds() . ' seconds'));
        $finished->setFinishedAt($startedAt->modify('+82 minutes'));
        $this->play($manager, $finished, 7, 4, $startedAt, 82);
        foreach (array_filter($rules, static fn (Rule $rule): bool => !$rule->isComputed()) as $i => $rule) {
            $manager->persist(new GameRuleValue($finished, $rule)->setValue($i));
        }
        $manager->persist(new GameHighlight($finished, $startedAt->modify('+35 minutes'))->setNote($this->texts->demoFinishedGameNote()));

        // A stopwatch never runs out, so the game stays in progress however long the demo instance lives.
        $inProgress = $this->createGame($manager, self::SLUG_IN_PROGRESS, $inProgressTeam, $rounds[0]);
        $inProgress->setTimerMode(TimerMode::Stopwatch);
        $startedAt = $now->modify('-25 minutes');
        $inProgress->resetTimer($startedAt);
        $this->play($manager, $inProgress, 4, 3, $startedAt, 25);
        $manager->persist(new GameHighlight($inProgress, $startedAt->modify('+12 minutes'))->setNote($this->texts->demoInProgressGameNote()));

        $this->createGame($manager, self::SLUG_NOT_STARTED, $notStartedTeam, $rounds[0]);
        $this->createGame($manager, self::SLUG_NEXT_ROUND, $finishedTeam, $rounds[1]);

        $manager->flush();
    }

    /**
     * @param string[] $roles
     */
    private function createUser(ObjectManager $manager, string $username, array $roles, ?RefereeGroup $group): void
    {
        $user = new User();
        $user->setUsername($username)
            ->setRoles($roles)
            ->setRefereeGroup($group)
            ->setPassword($this->passwordHasher->hashPassword($user, DemoAccounts::PASSWORD));
        $manager->persist($user);
    }

    /**
     * Three computed rules, then three free ones.
     *
     * @return Rule[]
     */
    private function createRules(ObjectManager $manager, RefereeGroup $group): array
    {
        $rules = [];
        foreach ([[ComputedMeasure::ValidatedSquares, 100], [ComputedMeasure::FourSquareLines, 100], [ComputedMeasure::FiveSquareLines, 200]] as [$measure, $coefficient]) {
            $rules[] = new Rule()->setRefereeGroup($group)->setComputedMeasure($measure)->setCoefficient($coefficient);
        }
        $coefficients = [-50, 100, 1];
        foreach ($this->texts->freeRuleNames() as $i => $measure) {
            $coefficient = $coefficients[$i];
            $rules[] = new Rule()->setRefereeGroup($group)->setMeasure($measure)->setCoefficient($coefficient);
        }
        foreach ($rules as $rule) {
            $manager->persist($rule);
        }

        return $rules;
    }

    /**
     * Three bingos of 25 squares each: each one applies one more rule than the previous one.
     *
     * @param Rule[] $rules
     *
     * @return GameRound[]
     */
    private function createRounds(ObjectManager $manager, RefereeGroup $group, array $rules): array
    {
        $categories = [];
        foreach ($this->texts->categoryLabels() as $position => $label) {
            $categories[$position] = new BingoSquareCategory()->setLabel($label)->setPosition($position + 1);
            $manager->persist($categories[$position]);
        }

        $labels = $this->texts->demoSquareLabels();
        $rounds = [];
        for ($number = 1; $number <= self::ROUND_COUNT; ++$number) {
            $round = new GameRound()->setRefereeGroup($group)->setSeason(1)->setNumber($number);
            foreach (array_slice($rules, 0, 2 + $number) as $rule) {
                $round->addRule($rule);
            }
            $manager->persist($round);
            $rounds[] = $round;

            // Every round draws its 25 squares from a different offset of the list.
            for ($square = 0; $square < GameRound::EXPECTED_SQUARES; ++$square) {
                $index = ($square + ($number - 1) * 7) % count(self::SQUARE_CATEGORIES);
                $label = $labels[$index];
                $category = self::SQUARE_CATEGORIES[$index];
                $row = intdiv($square, GameRound::MAX_COLS) + 1;
                $col = $square % GameRound::MAX_COLS + 1;
                $bingoSquare = new BingoSquare()
                    ->setCategory($categories[$category])
                    ->setLabel($label)
                    ->setRow($row)
                    ->setCol($col)
                    ->setVisible(BingoService::isSquareVisible($row, $col));
                $round->addBingoSquare($bingoSquare);
                $manager->persist($bingoSquare);
            }
        }

        return $rounds;
    }

    /**
     * @return Team[]
     */
    private function createTeams(ObjectManager $manager, RefereeGroup $group): array
    {
        $teams = [];
        foreach ($this->texts->demoTeamNames() as $i => $name) {
            $members = self::TEAM_MEMBERS[$i];
            $team = new Team()->setName($name)->setRefereeGroup($group);
            foreach ($members as $i => $memberName) {
                $team->addMember(new TeamMember()->setCaptain($i === 0)->setName($memberName));
            }
            $manager->persist($team);
            $teams[] = $team;
        }

        return $teams;
    }

    private function createGame(ObjectManager $manager, string $slug, Team $team, GameRound $round): Game
    {
        $game = new Game()->setSlug($slug)->setTeam($team)->setRound($round);
        $manager->persist($game);

        return $game;
    }

    /**
     * Reveals then validates squares of the game, one every few minutes, with
     * the dated history of these actions.
     */
    private function play(ObjectManager $manager, Game $game, int $revealCount, int $validateCount, DateTimeImmutable $startedAt, int $minutes): void
    {
        $squares = $game->getRound()->getBingoSquares()->toArray();
        $hidden = array_values(array_filter($squares, static fn (BingoSquare $square): bool => !$square->isVisible()));
        $visible = array_values(array_filter($squares, static fn (BingoSquare $square): bool => $square->isVisible()));

        $revealed = array_slice($hidden, 0, $revealCount);
        $step = intdiv($minutes, $revealCount + $validateCount + 1);
        $minute = 0;
        foreach ($revealed as $square) {
            $at = $startedAt->modify('+' . ($minute += $step) . ' minutes');
            $manager->persist(new GameSquareAction($game, $square, SquareActionType::Reveal)->setOccurredAt($at));
            $manager->persist(new BingoSquareRevealed()->setRevealedAt($at)->setGame($game)->setBingoSquare($square));
        }
        foreach (array_slice([...$visible, ...$revealed], 0, $validateCount) as $square) {
            $at = $startedAt->modify('+' . ($minute += $step) . ' minutes');
            $manager->persist(new GameSquareAction($game, $square, SquareActionType::Validate)->setOccurredAt($at));
            $manager->persist(new BingoSquareValidated()->setValidatedAt($at)->setGame($game)->setBingoSquare($square));
        }
    }
}
