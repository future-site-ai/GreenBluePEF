<?php

namespace App\Controller\admin;

use App\Entity\FormSubmissionAnswer;
use App\Form\FormSubmissionAnswerType;
use App\Repository\FormSubmissionAnswerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/form-submission-answer')]
final class FormSubmissionAnswerController extends AbstractController
{
    #[Route('/', name: 'app_form_submission_answer_index', methods: ['GET'])]
    public function index(FormSubmissionAnswerRepository $formSubmissionAnswerRepository): Response
    {
        return $this->render('admin/form_submission_answer/index.html.twig', [
            'form_submission_answers' => $formSubmissionAnswerRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_form_submission_answer_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $formSubmissionAnswer = new FormSubmissionAnswer();
        $form = $this->createForm(FormSubmissionAnswerType::class, $formSubmissionAnswer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($formSubmissionAnswer);
            $entityManager->flush();

            return $this->redirectToRoute('app_form_submission_answer_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/form_submission_answer/new.html.twig', [
            'form_submission_answer' => $formSubmissionAnswer,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_form_submission_answer_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, FormSubmissionAnswer $formSubmissionAnswer, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(FormSubmissionAnswerType::class, $formSubmissionAnswer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_form_submission_answer_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/form_submission_answer/edit.html.twig', [
            'form_submission_answer' => $formSubmissionAnswer,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_form_submission_answer_delete', methods: ['POST'])]
    public function delete(Request $request, FormSubmissionAnswer $formSubmissionAnswer, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$formSubmissionAnswer->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($formSubmissionAnswer);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_form_submission_answer_index', [], Response::HTTP_SEE_OTHER);
    }
}
