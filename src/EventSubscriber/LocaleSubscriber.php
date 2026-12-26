<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * LocaleSubscriber
 * 
 * Automatically applies the locale stored in the session to every incoming request.
 * This ensures language preference is persisted across all pages.
 */
class LocaleSubscriber implements EventSubscriberInterface
{
    private const SUPPORTED_LOCALES = ['fr', 'en', 'ar'];
    private const DEFAULT_LOCALE = 'fr';

    public function __construct(private string $defaultLocale = 'fr')
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // Priority must be higher than the default RouterListener (priority 32)
            KernelEvents::REQUEST => [['onKernelRequest', 20]],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if (!$request->hasPreviousSession()) {
            return;
        }

        // Retrieve locale from session
        $sessionLocale = $request->getSession()->get('_locale');

        if ($sessionLocale && in_array($sessionLocale, self::SUPPORTED_LOCALES, true)) {
            $request->setLocale($sessionLocale);
        } else {
            $request->setLocale($this->defaultLocale);
        }
    }
}
