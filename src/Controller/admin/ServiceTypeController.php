<?php

namespace App\Controller\admin;

use App\Entity\ServiceType;
use App\Form\ServiceTypeEntityFormType;
use App\Repository\ServiceTypeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/service-type')]
final class ServiceTypeController extends AbstractController
{
    #[Route('/', name: 'app_service_type_index', methods: ['GET'])]
    public function index(ServiceTypeRepository $serviceTypeRepository): Response
    {
        return $this->render('admin/service_type/index.html.twig', [
            'service_types' => $serviceTypeRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_service_type_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $serviceType = new ServiceType();
        $serviceType->setCreatedAt(new \DateTime());
        $form = $this->createForm(ServiceTypeEntityFormType::class, $serviceType);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($serviceType);
            $entityManager->flush();

            return $this->redirectToRoute('app_service_type_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/service_type/new.html.twig', [
            'service_type' => $serviceType,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_service_type_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ServiceType $serviceType, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ServiceTypeEntityFormType::class, $serviceType);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $serviceType->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            return $this->redirectToRoute('app_service_type_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/service_type/edit.html.twig', [
            'service_type' => $serviceType,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_service_type_delete', methods: ['POST'])]
    public function delete(Request $request, ServiceType $serviceType, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$serviceType->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($serviceType);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_service_type_index', [], Response::HTTP_SEE_OTHER);
    }
}
