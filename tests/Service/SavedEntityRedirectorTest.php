<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\SavedEntityRedirector;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class SavedEntityRedirectorTest extends TestCase
{
    public function testRedirectsToTheEntityOutsideDemoMode(): void
    {
        $response = new SavedEntityRedirector($this->urlGenerator(), false)->redirect('entity', 7, 'list', true);

        self::assertSame('/entity/7', $response->getTargetUrl());
    }

    public function testRedirectsToTheListAfterACreationInDemoMode(): void
    {
        $response = new SavedEntityRedirector($this->urlGenerator(), true)->redirect('entity', 7, 'list', true);

        self::assertSame('/list', $response->getTargetUrl());
    }

    public function testRedirectsToTheEntityAfterAnEditInDemoMode(): void
    {
        $response = new SavedEntityRedirector($this->urlGenerator(), true)->redirect('entity', 7, 'list', false);

        self::assertSame('/entity/7', $response->getTargetUrl());
    }

    private function urlGenerator(): UrlGeneratorInterface
    {
        $generator = $this->createStub(UrlGeneratorInterface::class);
        $generator->method('generate')->willReturnCallback(
            static fn (string $route, array $parameters = []): string => '/' . $route . (isset($parameters['id']) ? '/' . $parameters['id'] : '')
        );

        return $generator;
    }
}
