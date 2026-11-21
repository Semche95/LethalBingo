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
    public const string GROUP = 'demo';

    // Links of the demo games, stable across loads so they can be bookmarked.
    public const string SLUG_FINISHED = 'DemoTermine1';
    public const string SLUG_IN_PROGRESS = 'DemoEnCours1';
    public const string SLUG_NOT_STARTED = 'DemoAVenir01';
    public const string SLUG_NEXT_ROUND = 'DemoManche02';

    // Label and index of the category of each square the bingos are drawn from.
    private const array CATEGORIES = ['pendant la game', 'morts', 'lancement du vaisseau', 'autre', 'the company'];
    private const array SQUARES = [
        ['Un joueur se fait tuer par un Bracken', 1],
        ['Un Coil-head attrape quelqu\'un', 1],
        ['Une Giant Sapsucker est volée', 0],
        ['Un Forest Keeper dévore un joueur', 1],
        ['Quelqu\'un tombe d\'une falaise', 1],
        ['Une Old Bird est réveillée', 0],
        ['Un joueur oublie la pelle à l\'entrepôt', 3],
        ['Un Jester sort de sa boîte', 1],
        ['Un Nutcracker tire sur l\'équipe', 1],
        ['Quelqu\'un reste enfermé dans une porte à code', 0],
        ['Une Hoarding Bug garde son butin', 3],
        ['Un joueur est ramené par le Ship Teleporter', 0],
        ['Une tempête éclate pendant le shift', 0],
        ['Un Thumper poursuit l\'équipe', 1],
        ['Une mine explose sous un joueur', 1],
        ['Le vaisseau décolle sans un équipier', 2],
        ['Le quota est atteint avant l\'échéance', 4],
        ['Une Apparatus est retirée', 0],
        ['Quelqu\'un vend un objet à un prix dérisoire', 4],
        ['Un joueur jette un objet par-dessus la rambarde', 3],
        ['Le Terminal est utilisé pour ouvrir une porte', 0],
        ['Un Bunker Spider piège un joueur', 1],
        ['Un joueur lance le vaisseau trop tôt', 2],
        ['Un Snare Flea tombe sur un équipier', 1],
        ['Une Eyeless Dog repère l\'équipe', 1],
        ['Un joueur s\'égare dans le manoir', 3],
        ['Le Company Building est visité', 4],
        ['Un joueur dépasse le quota à lui seul', 4],
        ['Un Hygrodere engloutit un joueur', 1],
        ['La radio est utilisée pour guider un équipier', 3],
        ['Un Maneater poursuit l\'équipe', 1],
        ['Un joueur oublie de recharger sa lampe', 3],
        ['Le vaisseau est visité par une entité', 2],
        ['Un joueur survit seul au dernier jour', 0],
        ['Un Spore Lizard est évité de justesse', 0],
        ['Quelqu\'un chante dans le micro de proximité', 3],
        ['Un Baboon Hawk vole un objet', 0],
        ['Une Circuit Bee attaque l\'équipe', 1],
        ['Un joueur gagne plus de 500 $ en un jour', 4],
        ['Un Locker est ouvert par erreur', 3],
    ];
    private const array TEAMS = [
        ['Les Rats d\'entrepôt', ['Marmotte', 'Zinzin', 'Pixel', 'Vagabond']],
        ['Les Casse-cous du quota', ['Fennec', 'Tonnerre', 'Brume']],
        ['La Brigade des lampes mortes', ['Chouette', 'Galet', 'Mirage', 'Orage']],
    ];
    private const int ROUND_COUNT = 3;

    public function __construct(private readonly UserPasswordHasherInterface $passwordHasher)
    {
    }

    public static function getGroups(): array
    {
        return [self::GROUP];
    }

    public function load(ObjectManager $manager): void
    {
        $group = new RefereeGroup()->setName(DemoAccounts::GROUP_NAME);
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
        $manager->persist(new GameHighlight($finished, $startedAt->modify('+35 minutes'))->setNote('Le Bracken derrière la porte'));

        // A stopwatch never runs out, so the game stays in progress however long the demo instance lives.
        $inProgress = $this->createGame($manager, self::SLUG_IN_PROGRESS, $inProgressTeam, $rounds[0]);
        $inProgress->setTimerMode(TimerMode::Stopwatch);
        $startedAt = $now->modify('-25 minutes');
        $inProgress->resetTimer($startedAt);
        $this->play($manager, $inProgress, 4, 3, $startedAt, 25);
        $manager->persist(new GameHighlight($inProgress, $startedAt->modify('+12 minutes'))->setNote('Première mort de la partie'));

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
        foreach ([['Cases dévoilées à la demande', -50], ['Jours passés d\'affilée', 100], ['Argent maximum ($) en 3 shifts', 1]] as [$measure, $coefficient]) {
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
        foreach (self::CATEGORIES as $position => $label) {
            $categories[$position] = new BingoSquareCategory()->setLabel($label)->setPosition($position + 1);
            $manager->persist($categories[$position]);
        }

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
                [$label, $category] = self::SQUARES[($square + ($number - 1) * 7) % count(self::SQUARES)];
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
        foreach (self::TEAMS as [$name, $members]) {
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
