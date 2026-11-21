<?php

declare(strict_types=1);

namespace App\Entity;

/**
 * Measures the application computes from the grid of a game: their rules are
 * predefined, the referee only changes their coefficient.
 */
enum ComputedMeasure: string
{
    case ValidatedSquares = 'validated_squares';
    case FourSquareLines = 'four_square_lines';
    case FiveSquareLines = 'five_square_lines';

    /** Translation key of the name of the measure */
    public function translationKey(): string
    {
        return match ($this) {
            self::ValidatedSquares => 'rule.computed_measure.validated_squares',
            self::FourSquareLines => 'rule.computed_measure.four_square_lines',
            self::FiveSquareLines => 'rule.computed_measure.five_square_lines',
        };
    }
}
