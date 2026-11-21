<?php

declare(strict_types=1);

namespace App\DataFixtures;

use LogicException;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Sets the language of the fixtures from the `--group` option of
 * `doctrine:fixtures:load` (`default-fr`, `demo-en`...).
 */
final readonly class FixtureLanguageListener
{
    public function __construct(private FixtureLanguageContext $context)
    {
    }

    #[AsEventListener(event: ConsoleEvents::COMMAND)]
    public function onCommand(ConsoleCommandEvent $event): void
    {
        if ($event->getCommand()?->getName() !== 'doctrine:fixtures:load') {
            return;
        }

        $languages = [];
        foreach ((array) $event->getInput()->getOption('group') as $group) {
            $language = FixtureLanguage::fromGroup((string) $group);
            if ($language !== null) {
                $languages[$language->value] = $language;
            }
        }

        if (count($languages) > 1) {
            throw new LogicException('Load the fixtures of one language at a time.');
        }
        if ($languages !== []) {
            $this->context->set(reset($languages));
        }
    }
}
