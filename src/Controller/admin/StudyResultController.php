<?php

namespace App\Controller\admin;

use App\Entity\StudyResult;
use App\Form\StudyResultType;
use App\Repository\StudyResultRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/study-result')]
final class StudyResultController extends AbstractController
{
    #[Route('/', name: 'app_study_result_index', methods: ['GET'])]
    public function index(StudyResultRepository $studyResultRepository): Response
    {
        return $this->render('admin/study_result/index.html.twig', [
            'study_results' => $studyResultRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_study_result_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $studyResult = new StudyResult();
        $studyResult->setCreatedAt(new \DateTime());
        $form = $this->createForm(StudyResultType::class, $studyResult);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($studyResult);
            $entityManager->flush();

            return $this->redirectToRoute('app_study_result_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/study_result/new.html.twig', [
            'study_result' => $studyResult,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_study_result_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, StudyResult $studyResult, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(StudyResultType::class, $studyResult);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $studyResult->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            return $this->redirectToRoute('app_study_result_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/study_result/edit.html.twig', [
            'study_result' => $studyResult,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_study_result_delete', methods: ['POST'])]
    public function delete(Request $request, StudyResult $studyResult, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$studyResult->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($studyResult);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_study_result_index', [], Response::HTTP_SEE_OTHER);
    }
}
