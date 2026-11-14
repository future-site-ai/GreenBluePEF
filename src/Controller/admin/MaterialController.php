<?php

namespace App\Controller\admin;

use App\Entity\Material;
use App\Form\MaterialType;
use App\Repository\MaterialRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

#[Route('/{_locale}/admin/material')]
final class MaterialController extends AbstractController
{
    #[Route('/', name: 'app_material_index', methods: ['GET'])]
    public function index(MaterialRepository $materialRepository): Response
    {
        return $this->render('admin/material/index.html.twig', [
            'materials' => $materialRepository->findBy(['deleted_at' => null]),
        ]);
    }

    #[Route('/new', name: 'app_material_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $material = new Material();
        $material->setCreatedAt(new \DateTime());
        $form = $this->createForm(MaterialType::class, $material);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $photoFile */
            $photoFile = $form->get('photo')->getData();

            if ($photoFile) {
                $newFilename = bin2hex(random_bytes(5)) . '.' . $photoFile->guessExtension();

                try {
                    $photoFile->move(
                        $this->getParameter('materials_directory'),
                        $newFilename
                    );
                } catch (FileException $e) {
                    // Handle exception if needed
                }

                $material->setPhoto($newFilename);
            }

            $entityManager->persist($material);
            $entityManager->flush();

            return $this->redirectToRoute('app_material_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/material/new.html.twig', [
            'material' => $material,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_material_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Material $material, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(MaterialType::class, $material);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            /** @var UploadedFile $photoFile */
            $photoFile = $form->get('photo')->getData();

            if ($photoFile) {
                $newFilename = bin2hex(random_bytes(5)) . '.' . $photoFile->guessExtension();

                try {
                    $photoFile->move(
                        $this->getParameter('materials_directory'),
                        $newFilename
                    );
                } catch (FileException $e) {
                    // Handle exception if needed
                }

                $material->setPhoto($newFilename);
            }

            $material->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            return $this->redirectToRoute('app_material_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/material/edit.html.twig', [
            'material' => $material,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_material_delete', methods: ['POST'])]
    public function delete(Request $request, Material $material, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$material->getId(), $request->getPayload()->getString('_token'))) {

            $emissions = $material->getEmissionFactors();
                foreach ($emissions as $emission) {
                    $emission->setDeletedAt(new \DateTime());
                    $entityManager->persist($emission);
                    foreach ( $emission->getEmissionFactorValues() as $value) {
                        $value->setDeletedAt(new \DateTime());
                        $entityManager->persist($value);
                    }
                }

            $material->setDeletedAt(new \DateTime());

            $entityManager->persist($material);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_material_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/delete-photo', name: 'app_material_delete_photo', methods: ['POST'])]
    public function deletePhoto(Request $request, Material $material, EntityManagerInterface $entityManager): \Symfony\Component\HttpFoundation\JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if ($this->isCsrfTokenValid('delete_photo'.$material->getId(), $data['_token'] ?? '')) {
            if ($material->getPhoto()) {
                $oldFilePath = $this->getParameter('materials_directory') . '/' . $material->getPhoto();
                $newFilePath = $this->getParameter('deleted_directory') . '/' . $material->getPhoto();
                if (file_exists($oldFilePath)) {
                    if (!is_dir($this->getParameter('deleted_directory'))) {
                        mkdir($this->getParameter('deleted_directory'), 0777, true);
                    }
                    rename($oldFilePath, $newFilePath);
                }
                $material->setPhoto(null);
                $entityManager->flush();
                return $this->json(['success' => true]);
            }
        }
        return $this->json(['success' => false], 400);
    }
}
