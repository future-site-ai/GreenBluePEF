<?php

namespace App\Controller\admin;

use App\Entity\MaterialCategory;
use App\Form\MaterialCategoryType;
use App\Repository\MaterialCategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/material-category')]
final class MaterialCategoryController extends AbstractController
{
    #[Route('/', name: 'app_material_category_index', methods: ['GET'])]
    public function index(MaterialCategoryRepository $materialCategoryRepository): Response
    {
        return $this->render('admin/material_category/index.html.twig', [
            'material_categories' => $materialCategoryRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_material_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $materialCategory = new MaterialCategory();
        $materialCategory->setCreatedAt(new \DateTime());
        $form = $this->createForm(MaterialCategoryType::class, $materialCategory);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($materialCategory);
            $entityManager->flush();

            return $this->redirectToRoute('app_material_category_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/material_category/new.html.twig', [
            'material_category' => $materialCategory,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_material_category_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, MaterialCategory $materialCategory, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(MaterialCategoryType::class, $materialCategory);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $materialCategory->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            return $this->redirectToRoute('app_material_category_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/material_category/edit.html.twig', [
            'material_category' => $materialCategory,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_material_category_delete', methods: ['POST'])]
    public function delete(Request $request, MaterialCategory $materialCategory, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$materialCategory->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($materialCategory);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_material_category_index', [], Response::HTTP_SEE_OTHER);
    }
}
