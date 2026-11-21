<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\RefereeGroup;
use App\Service\CsrfGuard;
use App\Service\GroupService;
use DomainException;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Groups of referees: managed on the page of the accounts, which they redirect to.
 */
#[Route('/admin/groups')]
#[IsGranted('ROLE_ADMIN')]
class GroupController extends AbstractController
{
    #[Route('/add', name: 'app_admin_group_add', methods: [Request::METHOD_POST])]
    public function add(Request $request, GroupService $groups, CsrfGuard $csrfGuard): RedirectResponse
    {
        $csrfGuard->assertValid('group-add', $request->getPayload()->getString('token'));

        try {
            $groups->create($request->getPayload()->getString('name'));
            $this->addFlash('success', 'Groupe créé');
        } catch (InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_admin_user');
    }

    #[Route('/{id}/rename', name: 'app_admin_group_rename', requirements: ['id' => '\d+'], methods: [Request::METHOD_POST])]
    public function rename(Request $request, RefereeGroup $group, GroupService $groups, CsrfGuard $csrfGuard): RedirectResponse
    {
        $csrfGuard->assertValid('group-rename', $request->getPayload()->getString('token'));

        try {
            $groups->rename($group, $request->getPayload()->getString('name'));
            $this->addFlash('success', 'Groupe renommé');
        } catch (InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_admin_user');
    }

    #[Route('/{id}/delete', name: 'app_admin_group_delete', requirements: ['id' => '\d+'], methods: [Request::METHOD_POST])]
    public function delete(Request $request, RefereeGroup $group, GroupService $groups, CsrfGuard $csrfGuard): RedirectResponse
    {
        $csrfGuard->assertValid('delete-group', $request->getPayload()->getString('token'));

        try {
            $groups->delete($group);
            $this->addFlash('success', 'Groupe supprimé');
        } catch (DomainException) {
            $this->addFlash('error', 'Impossible de supprimer un groupe qui n\'est pas vide');
        }

        return $this->redirectToRoute('app_admin_user');
    }
}
