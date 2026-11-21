<?php

declare(strict_types=1);

namespace App\Tests\EventListener;

use App\EventListener\LocaleListener;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;

class LocaleListenerTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string|null, string}>
     */
    public static function provideLocales(): iterable
    {
        yield 'cookie wins over the browser' => ['fr', 'en', 'fr'];
        yield 'invalid cookie falls back to the browser' => ['de', 'fr-FR,fr;q=0.9', 'fr'];
        yield 'browser french' => ['', 'fr-CH, fr;q=0.9, en;q=0.8', 'fr'];
        yield 'browser english' => ['', 'en-US,en;q=0.9', 'en'];
        yield 'unsupported browser language gives english' => ['', 'de-DE,de;q=0.9', 'en'];
        yield 'no information gives english' => ['', null, 'en'];
    }

    #[DataProvider('provideLocales')]
    public function testResolvesTheLocale(string $cookie, ?string $acceptLanguage, string $expected): void
    {
        $request = new Request();
        if ($cookie !== '') {
            $request->cookies->set(LocaleListener::COOKIE, $cookie);
        }
        if ($acceptLanguage !== null) {
            $request->headers->set('Accept-Language', $acceptLanguage);
        }

        $listener = new LocaleListener(['en', 'fr'], 'en');
        $listener(new RequestEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST));

        self::assertSame($expected, $request->getLocale());
    }
}
