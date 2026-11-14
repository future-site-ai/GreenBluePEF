<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class LocaleSubscriber implements EventSubscriberInterface
{
    private string $defaultLocale;

    public function __construct($defaultLocale = 'en')
    {
        $this->defaultLocale = $defaultLocale;
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        //il pezzo seguente c'era nella documentazione ufficiale, ma l'ho cancellato senza capirlo, altrimenti non cambiava lingua

        if($request->getSession()->get('_locale') == 'it'){
            $request->setLocale($this->defaultLocale);
        }

        // try to see if the locale has been set as a _locale routing parameter
        if ($locale = $request->query->get('_locale')) {
            //se ha premuto il pulsante di cambio lingua
            $request->getSession()->set('_locale', $locale);
        } else {
            //se non è stato premuto il pulsante di cambio lingua, controllo se era stato premuto in passato

            if ($request->getSession()->has("_locale")) {
                //se è stato premuto il pulsante o questa volta o in passato


                $request->setLocale($request->getSession()->get('_locale'));
            } else {
                $request->setLocale($this->defaultLocale);

            }
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // must be registered before (i.e. with a higher priority than) the default Locale listener
            KernelEvents::REQUEST => [['onKernelRequest', 20]],
        ];
    }
}