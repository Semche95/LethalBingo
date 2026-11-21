<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\EventListener\LocaleListener;
use Symfony\Component\BrowserKit\Cookie;

class LocaleControllerTest extends ControllerTestCase
{
    public function testStoresTheLocaleInACookieAndGoesBackToTheReferer(): void
    {
        $token = $this->fetchToken('/', 'form[action="/locale/fr"]');

        $this->client->request('POST', '/locale/fr', ['token' => $token], server: ['HTTP_REFERER' => 'http://localhost/login']);

        self::assertResponseRedirects('http://localhost/login');
        $cookie = $this->client->getResponse()->headers->getCookies()[0];
        self::assertSame(LocaleListener::COOKIE, $cookie->getName());
        self::assertSame('fr', $cookie->getValue());
        self::assertSame('lax', $cookie->getSameSite());
        self::assertTrue($cookie->isHttpOnly());
        self::assertEqualsWithDelta(time() + 365 * 86400, $cookie->getExpiresTime(), 86400);
    }

    public function testIgnoresARefererOfAnotherHost(): void
    {
        $token = $this->fetchToken('/', 'form[action="/locale/en"]');

        $this->client->request('POST', '/locale/en', ['token' => $token], server: ['HTTP_REFERER' => 'https://evil.example/path']);

        self::assertResponseRedirects('/');
    }

    public function testRejectsAnInvalidToken(): void
    {
        $this->client->request('POST', '/locale/fr', ['token' => 'wrong']);

        self::assertResponseStatusCodeSame(400);
    }

    public function testRejectsAnUnknownLocale(): void
    {
        $this->client->request('POST', '/locale/de', ['token' => 'x']);

        self::assertResponseStatusCodeSame(404);
    }

    public function testRejectsGet(): void
    {
        $this->client->request('GET', '/locale/fr');

        self::assertResponseStatusCodeSame(405);
    }

    public function testCookieSelectsTheLocaleOfThePages(): void
    {
        $this->client->getCookieJar()->set(new Cookie(LocaleListener::COOKIE, 'fr'));

        $this->client->request('GET', '/');

        self::assertSelectorExists('html[lang="fr"]');
    }
}
