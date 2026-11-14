<?php

namespace App\Controller\admin;

use App\Entity\Question;
use App\Form\QuestionType;
use App\Repository\QuestionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/question')]
final class QuestionController extends AbstractController
{
    #[Route('/',name: 'app_question_index', methods: ['GET'])]
    public function index(QuestionRepository $questionRepository): Response
    {
        return $this->render('admin/question/index.html.twig', [
            'questions' => $questionRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_question_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $question = new Question();
        $form = $this->createForm(QuestionType::class, $question);
        $form->add('name_en', TextType::class, array("mapped" => false, "required" => true))
            ->add('description_en', TextareaType::class, array("mapped" => false, "required" => false));
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $question->translate('en')->setTranslatedName($form->get('name_en')->getData());
            $question->translate('en')->setTranslatedDescription($form->get('description_en')->getData());
            $question->mergeNewTranslations();
            $entityManager->persist($question);
            $entityManager->flush();

            return $this->redirectToRoute('app_question_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/question/new.html.twig', [
            'question' => $question,
            'form' => $form,
        ]);
    }



    #[Route('/{id}/edit', name: 'app_question_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Question $question, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(QuestionType::class, $question);
        $form->add('name_en', TextType::class, array("data" => $question->translate('en', false)->getTranslatedName(),"mapped" => false, "required" => true))
            ->add('description_en', TextareaType::class, array("data" => $question->translate('en', false)->getTranslatedDescription(),"mapped" => false, "required" => false));
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $question->translate('en')->setTranslatedName($form->get('name_en')->getData());
            $question->translate('en')->setTranslatedDescription($form->get('description_en')->getData());
            $question->mergeNewTranslations();
            $entityManager->flush();

            return $this->redirectToRoute('app_question_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/question/edit.html.twig', [
            'question' => $question,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_question_delete', methods: ['POST'])]
    public function delete(Request $request, Question $question, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$question->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($question);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_question_index', [], Response::HTTP_SEE_OTHER);
    }
}
