<?php

namespace App\Controller\admin;

use App\Entity\FormSubmission;
use App\Form\FormSubmissionType;
use App\Repository\FormSubmissionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/form-submission')]
final class FormSubmissionController extends AbstractController
{
    #[Route('/', name: 'app_form_submission_index', methods: ['GET'])]
    public function index(FormSubmissionRepository $formSubmissionRepository): Response
    {
        return $this->render('admin/form_submission/index.html.twig', [
            'form_submissions' => $formSubmissionRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_form_submission_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $formSubmission = new FormSubmission();
        $formSubmission->setCreatedAt(new \DateTime());
        $form = $this->createForm(FormSubmissionType::class, $formSubmission);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($formSubmission);
            $entityManager->flush();

            return $this->redirectToRoute('app_form_submission_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/form_submission/new.html.twig', [
            'form_submission' => $formSubmission,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_form_submission_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, FormSubmission $formSubmission, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(FormSubmissionType::class, $formSubmission);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $formSubmission->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            return $this->redirectToRoute('app_form_submission_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/form_submission/edit.html.twig', [
            'form_submission' => $formSubmission,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_form_submission_delete', methods: ['POST'])]
    public function delete(Request $request, FormSubmission $formSubmission, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$formSubmission->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($formSubmission);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_form_submission_index', [], Response::HTTP_SEE_OTHER);
    }
}
