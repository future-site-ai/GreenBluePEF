<?php

namespace App\Controller\admin;

use App\Entity\StudyStatus;
use App\Form\StudyStatusType;
use App\Repository\StudyStatusRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/study-status')]
final class StudyStatusController extends AbstractController
{
    #[Route('/', name: 'app_study_status_index', methods: ['GET'])]
    public function index(StudyStatusRepository $studyStatusRepository): Response
    {
        return $this->render('admin/study_status/index.html.twig', [
            'study_statuses' => $studyStatusRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_study_status_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $studyStatus = new StudyStatus();
        $studyStatus->setCreatedAt(new \DateTime());
        $form = $this->createForm(StudyStatusType::class, $studyStatus);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($studyStatus);
            $entityManager->flush();

            return $this->redirectToRoute('app_study_status_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/study_status/new.html.twig', [
            'study_status' => $studyStatus,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_study_status_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, StudyStatus $studyStatus, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(StudyStatusType::class, $studyStatus);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $studyStatus->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            return $this->redirectToRoute('app_study_status_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/study_status/edit.html.twig', [
            'study_status' => $studyStatus,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_study_status_delete', methods: ['POST'])]
    public function delete(Request $request, StudyStatus $studyStatus, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$studyStatus->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($studyStatus);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_study_status_index', [], Response::HTTP_SEE_OTHER);
    }
}
