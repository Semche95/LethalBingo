<?php

declare(strict_types=1);

namespace App\LiveComponent;

use App\Entity\Game;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\UX\LiveComponent\Hydration\HydrationExtensionInterface;
use Symfony\UX\LiveComponent\LiveComponentBundle;

/**
 * Binds every Live Component `Game` prop to the link the page was rendered
 * with: the slug travels in the signed state, and once the link has been
 * regenerated, a page opened with the old one is refused (404) instead of
 * receiving the new link or fresh game data. Referees are never refused.
 *
 * Declared before the Doctrine extension, which would otherwise hydrate
 * `Game` from its bare identifier.
 */
#[AutoconfigureTag(LiveComponentBundle::HYDRATION_EXTENSION_TAG, ['priority' => 100])]
final readonly class GameLinkHydrationExtension implements HydrationExtensionInterface
{
    public function __construct(
        private EntityManagerInterface $em,
        private AuthorizationCheckerInterface $authorizationChecker,
    ) {
    }

    public function supports(string $className): bool
    {
        return $className === Game::class;
    }

    public function hydrate(mixed $value, string $className): ?object
    {
        // Non persisted game (empty state) or nothing
        if (!$value) {
            return \is_array($value) ? new Game() : null;
        }

        if (!\is_array($value) || !isset($value['id'], $value['slug'])) {
            throw new NotFoundHttpException();
        }

        $game = $this->em->find(Game::class, $value['id']);
        if (!$game instanceof Game) {
            return null;
        }

        if ($game->getSlug() !== $value['slug'] && !$this->authorizationChecker->isGranted('ROLE_REFEREE')) {
            throw new NotFoundHttpException();
        }

        return $game;
    }

    public function dehydrate(object $object): mixed
    {
        \assert($object instanceof Game);

        // Non persisted game
        if ($object->getId() === null) {
            return [];
        }

        return ['id' => $object->getId(), 'slug' => $object->getSlug()];
    }
}
