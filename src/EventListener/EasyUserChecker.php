<?php

namespace App\EventListener;
use App\Entity\User;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\Exception\DisabledException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

class EasyUserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {

        /** @var User $user */
        if(!is_null($user->getDeletedAt())){
            throw new DisabledException('User account is disabled');
        }

        if(!$user->isVerified()){
            throw new CustomUserMessageAccountStatusException('User account is still not verified');
        }


    }

    // I'm not using the post authorization check, but needs to have an implementation to satisfy the interface.
    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
    }
}