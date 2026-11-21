<?php

declare(strict_types=1);

namespace App\Tests\Controller\Admin;

use App\Entity\RefereeGroup;
use App\Service\GroupService;
use App\Tests\Controller\ControllerTestCase;

class GroupControllerTest extends ControllerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->client->loginUser($this->createUser(['ROLE_ADMIN']));
    }

    public function testAdminSeesTheGroupsOnTheAccountsPage(): void
    {
        $group = $this->createGroup();

        $this->client->request('GET', '/admin/users');

        self::assertAnySelectorTextContains('h2', 'Accounts');
        self::assertAnySelectorTextContains('h2', 'Groups');
        self::assertSelectorExists('input[name="name"][value="' . $group->getName() . '"]');
    }

    public function testCreatesAGroup(): void
    {
        $token = $this->fetchToken('/admin/users', 'form[action="/admin/groups/add"]');

        $this->client->request('POST', '/admin/groups/add', ['token' => $token, 'name' => 'Fresh group']);

        self::assertResponseRedirects('/admin/users');
        self::assertNotNull($this->em->getRepository(RefereeGroup::class)->findOneBy(['name' => 'Fresh group']));
    }

    public function testRefusesABlankGroupName(): void
    {
        $token = $this->fetchToken('/admin/users', 'form[action="/admin/groups/add"]');

        $this->client->request('POST', '/admin/groups/add', ['token' => $token, 'name' => ' ']);

        $this->client->followRedirect();
        self::assertFlash('error', 'Veuillez entrer un nom de groupe');
    }

    public function testRenamesAGroup(): void
    {
        $group = $this->createGroup();
        $token = $this->fetchToken('/admin/users', 'form[action="/admin/groups/' . $group->getId() . '/rename"]');

        $this->client->request('POST', '/admin/groups/' . $group->getId() . '/rename', ['token' => $token, 'name' => 'Renamed']);

        self::assertResponseRedirects('/admin/users');
        self::assertSame('Renamed', $this->reload(RefereeGroup::class, $group->getId())->getName());
    }

    public function testDeletesAnEmptyGroup(): void
    {
        $group = self::getContainer()->get(GroupService::class)->create('Empty ' . bin2hex(random_bytes(4)));
        $id = $group->getId();
        $token = $this->fetchToken('/admin/users', '#delete-group-modal-' . $id . ' form');

        $this->client->request('POST', '/admin/groups/' . $id . '/delete', ['token' => $token]);

        self::assertResponseRedirects('/admin/users');
        self::assertNull($this->reload(RefereeGroup::class, $id));
    }

    public function testRefusesToDeleteAGroupWithContent(): void
    {
        $empty = new RefereeGroup()->setName('Empty ' . bin2hex(random_bytes(4)));
        $this->em->persist($empty);
        $this->em->flush();
        $id = $this->createTeam()->getRefereeGroup()->getId();
        $token = $this->fetchToken('/admin/users', '#delete-group-modal-' . $empty->getId() . ' form');
        self::assertSelectorNotExists('#delete-group-modal-' . $id);

        $this->client->request('POST', '/admin/groups/' . $id . '/delete', ['token' => $token]);

        self::assertResponseRedirects('/admin/users');
        $this->client->followRedirect();
        self::assertFlash('error', 'Impossible de supprimer un groupe qui n\'est pas vide');
        self::assertNotNull($this->reload(RefereeGroup::class, $id));
    }

    public function testRejectsMutationsWithoutAValidToken(): void
    {
        $group = $this->createGroup();

        foreach (['add', $group->getId() . '/rename', $group->getId() . '/delete'] as $action) {
            $this->client->request('POST', '/admin/groups/' . $action, ['token' => 'invalid', 'name' => 'Hacked']);

            self::assertResponseStatusCodeSame(400);
        }
        self::assertNotSame('Hacked', $this->reload(RefereeGroup::class, $group->getId())->getName());
    }

    public function testRefereeCannotManageGroups(): void
    {
        $this->loginAsReferee();

        $this->client->request('POST', '/admin/groups/add', ['token' => 'x', 'name' => 'Sneaky']);

        self::assertResponseStatusCodeSame(403);
        self::assertNull($this->em->getRepository(RefereeGroup::class)->findOneBy(['name' => 'Sneaky']));
    }
}
