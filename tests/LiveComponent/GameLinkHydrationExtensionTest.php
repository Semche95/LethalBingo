<?php

declare(strict_types=1);

namespace App\Tests\LiveComponent;

use App\Entity\Game;
use App\LiveComponent\GameLinkHydrationExtension;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class GameLinkHydrationExtensionTest extends TestCase
{
    private function createExtension(?Game $storedGame, bool $isReferee = false): GameLinkHydrationExtension
    {
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('find')->willReturn($storedGame);

        $authorizationChecker = $this->createStub(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturn($isReferee);

        return new GameLinkHydrationExtension($em, $authorizationChecker);
    }

    private function createPersistedGame(): Game
    {
        $game = new Game();
        new ReflectionProperty(Game::class, 'id')->setValue($game, 7);

        return $game;
    }

    public function testTheStateCarriesTheIdAndTheSlug(): void
    {
        $game = $this->createPersistedGame();

        self::assertSame(
            ['id' => 7, 'slug' => $game->getSlug()],
            $this->createExtension($game)->dehydrate($game),
        );
    }

    public function testAGameNotPersistedYetHasAnEmptyState(): void
    {
        $extension = $this->createExtension(null);

        self::assertSame([], $extension->dehydrate(new Game()));
        self::assertInstanceOf(Game::class, $extension->hydrate([], Game::class));
        self::assertNull($extension->hydrate('', Game::class));
    }

    public function testThePageOpenedWithTheCurrentLinkGetsTheGame(): void
    {
        $game = $this->createPersistedGame();

        self::assertSame($game, $this->createExtension($game)->hydrate(['id' => 7, 'slug' => $game->getSlug()], Game::class));
    }

    public function testAPlayerPageOpenedWithAnOldLinkIsRefused(): void
    {
        $game = $this->createPersistedGame();
        $oldSlug = $game->getSlug();
        $game->generateSlug();

        $this->expectException(NotFoundHttpException::class);

        $this->createExtension($game)->hydrate(['id' => 7, 'slug' => $oldSlug], Game::class);
    }

    public function testARefereeIsNeverRefused(): void
    {
        $game = $this->createPersistedGame();
        $oldSlug = $game->getSlug();
        $game->generateSlug();

        self::assertSame($game, $this->createExtension($game, isReferee: true)->hydrate(['id' => 7, 'slug' => $oldSlug], Game::class));
    }

    public function testAStateWithoutSlugIsRefused(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->createExtension($this->createPersistedGame())->hydrate(7, Game::class);
    }
}
