<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Form\ProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class ProfileController extends AbstractController
{
    #[Route('/{_locale}/profile', name: 'app_profile')]
    public function index(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response|RedirectResponse {
        $user = $this->getUser();

        if (!$user instanceof User) {
            return $this->redirectToRoute('app_login');
        }

        $form = $this->createForm(ProfileType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string|null $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

            if ($plainPassword) {
                $user->setPassword($passwordHasher->hashPassword($user, $plainPassword));
            }

            $firstName = $user->getFirstName();
            $lastName  = $user->getLastName();
            if ($firstName || $lastName) {
                $user->setFullName(trim(($firstName ?? '') . ' ' . ($lastName ?? '')) ?: null);
            }

            $entityManager->flush();

            $this->addFlash('success', 'Your profile has been updated successfully');

            return $this->redirectToRoute('app_profile');
        }

        return $this->render('profile/index.html.twig', [
            'profileForm' => $form->createView(),
        ]);
    }

    #[Route('/{_locale}/profile/deactivate', name: 'app_profile_deactivate', methods: ['POST'])]
    public function deactivate(
        Request $request,
        EntityManagerInterface $entityManager,
        Security $security
    ): RedirectResponse {
        $user = $this->getUser();

        if (!$user instanceof User) {
            $locale = $request->attributes->get('_locale', 'en');
            return $this->redirectToRoute('app_login', ['_locale' => $locale]);
        }

        $locale = $request->attributes->get('_locale', 'en');

        if ($this->isCsrfTokenValid('deactivate'.$user->getId(), $request->getPayload()->getString('_token'))) {
            // Set deletedAt to now
            $user->setDeletedAt(new \DateTime());
            
            // Add _deleted to the email
            $email = $user->getEmail();
            if (!str_ends_with($email, '_deleted')) {
                $user->setEmail($email . '_deleted');
            }
            
            // Anonymize display names on soft-delete
            $user->setFirstName('deleted user');
            $user->setLastName('deleted user');
            
            $entityManager->persist($user);
            $entityManager->flush();
            
            // Logout the user
            $security->logout(false);
        }

        return $this->redirectToRoute('app_login', ['_locale' => $locale]);
    }
}
