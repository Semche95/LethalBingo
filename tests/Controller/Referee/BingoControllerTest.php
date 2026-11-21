<?php

declare(strict_types=1);

namespace App\Tests\Controller\Referee;

use App\Entity\BingoSquareCategory;
use App\Entity\GameRound;
use App\Entity\Rule;
use App\Service\GameService;
use App\Tests\Controller\ControllerTestCase;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\DomCrawler\Field\ChoiceFormField;

class BingoControllerTest extends ControllerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->loginAsReferee();
    }

    public function testCreatesABingo(): void
    {
        $categoryId = $this->em->getRepository(BingoSquareCategory::class)->findOneBy([])->getId();

        $this->submitBingoForm('/referee/bingo/add', 12, 4, [
            '[1][1][label]' => 'Kill a Bracken',
            '[1][1][category]' => (string) $categoryId,
        ]);

        $round = $this->findRound(12, 4);
        self::assertNotNull($round);
        self::assertResponseRedirects('/referee/bingo/edit/' . $round->getId());
        self::assertCount(GameRound::EXPECTED_SQUARES, $round->getBingoSquares());
        $square = $round->getBingoSquares()->findFirst(static fn (int $key, $square): bool => $square->getRow() === 1 && $square->getCol() === 1);
        self::assertSame('Kill a Bracken', $square->getLabel());
        self::assertSame($categoryId, $square->getCategory()->getId());
        self::assertFalse($square->isVisible());
        $visibleSquare = $round->getBingoSquares()->findFirst(static fn (int $key, $square): bool => $square->getRow() === 1 && $square->getCol() === 3);
        self::assertTrue($visibleSquare->isVisible());
        self::assertNull($visibleSquare->getCategory());
    }

    public function testRejectsDuplicateLabels(): void
    {
        $this->submitBingoForm('/referee/bingo/add', 12, 4, [
            '[1][1][label]' => 'Same label',
            '[2][3][label]' => 'Same label',
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.alert-danger', 'Des labels sont dupliqués dans le bingo.');
        self::assertNull($this->findRound(12, 4));
    }

    public function testRejectsAnEmptySeasonAndRound(): void
    {
        $crawler = $this->client->request('GET', '/referee/bingo/add');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form->disableValidation();
        $form['bingo_form[season]'] = '';
        $form['bingo_form[round]'] = '';

        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertAnySelectorTextContains('.invalid-feedback', 'Veuillez saisir une saison.');
        self::assertAnySelectorTextContains('.invalid-feedback', 'Veuillez saisir un numéro de round.');
    }

    public function testEditPageRunsAFixedNumberOfQueries(): void
    {
        $round = $this->createRound(12, 4, complete: true);

        $this->countNextRequestQueries();
        $this->client->request('GET', '/referee/bingo/edit/' . $round->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(GameRound::EXPECTED_SQUARES, '#bingo-form select');
        // user, round with its squares, its rules, the rules to choose from, categories shared by the 25 selectors, games blocking the deletion
        $this->assertQueryCountAtMost(6);
    }

    public function testEditsABingo(): void
    {
        $round = $this->createRound(12, 4, complete: true);

        $this->submitBingoForm('/referee/bingo/edit/' . $round->getId(), 13, 5, [
            '[1][1][label]' => 'Renamed square',
        ]);

        self::assertResponseRedirects('/referee/bingo/edit/' . $round->getId());
        $reloaded = $this->reload(GameRound::class, $round->getId());
        self::assertSame(13, $reloaded->getSeason());
        self::assertSame(5, $reloaded->getNumber());
        self::assertCount(GameRound::EXPECTED_SQUARES, $reloaded->getBingoSquares());
        self::assertContains('Renamed square', $reloaded->getBingoSquares()->map(static fn ($square) => $square->getLabel())->toArray());
    }

    /**
     * @return iterable<string, array{string, ?string, ?string}>
     */
    public static function startedGameProvider(): iterable
    {
        yield 'in progress' => ['-5 minutes', '+55 minutes', null];
        yield 'time up' => ['-2 hours', '-1 hour', null];
        yield 'finished' => ['-1 hour', null, '-5 minutes'];
    }

    #[DataProvider('startedGameProvider')]
    public function testAForgedEditOfABingoWithAStartedGameChangesNothing(string $startedAt, ?string $countdownZeroAt, ?string $finishedAt): void
    {
        $rule = $this->createFreeRule('Forged measure');
        $round = $this->createRound(12, 4, complete: true);
        $game = $this->createGame($round)->resetTimer(new DateTimeImmutable($startedAt), $countdownZeroAt !== null ? new DateTimeImmutable($countdownZeroAt) : null);
        if ($finishedAt !== null) {
            $game->setFinishedAt(new DateTimeImmutable($finishedAt));
        }
        $this->em->flush();
        $url = '/referee/bingo/edit/' . $round->getId();
        $square = $round->getBingoSquares()->first();
        $this->em->clear();

        $crawler = $this->client->request('GET', $url);
        $this->client->request('POST', $url, ['bingo_form' => [
            'season' => '13',
            'round' => '5',
            'rules' => [(string) $rule->getId()],
            'squares' => [$square->getRow() => [$square->getCol() => [
                'id' => (string) $square->getId(),
                'label' => 'Forged label',
                'category' => '',
                'visible' => '0',
            ]]],
            '_token' => $crawler->filter('input[name="bingo_form[_token]"]')->attr('value'),
        ]]);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.alert-info', 'Ce bingo est utilisé par une partie en cours ou terminée');
        self::assertSelectorExists('#bingo-form fieldset[disabled]');
        self::assertSelectorNotExists('.card-footer button[type="submit"]');
        $reloaded = $this->reload(GameRound::class, $round->getId());
        self::assertSame(12, $reloaded->getSeason());
        self::assertSame(4, $reloaded->getNumber());
        self::assertCount(0, $reloaded->getRules());
        self::assertNotContains('Forged label', $reloaded->getBingoSquares()->map(static fn ($square) => $square->getLabel())->toArray());
    }

    public function testEditsABingoWhoseGameIsNotStarted(): void
    {
        $round = $this->createRound(12, 4, complete: true);
        $this->createGame($round);
        $this->em->clear();

        $this->submitBingoForm('/referee/bingo/edit/' . $round->getId(), 13, 5, []);

        self::assertResponseRedirects('/referee/bingo/edit/' . $round->getId());
        self::assertSame(13, $this->reload(GameRound::class, $round->getId())->getSeason());
    }

    public function testTheResetUnlocksTheBingo(): void
    {
        $round = $this->createRound(12, 4, complete: true);
        $game = $this->createGame($round)->setStartedAt(new DateTimeImmutable('-5 minutes'));
        $this->em->flush();
        self::getContainer()->get(GameService::class)->reset($game);
        $this->em->clear();

        $this->submitBingoForm('/referee/bingo/edit/' . $round->getId(), 13, 5, []);

        self::assertResponseRedirects('/referee/bingo/edit/' . $round->getId());
        self::assertSame(13, $this->reload(GameRound::class, $round->getId())->getSeason());
    }

    public function testEditPageChecksTheRulesOfTheRound(): void
    {
        $appliedRule = $this->createFreeRule('Applied measure');
        $otherRule = $this->createFreeRule('Other measure');
        $round = $this->createRound(12, 4);
        $round->addRule($appliedRule);
        $this->em->flush();

        $this->client->request('GET', '/referee/bingo/edit/' . $round->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorExists(sprintf('input[name="bingo_form[rules][]"][value="%d"]:checked', $appliedRule->getId()));
        self::assertSelectorNotExists(sprintf('input[name="bingo_form[rules][]"][value="%d"]:checked', $otherRule->getId()));
    }

    public function testSavesTheRulesChosenForTheRound(): void
    {
        $removedRule = $this->createFreeRule('Removed measure');
        $addedRule = $this->createFreeRule('Added measure');
        $round = $this->createRound(12, 4, complete: true);
        $round->addRule($removedRule);
        $this->em->flush();

        $crawler = $this->client->request('GET', '/referee/bingo/edit/' . $round->getId());
        $form = $crawler->selectButton('Enregistrer')->form();
        $checkboxes = $form['bingo_form[rules]'];
        self::assertIsArray($checkboxes);
        foreach ($checkboxes as $checkbox) {
            self::assertInstanceOf(ChoiceFormField::class, $checkbox);
            $checkbox->availableOptionValues() === [(string) $addedRule->getId()] ? $checkbox->tick() : $checkbox->untick();
        }
        $this->client->submit($form);

        self::assertResponseRedirects('/referee/bingo/edit/' . $round->getId());
        $reloaded = $this->reload(GameRound::class, $round->getId());
        self::assertSame([$addedRule->getId()], $reloaded->getRules()->map(static fn (Rule $rule): ?int => $rule->getId())->getValues());
    }

    public function testAddsTheNextRoundOfASeason(): void
    {
        $this->createRound(12, 1);
        $this->createRound(12, 2);
        $token = $this->fetchToken('/referee/bingo', 'form[action="/referee/bingo/add-round/12"]');

        $this->client->request('POST', '/referee/bingo/add-round/12', ['token' => $token]);

        self::assertResponseRedirects('/referee/bingo');
        self::assertNotNull($this->findRound(12, 3));
        $this->client->followRedirect();
        self::assertFlash('success', 'Round 3 de la saison 12 créé');
    }

    public function testAddsANewSeasonStartingAtRoundOne(): void
    {
        $this->createRound(12, 1);
        $token = $this->fetchToken('/referee/bingo', 'form[action="/referee/bingo/add-season"]');

        $this->client->request('POST', '/referee/bingo/add-season', ['token' => $token]);

        self::assertResponseRedirects('/referee/bingo');
        self::assertNotNull($this->findRound(13, 1));
        $this->client->followRedirect();
        self::assertFlash('success', 'Saison 13 créée (round 1)');
    }

    #[DataProvider('creationUrlsProvider')]
    public function testCreationWithAnInvalidTokenIsRejected(string $url): void
    {
        $this->createRound(12, 1);

        $this->client->request('POST', $url, ['token' => 'invalid']);

        self::assertResponseStatusCodeSame(400);
        self::assertNull($this->findRound(12, 2));
        self::assertNull($this->findRound(13, 1));
    }

    #[DataProvider('creationUrlsProvider')]
    public function testCreationThroughASimpleLinkIsRefused(string $url): void
    {
        $this->createRound(12, 1);

        $this->client->request('GET', $url);

        self::assertResponseStatusCodeSame(405);
        self::assertNull($this->findRound(12, 2));
        self::assertNull($this->findRound(13, 1));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function creationUrlsProvider(): iterable
    {
        yield 'new round' => ['/referee/bingo/add-round/12'];
        yield 'new season' => ['/referee/bingo/add-season'];
    }

    public function testFillsTheMissingRoundsOfASeason(): void
    {
        $this->createRound(12, 1);
        $this->createRound(12, 4);
        $token = $this->fetchToken('/referee/bingo', 'form[action="/referee/bingo/fill-gaps/12"]');

        $this->client->request('POST', '/referee/bingo/fill-gaps/12', ['token' => $token]);

        self::assertResponseRedirects('/referee/bingo');
        self::assertNotNull($this->findRound(12, 2));
        self::assertNotNull($this->findRound(12, 3));
    }

    public function testFillGapsWithAnInvalidTokenIsRejected(): void
    {
        $this->createRound(12, 1);
        $this->createRound(12, 3);

        $this->client->request('POST', '/referee/bingo/fill-gaps/12', ['token' => 'invalid']);

        self::assertResponseStatusCodeSame(400);
        self::assertNull($this->findRound(12, 2));
    }

    public function testDeletesABingo(): void
    {
        $round = $this->createRound(12, 4, complete: true);
        $roundId = $round->getId();
        $token = $this->fetchToken('/referee/bingo/edit/' . $roundId, '#delete-bingo-modal');

        $this->client->request('POST', '/referee/bingo/delete/' . $roundId, ['token' => $token]);

        self::assertResponseRedirects('/referee/bingo');
        self::assertNull($this->reload(GameRound::class, $roundId));
    }

    public function testRefusesToDeleteABingoWithGames(): void
    {
        $roundId = $this->createGame()->getRound()->getId();
        $token = $this->fetchToken('/referee/bingo/edit/' . $roundId, '#delete-bingo-modal');

        $this->client->request('POST', '/referee/bingo/delete/' . $roundId, ['token' => $token]);

        self::assertResponseRedirects('/referee/bingo/edit/' . $roundId);
        self::assertNotNull($this->reload(GameRound::class, $roundId));
        $this->client->followRedirect();
        self::assertFlash('error', 'Impossible de supprimer un bingo qui a des parties');
    }

    public function testDeleteWithAnInvalidTokenIsRejected(): void
    {
        $round = $this->createRound(12, 4);

        $this->client->request('POST', '/referee/bingo/delete/' . $round->getId(), ['token' => 'invalid']);

        self::assertResponseStatusCodeSame(400);
        self::assertNotNull($this->reload(GameRound::class, $round->getId()));
    }

    /**
     * @param array<string, string> $squares values keyed by their path under bingo_form[squares]
     */
    private function submitBingoForm(string $url, int $season, int $round, array $squares): void
    {
        $crawler = $this->client->request('GET', $url);
        $form = $crawler->selectButton('Enregistrer')->form();
        $form->disableValidation();
        $form['bingo_form[season]'] = (string) $season;
        $form['bingo_form[round]'] = (string) $round;
        foreach ($squares as $path => $value) {
            $form['bingo_form[squares]' . $path] = $value;
        }

        $this->client->submit($form);
    }

    public function testAdministratorGetsTheRulesTaggedWithTheirGroup(): void
    {
        $group = $this->createGroup();
        $rule = $this->createFreeRule('Tagged measure', group: $group);
        $this->client->loginUser($this->createUser(['ROLE_ADMIN']));

        $crawler = $this->client->request('GET', '/referee/bingo/add');

        $input = $crawler->filter('input[name="bingo_form[rules][]"][value="' . $rule->getId() . '"]');
        self::assertSame((string) $group->getId(), $input->attr('data-group-id'));
        self::assertSame('Tagged measure', trim($input->closest('label')->filter('.form-selectgroup-label')->getNode(0)->firstChild->textContent));
    }

    private function findRound(int $season, int $number): ?GameRound
    {
        $this->em->clear();

        return $this->em->getRepository(GameRound::class)->findOneBy(['season' => $season, 'number' => $number]);
    }
}
