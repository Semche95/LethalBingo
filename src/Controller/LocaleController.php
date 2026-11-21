<?php

declare(strict_types=1);

namespace App\Controller;

use App\EventListener\LocaleListener;
use App\Service\CsrfGuard;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

class LocaleController extends AbstractController
{
    public const string TOKEN_ID = 'locale';

    private const string COOKIE_LIFETIME = '+1 year';

    /**
     * @param list<string> $enabledLocales
     */
    #[Route('/locale/{locale}', name: 'app_locale', methods: ['POST'])]
    public function switch(
        Request $request,
        string $locale,
        CsrfGuard $csrfGuard,
        #[Autowire(param: 'kernel.enabled_locales')]
        array $enabledLocales,
    ): RedirectResponse {
        if (!\in_array($locale, $enabledLocales, true)) {
            throw new NotFoundHttpException();
        }

        $csrfGuard->assertValid(self::TOKEN_ID, $request->getPayload()->getString('token'));

        $response = new RedirectResponse($this->backUrl($request));
        $response->headers->setCookie(Cookie::create(
            LocaleListener::COOKIE,
            $locale,
            self::COOKIE_LIFETIME,
            sameSite: Cookie::SAMESITE_LAX,
            secure: $request->isSecure(),
        ));

        return $response;
    }

    /**
     * The referer when it belongs to this host, else the home page.
     */
    private function backUrl(Request $request): string
    {
        $referer = (string) $request->headers->get('Referer');
        if ($referer !== '' && parse_url($referer, PHP_URL_HOST) === $request->getHost()) {
            return $referer;
        }

        return $this->generateUrl('app_home');
    }
}
