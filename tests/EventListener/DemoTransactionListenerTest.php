<?php

declare(strict_types=1);

namespace App\Tests\EventListener;

use App\Entity\User;
use App\EventListener\DemoTransactionListener;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Http\RememberMe\RememberMeHandlerInterface;

class DemoTransactionListenerTest extends TestCase
{
    public function testDoesNothingOutsideDemoMode(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->never())->method('beginTransaction');
        $connection->expects($this->never())->method('rollBack');
        $listener = $this->createListener($connection, false);

        $listener->begin($this->requestEvent(HttpKernelInterface::MAIN_REQUEST));
        $listener->rollBackOnResponse($this->responseEvent(HttpKernelInterface::MAIN_REQUEST));
        $listener->rollBackOnTerminate();
    }

    public function testRollsTheRequestTransactionBackWhenTheResponseIsReady(): void
    {
        $state = $this->createState(0);
        $listener = $this->createListener($this->createConnection($state), true);

        $listener->begin($this->requestEvent(HttpKernelInterface::MAIN_REQUEST));
        $this->assertSame(1, $state->begun);
        $this->assertSame(1, $state->level);

        $listener->rollBackOnResponse($this->responseEvent(HttpKernelInterface::MAIN_REQUEST));
        $this->assertSame(1, $state->rolledBack);
        $this->assertSame(0, $state->level);

        // The safety net finds nothing left to roll back.
        $listener->rollBackOnTerminate();
        $this->assertSame(1, $state->rolledBack);
    }

    public function testRollsBackTheSavepointsOfAFailedFlushButNotTheOuterTransaction(): void
    {
        $state = $this->createState(1);
        $listener = $this->createListener($this->createConnection($state), true);

        $listener->begin($this->requestEvent(HttpKernelInterface::MAIN_REQUEST));
        ++$state->level; // savepoint of a flush that failed
        $listener->rollBackOnTerminate();

        $this->assertSame(2, $state->rolledBack);
        $this->assertSame(1, $state->level);
    }

    public function testIgnoresSubRequests(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->expects($this->never())->method('beginTransaction');
        $listener = $this->createListener($connection, true);

        $listener->begin($this->requestEvent(HttpKernelInterface::SUB_REQUEST));
        $listener->rollBackOnResponse($this->responseEvent(HttpKernelInterface::SUB_REQUEST));
    }

    public function testRefreshesTheSignedInUserFromTheDatabaseAfterTheRollback(): void
    {
        $state = $this->createState(0);
        $user = new User();
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('contains')->willReturn(true);
        $em->expects($this->once())->method('refresh')->with($user)->willReturnCallback(function () use ($state): void {
            $this->assertSame(0, $state->level, 'The user is refreshed once the transaction is rolled back.');
        });
        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken(new UsernamePasswordToken($user, 'main'));
        $listener = new DemoTransactionListener($this->createConnection($state), $em, $tokenStorage, $this->createStub(RememberMeHandlerInterface::class), true);

        $listener->begin($this->requestEvent(HttpKernelInterface::MAIN_REQUEST));
        $listener->rollBackOnResponse($this->responseEvent(HttpKernelInterface::MAIN_REQUEST));
    }

    private function createListener(Connection $connection, bool $demoMode): DemoTransactionListener
    {
        return new DemoTransactionListener($connection, $this->createStub(EntityManagerInterface::class), new TokenStorage(), $this->createStub(RememberMeHandlerInterface::class), $demoMode);
    }

    private function createState(int $level): stdClass
    {
        return (object) ['level' => $level, 'begun' => 0, 'rolledBack' => 0];
    }

    private function createConnection(stdClass $state): Connection
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('getTransactionNestingLevel')->willReturnCallback(static fn (): int => $state->level);
        $connection->method('beginTransaction')->willReturnCallback(static function () use ($state): bool {
            ++$state->level;
            ++$state->begun;

            return true;
        });
        $connection->method('rollBack')->willReturnCallback(static function () use ($state): bool {
            --$state->level;
            ++$state->rolledBack;

            return true;
        });

        return $connection;
    }

    private function requestEvent(int $requestType): RequestEvent
    {
        return new RequestEvent($this->createStub(HttpKernelInterface::class), new Request(), $requestType);
    }

    private function responseEvent(int $requestType): ResponseEvent
    {
        return new ResponseEvent($this->createStub(HttpKernelInterface::class), new Request(), $requestType, new Response());
    }
}
