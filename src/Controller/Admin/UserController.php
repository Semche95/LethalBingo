<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\User;
use App\Form\UserFormType;
use App\Repository\RefereeGroupRepository;
use App\Repository\UserRepository;
use App\Service\CsrfGuard;
use App\Service\UserAccountService;
use DomainException;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/users')]
#[IsGranted('ROLE_ADMIN')]
class UserController extends AbstractController
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    /** Session key holding the generated password until the next display of the page. */
    private const string GENERATED_KEY = 'admin_generated_password';

    #[Route('', name: 'app_admin_user')]
    public function index(Request $request, UserRepository $users, RefereeGroupRepository $groupRepository, UserAccountService $accounts): Response
    {
        $session = $request->getSession();
        $form = $this->createForm(UserFormType::class, new User());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var User $user */
            $user = $form->getData();
            $session->set(self::GENERATED_KEY, [$user->getUsername(), $accounts->createReferee($user)]);
            $this->addFlash('success', $this->translator->trans('flash.user.created'));

            return $this->redirectToRoute('app_admin_user');
        }

        // Read once: the password is gone as soon as the page has been displayed.
        $generated = $form->isSubmitted() ? null : $session->remove(self::GENERATED_KEY);

        return $this->render('admin/user/index.html.twig', [
            'users' => $users->findBy([], ['username' => 'ASC']),
            'groups' => $groupRepository->findAllWithCounts(),
            'groupChoices' => $groupRepository->findBy([], ['name' => 'ASC']),
            'form' => $form,
            'generated' => $generated,
            'roles' => UserAccountService::ASSIGNABLE_ROLES,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    #[Route('/{id}/role', name: 'app_admin_user_role', requirements: ['id' => '\d+'], methods: [Request::METHOD_POST])]
    public function changeRole(
        Request $request,
        User $user,
        #[CurrentUser] User $currentUser,
        UserAccountService $accounts,
        RefereeGroupRepository $groups,
        CsrfGuard $csrfGuard,
    ): RedirectResponse {
        $csrfGuard->assertValid('user-role', $request->getPayload()->getString('token'));

        if ($user === $currentUser) {
            $this->addFlash('error', $this->translator->trans('flash.user.own_role'));

            return $this->redirectToRoute('app_admin_user');
        }

        $groupId = $request->getPayload()->getInt('group');
        try {
            $accounts->changeRole($user, $request->getPayload()->getString('role'), $groupId > 0 ? $groups->find($groupId) : null);
        } catch (InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage(), $e);
        } catch (DomainException) {
            $this->addFlash('error', $this->translator->trans('flash.user.group_required'));

            return $this->redirectToRoute('app_admin_user');
        }

        $this->addFlash('success', $this->translator->trans('flash.user.role_changed'));

        return $this->redirectToRoute('app_admin_user');
    }

    #[Route('/{id}/reset-password', name: 'app_admin_user_reset_password', requirements: ['id' => '\d+'], methods: [Request::METHOD_POST])]
    public function resetPassword(
        Request $request,
        User $user,
        #[CurrentUser] User $currentUser,
        UserAccountService $accounts,
        CsrfGuard $csrfGuard,
    ): RedirectResponse {
        $csrfGuard->assertValid('user-reset-password', $request->getPayload()->getString('token'));

        // The reset would log the admin out before the new password is displayed: the profile changes one's own password.
        if ($user === $currentUser) {
            $this->addFlash('error', $this->translator->trans('flash.user.own_password'));

            return $this->redirectToRoute('app_admin_user');
        }

        $request->getSession()->set(self::GENERATED_KEY, [$user->getUsername(), $accounts->resetPassword($user)]);
        $this->addFlash('success', $this->translator->trans('flash.user.password_reset'));

        return $this->redirectToRoute('app_admin_user');
    }

    #[Route('/{id}/delete', name: 'app_admin_user_delete', requirements: ['id' => '\d+'], methods: [Request::METHOD_POST])]
    public function delete(
        Request $request,
        User $user,
        #[CurrentUser] User $currentUser,
        UserAccountService $accounts,
        CsrfGuard $csrfGuard,
    ): RedirectResponse {
        $csrfGuard->assertValid('delete-user', $request->getPayload()->getString('token'));

        if ($user === $currentUser) {
            $this->addFlash('error', $this->translator->trans('flash.user.own_delete'));

            return $this->redirectToRoute('app_admin_user');
        }

        $accounts->delete($user);
        $this->addFlash('success', $this->translator->trans('flash.user.deleted'));

        return $this->redirectToRoute('app_admin_user');
    }
}
