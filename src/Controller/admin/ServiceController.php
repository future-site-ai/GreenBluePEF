<?php

namespace App\Controller\admin;

use App\Entity\Service;
use App\Form\ServiceType;
use App\Repository\ServiceRepository;
use App\Service\CardPhotoUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/service')]
final class ServiceController extends AbstractController
{
    #[Route('/', name: 'app_service_index', methods: ['GET'])]
    public function index(ServiceRepository $serviceRepository): Response
    {
        return $this->render('admin/service/index.html.twig', [
            'services' => $serviceRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_service_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, CardPhotoUploader $cardPhotoUploader): Response
    {
        $service = new Service();
        $service->setCreatedAt(new \DateTime());
        $form = $this->createForm(ServiceType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleCardPhoto($form, $service, $cardPhotoUploader);
            $entityManager->persist($service);
            $entityManager->flush();

            return $this->redirectToRoute('app_service_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/service/new.html.twig', [
            'service' => $service,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_service_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Service $service, EntityManagerInterface $entityManager, CardPhotoUploader $cardPhotoUploader): Response
    {
        $form = $this->createForm(ServiceType::class, $service);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleCardPhoto($form, $service, $cardPhotoUploader);
            $service->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            return $this->redirectToRoute('app_service_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/service/edit.html.twig', [
            'service' => $service,
            'form' => $form,
        ]);
    }

    private function handleCardPhoto(\Symfony\Component\Form\FormInterface $form, Service $service, CardPhotoUploader $cardPhotoUploader): void
    {
        /** @var UploadedFile|null $file */
        $file = $form->get('cardPhoto')->getData();
        if ($file instanceof UploadedFile) {
            $cardPhotoUploader->delete($service->getCardPhoto());
            $filename = $cardPhotoUploader->upload($file);
            $service->setCardPhoto($filename);
        }
    }

    #[Route('/{id}/delete-card-photo', name: 'app_service_delete_card_photo', methods: ['POST'])]
    public function deleteCardPhoto(Request $request, Service $service, EntityManagerInterface $entityManager, CardPhotoUploader $cardPhotoUploader): JsonResponse
    {
        $token = $request->request->get('_token') ?? $request->getPayload()->get('_token');
        if (!$this->isCsrfTokenValid('delete_card_photo' . $service->getId(), $token)) {
            return new JsonResponse(['success' => false, 'error' => 'Invalid CSRF token'], Response::HTTP_FORBIDDEN);
        }

        $cardPhotoUploader->delete($service->getCardPhoto());
        $service->setCardPhoto(null);
        $service->setUpdatedAt(new \DateTime());
        $entityManager->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/{id}', name: 'app_service_delete', methods: ['POST'])]
    public function delete(Request $request, Service $service, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$service->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($service);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_service_index', [], Response::HTTP_SEE_OTHER);
    }
}
