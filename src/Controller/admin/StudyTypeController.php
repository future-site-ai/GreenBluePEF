<?php

namespace App\Controller\admin;

use App\Entity\StudyType;
use App\Form\StudyType as StudyTypeForm;
use App\Repository\StudyTypeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/study-type')]
final class StudyTypeController extends AbstractController
{
    #[Route('/', name: 'app_study_type_index', methods: ['GET'])]
    public function index(StudyTypeRepository $studyTypeRepository): Response
    {
        return $this->render('admin/study_type/index.html.twig', [
            'study_types' => $studyTypeRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_study_type_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $studyType = new StudyType();
        $studyType->setCreatedAt(new \DateTime());
        $form = $this->createForm(StudyTypeForm::class, $studyType);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($studyType);
            $entityManager->flush();

            return $this->redirectToRoute('app_study_type_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/study_type/new.html.twig', [
            'study_type' => $studyType,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_study_type_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, StudyType $studyType, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(StudyTypeForm::class, $studyType);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $studyType->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            return $this->redirectToRoute('app_study_type_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/study_type/edit.html.twig', [
            'study_type' => $studyType,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_study_type_delete', methods: ['POST'])]
    public function delete(Request $request, StudyType $studyType, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$studyType->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($studyType);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_study_type_index', [], Response::HTTP_SEE_OTHER);
    }
}
