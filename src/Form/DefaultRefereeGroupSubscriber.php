<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\RefereeGroupOwnerInterface;
use App\Service\CurrentRefereeGroup;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;

/**
 * Puts what a referee creates in the referee's own group, whatever builds the
 * form data (a controller, or the Live Component, which instantiates it).
 * An administrator picks the group in the form.
 */
final readonly class DefaultRefereeGroupSubscriber implements EventSubscriberInterface
{
    public function __construct(private CurrentRefereeGroup $currentGroup)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [FormEvents::PRE_SET_DATA => 'onPreSetData'];
    }

    public function onPreSetData(FormEvent $event): void
    {
        $data = $event->getData();
        if (!$data instanceof RefereeGroupOwnerInterface || $data->getRefereeGroup() !== null) {
            return;
        }

        $data->setRefereeGroup($this->currentGroup->get());
    }
}
