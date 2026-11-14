<?php
namespace App\Service;

use App\Entity\LogTransaction;
use App\Repository\LogTransactionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;


class ExceptionLogger
{

    private LogTransactionRepository $logTransactionRepository;
    private Security $security;
    private RequestStack $requestStack;

    public function __construct( LogTransactionRepository $logTransactionRepository, Security $security, RequestStack $requestStack)
    {

        $this->logTransactionRepository = $logTransactionRepository;
        $this->security = $security;
        $this->requestStack = $requestStack;
    }

    public function logException($exception): array
    {
        $user = $this->security->getUser();
        $userId = $user ? $user->getId() : null;
        $exceptionLog = new LogTransaction();
        $exceptionLog->setMessage($exception->getMessage());
        if(method_exists($exception, 'getStatusCode')){
            $exceptionLog->setCode($exception->getStatusCode());
            $exceptionCode = $exception->getStatusCode();
        }else{
            $exceptionLog->setCode($exception->getCode());
            $exceptionCode = $exception->getCode();
        }
        //
        $exceptionLog->setFile($exception->getFile());
        $exceptionLog->setLine($exception->getLine());
        $exceptionLog->setUserId($userId);
        $exceptionLog->setDatecreation(new \DateTime());

        // Only the client IP Symfony reports (respects trusted proxies). Delete old logs regularly (GDPR).
        $request = $this->requestStack->getCurrentRequest();
        if ($request !== null && $request->getClientIp() !== null) {
            $exceptionLog->setUserIp($request->getClientIp());
        }

        $this->logTransactionRepository ->save($exceptionLog,true);


        $check_result = $this->checkException($exception, $exceptionCode);
        return ['message'=> $check_result['message']];

    }


    private function checkException($exception, $exceptionCode):array
    {

        $message =  null;
        if($exceptionCode == 1062){

            // Define the regular expression pattern
            $pattern = "/Duplicate entry '([^']+)' for key/";

            // Perform the regular expression match
            if (preg_match($pattern, $exception->getMessage(), $matches)) {
                // Extracted email is in $matches[1]
                $extractedEmail = $matches[1];

                // Output the extracted email
                $message = "Duplicate entry: $extractedEmail already exists.";
            }



        }


        return ['message'=> $message];

    }
}