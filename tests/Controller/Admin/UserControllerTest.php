<?php

declare(strict_types=1);

namespace App\Tests\Controller\Admin;

use App\Entity\User;
use App\Tests\Controller\ControllerTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserControllerTest extends ControllerTestCase
{
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->createUser(['ROLE_ADMIN']);
    }

    public function testAnonymousVisitorIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/admin/users');

        self::assertResponseRedirects('/user/login');
    }

    public function testRefereeIsForbidden(): void
    {
        $this->loginAsReferee();

        $this->client->request('GET', '/admin/users');

        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminSeesTheAccounts(): void
    {
        $this->client->loginUser($this->admin);

        $this->client->request('GET', '/admin/users');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('table', $this->admin->getUsername());
    }

    public function testCreatesARefereeAndShowsItsPasswordOnce(): void
    {
        $this->client->loginUser($this->admin);

        $this->submitCreation(['user_form[username]' => 'new-referee']);

        self::assertResponseRedirects('/admin/users');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.admin-generated-password', 'new-referee');
        $password = $this->client->getCrawler()->filter('.admin-generated-password code')->text();
        $user = $this->em->getRepository(User::class)->findOneBy(['username' => 'new-referee']);
        self::assertNotNull($user);
        self::assertContains('ROLE_REFEREE', $user->getRoles());
        self::assertNotContains('ROLE_ADMIN', $user->getRoles());
        self::assertTrue($this->isPasswordValid($user, $password));

        $this->client->request('GET', '/admin/users');
        self::assertSelectorNotExists('.admin-generated-password');
    }

    public function testRejectsAnUsernameAlreadyUsed(): void
    {
        $this->client->loginUser($this->admin);

        $this->submitCreation(['user_form[username]' => $this->admin->getUsername()]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorNotExists('.admin-generated-password');
    }

    public function testChangesTheRoleAndClosesItsSessions(): void
    {
        $referee = $this->createUser(['ROLE_REFEREE']);
        $this->client->loginUser($this->admin);

        $this->client->request('POST', '/admin/users/' . $referee->getId() . '/role', [
            'token' => $this->fetchToken('/admin/users', 'form[action="/admin/users/' . $referee->getId() . '/role"]'),
            'role' => 'ROLE_ADMIN',
        ]);

        self::assertResponseRedirects('/admin/users');
        $reloaded = $this->reload(User::class, $referee->getId());
        self::assertContains('ROLE_ADMIN', $reloaded->getRoles());
        self::assertSame(1, $reloaded->getSessionVersion());
    }

    public function testRejectsAnUnassignableRole(): void
    {
        $referee = $this->createUser(['ROLE_REFEREE']);
        $this->client->loginUser($this->admin);

        $this->client->request('POST', '/admin/users/' . $referee->getId() . '/role', [
            'token' => $this->fetchToken('/admin/users', 'form[action="/admin/users/' . $referee->getId() . '/role"]'),
            'role' => 'ROLE_SUPER',
        ]);

        self::assertResponseStatusCodeSame(400);
    }

    public function testAdminCannotChangeItsOwnRole(): void
    {
        $this->createUser(['ROLE_REFEREE']);
        $this->client->loginUser($this->admin);

        $this->client->request('POST', '/admin/users/' . $this->admin->getId() . '/role', [
            'token' => $this->fetchToken('/admin/users', 'form[action$="/role"]'),
            'role' => 'ROLE_REFEREE',
        ]);

        self::assertResponseRedirects('/admin/users');
        $this->client->followRedirect();
        self::assertFlash('error', 'Vous ne pouvez pas changer votre propre rôle');
        self::assertContains('ROLE_ADMIN', $this->reload(User::class, $this->admin->getId())->getRoles());
    }

    public function testResetsThePasswordShowsItOnceAndClosesItsSessions(): void
    {
        $referee = $this->createUser(['ROLE_REFEREE']);
        $this->client->loginUser($this->admin);

        $this->client->request('POST', '/admin/users/' . $referee->getId() . '/reset-password', [
            'token' => $this->fetchToken('/admin/users', 'form[action="/admin/users/' . $referee->getId() . '/reset-password"]'),
        ]);

        self::assertResponseRedirects('/admin/users');
        $this->client->followRedirect();
        $password = $this->client->getCrawler()->filter('.admin-generated-password code')->text();
        $reloaded = $this->reload(User::class, $referee->getId());
        self::assertTrue($this->isPasswordValid($reloaded, $password));
        self::assertFalse($this->isPasswordValid($reloaded, self::PASSWORD));
        self::assertSame(1, $reloaded->getSessionVersion());

        $this->client->request('GET', '/admin/users');
        self::assertSelectorNotExists('.admin-generated-password');
    }

    public function testAdminCannotResetItsOwnPassword(): void
    {
        $this->createUser(['ROLE_REFEREE']);
        $this->client->loginUser($this->admin);

        $this->client->request('POST', '/admin/users/' . $this->admin->getId() . '/reset-password', [
            'token' => $this->fetchToken('/admin/users', 'form[action$="/reset-password"]'),
        ]);
        self::assertResponseRedirects('/admin/users');
        self::assertSame(0, $this->reload(User::class, $this->admin->getId())->getSessionVersion());
    }

    public function testDeletesAnAccount(): void
    {
        $referee = $this->createUser(['ROLE_REFEREE']);
        $this->client->loginUser($this->admin);

        $this->client->request('POST', '/admin/users/' . $referee->getId() . '/delete', [
            'token' => $this->fetchToken('/admin/users', 'form[action="/admin/users/' . $referee->getId() . '/delete"]'),
        ]);

        self::assertResponseRedirects('/admin/users');
        self::assertNull($this->reload(User::class, $referee->getId()));
    }

    public function testAdminCannotDeleteItsOwnAccount(): void
    {
        $this->createUser(['ROLE_REFEREE']);
        $this->client->loginUser($this->admin);

        $this->client->request('POST', '/admin/users/' . $this->admin->getId() . '/delete', [
            'token' => $this->fetchToken('/admin/users', 'form[action$="/delete"]'),
        ]);

        self::assertResponseRedirects('/admin/users');
        self::assertNotNull($this->reload(User::class, $this->admin->getId()));
    }

    public function testRejectsMutationsWithoutAValidToken(): void
    {
        $referee = $this->createUser(['ROLE_REFEREE']);
        $this->client->loginUser($this->admin);

        foreach (['role', 'reset-password', 'delete'] as $action) {
            $this->client->request('POST', '/admin/users/' . $referee->getId() . '/' . $action, ['token' => 'invalid', 'role' => 'ROLE_ADMIN']);
            self::assertResponseStatusCodeSame(400);
        }
    }

    public function testRefereeCannotMutate(): void
    {
        $referee = $this->loginAsReferee();

        $this->client->request('POST', '/admin/users/' . $referee->getId() . '/delete', ['token' => 'x']);

        self::assertResponseStatusCodeSame(403);
    }

    /**
     * @param array<string, string> $values
     */
    private function submitCreation(array $values): void
    {
        $crawler = $this->client->request('GET', '/admin/users');
        $this->client->submit($crawler->filter('form[name="user_form"]')->form($values));
    }

    private function isPasswordValid(User $user, string $password): bool
    {
        return self::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($user, $password);
    }
}
