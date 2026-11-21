<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Redirect after a form save: to the page of the saved entity, or, in demo mode
 * (docs/DEMO.md), to the list after a creation, because the request is rolled back and the
 * created entity no longer exists on the next request (an edited one still does).
 */
final readonly class SavedEntityRedirector
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        #[Autowire(env: 'bool:DEMO_MODE')]
        private bool $demoMode,
    ) {
    }

    public function redirect(string $entityRoute, int $id, string $listRoute, bool $created): RedirectResponse
    {
        if ($this->demoMode && $created) {
            return new RedirectResponse($this->urlGenerator->generate($listRoute));
        }

        return new RedirectResponse($this->urlGenerator->generate($entityRoute, ['id' => $id]));
    }
}
