<?php

declare(strict_types=1);

namespace App\Twig;

use App\Entity\Rule;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Display name of a scoring rule: the name typed by the referee, or the translated
 * name of the measure the application computes.
 */
final class RuleLabelExtension extends AbstractExtension
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('rule_label', $this->label(...)),
        ];
    }

    public function label(Rule $rule): string
    {
        $computedMeasure = $rule->getComputedMeasure();

        return $computedMeasure !== null ? $this->translator->trans($computedMeasure->translationKey()) : (string) $rule->getMeasure();
    }
}
