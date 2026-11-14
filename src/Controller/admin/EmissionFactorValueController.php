<?php

namespace App\Controller\admin;

use App\Entity\EmissionFactorValue;
use App\Form\EmissionFactorValueType;
use App\Repository\EmissionFactorValueRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/emission-factor-value')]
final class EmissionFactorValueController extends AbstractController
{
    #[Route('/check-duplicate', name: 'app_emission_factor_value_check_duplicate', methods: ['GET'])]
    public function checkDuplicate(Request $request, EmissionFactorValueRepository $repository): JsonResponse
    {
        $emissionFactorId = (int) $request->query->get('emissionFactor');
        $impactCategoryId = (int) $request->query->get('impactCategory');
        $excludeId = $request->query->has('excludeId')
            ? (int) $request->query->get('excludeId')
            : null;

        if ($emissionFactorId <= 0 || $impactCategoryId <= 0) {
            return new JsonResponse(['duplicate' => false]);
        }

        $duplicate = $repository->existsDuplicate($emissionFactorId, $impactCategoryId, $excludeId);

        return new JsonResponse(['duplicate' => $duplicate]);
    }

    #[Route('/', name: 'app_emission_factor_value_index', methods: ['GET'])]
    public function index(EmissionFactorValueRepository $emissionFactorValueRepository): Response
    {
        return $this->render('admin/emission_factor_value/index.html.twig', [
            'emission_factor_values' => $emissionFactorValueRepository->findBy(['deleted_at' => null]),
        ]);
    }

    #[Route('/new', name: 'app_emission_factor_value_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $emissionFactorValue = new EmissionFactorValue();
        $form = $this->createForm(EmissionFactorValueType::class, $emissionFactorValue);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($emissionFactorValue);
            $entityManager->flush();

            return $this->redirectToRoute('app_emission_factor_value_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/emission_factor_value/new.html.twig', [
            'emission_factor_value' => $emissionFactorValue,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_emission_factor_value_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, EmissionFactorValue $emissionFactorValue, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(EmissionFactorValueType::class, $emissionFactorValue);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_emission_factor_value_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/emission_factor_value/edit.html.twig', [
            'emission_factor_value' => $emissionFactorValue,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_emission_factor_value_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, EmissionFactorValue $emissionFactorValue, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$emissionFactorValue->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($emissionFactorValue);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_emission_factor_value_index', [], Response::HTTP_SEE_OTHER);
    }
}
