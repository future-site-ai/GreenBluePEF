<?php
// src/Event/RequestEventListener.php

namespace App\EventListener;


use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\Event\KernelEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
// use Symfony\Bundle\SecurityBundle\Security;
use Doctrine\DBAL\Connection;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;


class RequestEventListener  implements EventSubscriberInterface
{
    private Connection $connection;
    private UrlGeneratorInterface $urlGenerator;

    public function __construct(UrlGeneratorInterface $urlGenerator, Connection $connection )
    {
        $this->connection = $connection;

        $this->urlGenerator = $urlGenerator;
    }
    public function onKernelEvent(RequestEvent $event): void
    {


        $request = $event->getRequest();
        $path = $request->getPathInfo(); // e.g. "/login"
        $uri = $request->getRequestUri();





    }

    public static function getSubscribedEvents(): array
    {
        return [
            // Define the events you want to capture
            KernelEvents::REQUEST => 'onKernelEvent',
            // Add more events as needed
        ];
    }
}
