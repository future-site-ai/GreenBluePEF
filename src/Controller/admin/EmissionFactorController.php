<?php

namespace App\Controller\admin;

use App\Entity\Dataset;
use App\Entity\EmissionFactor;
use App\Form\EmissionFactorType;
use App\Repository\EmissionFactorRepository;
use App\Service\EmissionFactorCsv;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/emission-factor')]
final class EmissionFactorController extends AbstractController
{
    #[Route('/', name: 'app_emission_factor_index', methods: ['GET'])]
    public function index(EmissionFactorRepository $emissionFactorRepository, EntityManagerInterface $em, #[Autowire('%env(EMISSION_DATASET_CODE)%')] string $activeDataset): Response
    {
        return $this->render('admin/emission_factor/index.html.twig', [
            'emission_factors' => $emissionFactorRepository->findBy(['deleted_at' => null]),
            'datasets' => $em->getRepository(Dataset::class)->findAll(),
            'active_dataset' => $activeDataset,
        ]);
    }

    #[Route('/export.csv', name: 'app_emission_factor_export', methods: ['GET'])]
    public function export(Request $request, EmissionFactorCsv $csv, EntityManagerInterface $em, #[Autowire('%env(EMISSION_DATASET_CODE)%')] string $defaultDataset): Response
    {
        $code = (string) $request->query->get('dataset', $defaultDataset);
        $dataset = $em->getRepository(Dataset::class)->findOneBy(['code' => $code]);
        if ($dataset === null) {
            throw $this->createNotFoundException('Dataset not found.');
        }
        $stream = $csv->export($dataset);

        return new StreamedResponse(static function () use ($stream): void {
            fpassthru($stream);
        }, Response::HTTP_OK, [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => sprintf('attachment; filename="emission-factors-%s.csv"', preg_replace('/[^A-Za-z0-9_-]/', '', $code)),
        ]);
    }

    #[Route('/import', name: 'app_emission_factor_import', methods: ['POST'])]
    public function import(Request $request, EmissionFactorCsv $csv): Response
    {
        if (!$this->isCsrfTokenValid('emission_factor_import', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid security token.');

            return $this->redirectToRoute('app_emission_factor_index');
        }
        $file = $request->files->get('csv');
        $code = strtoupper(trim((string) $request->request->get('dataset')));
        if (!$file instanceof UploadedFile || !$file->isValid() || $code === '' || !preg_match('/^[A-Z0-9_]{2,64}$/', $code)) {
            $this->addFlash('error', 'Choose a CSV file and a dataset code (letters, digits, underscore).');

            return $this->redirectToRoute('app_emission_factor_index');
        }

        try {
            $dataset = $csv->findOrCreateDataset($code, (string) $request->request->get('name') ?: $code);
            $r = $csv->import($file->getPathname(), $dataset);
            $this->addFlash('success', sprintf('Dataset %s: %d created, %d updated, %d skipped.', $code, $r['created'], $r['updated'], $r['skipped']));
            foreach (array_slice($r['errors'], 0, 10) as $error) {
                $this->addFlash('warning', $error);
            }
        } catch (\RuntimeException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_emission_factor_index');
    }

    #[Route('/new', name: 'app_emission_factor_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $emissionFactor = new EmissionFactor();
        $emissionFactor->setCreatedAt(new \DateTime());
        $form = $this->createForm(EmissionFactorType::class, $emissionFactor);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($emissionFactor);
            $entityManager->flush();

            return $this->redirectToRoute('app_emission_factor_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/emission_factor/new.html.twig', [
            'emission_factor' => $emissionFactor,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_emission_factor_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, EmissionFactor $emissionFactor, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(EmissionFactorType::class, $emissionFactor);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $emissionFactor->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            return $this->redirectToRoute('app_emission_factor_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/emission_factor/edit.html.twig', [
            'emission_factor' => $emissionFactor,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_emission_factor_delete', methods: ['POST'])]
    public function delete(Request $request, EmissionFactor $emissionFactor, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$emissionFactor->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($emissionFactor);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_emission_factor_index', [], Response::HTTP_SEE_OTHER);
    }
}
