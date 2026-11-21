<?php

declare(strict_types=1);

namespace App\Controller\Referee;

use App\Dto\GameDto;
use App\Entity\Game;
use App\Entity\RefereeGroup;
use App\Form\GameFormType;
use App\Repository\TeamRepository;
use App\Service\CsrfGuard;
use App\Service\CurrentRefereeGroup;
use App\Service\GameService;
use App\Service\SavedEntityRedirector;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/referee/game')]
#[IsGranted('ROLE_REFEREE')]
class GameController extends AbstractController
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    #[Route('', name: 'app_referee_game')]
    public function index(): Response
    {
        return $this->render('referee/game/index.html.twig');
    }

    // A referee creates in their own group; an administrator in the group of the URL.
    #[Route('/add/{group}', name: 'app_referee_game_add', requirements: ['group' => '\d+'], defaults: ['group' => null])]
    public function add(Request $request, GameService $gameService, TeamRepository $teamRepository, SavedEntityRedirector $redirector, CurrentRefereeGroup $currentGroup, ?RefereeGroup $group = null): Response
    {
        if (!$currentGroup->isAdmin()) {
            if ($group !== null && $group->getId() !== $currentGroup->get()?->getId()) {
                throw $this->createNotFoundException();
            }
            $group = $currentGroup->get();
        }
        if ($group === null) {
            throw $this->createNotFoundException();
        }

        return $this->handleForm($request, $gameService, $teamRepository, $redirector, new GameDto(), null, $group);
    }

    #[Route('/edit/{id}', name: 'app_referee_game_edit', requirements: ['id' => '\d+'])]
    public function edit(Request $request, GameService $gameService, TeamRepository $teamRepository, SavedEntityRedirector $redirector, Game $game): Response
    {
        return $this->handleForm($request, $gameService, $teamRepository, $redirector, $gameService->entityToDto($game), $game, $game->getRefereeGroup());
    }

    // Stable entry to the game page by id: it follows the link when it is regenerated.
    #[Route('/play/{id}', name: 'app_referee_game_play', requirements: ['id' => '\d+'])]
    public function play(Game $game): RedirectResponse
    {
        return $this->redirectToRoute('app_game', ['slug' => $game->getSlug()]);
    }

    // Shared by add ($game null) and edit: a started game can no longer be changed.
    private function handleForm(Request $request, GameService $gameService, TeamRepository $teamRepository, SavedEntityRedirector $redirector, GameDto $gameDto, ?Game $game, ?RefereeGroup $group): Response
    {
        $readOnly = $game?->isReadOnly() ?? false;
        $form = $this->createForm(GameFormType::class, $gameDto, ['disabled' => $readOnly, 'referee_group' => $group]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && !$readOnly) {
            $created = $game === null;
            if ($created) {
                $game = $gameService->create($form->getData());
            } else {
                $gameService->update($form->getData(), $game);
            }

            $this->addFlash('success', $this->translator->trans('flash.game.saved'));

            return $redirector->redirect('app_referee_game_edit', $game->getId(), 'app_referee_game', $created);
        }

        return $this->render('referee/game/form.html.twig', [
            'game' => $game,
            'form' => $form,
            'mode' => $game === null ? 'add' : 'edit',
            'playedRoundIdsByTeam' => $teamRepository->findPlayedRoundIdsIndexedById($game),
        ]);
    }

    #[Route(
        '/delete/{id}',
        name: 'app_referee_game_delete',
        requirements: ['id' => '\d+'],
        methods: [Request::METHOD_POST]
    )]
    public function delete(Request $request, EntityManagerInterface $em, Game $game, CsrfGuard $csrfGuard): RedirectResponse
    {
        if ($game->isReadOnly()) {
            throw new BadRequestHttpException();
        }
        $csrfGuard->assertValid('delete-game', $request->getPayload()->getString('token'));

        $em->remove($game);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.game.deleted'));

        return $this->redirectToRoute('app_referee_game');
    }

    #[Route(
        '/regenerate-slug/{id}',
        name: 'app_referee_game_regenerate_slug',
        requirements: ['id' => '\d+'],
        methods: [Request::METHOD_POST]
    )]
    public function regenerateSlug(Request $request, GameService $gameService, Game $game, CsrfGuard $csrfGuard): RedirectResponse
    {
        $csrfGuard->assertValid('regenerate-slug', $request->getPayload()->getString('token'));

        $gameService->regenerateSlug($game);

        $this->addFlash('success', $this->translator->trans('flash.game.link_regenerated'));

        return $this->redirectToRoute('app_referee_game_edit', [
            'id' => $game->getId(),
        ]);
    }
}
