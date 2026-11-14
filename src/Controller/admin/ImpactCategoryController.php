<?php

namespace App\Controller\admin;

use App\Entity\ImpactCategory;
use App\Form\ImpactCategoryType;
use App\Repository\ImpactCategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/impact-category')]
final class ImpactCategoryController extends AbstractController
{
    #[Route('/', name: 'app_impact_category_index', methods: ['GET'])]
    public function index(ImpactCategoryRepository $impactCategoryRepository): Response
    {
        return $this->render('admin/impact_category/index.html.twig', [
            'impact_categories' => $impactCategoryRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_impact_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $impactCategory = new ImpactCategory();
        $impactCategory->setCreatedAt(new \DateTime());
        $form = $this->createForm(ImpactCategoryType::class, $impactCategory);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($impactCategory);
            $entityManager->flush();

            return $this->redirectToRoute('app_impact_category_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/impact_category/new.html.twig', [
            'impact_category' => $impactCategory,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_impact_category_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ImpactCategory $impactCategory, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ImpactCategoryType::class, $impactCategory);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $impactCategory->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            return $this->redirectToRoute('app_impact_category_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/impact_category/edit.html.twig', [
            'impact_category' => $impactCategory,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_impact_category_delete', methods: ['POST'])]
    public function delete(Request $request, ImpactCategory $impactCategory, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$impactCategory->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($impactCategory);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_impact_category_index', [], Response::HTTP_SEE_OTHER);
    }
}
