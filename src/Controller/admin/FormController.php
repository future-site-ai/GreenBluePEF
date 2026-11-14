<?php

namespace App\Controller\admin;

use App\Entity\Form as FormEntity;
use App\Form\FormType;
use App\Repository\FormRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/form')]
final class FormController extends AbstractController
{
    #[Route('/', name: 'app_form_index', methods: ['GET'])]
    public function index(FormRepository $formRepository): Response
    {
        return $this->render('admin/form_entity/index.html.twig', [
            'forms' => $formRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_form_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $form = new FormEntity();
        $form->setCreatedAt(new \DateTime());
        $formForm = $this->createForm(FormType::class, $form);
        $formForm->handleRequest($request);

        if ($formForm->isSubmitted() && $formForm->isValid()) {
            $entityManager->persist($form);
            $entityManager->flush();

            return $this->redirectToRoute('app_form_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/form_entity/new.html.twig', [
            'form_entity' => $form,
            'form' => $formForm,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_form_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, FormEntity $formEntity, EntityManagerInterface $entityManager): Response
    {
        $formForm = $this->createForm(FormType::class, $formEntity);
        $formForm->handleRequest($request);

        if ($formForm->isSubmitted() && $formForm->isValid()) {
            $formEntity->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            return $this->redirectToRoute('app_form_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/form_entity/edit.html.twig', [
            'form_entity' => $formEntity,
            'form' => $formForm,
        ]);
    }

    #[Route('/{id}', name: 'app_form_delete', methods: ['POST'])]
    public function delete(Request $request, FormEntity $formEntity, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$formEntity->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($formEntity);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_form_index', [], Response::HTTP_SEE_OTHER);
    }
}
