<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Dto\GameDto;
use App\Entity\BingoSquare;
use App\Entity\BingoSquareRevealed;
use App\Entity\BingoSquareValidated;
use App\Entity\Game;
use App\Entity\GameHighlight;
use App\Entity\GameRound;
use App\Entity\GameRuleValue;
use App\Entity\GameSquareAction;
use App\Entity\PreviousRoundStatus;
use App\Entity\Rule;
use App\Entity\SquareActionType;
use App\Entity\Team;
use App\Entity\TimerMode;
use App\Repository\GameRepository;
use App\Service\GameService;
use App\Service\RefreshEvent;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;

class GameServiceTest extends TestCase
{
    /**
     * Builds the service, replacing every collaborator not given by a stub.
     */
    private function createGameService(
        ?EntityManagerInterface $em = null,
        ?HubInterface $hub = null,
        ?GameRepository $gameRepository = null,
    ): GameService {
        return new GameService(
            $em ?? $this->createStub(EntityManagerInterface::class),
            $hub ?? $this->createStub(HubInterface::class),
            $gameRepository ?? $this->createStub(GameRepository::class),
        );
    }

    /**
     * Status of a game of round 2 whose team played the given games in round 1.
     *
     * @param list<Game> $previousGames
     */
    private function previousRoundStatus(array $previousGames, int $number = 2): ?PreviousRoundStatus
    {
        $gameRepository = $this->createStub(GameRepository::class);
        $gameRepository->method('findPreviousRoundGames')->willReturn($previousGames);

        $game = new Game()->setRound(new GameRound()->setSeason(1)->setNumber($number));

        return $this->createGameService(gameRepository: $gameRepository)->previousRoundStatus($game);
    }

    public function testRegeneratingTheLinkTellsTheOldTopicToLeave(): void
    {
        $game = new Game();
        $oldSlug = $game->getSlug();

        $hub = $this->createMock(HubInterface::class);
        $hub->expects($this->once())->method('publish')->with($this->callback(
            static fn (Update $update): bool => ['game/' . $oldSlug] === $update->getTopics()
                && RefreshEvent::LinkRevoked->value === json_decode($update->getData(), true)['event'],
        ))->willReturn('id');

        $this->createGameService(hub: $hub)->regenerateSlug($game);

        self::assertNotSame($oldSlug, $game->getSlug());
    }

    public function testTheFirstRoundOfASeasonNeverWarnsNorQueries(): void
    {
        $gameRepository = $this->createMock(GameRepository::class);
        $gameRepository->expects($this->never())->method('findPreviousRoundGames');

        foreach ([1, 2] as $season) {
            $game = new Game()->setRound(new GameRound()->setSeason($season)->setNumber(1));
            self::assertNull($this->createGameService(gameRepository: $gameRepository)->previousRoundStatus($game));
        }
    }

    public function testAFinishedPreviousGameDoesNotWarn(): void
    {
        $finished = new Game()
            ->resetTimer(new DateTimeImmutable('-1 hour'))
            ->setFinishedAt(new DateTimeImmutable('-10 minutes'));

        self::assertNull($this->previousRoundStatus([$finished]));
    }

    public function testNoPreviousGameWarns(): void
    {
        self::assertSame(PreviousRoundStatus::NoGame, $this->previousRoundStatus([]));
    }

    public function testANotStartedOrResetPreviousGameWarns(): void
    {
        $reset = new Game()->resetTimer(new DateTimeImmutable('-1 hour'));
        $reset->resetTimer(null);

        self::assertSame(PreviousRoundStatus::NotStarted, $this->previousRoundStatus([new Game()]));
        self::assertSame(PreviousRoundStatus::NotStarted, $this->previousRoundStatus([$reset]));
    }

    public function testAPreviousGameInProgressWarns(): void
    {
        $paused = new Game()
            ->resetTimer(new DateTimeImmutable('-1 hour'))
            ->setIsPaused(true)
            ->setPausedAt(new DateTimeImmutable('-5 minutes'));
        $atZero = new Game()->resetTimer(new DateTimeImmutable('-1 hour'), new DateTimeImmutable('-5 minutes'));

        self::assertSame(PreviousRoundStatus::InProgress, $this->previousRoundStatus([$paused]));
        self::assertSame(PreviousRoundStatus::InProgress, $this->previousRoundStatus([$atZero]));
    }

    public function testOneFinishedGameAmongSeveralForThePreviousRoundDoesNotWarn(): void
    {
        $inProgress = new Game()->resetTimer(new DateTimeImmutable('-1 hour'));
        $finished = new Game()
            ->resetTimer(new DateTimeImmutable('-2 hours'))
            ->setFinishedAt(new DateTimeImmutable('-1 hour'));

        self::assertNull($this->previousRoundStatus([$inProgress, $finished]));
        self::assertSame(PreviousRoundStatus::InProgress, $this->previousRoundStatus([new Game(), $inProgress]));
    }

    public function testRefreshGameFramePublishesMercureUpdate(): void
    {
        $game = new Game();
        $game->setSlug('my-game-slug');

        $hub = $this->createMock(HubInterface::class);
        $hub->expects($this->once())
            ->method('publish')
            ->with($this->callback(function ($update): bool {
                $this->assertSame(['game/my-game-slug'], $update->getTopics());

                $data = json_decode($update->getData(), true, 512, JSON_THROW_ON_ERROR);
                $this->assertSame('gameFrameRefresh', $data['event']);
                $this->assertIsFloat($data['serverTime']);

                return true;
            }));

        $this->createGameService(hub: $hub)->refreshGameFrame($game);
    }

    public function testRefreshGameFrameWithCustomEvent(): void
    {
        $game = new Game();
        $game->setSlug('my-game');

        $hub = $this->createMock(HubInterface::class);
        $hub->expects($this->once())
            ->method('publish')
            ->with($this->callback(function ($update): bool {
                $data = json_decode($update->getData(), true, 512, JSON_THROW_ON_ERROR);
                $this->assertSame('bingoCardRefresh', $data['event']);
                $this->assertIsFloat($data['serverTime']);

                return true;
            }));

        $this->createGameService(hub: $hub)->refreshGameFrame($game, RefreshEvent::BingoCard);
    }

    public function testStartSetsTheTimerAndResetsPauseState(): void
    {
        $game = new Game();
        $game->setSlug('test');
        $startedAt = new DateTimeImmutable();
        $countdownZeroAt = $startedAt->modify('+1 hour');

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->once())->method('persist')->with($game);
        $em->expects($this->once())->method('flush');
        $hub = $this->createMock(HubInterface::class);
        $hub->expects($this->once())->method('publish');

        $this->createGameService($em, $hub)->start($game, $startedAt, $countdownZeroAt);

        $this->assertSame($startedAt, $game->getStartedAt());
        $this->assertSame($countdownZeroAt, $game->getCountdownZeroAt());
        $this->assertNull($game->getFinishedAt());
        $this->assertFalse($game->isPaused());
        $this->assertSame(0.0, $game->getPausedRemainingSeconds());
    }

    public function testStartDoesNothingOnAStartedGame(): void
    {
        $startedAt = new DateTimeImmutable('-10 minutes');
        $game = new Game();
        $game->setSlug('test');
        $game->setStartedAt($startedAt);
        $game->setFinishedAt(new DateTimeImmutable());

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('flush');

        $this->createGameService($em)->start($game, new DateTimeImmutable(), new DateTimeImmutable('+1 hour'));

        $this->assertSame($startedAt, $game->getStartedAt());
        $this->assertNotNull($game->getFinishedAt());
    }

    public function testEntityToDtoCopiesTeamAndRound(): void
    {
        $team = new Team();
        $round = new GameRound();
        $game = new Game()->setTeam($team)->setRound($round);

        $gameDto = $this->createGameService()->entityToDto($game);

        $this->assertSame($team, $gameDto->team);
        $this->assertSame($round, $gameDto->round);
        $this->assertTrue($gameDto->hasCountdown);
        $this->assertSame(1, $gameDto->countdownHours);
        $this->assertSame(30, $gameDto->countdownMinutes);
    }

    public function testEntityToDtoCopiesTheTimer(): void
    {
        $game = new Game()
            ->setTeam(new Team())
            ->setRound(new GameRound())
            ->setTimerMode(TimerMode::Stopwatch)
            ->setCountdownDurationSeconds(8100);

        $gameDto = $this->createGameService()->entityToDto($game);

        $this->assertFalse($gameDto->hasCountdown);
        $this->assertSame(2, $gameDto->countdownHours);
        $this->assertSame(15, $gameDto->countdownMinutes);
    }

    public function testCreatePersistsANewGameFromTheDto(): void
    {
        $team = new Team();
        $round = new GameRound();

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->once())->method('persist')->with($this->isInstanceOf(Game::class));
        $em->expects($this->once())->method('flush');

        $game = $this->createGameService($em)->create(new GameDto($team, $round));

        $this->assertSame($team, $game->getTeam());
        $this->assertSame($round, $game->getRound());
        $this->assertSame(TimerMode::Countdown, $game->getTimerMode());
        $this->assertSame(5400, $game->getCountdownDurationSeconds());
    }

    public function testCreateAppliesTheCountdownDuration(): void
    {
        $game = $this->createGameService()->create(new GameDto(new Team(), new GameRound(), true, 0, 45));

        $this->assertSame(TimerMode::Countdown, $game->getTimerMode());
        $this->assertSame(2700, $game->getCountdownDurationSeconds());
    }

    public function testUpdateWithoutCountdownSwitchesToTheStopwatchAndKeepsTheDuration(): void
    {
        $game = new Game()->setTeam(new Team())->setRound(new GameRound())->setCountdownDurationSeconds(2700);

        $this->createGameService()->update(new GameDto(new Team(), new GameRound(), false, 5, 0), $game);

        $this->assertSame(TimerMode::Stopwatch, $game->getTimerMode());
        $this->assertSame(2700, $game->getCountdownDurationSeconds());
    }

    public function testUpdateAppliesTheDtoToTheGame(): void
    {
        $game = new Game()->setTeam(new Team())->setRound(new GameRound());
        $team = new Team();
        $round = new GameRound();

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->once())->method('persist')->with($game);
        $em->expects($this->once())->method('flush');

        $this->createGameService($em)->update(new GameDto($team, $round), $game);

        $this->assertSame($team, $game->getTeam());
        $this->assertSame($round, $game->getRound());
    }

    public function testStopSetsFinishedAt(): void
    {
        $game = new Game();
        $game->setSlug('test');
        $game->setStartedAt(new DateTimeImmutable());

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->once())->method('persist')->with($game);
        $em->expects($this->once())->method('flush');
        $hub = $this->createMock(HubInterface::class);
        $hub->expects($this->once())->method('publish');

        $this->createGameService($em, $hub)->stop($game, new DateTimeImmutable());

        $this->assertInstanceOf(DateTimeImmutable::class, $game->getFinishedAt());
    }

    public function testStopDoesNothingOnAGameNotInProgress(): void
    {
        $finishedAt = new DateTimeImmutable('-10 minutes');
        $notStarted = new Game();
        $finished = new Game()->setStartedAt(new DateTimeImmutable('-1 hour'))->setFinishedAt($finishedAt);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('flush');

        $this->createGameService($em)->stop($notStarted, new DateTimeImmutable());
        $this->createGameService($em)->stop($finished, new DateTimeImmutable());

        $this->assertNull($notStarted->getFinishedAt());
        $this->assertSame($finishedAt, $finished->getFinishedAt());
    }

    public function testResetDoesNothingOnANotStartedGame(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('wrapInTransaction');

        $this->createGameService($em)->reset(new Game());
    }

    public function testResetClearsAllGameState(): void
    {
        $game = new Game();
        $game->setSlug('test');
        $game->setStartedAt(new DateTimeImmutable());
        $game->setFinishedAt(new DateTimeImmutable());
        $game->setIsPaused(true);
        $game->setPausedRemainingSeconds(120);
        $game->setCountdownZeroAt(new DateTimeImmutable());
        $game->getBingoSquareValidated()->add(new BingoSquareValidated());
        $game->getBingoSquareValidated()->add(new BingoSquareValidated());

        $hub = $this->createMock(HubInterface::class);
        $hub->expects($this->once())->method('publish');

        $removedEntities = [];
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('remove')->willReturnCallback(function ($entity) use (&$removedEntities): void {
            $removedEntities[] = $entity;
        });

        $em->expects($this->once())->method('persist')->with($game);
        $em->method('wrapInTransaction')->willReturnCallback(static function (callable $callable) use ($em): void {
            $callable($em);
        });

        $this->createGameService($em, $hub)->reset($game);

        $this->assertNull($game->getStartedAt());
        $this->assertNull($game->getFinishedAt());
        $this->assertFalse($game->isPaused());
        $this->assertNull($game->getCountdownZeroAt());
        $this->assertSame(0.0, $game->getPausedRemainingSeconds());
        $this->assertCount(2, $removedEntities);
        $this->assertInstanceOf(BingoSquareValidated::class, $removedEntities[0]);
    }

    public function testResetRemovesRevealedSquares(): void
    {
        $game = new Game();
        $game->setSlug('test');
        $game->setStartedAt(new DateTimeImmutable());
        $game->getBingoSquareRevealed()->add(new BingoSquareRevealed());
        $game->getBingoSquareRevealed()->add(new BingoSquareRevealed());

        $removedEntities = [];
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('remove')->willReturnCallback(function ($entity) use (&$removedEntities): void {
            $removedEntities[] = $entity;
        });
        $em->method('wrapInTransaction')->willReturnCallback(static function (callable $callable) use ($em): void {
            $callable($em);
        });

        $this->createGameService($em)->reset($game);

        $this->assertCount(2, $removedEntities);
        $this->assertContainsOnlyInstancesOf(BingoSquareRevealed::class, $removedEntities);
        $this->assertCount(0, $game->getBingoSquareRevealed());
    }

    public function testResetRemovesTheHistoryOfTheSquareActions(): void
    {
        $game = new Game();
        $game->setSlug('test');
        $game->setStartedAt(new DateTimeImmutable());
        $game->getSquareActions()->add(new GameSquareAction($game, new BingoSquare(), SquareActionType::Reveal));
        $game->getSquareActions()->add(new GameSquareAction($game, new BingoSquare(), SquareActionType::Validate));

        $removedEntities = [];
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('remove')->willReturnCallback(function ($entity) use (&$removedEntities): void {
            $removedEntities[] = $entity;
        });
        $em->method('wrapInTransaction')->willReturnCallback(static function (callable $callable) use ($em): void {
            $callable($em);
        });

        $this->createGameService($em)->reset($game);

        $this->assertCount(2, $removedEntities);
        $this->assertContainsOnlyInstancesOf(GameSquareAction::class, $removedEntities);
        $this->assertCount(0, $game->getSquareActions());
    }

    public function testResetRemovesTheValuesOfTheFreeRules(): void
    {
        $game = new Game();
        $game->setSlug('test');
        $game->setStartedAt(new DateTimeImmutable());
        $game->getRuleValues()->add(new GameRuleValue($game, new Rule()));

        $removedEntities = [];
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('remove')->willReturnCallback(function ($entity) use (&$removedEntities): void {
            $removedEntities[] = $entity;
        });
        $em->method('wrapInTransaction')->willReturnCallback(static function (callable $callable) use ($em): void {
            $callable($em);
        });

        $this->createGameService($em)->reset($game);

        $this->assertCount(1, $removedEntities);
        $this->assertContainsOnlyInstancesOf(GameRuleValue::class, $removedEntities);
        $this->assertCount(0, $game->getRuleValues());
    }

    public function testResetRemovesTheHighlights(): void
    {
        $game = new Game();
        $game->setSlug('test');
        $game->setStartedAt(new DateTimeImmutable());
        $game->getHighlights()->add(new GameHighlight($game));
        $game->getHighlights()->add(new GameHighlight($game));

        $removedEntities = [];
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('remove')->willReturnCallback(function ($entity) use (&$removedEntities): void {
            $removedEntities[] = $entity;
        });
        $em->method('wrapInTransaction')->willReturnCallback(static function (callable $callable) use ($em): void {
            $callable($em);
        });

        $this->createGameService($em)->reset($game);

        $this->assertCount(2, $removedEntities);
        $this->assertContainsOnlyInstancesOf(GameHighlight::class, $removedEntities);
        $this->assertCount(0, $game->getHighlights());
    }
}
