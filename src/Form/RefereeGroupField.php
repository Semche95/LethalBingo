<?php

declare(strict_types=1);

namespace App\Form;

use App\Service\CurrentRefereeGroup;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * Group of what a form creates or edits: a referee's own group, set without a
 * field; an administrator picks it in a field, locked when the object must stay
 * in its group.
 */
final readonly class RefereeGroupField
{
    public function __construct(private CurrentRefereeGroup $currentGroup)
    {
    }

    /**
     * @param FormBuilderInterface<mixed> $builder
     * @param string                      $lockedHelp translation key explaining why the group is locked
     */
    public function add(FormBuilderInterface $builder, bool $locked, string $lockedHelp): void
    {
        $builder->addEventSubscriber(new DefaultRefereeGroupSubscriber($this->currentGroup));
        if (!$this->currentGroup->isAdmin()) {
            return;
        }

        $builder->add('refereeGroup', RefereeGroupType::class, [
            'disabled' => $locked,
            'help' => $locked ? $lockedHelp : null,
        ]);
    }
}
