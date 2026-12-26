<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class LanguageSwitcherController extends AbstractController
{
    private const SUPPORTED_LOCALES = ['fr', 'en', 'ar'];
    private const DEFAULT_LOCALE = 'fr';

    #[Route('/language/switch/{locale}', name: 'app_language_switch', requirements: ['locale' => 'fr|en|ar'])]
    public function switchLanguage(string $locale, Request $request): Response
    {
        // Validate locale
        if (!in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = self::DEFAULT_LOCALE;
        }

        // Store locale in session
        $request->getSession()->set('_locale', $locale);

        // Redirect back to referer, or home
        $referer = $request->headers->get('referer');
        if ($referer && str_contains($referer, $request->getSchemeAndHttpHost())) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute('app_home');
    }
}
