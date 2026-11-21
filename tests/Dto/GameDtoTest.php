<?php

declare(strict_types=1);

namespace App\Tests\Dto;

use App\Dto\GameDto;
use App\Entity\BingoSquare;
use App\Entity\GameRound;
use App\Entity\RefereeGroup;
use App\Entity\Team;
use App\Repository\GameRepository;
use App\Validator\UniqueTeamRoundValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\ConstraintValidatorFactory;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class GameDtoTest extends TestCase
{
    private ValidatorInterface $validator;

    protected function setUp(): void
    {
        $this->validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->setConstraintValidatorFactory(new ConstraintValidatorFactory([
                UniqueTeamRoundValidator::class => new UniqueTeamRoundValidator($this->createStub(GameRepository::class)),
            ]))
            ->getValidator();
    }

    public function testTeamAndRoundMustBeOfTheSameGroup(): void
    {
        $round = $this->createRound(complete: true)->setRefereeGroup(new RefereeGroup());
        $team = new Team()->setRefereeGroup(new RefereeGroup());

        $violations = $this->validator->validate(new GameDto(team: $team, round: $round));

        $this->assertCount(1, $violations);
        $this->assertSame('round', $violations->get(0)->getPropertyPath());
    }

    public function testValidDtoHasNoViolations(): void
    {
        $dto = new GameDto(team: new Team(), round: $this->createRound(complete: true));

        $violations = $this->validator->validate($dto);

        $this->assertCount(0, $violations);
    }

    public function testNullTeamAndRoundAreRejected(): void
    {
        $dto = new GameDto();

        $violations = $this->validator->validate($dto);

        $messages = [];
        foreach ($violations as $violation) {
            $messages[$violation->getPropertyPath()] = $violation->getMessage();
        }
        $this->assertSame([
            'team' => 'game.team_required',
            'round' => 'game.round_required',
        ], $messages);
    }

    public function testIncompleteRoundIsRejected(): void
    {
        $dto = new GameDto(team: new Team(), round: $this->createRound(complete: false));

        $violations = $this->validator->validate($dto);

        $this->assertCount(1, $violations);
        $this->assertSame('round', $violations[0]->getPropertyPath());
        $this->assertSame(
            'game.round_incomplete',
            $violations[0]->getMessage(),
        );
    }

    public function testCountdownDurationAddsHoursAndMinutes(): void
    {
        $this->assertSame(5400, new GameDto()->getCountdownDurationSeconds());
        $this->assertSame(2700, new GameDto(countdownHours: 0, countdownMinutes: 45)->getCountdownDurationSeconds());
        $this->assertSame(7200, new GameDto(countdownHours: 2, countdownMinutes: null)->getCountdownDurationSeconds());
    }

    /**
     * @param array<string, string> $expected
     */
    #[DataProvider('provideInvalidCountdownDurations')]
    public function testInvalidCountdownDurationIsRejected(?int $hours, ?int $minutes, array $expected): void
    {
        $dto = new GameDto(team: new Team(), round: $this->createRound(complete: true), countdownHours: $hours, countdownMinutes: $minutes);

        $messages = [];
        foreach ($this->validator->validate($dto) as $violation) {
            $messages[$violation->getPropertyPath()] = $violation->getMessage();
        }
        $this->assertSame($expected, $messages);
    }

    /**
     * @return array<string, array{int|null, int|null, array<string, string>}>
     */
    public static function provideInvalidCountdownDurations(): array
    {
        return [
            'zero' => [0, 0, ['countdownHours' => 'game.duration_positive']],
            'both empty' => [null, null, ['countdownHours' => 'game.duration_positive']],
            'hours above the maximum' => [100, 0, ['countdownHours' => 'game.hours_range']],
            'negative hours' => [-1, 30, ['countdownHours' => 'game.hours_range']],
            'minutes above 59' => [1, 60, ['countdownMinutes' => 'game.minutes_range']],
        ];
    }

    public function testMaximumCountdownDurationIsAccepted(): void
    {
        $dto = new GameDto(team: new Team(), round: $this->createRound(complete: true), countdownHours: 99, countdownMinutes: 59);

        $this->assertCount(0, $this->validator->validate($dto));
    }

    public function testCountdownDurationIsIgnoredWithoutCountdown(): void
    {
        $dto = new GameDto(team: new Team(), round: $this->createRound(complete: true), hasCountdown: false, countdownHours: 0, countdownMinutes: 99);

        $this->assertCount(0, $this->validator->validate($dto));
    }

    private function createRound(bool $complete): GameRound
    {
        $round = new GameRound()->setSeason(1)->setNumber(1);
        if (!$complete) {
            return $round;
        }
        for ($row = 1; $row <= GameRound::MAX_ROWS; ++$row) {
            for ($col = 1; $col <= GameRound::MAX_COLS; ++$col) {
                $round->addBingoSquare(new BingoSquare()->setRow($row)->setCol($col));
            }
        }

        return $round;
    }
}
