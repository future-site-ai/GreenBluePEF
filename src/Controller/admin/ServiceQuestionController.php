<?php

namespace App\Controller\admin;

use App\Entity\ServiceQuestion;
use App\Form\ServiceQuestionType;
use App\Repository\ServiceQuestionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/service-question')]
final class ServiceQuestionController extends AbstractController
{
    #[Route('/', name: 'app_service_question_index', methods: ['GET'])]
    public function index(ServiceQuestionRepository $serviceQuestionRepository): Response
    {
        return $this->render('admin/service_question/index.html.twig', [
            'service_questions' => $serviceQuestionRepository->findAllNonDeleted(),
        ]);
    }

    #[Route('/new', name: 'app_service_question_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $serviceQuestion = new ServiceQuestion();
        $serviceQuestion->setCreatedAt(new \DateTime());
        $form = $this->createForm(ServiceQuestionType::class, $serviceQuestion);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($serviceQuestion);
            $entityManager->flush();

            return $this->redirectToRoute('app_service_question_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/service_question/new.html.twig', [
            'service_question' => $serviceQuestion,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_service_question_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ServiceQuestion $serviceQuestion, EntityManagerInterface $entityManager): Response
    {
        if ($serviceQuestion->getDeletedAt() !== null) {
            throw $this->createNotFoundException();
        }

        $form = $this->createForm(ServiceQuestionType::class, $serviceQuestion);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $serviceQuestion->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            return $this->redirectToRoute('app_service_question_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/service_question/edit.html.twig', [
            'service_question' => $serviceQuestion,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_service_question_delete', methods: ['POST'])]
    public function delete(Request $request, ServiceQuestion $serviceQuestion, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$serviceQuestion->getId(), $request->getPayload()->getString('_token'))) {
            if ($serviceQuestion->getDeletedAt() === null) {
                $serviceQuestion->setDeletedAt(new \DateTime());
                $entityManager->flush();
                $this->addFlash('success', 'Service question removed.');
            }
        }

        return $this->redirectToRoute('app_service_question_index', [], Response::HTTP_SEE_OTHER);
    }
}
