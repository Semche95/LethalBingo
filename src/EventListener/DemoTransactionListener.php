<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpKernel\Event\KernelEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Http\RememberMe\RememberMeHandlerInterface;
use Symfony\Component\Security\Http\RememberMe\ResponseListener;

/**
 * Demo mode (DEMO_MODE, docs/DEMO.md): every request runs in a database
 * transaction that is rolled back, so nothing a visitor does is ever saved.
 * The transaction opens before the firewall (the login is rolled back too) and
 * is rolled back once the response is ready, so no row stays locked while it is
 * sent; the terminate event is the safety net. Nothing happens outside demo mode.
 *
 * The response rollback runs before the firewall saves the security token in the
 * session (priority 0): the signed-in user is then put back in the state of the
 * database, otherwise the session would keep the password or session version
 * changed by the request and log the visitor out on the next page. The remember-me
 * cookie of the response is signed again with that restored user for the same reason.
 */
final class DemoTransactionListener
{
    /** Nesting level of the connection before the transaction of the request opened, null while none is open */
    private ?int $baseLevel = null;

    public function __construct(
        private readonly Connection $connection,
        private readonly EntityManagerInterface $em,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly RememberMeHandlerInterface $rememberMe,
        #[Autowire(env: 'bool:DEMO_MODE')]
        private readonly bool $demoMode,
    ) {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 256)]
    public function begin(KernelEvent $event): void
    {
        if (!$this->demoMode || !$event->isMainRequest()) {
            return;
        }

        $this->baseLevel = $this->connection->getTransactionNestingLevel();
        $this->connection->beginTransaction();
    }

    #[AsEventListener(event: KernelEvents::RESPONSE, priority: 256)]
    public function rollBackOnResponse(KernelEvent $event): void
    {
        if (!$event->isMainRequest() || $this->baseLevel === null) {
            return;
        }

        $this->rollBack();
        $this->restoreSignedInUser();
        $this->signRememberMeCookieAgain($event);
    }

    #[AsEventListener(event: KernelEvents::TERMINATE)]
    public function rollBackOnTerminate(): void
    {
        $this->rollBack();
    }

    /**
     * The remember-me cookie set by the request is signed with the password and the session
     * version of the request, which the rollback undid: signed again with the restored user,
     * it stays valid, as the session does.
     */
    private function signRememberMeCookieAgain(KernelEvent $event): void
    {
        $cookie = $event->getRequest()->attributes->get(ResponseListener::COOKIE_ATTR_NAME);
        $user = $this->tokenStorage->getToken()?->getUser();

        // A cookie without value clears the remember-me cookie (logout), nothing to sign.
        if ($cookie instanceof Cookie && $cookie->getValue() !== null && $user instanceof User) {
            $this->rememberMe->createRememberMeCookie($user);
        }
    }

    private function restoreSignedInUser(): void
    {
        $user = $this->tokenStorage->getToken()?->getUser();

        if ($user instanceof User && $this->em->contains($user)) {
            $this->em->refresh($user);
        }
    }

    private function rollBack(): void
    {
        if ($this->baseLevel === null) {
            return;
        }

        // Back to the level before the request, whatever the savepoints a failed flush left open.
        while ($this->connection->getTransactionNestingLevel() > $this->baseLevel) {
            $this->connection->rollBack();
        }
        $this->baseLevel = null;
    }
}
