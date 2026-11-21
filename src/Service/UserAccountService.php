<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Account administration: creation, role change, password reset and deletion.
 * A generated password is returned in clear once and never stored.
 */
final readonly class UserAccountService
{
    public const string ROLE_REFEREE = 'ROLE_REFEREE';
    public const string ROLE_ADMIN = 'ROLE_ADMIN';
    public const array ASSIGNABLE_ROLES = [self::ROLE_REFEREE, self::ROLE_ADMIN];

    private const int PASSWORD_BYTES = 12;

    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    /**
     * Saves a new referee account (the username is set by the caller) and returns its generated password.
     */
    public function createReferee(User $user): string
    {
        $user->setRoles([self::ROLE_REFEREE]);
        $plainPassword = $this->applyNewPassword($user);
        $this->em->persist($user);
        $this->em->flush();

        return $plainPassword;
    }

    /**
     * Closes the open sessions of the account, whose roles no longer match.
     *
     * @throws InvalidArgumentException when the role is not assignable
     */
    public function changeRole(User $user, string $role): void
    {
        if (!in_array($role, self::ASSIGNABLE_ROLES, true)) {
            throw new InvalidArgumentException(sprintf('Role "%s" cannot be assigned.', $role));
        }

        $user->setRoles([$role])->invalidateOtherSessions();
        $this->em->flush();
    }

    /**
     * Closes the open sessions of the account and returns its new generated password.
     */
    public function resetPassword(User $user): string
    {
        $plainPassword = $this->applyNewPassword($user);
        $user->invalidateOtherSessions();
        $this->em->flush();

        return $plainPassword;
    }

    public function delete(User $user): void
    {
        $this->em->remove($user);
        $this->em->flush();
    }

    private function applyNewPassword(User $user): string
    {
        $plainPassword = rtrim(strtr(base64_encode(random_bytes(self::PASSWORD_BYTES)), '+/', '-_'), '=');
        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));

        return $plainPassword;
    }
}
