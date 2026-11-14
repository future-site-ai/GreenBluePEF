<?php
namespace App\EventListener;

use App\Service\ExceptionLogger;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;


class ExceptionListener
{
    private ExceptionLogger $exceptionLogger;
    public function __construct( ExceptionLogger $exceptionLogger)
    {
        $this->exceptionLogger = $exceptionLogger;
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        // Handle the exception here
        //$exception = $event->getException();
        $e = $event->getThrowable();
        $this->exceptionLogger->logException($e);
        // Handle or log the exception as needed
        // ...
    }
}
