<?php

namespace App\Controller\admin;

use App\Entity\Study;
use App\Form\StudyFormType;
use App\Repository\StudyRepository;
use App\Service\StudyProcess\StudyReportBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/study')]
final class StudyController extends AbstractController
{
    #[Route('/', name: 'app_study_index', methods: ['GET'])]
    public function index(StudyRepository $studyRepository): Response
    {
        return $this->render('admin/study/index.html.twig', [
            'studies' => $studyRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_study_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $study = new Study();
        $study->setCreatedAt(new \DateTime());
        $form = $this->createForm(StudyFormType::class, $study);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($study);
            $entityManager->flush();

            return $this->redirectToRoute('app_study_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/study/new.html.twig', [
            'study' => $study,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_study_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Study $study, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(StudyFormType::class, $study);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $study->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            return $this->redirectToRoute('app_study_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/study/edit.html.twig', [
            'study' => $study,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_study_delete', methods: ['POST'])]
    public function delete(Request $request, Study $study, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$study->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($study);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_study_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/report', name: 'app_study_report', methods: ['GET'])]
    public function report(Study $study, Request $request, StudyReportBuilder $studyReportBuilder): Response
    {
        $report = $studyReportBuilder->build($study);
        $backUrl = $request->query->getString('back', '');
        if ($backUrl === '') {
            $backUrl = (string) $request->headers->get('referer', '');
        }
        if ($backUrl !== '' && !str_starts_with($backUrl, '/')) {
            $parts = parse_url($backUrl);
            $sameHost = isset($parts['host']) && $parts['host'] === $request->getHost();
            if ($sameHost) {
                $path = $parts['path'] ?? '/';
                $query = isset($parts['query']) ? '?'.$parts['query'] : '';
                $fragment = isset($parts['fragment']) ? '#'.$parts['fragment'] : '';
                $backUrl = $path.$query.$fragment;
            } else {
                $backUrl = '';
            }
        }

        return $this->render('study/report.html.twig', [
            'study' => $study,
            'report' => $report,
            'backRoute' => 'app_study_index',
            'backUrl' => $backUrl,
            'isAdmin' => true,
        ]);
    }
}
