<?php

declare(strict_types=1);

namespace App\Tests\EventListener;

use App\Entity\BingoSquare;
use App\Entity\GameHighlight;
use App\Entity\RefereeGroup;
use App\Entity\Team;
use App\Entity\TeamMember;
use App\Entity\User;
use App\Tests\Controller\ControllerTestCase;
use DateTimeImmutable;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;

/**
 * What a referee sees and changes stops at the border of the group.
 */
class RefereeGroupFilterListenerTest extends ControllerTestCase
{
    use InteractsWithLiveComponents;

    private RefereeGroup $own;
    private RefereeGroup $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->own = $this->createGroup();
        $this->other = $this->createGroup();
        $this->loginAsReferee($this->own);
    }

    public function testTheTeamListHoldsOnlyTheTeamsOfTheGroup(): void
    {
        $ownTeam = $this->createTeam($this->own);
        $otherTeam = $this->createTeam($this->other);

        $this->client->request('GET', '/referee/team');
        $content = (string) $this->client->getResponse()->getContent();

        self::assertResponseIsSuccessful();
        self::assertStringContainsString($ownTeam->getName(), $content);
        self::assertStringNotContainsString($otherTeam->getName(), $content);
    }

    public function testATeamOfAnotherGroupIsNotFoundById(): void
    {
        $team = $this->createTeam($this->other);

        $this->em->clear(); // the request must load what it asks for, as in production
        $this->client->request('GET', '/referee/team/edit/' . $team->getId(), server: ['HTTP_X_FRAGMENT_REQUEST' => '1']);
        self::assertResponseStatusCodeSame(404);

        // The list only opens the modal of a team it finds: nothing of this one is shown.
        $this->client->request('GET', '/referee/team/' . $team->getId());
        self::assertStringNotContainsString($team->getName(), (string) $this->client->getResponse()->getContent());
    }

    public function testATeamOfAnotherGroupCannotBeDeleted(): void
    {
        $ownTeam = $this->createTeam($this->own);
        $team = $this->createTeam($this->other);
        $crawler = $this->client->request('GET', '/referee/team/edit/' . $ownTeam->getId(), server: ['HTTP_X_FRAGMENT_REQUEST' => '1']);
        $token = (string) $crawler->filter('#delete-team-modal input[name="token"]')->attr('value');

        $this->em->clear(); // the request must load what it asks for, as in production
        $this->client->request('POST', '/referee/team/delete/' . $team->getId(), ['token' => $token]);

        self::assertResponseStatusCodeSame(404);
        self::assertNotNull($this->reload(Team::class, $team->getId()));
    }

    public function testABingoOfAnotherGroupIsNotFoundById(): void
    {
        $round = $this->createRound(1, 1, group: $this->other);

        $this->em->clear(); // the request must load what it asks for, as in production
        $this->client->request('GET', '/referee/bingo/edit/' . $round->getId());

        self::assertResponseStatusCodeSame(404);
    }

    public function testTheBingoListHoldsOnlyTheBingosOfTheGroup(): void
    {
        $this->createRound(7, 1, group: $this->own);
        $this->createRound(8, 1, group: $this->other);

        $this->client->request('GET', '/referee/bingo');

        self::assertSelectorTextContains('body', 'Season 7');
        self::assertSelectorTextNotContains('body', 'Saison 8');
    }

    public function testAGameOfAnotherGroupIsNotFoundById(): void
    {
        $game = $this->createGame($this->createRound(1, 1, complete: true, group: $this->other));

        $this->em->clear(); // the request must load what it asks for, as in production
        $this->client->request('GET', '/referee/game/edit/' . $game->getId());
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/referee/game/play/' . $game->getId());
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/game/' . $game->getSlug());
        self::assertResponseStatusCodeSame(404);
    }

    public function testTheGameFormOffersOnlyTheTeamsAndBingosOfTheGroup(): void
    {
        $ownTeam = $this->createTeam($this->own);
        $otherTeam = $this->createTeam($this->other);
        $ownRound = $this->createRound(1, 1, complete: true, group: $this->own);
        $otherRound = $this->createRound(2, 1, complete: true, group: $this->other);

        $crawler = $this->client->request('GET', '/referee/game/add');

        self::assertSelectorExists('option[value="' . $ownTeam->getId() . '"]');
        self::assertSelectorExists('option[value="' . $ownRound->getId() . '"]');
        self::assertCount(0, $crawler->filter('option[value="' . $otherTeam->getId() . '"]'));
        self::assertCount(0, $crawler->filter('option[value="' . $otherRound->getId() . '"]'));
    }

    public function testARuleOfAnotherGroupIsNotFoundById(): void
    {
        $rule = $this->createFreeRule(group: $this->other);

        $this->em->clear(); // the request must load what it asks for, as in production
        $this->client->request('GET', '/referee/rule/edit/' . $rule->getId(), server: ['HTTP_X_FRAGMENT_REQUEST' => '1']);

        self::assertResponseStatusCodeSame(404);
    }

    public function testTheRuleListHoldsOnlyTheRulesOfTheGroup(): void
    {
        $this->createFreeRule('Own measure', group: $this->own);
        $this->createFreeRule('Other measure', group: $this->other);

        $this->client->request('GET', '/referee/rule');

        self::assertSelectorTextContains('table', 'Own measure');
        self::assertSelectorTextNotContains('table', 'Other measure');
    }

    public function testACreatedTeamBelongsToTheGroupOfTheReferee(): void
    {
        $component = $this->createTeamFormComponent();

        $component->submitForm(['team_form' => ['name' => 'Fresh team', 'members' => [['name' => 'Alice', 'captain' => '1']]]], 'save');

        $team = $this->em->getRepository(Team::class)->findOneBy(['name' => 'Fresh team']);
        self::assertSame($this->own->getId(), $team->getRefereeGroup()->getId());
    }

    public function testAnAdministratorMustPickTheGroupOfANewTeam(): void
    {
        $this->client->loginUser($this->createUser(['ROLE_ADMIN']));
        $member = ['name' => 'Alice', 'captain' => '1'];

        try {
            $this->createTeamFormComponent()->submitForm(['team_form' => ['name' => 'Groupless team', 'members' => [$member]]], 'save');
            self::fail('A team without group must be rejected.');
        } catch (UnprocessableEntityHttpException) {
        }
        $this->createTeamFormComponent()->submitForm(['team_form' => ['name' => 'Picked team', 'refereeGroup' => (string) $this->other->getId(), 'members' => [$member]]], 'save');

        self::assertNull($this->em->getRepository(Team::class)->findOneBy(['name' => 'Groupless team']));
        self::assertSame($this->other->getId(), $this->em->getRepository(Team::class)->findOneBy(['name' => 'Picked team'])->getRefereeGroup()->getId());
    }

    public function testTheFilterEndsWithTheRequest(): void
    {
        $team = $this->createTeam($this->other);

        $this->client->request('GET', '/referee/team');

        self::assertNotNull($this->em->find(Team::class, $team->getId()));
    }

    public function testAnotherGroupRefereeIsNotFoundById(): void
    {
        $other = $this->createUser(['ROLE_REFEREE'], $this->other);
        $this->client->request('GET', '/referee');

        self::assertResponseIsSuccessful();
        $this->em->getFilters()->enable('referee_group')->setParameter('group_id', $this->own->getId(), 'integer');
        $this->em->clear();
        try {
            self::assertNull($this->em->find(User::class, $other->getId()));
        } finally {
            $this->em->getFilters()->disable('referee_group');
        }
    }

    public function testAnAdministratorSeesEveryGroup(): void
    {
        $ownTeam = $this->createTeam($this->own);
        $otherTeam = $this->createTeam($this->other);
        $otherRound = $this->createRound(9, 1, group: $this->other);
        $this->client->loginUser($this->createUser(['ROLE_ADMIN']));

        $this->client->request('GET', '/referee/team');
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString($ownTeam->getName(), $content);
        self::assertStringContainsString($otherTeam->getName(), $content);

        $this->client->request('GET', '/referee/bingo/edit/' . $otherRound->getId());
        self::assertResponseIsSuccessful();
    }

    public function testTheHighlightOfAGameOfAnotherGroupCannotBeChanged(): void
    {
        $game = $this->createGame($this->createRound(1, 1, complete: true, group: $this->other))
            ->resetTimer(new DateTimeImmutable('-12 minutes'), new DateTimeImmutable('+48 minutes'));
        $highlight = new GameHighlight($game)->setNote('Original');
        $game->getHighlights()->add($highlight);
        $this->em->persist($highlight);
        $this->em->flush();
        $highlightId = $highlight->getId();

        // Any token id can be asked for: the guard is the group, not the token.
        $this->client->request('GET', '/csrf-tokens', ['ids' => ['game-highlights-' . $game->getId()]]);
        $token = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR)['game-highlights-' . $game->getId()];
        $this->em->clear(); // the request must load what it asks for, as in production

        $server = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $token];
        $this->client->request('POST', '/referee/game/highlight/' . $highlightId . '/note', server: $server, content: '{"note":"Hijacked"}');
        self::assertResponseStatusCodeSame(404);
        self::assertSame('Original', $this->reload(GameHighlight::class, $highlightId)->getNote());

        $this->client->request('POST', '/referee/game/highlight/' . $highlightId . '/delete', server: $server);
        self::assertResponseStatusCodeSame(404);
        self::assertNotNull($this->reload(GameHighlight::class, $highlightId));

        $this->client->request('POST', '/referee/game/' . $game->getId() . '/highlight', server: $server);
        self::assertResponseStatusCodeSame(404);
    }

    public function testASquareOfABingoOfAnotherGroupCannotBeEditedThroughOwnBingo(): void
    {
        $ownRound = $this->createRound(1, 1, complete: true, group: $this->own);
        $otherSquare = $this->createRound(2, 1, complete: true, group: $this->other)->getBingoSquares()->first();
        $otherSquareId = $otherSquare->getId();
        $label = $otherSquare->getLabel();
        $square = $ownRound->getBingoSquares()->first();
        $url = '/referee/bingo/edit/' . $ownRound->getId();
        $this->em->clear();

        $crawler = $this->client->request('GET', $url);
        $this->client->request('POST', $url, ['bingo_form' => [
            'season' => '1',
            'round' => '1',
            'squares' => [$square->getRow() => [$square->getCol() => [
                'id' => (string) $otherSquareId,
                'label' => 'Forged label',
                'category' => '',
                'visible' => '0',
            ]]],
            '_token' => $crawler->filter('input[name="bingo_form[_token]"]')->attr('value'),
        ]]);

        self::assertResponseStatusCodeSame(404);
        self::assertSame($label, $this->reload(BingoSquare::class, $otherSquareId)->getLabel());
    }

    private function createTeamFormComponent(): TestLiveComponent
    {
        return $this->createLiveComponent('TeamForm', ['team' => new Team()->addMember(new TeamMember()->setCaptain(true)), 'mode' => 'add'], $this->client);
    }
}
