<?php

namespace App\Controller\admin;

use App\Entity\Category;
use App\Form\CategoryType;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/{_locale}/admin/category')]
#[IsGranted('ROLE_ADMIN')]
final class CategoryController extends AbstractController
{
    #[Route('/', name: 'app_category_index', methods: ['GET'])]
    public function index(CategoryRepository $categoryRepository): Response
    {
        return $this->render('admin/category/index.html.twig', [
            'categories' => $categoryRepository->findAllOrderedBySortOrder(),
        ]);
    }

    #[Route('/reorder', name: 'app_category_reorder', methods: ['GET'])]
    public function reorder(CategoryRepository $categoryRepository): Response
    {
        return $this->render('admin/category/reorder.html.twig', [
            'categories' => $categoryRepository->findAllOrderedBySortOrder(),
        ]);
    }

    #[Route('/reorder', name: 'app_category_reorder_save', methods: ['POST'])]
    public function reorderSave(Request $request, CategoryRepository $categoryRepository, EntityManagerInterface $entityManager): JsonResponse
    {
        $token = $request->headers->get('X-CSRF-TOKEN', '');
        if (!$this->isCsrfTokenValid('category_reorder', $token)) {
            return new JsonResponse(['ok' => false, 'error' => 'Invalid CSRF token.'], Response::HTTP_FORBIDDEN);
        }

        $payload = json_decode($request->getContent(), true);
        if (!\is_array($payload)) {
            return new JsonResponse(['ok' => false, 'error' => 'Invalid JSON body.'], Response::HTTP_BAD_REQUEST);
        }

        $ids = $payload['ids'] ?? null;
        if (!\is_array($ids) || $ids === []) {
            return new JsonResponse(['ok' => false, 'error' => 'Missing or empty "ids" array.'], Response::HTTP_BAD_REQUEST);
        }

        $ids = array_map(static fn (mixed $id): int => (int) $id, $ids);

        $all = $categoryRepository->findAllOrderedBySortOrder();
        $expected = array_map(static fn (Category $c): int => (int) $c->getId(), $all);
        $incoming = $ids;
        sort($expected);
        sort($incoming);
        if ($expected !== $incoming) {
            return new JsonResponse(['ok' => false, 'error' => 'Category id list must match all categories exactly.'], Response::HTTP_BAD_REQUEST);
        }

        foreach ($ids as $position => $id) {
            $category = $categoryRepository->find($id);
            if ($category === null) {
                return new JsonResponse(['ok' => false, 'error' => 'Unknown category id: '.$id], Response::HTTP_BAD_REQUEST);
            }
            $category->setSortOrder($position);
        }

        $entityManager->flush();

        return new JsonResponse(['ok' => true]);
    }

    #[Route('/new', name: 'app_category_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, CategoryRepository $categoryRepository): Response
    {
        $category = new Category();
        $form = $this->createForm(CategoryType::class, $category);
        $form->add('name_en', TextType::class, array("mapped" => false, "required" => true))
            ->add('description_en', TextareaType::class, array("mapped" => false, "required" => false));
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $category->translate('en')->setTranslatedName($form->get('name_en')->getData());
            $category->translate('en')->setTranslatedDescription($form->get('description_en')->getData());
            $category->mergeNewTranslations();
            $category->setSortOrder($categoryRepository->getNextSortOrder());
            $entityManager->persist($category);
            $entityManager->flush();

            return $this->redirectToRoute('app_category_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/category/new.html.twig', [
            'category' => $category,
            'form' => $form,
        ]);
    }



    #[Route('/{id}/edit', name: 'app_category_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        //$code = $category->getCode();
        $form = $this->createForm(CategoryType::class, $category);
        $form->add('name_en', TextType::class, array("data" => $category->translate('en', false)->getTranslatedName(),"mapped" => false, "required" => true))
            ->add('description_en', TextareaType::class, array("data" => $category->translate('en', false)->getTranslatedDescription(),"mapped" => false, "required" => false));
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            //$category->setCode($code);
            $category->translate('en')->setTranslatedName($form->get('name_en')->getData());
            $category->translate('en')->setTranslatedDescription($form->get('description_en')->getData());
            $category->mergeNewTranslations();

            $entityManager->flush();

            return $this->redirectToRoute('app_category_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/category/edit.html.twig', [
            'category' => $category,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_category_delete', methods: ['POST'])]
    public function delete(Request $request, Category $category, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$category->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($category);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_category_index', [], Response::HTTP_SEE_OTHER);
    }
}
