<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Sets the locale of the request: the valid `locale` cookie, else the best match of
 * Accept-Language among the enabled locales, else the default one.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 20)]
final readonly class LocaleListener
{
    public const string COOKIE = 'locale';

    /**
     * @param list<string> $enabledLocales
     */
    public function __construct(
        #[Autowire(param: 'kernel.enabled_locales')]
        private array $enabledLocales,
        #[Autowire(param: 'kernel.default_locale')]
        private string $defaultLocale,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $cookie = $request->cookies->get(self::COOKIE);

        $locale = is_string($cookie) && in_array($cookie, $this->enabledLocales, true)
            ? $cookie
            : $request->getPreferredLanguage($this->enabledLocales) ?? $this->defaultLocale;

        $request->setLocale($locale);
    }
}
