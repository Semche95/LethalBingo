<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\DataFixtures\DemoAccounts;
use App\Entity\Game;
use App\Entity\GameHighlight;
use App\Entity\GameRound;
use App\Entity\User;
use DateTimeImmutable;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

class DemoModeTest extends ControllerTestCase
{
    use InteractsWithLiveComponents;

    private ?string $previousEnv = null;

    protected function tearDown(): void
    {
        parent::tearDown();

        $_ENV['DEMO_MODE'] = $_SERVER['DEMO_MODE'] = $this->previousEnv ?? 'false';
    }

    public function testNothingDemoRelatedShowsOutsideDemoMode(): void
    {
        $this->client->request('GET', '/user/login');

        self::assertSelectorNotExists('[role="status"]');
        self::assertSelectorTextNotContains('body', DemoAccounts::REFEREE_USERNAME);
    }

    public function testLoginPageShowsTheDemoBannerAndAccounts(): void
    {
        $this->enableDemoMode();

        $this->client->request('GET', '/user/login');

        self::assertSelectorTextContains('[role="status"]', 'Mode démo');
        self::assertSelectorTextContains('.login-card', DemoAccounts::REFEREE_USERNAME);
        self::assertSelectorTextContains('.login-card', DemoAccounts::ADMIN_USERNAME);
        self::assertSelectorTextContains('.login-card', DemoAccounts::PASSWORD);
    }

    public function testWhatARequestWritesIsRolledBack(): void
    {
        $this->enableDemoMode();
        $user = $this->createUser(['ROLE_REFEREE']);

        $this->client->request('GET', '/user/login');
        $this->client->submitForm('Se connecter', [
            '_username' => $user->getUsername(),
            '_password' => self::PASSWORD,
        ]);

        self::assertResponseRedirects('/referee');
        self::assertNull($this->reload(User::class, $user->getId())?->getLastLoginAt());
    }

    public function testCreatingAGameRedirectsToTheListInDemoMode(): void
    {
        $this->enableDemoMode();
        $this->loginAsReferee();
        $team = $this->createTeam();
        $round = $this->createRound(1, 1, complete: true);

        $crawler = $this->client->request('GET', '/referee/game/add');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form->disableValidation();
        $form['game_form[team]'] = (string) $team->getId();
        $form['game_form[round]'] = (string) $round->getId();
        $this->client->submit($form);

        self::assertResponseRedirects('/referee/game');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertFlash('success', 'Partie enregistrée');
    }

    public function testCreatingABingoRedirectsToTheListInDemoMode(): void
    {
        $this->enableDemoMode();
        $this->loginAsReferee();

        $crawler = $this->client->request('GET', '/referee/bingo/add');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form->disableValidation();
        $form['bingo_form[season]'] = '12';
        $form['bingo_form[round]'] = '4';
        $this->client->submit($form);

        self::assertResponseRedirects('/referee/bingo');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertFlash('success', 'Bingo enregistré');
    }

    public function testEditingAGameStillRedirectsToItsPageInDemoMode(): void
    {
        $this->enableDemoMode();
        $this->loginAsReferee();
        $game = $this->createGame();

        $crawler = $this->client->request('GET', '/referee/game/edit/' . $game->getId());
        $this->client->submit($crawler->selectButton('Enregistrer')->form());

        self::assertResponseRedirects('/referee/game/edit/' . $game->getId());
    }

    public function testChangingThePasswordKeepsTheVisitorSignedInInDemoMode(): void
    {
        $this->enableDemoMode();
        $this->loginAsReferee();

        $this->createLiveComponent('ChangePasswordForm', client: $this->client)->submitForm([
            'change_password_form' => [
                'currentPassword' => self::PASSWORD,
                'plainPassword' => ['first' => 'Another-password-42!', 'second' => 'Another-password-42!'],
            ],
        ], 'save');

        self::assertResponseRedirects('/user/profile');
        $this->client->request('GET', '/user/profile');
        self::assertResponseIsSuccessful();
        self::assertFlash('success', 'Votre mot de passe a été modifié avec succès.');
    }

    public function testLoggingOutOtherSessionsKeepsTheVisitorSignedInInDemoMode(): void
    {
        $this->enableDemoMode();
        $this->loginAsReferee();

        $token = $this->fetchToken('/user/profile', 'form[action="/user/logout-other-sessions"]');
        $this->client->request('POST', '/user/logout-other-sessions', ['token' => $token]);

        self::assertResponseRedirects('/user/profile');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertFlash('success', 'Les autres sessions ont été déconnectées.');
    }

    public function testTheNoteAndTheDeletionOfAHighlightJustMarkedSucceedInDemoMode(): void
    {
        $this->enableDemoMode();
        $this->loginAsReferee();
        $game = $this->startedGame();
        $token = $this->fetchHighlightsToken($game);

        $this->client->request('POST', '/referee/game/' . $game->getId() . '/highlight', server: ['HTTP_X_CSRF_TOKEN' => $token]);
        self::assertResponseIsSuccessful();
        $path = (string) $this->client->getCrawler()->filter('li.game-highlight')->attr('data-note-url');
        self::assertNull($this->reload(GameHighlight::class, (int) preg_replace('/\D/', '', $path)), 'The highlight is rolled back.');

        $this->postHighlightAction($path, $token, '{"note":"Fou rire"}');
        self::assertResponseStatusCodeSame(204);

        $this->postHighlightAction(str_replace('/note', '/delete', $path), $token);
        self::assertResponseStatusCodeSame(204);
    }

    public function testTheHighlightOfAnotherGroupStaysHiddenInDemoMode(): void
    {
        $this->enableDemoMode();
        $this->loginAsReferee();
        $game = $this->startedGame($this->createRound(2, 1, complete: true, group: $this->createGroup()));
        $highlight = new GameHighlight($game)->setNote('Original');
        $game->getHighlights()->add($highlight);
        $this->em->persist($highlight);
        $this->em->flush();
        $token = $this->fetchHighlightsToken($this->startedGame());

        $this->postHighlightAction('/referee/game/highlight/' . $highlight->getId() . '/note', $token, '{"note":"Hijacked"}');
        self::assertResponseStatusCodeSame(404);

        $this->postHighlightAction('/referee/game/highlight/' . $highlight->getId() . '/delete', $token);
        self::assertResponseStatusCodeSame(404);
        self::assertSame('Original', $this->reload(GameHighlight::class, $highlight->getId())->getNote());
    }

    public function testAMissingHighlightStaysANotFoundOutsideDemoMode(): void
    {
        $this->loginAsReferee();
        $token = $this->fetchHighlightsToken($this->startedGame());

        $this->postHighlightAction('/referee/game/highlight/2000000000/note', $token, '{"note":"Fou rire"}');
        self::assertResponseStatusCodeSame(404);

        $this->postHighlightAction('/referee/game/highlight/2000000000/delete', $token);
        self::assertResponseStatusCodeSame(404);
    }

    public function testASavedGameWithATeamCreatedFromItsFormShowsNoErrorInDemoMode(): void
    {
        $this->enableDemoMode();
        $this->loginAsReferee();
        $round = $this->createRound(1, 1, complete: true);

        $crawler = $this->client->request('GET', '/referee/game/add');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form->disableValidation();
        $form['game_form[team]'] = '2000000000';
        $form['game_form[round]'] = (string) $round->getId();
        $this->client->submit($form);

        self::assertResponseRedirects('/referee/game');
        $this->client->followRedirect();
        self::assertFlash('success', 'Partie enregistrée');
    }

    public function testATeamThatDoesNotExistStaysAnErrorOutsideDemoMode(): void
    {
        $this->loginAsReferee();
        $round = $this->createRound(1, 1, complete: true);

        $crawler = $this->client->request('GET', '/referee/game/add');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form->disableValidation();
        $form['game_form[team]'] = '2000000000';
        $form['game_form[round]'] = (string) $round->getId();
        $this->client->submit($form);

        self::assertResponseIsUnprocessable();
    }

    public function testTheRememberMeCookieStaysValidAfterLoggingOutOtherSessionsInDemoMode(): void
    {
        $this->enableDemoMode();
        $user = $this->createUser(['ROLE_REFEREE']);
        $this->loginWithRememberMe($user);

        $token = $this->fetchToken('/user/profile', 'form[action="/user/logout-other-sessions"]');
        $this->client->request('POST', '/user/logout-other-sessions', ['token' => $token]);
        self::assertResponseRedirects('/user/profile');

        $this->assertRememberMeCookieStillSignsIn();
    }

    public function testTheRememberMeCookieStaysValidAfterChangingThePasswordInDemoMode(): void
    {
        $this->enableDemoMode();
        $user = $this->createUser(['ROLE_REFEREE']);
        $this->loginWithRememberMe($user);

        $this->createLiveComponent('ChangePasswordForm', client: $this->client)->submitForm([
            'change_password_form' => [
                'currentPassword' => self::PASSWORD,
                'plainPassword' => ['first' => 'Another-password-42!', 'second' => 'Another-password-42!'],
            ],
        ], 'save');
        self::assertResponseRedirects('/user/profile');

        $this->assertRememberMeCookieStillSignsIn();
    }

    private function startedGame(?GameRound $round = null): Game
    {
        $game = $this->createGame($round)->resetTimer(new DateTimeImmutable('-12 minutes'), new DateTimeImmutable('+48 minutes'));
        $this->em->flush();

        return $game;
    }

    private function fetchHighlightsToken(Game $game): string
    {
        $this->client->request('GET', '/csrf-tokens', ['ids' => ['game-highlights-' . $game->getId()]]);

        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['game-highlights-' . $game->getId()];
    }

    private function postHighlightAction(string $url, string $token, ?string $content = null): void
    {
        $this->client->request('POST', $url, server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $token], content: $content);
    }

    private function loginWithRememberMe(User $user): void
    {
        $this->client->request('GET', '/user/login');
        $this->client->submitForm('Se connecter', [
            '_username' => $user->getUsername(),
            '_password' => self::PASSWORD,
            '_remember_me' => true,
        ]);
        self::assertNotNull($this->client->getCookieJar()->get('REMEMBERME'), 'The login sets the remember-me cookie.');
        // Seen by the session: the profile page keeps the remembered state.
        $this->client->request('GET', '/user/profile');
        self::assertResponseIsSuccessful();
    }

    /**
     * The session is gone, only the remember-me cookie is left: it must still sign the visitor in.
     */
    private function assertRememberMeCookieStillSignsIn(): void
    {
        $this->client->getCookieJar()->expire('MOCKSESSID');
        $this->client->request('GET', '/user/profile');

        self::assertResponseIsSuccessful();
    }

    private function enableDemoMode(): void
    {
        $this->previousEnv = $_ENV['DEMO_MODE'] ?? null;
        $_ENV['DEMO_MODE'] = $_SERVER['DEMO_MODE'] = 'true';
    }
}
