<?php

declare(strict_types=1);

namespace App\Tests\Controller\Referee;

use App\Entity\Game;
use App\Service\GameService;
use App\Tests\Controller\ControllerTestCase;
use DateTimeImmutable;

class GameControllerTest extends ControllerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->loginAsReferee();
    }

    public function testCreatesAGameWithACompleteBingo(): void
    {
        $team = $this->createTeam();
        $round = $this->createRound(1, 1, complete: true);

        $this->submitGameForm('/referee/game/add', $team->getId(), $round->getId());

        $game = $this->em->getRepository(Game::class)->findOneBy(['team' => $team]);
        self::assertNotNull($game);
        self::assertSame($round->getId(), $game->getRound()->getId());
        self::assertResponseRedirects('/referee/game/edit/' . $game->getId());
        $this->client->followRedirect();
        self::assertFlash('success', 'Partie enregistrée');
    }

    public function testRefusesAnIncompleteBingo(): void
    {
        $team = $this->createTeam();
        $round = $this->createRound(1, 1);

        $this->submitGameForm('/referee/game/add', $team->getId(), $round->getId());

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'Veuillez sélectionner un bingo.');
        self::assertNull($this->em->getRepository(Game::class)->findOneBy(['team' => $team]));
    }

    public function testRefusesARoundTheTeamAlreadyPlayed(): void
    {
        $game = $this->createGame();
        $gameCount = $this->em->getRepository(Game::class)->count();

        $this->submitGameForm('/referee/game/add', $game->getTeam()->getId(), $game->getRound()->getId());

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.invalid-feedback', 'Cette équipe a déjà une partie sur ce bingo.');
        self::assertSame($gameCount, $this->em->getRepository(Game::class)->count());
    }

    public function testEditKeepsTheRoundOfTheGame(): void
    {
        $game = $this->createGame();

        $this->submitGameForm('/referee/game/edit/' . $game->getId(), $game->getTeam()->getId(), $game->getRound()->getId());

        self::assertResponseRedirects('/referee/game/edit/' . $game->getId());
    }

    public function testRejectsAnEmptyForm(): void
    {
        $gameCount = $this->em->getRepository(Game::class)->count();
        $crawler = $this->client->request('GET', '/referee/game/add');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form['game_form[team]'] = '';
        $form['game_form[round]'] = '';

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertAnySelectorTextContains('.invalid-feedback', 'Veuillez sélectionner un bingo.');
        self::assertAnySelectorTextContains('.invalid-feedback', 'Veuillez sélectionner une équipe.');
        self::assertSame($gameCount, $this->em->getRepository(Game::class)->count());
    }

    public function testEditsAGameThatHasNotStarted(): void
    {
        $game = $this->createGame();
        $otherTeam = $this->createTeam();

        $this->submitGameForm('/referee/game/edit/' . $game->getId(), $otherTeam->getId(), $game->getRound()->getId());

        self::assertResponseRedirects('/referee/game/edit/' . $game->getId());
        self::assertSame($otherTeam->getId(), $this->reload(Game::class, $game->getId())->getTeam()->getId());
    }

    public function testEditFormIsPrefilledWithTheGame(): void
    {
        $game = $this->createGame();

        $this->client->request('GET', '/referee/game/edit/' . $game->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorExists(sprintf('select[name="game_form[team]"] option[value="%d"][selected]', $game->getTeam()->getId()));
        self::assertSelectorExists(sprintf('select[name="game_form[round]"] option[value="%d"][selected]', $game->getRound()->getId()));
    }

    public function testEditRejectsAnEmptyFormAndKeepsTheGame(): void
    {
        $game = $this->createGame();
        $teamId = $game->getTeam()->getId();
        $roundId = $game->getRound()->getId();
        $crawler = $this->client->request('GET', '/referee/game/edit/' . $game->getId());
        $form = $crawler->selectButton('Enregistrer')->form();
        $form['game_form[team]'] = '';
        $form['game_form[round]'] = '';

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertAnySelectorTextContains('.invalid-feedback', 'Veuillez sélectionner une équipe.');
        self::assertAnySelectorTextContains('.invalid-feedback', 'Veuillez sélectionner un bingo.');
        $reloaded = $this->reload(Game::class, $game->getId());
        self::assertSame($teamId, $reloaded->getTeam()->getId());
        self::assertSame($roundId, $reloaded->getRound()->getId());
    }

    public function testStartedGameIsReadOnly(): void
    {
        $game = $this->createGame()->setStartedAt(new DateTimeImmutable());
        $this->em->flush();

        $this->client->request('GET', '/referee/game/edit/' . $game->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('select[name="game_form[team]"][disabled]');
        self::assertSelectorNotExists('button[type="submit"].btn-success');
        self::assertSelectorNotExists('[data-bs-target="#delete-game-modal"]');
    }

    public function testDeletesAGame(): void
    {
        $game = $this->createGame();
        $gameId = $game->getId();
        $token = $this->fetchToken('/referee/game/edit/' . $gameId, '#delete-game-modal');

        $this->client->request('POST', '/referee/game/delete/' . $gameId, ['token' => $token]);

        self::assertResponseRedirects('/referee/game');
        self::assertNull($this->reload(Game::class, $gameId));
    }

    public function testDeletesAResetGame(): void
    {
        $gameId = $this->createPlayedGame()->getId();
        static::getContainer()->get(GameService::class)->reset($this->reload(Game::class, $gameId));
        $token = $this->fetchToken('/referee/game/edit/' . $gameId, '#delete-game-modal');

        $this->client->request('POST', '/referee/game/delete/' . $gameId, ['token' => $token]);

        self::assertResponseRedirects('/referee/game');
        self::assertNull($this->reload(Game::class, $gameId));
    }

    public function testDeleteWithAnInvalidTokenIsRejected(): void
    {
        $game = $this->createGame();

        $this->client->request('POST', '/referee/game/delete/' . $game->getId(), ['token' => 'invalid']);

        self::assertResponseStatusCodeSame(400);
        self::assertNotNull($this->reload(Game::class, $game->getId()));
    }

    public function testStartedGameCannotBeDeleted(): void
    {
        $game = $this->createGame();
        $token = $this->fetchToken('/referee/game/edit/' . $game->getId(), '#delete-game-modal');
        $game->setStartedAt(new DateTimeImmutable());
        $this->em->flush();

        $this->client->request('POST', '/referee/game/delete/' . $game->getId(), ['token' => $token]);

        self::assertResponseStatusCodeSame(400);
        self::assertNotNull($this->reload(Game::class, $game->getId()));
    }

    public function testRegeneratesTheGameLink(): void
    {
        $game = $this->createGame();
        $oldSlug = $game->getSlug();
        $token = $this->fetchToken('/referee/game/edit/' . $game->getId(), '#regenerate-slug-modal');

        $this->client->request('POST', '/referee/game/regenerate-slug/' . $game->getId(), ['token' => $token]);

        self::assertResponseRedirects('/referee/game/edit/' . $game->getId());
        $newSlug = $this->reload(Game::class, $game->getId())->getSlug();
        self::assertNotSame($oldSlug, $newSlug);
        self::assertMatchesRegularExpression('/^' . Game::SLUG_PATTERN . '$/', $newSlug);
    }

    public function testPlayRedirectsTheRefereeToTheGamePageOnTheCurrentLink(): void
    {
        $game = $this->createGame();

        $this->client->request('GET', '/referee/game/play/' . $game->getId());

        self::assertResponseRedirects('/game/' . $game->getSlug());
    }

    public function testRegenerateWithAnInvalidTokenIsRejected(): void
    {
        $game = $this->createGame();

        $this->client->request('POST', '/referee/game/regenerate-slug/' . $game->getId(), ['token' => 'invalid']);

        self::assertResponseStatusCodeSame(400);
        self::assertSame($game->getSlug(), $this->reload(Game::class, $game->getId())->getSlug());
    }

    private function submitGameForm(string $url, int $teamId, int $roundId): void
    {
        $crawler = $this->client->request('GET', $url);
        $form = $crawler->selectButton('Enregistrer')->form();
        // Incomplete bingos are disabled options the browser would not send.
        $form->disableValidation();
        $form['game_form[team]'] = (string) $teamId;
        $form['game_form[round]'] = (string) $roundId;

        $this->client->submit($form);
    }

    public function testAdministratorCreatesAGameInTheGroupOfTheUrl(): void
    {
        $group = $this->createGroup();
        $team = $this->createTeam($group);
        $round = $this->createRound(1, 1, complete: true, group: $group);
        $otherTeam = $this->createTeam($this->createGroup());
        $this->client->loginUser($this->createUser(['ROLE_ADMIN']));

        $crawler = $this->client->request('GET', '/referee/game/add/' . $group->getId());

        self::assertSame((string) $team, $crawler->filter('#game_form_team option[value="' . $team->getId() . '"]')->text());
        self::assertSame('Round 1 Saison 1', $crawler->filter('#game_form_round option[value="' . $round->getId() . '"]')->text());
        self::assertSelectorNotExists('#game_form_team option[value="' . $otherTeam->getId() . '"]');

        $this->submitGameForm('/referee/game/add/' . $group->getId(), $team->getId(), $round->getId());

        $game = $this->em->getRepository(Game::class)->findOneBy(['team' => $team]);
        self::assertNotNull($game);
        self::assertSame($group->getId(), $game->getRefereeGroup()?->getId());
    }

    public function testAdministratorGetsA404WithoutAGroup(): void
    {
        $this->client->loginUser($this->createUser(['ROLE_ADMIN']));

        $this->client->request('GET', '/referee/game/add');

        self::assertResponseStatusCodeSame(404);
    }

    public function testRefereeGetsA404OnTheGroupOfAnotherReferee(): void
    {
        $this->client->request('GET', '/referee/game/add/' . $this->createGroup()->getId());

        self::assertResponseStatusCodeSame(404);
    }

    public function testRefereeSeesNoGroupInTheForm(): void
    {
        $this->loginAsReferee();
        $team = $this->createTeam();

        $crawler = $this->client->request('GET', '/referee/game/add');

        self::assertSame((string) $team, $crawler->filter('#game_form_team option[value="' . $team->getId() . '"]')->text());
    }

    public function testAdministratorSeesTheGamesGroupByGroup(): void
    {
        $alpha = $this->createGroup();
        $beta = $this->createGroup();
        $this->createGame($this->createRound(2, 1, complete: true, group: $alpha));
        $this->createGame($this->createRound(2, 1, complete: true, group: $beta));
        $this->client->loginUser($this->createUser(['ROLE_ADMIN']));

        $this->client->request('GET', '/referee/game');

        self::assertAnySelectorTextSame('h2', $alpha->getName());
        self::assertAnySelectorTextSame('h2', $beta->getName());
        self::assertSelectorExists('a[href="/referee/game/add/' . $alpha->getId() . '"]');
        self::assertSelectorNotExists('a[href="/referee/game/add"]');
        // Each group opens its own season 2, its latest one.
        self::assertSelectorExists('[data-season="' . $alpha->getId() . '-2"].show');
        self::assertSelectorExists('[data-season="' . $beta->getId() . '-2"].show');
    }
}
