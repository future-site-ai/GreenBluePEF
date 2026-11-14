<?php

declare(strict_types=1);

namespace App\Controller\user;

use App\Entity\Study;
use App\Entity\User;
use App\Repository\RegionRepository;
use App\Repository\ServiceQuestionRepository;
use App\Repository\ServiceRepository;
use App\Repository\StudyRepository;
use App\Repository\StudyStatusRepository;
use App\Repository\StudyTypeRepository;
use App\Service\StudyProcess\StudyProcessFormFactory;
use App\Service\StudyProcess\StudyProcessFormSubmitHandler;
use App\Service\StudyProcess\StudyReportBuilder;
use App\Service\StudyProcess\StudyTimelineComparisonBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/user')]
class UserDashboardController extends AbstractController
{

    #[Route('/dashboard', name: 'user_dashboard', methods: ['GET'])]
    public function index(
        RegionRepository $regionRepository,
        StudyTypeRepository $studyTypeRepository,
        StudyRepository $studyRepository,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $studyCountTotal = $studyRepository->countNonDeletedForUser($user);
        $studyCountSubmitted = $studyRepository->countSubmittedForUser($user);
        $studyCountDraft = $studyRepository->countDraftForUser($user);
        $draftStudies = $studyRepository->findDraftStudiesForUser($user);
        $regions = $regionRepository->findAll();
        $studyTypes = $studyTypeRepository->findBy(['deleted_at' => null], ['name' => 'ASC']);

        $regionsList = [];
        $servicesByRegionId = [];
        foreach ($regions as $region) {
            $regionsList[] = [
                'id' => $region->getId(),
                'name' => $region->getName(),
                'cardPhoto' => $region->getCardPhoto(),
            ];
            $servicesByRegionId[$region->getId()] = [];
            foreach ($region->getServices() as $service) {

                if($service->getDeletedAt() !== null || !$service->isActive()){
                    continue;
                }

                $servicesByRegionId[$region->getId()][] = [
                    'id' => $service->getId(),
                    'name' => $service->getName(),
                    'serviceTypeName' => $service->getServiceType()?->getName(),
                    'serviceTypeCode' => $service->getServiceType()?->getCode(),
                    'cardPhoto' => $service->getCardPhoto(),
                    'isUnderStudy' => $service->isUnderStudy(),
                ];
            }
        }

        return $this->render('user/dashboard/index.html.twig', [
            'user' => $user,
            'studyTypes' => $studyTypes,
            'servicesByRegionId' => $servicesByRegionId,
            'regionsList' => $regionsList,
            'study_count_total' => $studyCountTotal,
            'study_count_submitted' => $studyCountSubmitted,
            'study_count_draft' => $studyCountDraft,
            'draft_studies' => $draftStudies,
        ]);
    }

    #[Route('/study', name: 'user_study', methods: ['GET', 'POST'])]
    public function study(
        Request $request,
        ServiceRepository $serviceRepository,
        StudyTypeRepository $studyTypeRepository,
        StudyStatusRepository $studyStatusRepository,
        RegionRepository $regionRepository,
        EntityManagerInterface $em
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('user_study_start', (string) $request->request->get('_token'))) {
                $this->addFlash('error', 'Invalid security token.');
                return $this->redirectToRoute('user_dashboard', ['_locale' => $request->getLocale()]);
            }

            $serviceId = (int) $request->request->get('service_id');
            $regionId = (int) $request->request->get('region_id');
            $studyTypeId = (int) $request->request->get('study_type_id');
            $unitNumber = $request->request->get('unit_number');
            $startDate = $request->request->get('start_date');
            $endDate = $request->request->get('end_date');
            $studyDate = $request->request->get('study_date');

            $service = $serviceRepository->find($serviceId);
            $region = $regionRepository->find($regionId);
            $studyType = $studyTypeRepository->find($studyTypeId);
            $studyStatus = $studyStatusRepository->findOneBy(['deleted_at' => null], ['id' => 'ASC']);

            if (!$service || !$studyType || !$studyStatus) {
                $this->addFlash('error', 'Invalid service, study type, or missing study status.');
                return $this->redirectToRoute('user_dashboard', ['_locale' => $request->getLocale()]);
            }

            if (!$region || !$service->getRegions()->contains($region)) {
                $this->addFlash('error', 'Invalid region or the selected service is not available in that region.');
                return $this->redirectToRoute('user_dashboard', ['_locale' => $request->getLocale()]);
            }

            $code = $studyType->getCode() ? strtoupper($studyType->getCode()) : '';
            if ($code === 'PER_UNIT' && $studyDate) {
                $startDate = $studyDate;
                $endDate = $studyDate;
            }

            $start = $startDate ? \DateTime::createFromFormat('Y-m-d', $startDate) : null;
            $end = $endDate ? \DateTime::createFromFormat('Y-m-d', $endDate) : null;

            if (!$start || !$end) {
                $this->addFlash('error', 'Please provide valid dates.');
                return $this->redirectToRoute('user_dashboard', ['_locale' => $request->getLocale()]);
            }

            $unitNumberFloat = $unitNumber !== null && $unitNumber !== '' ? (float) $unitNumber : null;
            if ($unitNumberFloat === null || $unitNumberFloat <= 0) {
                $this->addFlash('error', 'Please provide a valid number of participants.');
                return $this->redirectToRoute('user_dashboard', ['_locale' => $request->getLocale()]);
            }

            $study = new Study();
            $study->setUser($user);
            $study->setService($service);
            $study->setRegion($region);
            $study->setStudyType($studyType);
            $study->setStudyStatus($studyStatus);
            $study->setName($service->getName() . ' - ' . $studyType->getName());
            $study->setStartDate($start);
            $study->setEndDate($end);
            $study->setUnitNumber($unitNumberFloat);
            $study->setCreatedAt(new \DateTime());
            $study->setUpdatedAt(new \DateTime());

            $em->persist($study);
            $em->flush();

            $this->addFlash('success', 'Study started successfully.');

            return $this->redirectToRoute('user_study_process', ['id'=> $study->getId(), '_locale' => $request->getLocale()]);
        }


        $studies = $user->getStudies();

        return $this->render('user/study/index.html.twig', [
            'user' => $user,
            'studies' => $studies,
        ]);
    }

    #[Route('/study/{id}', name: 'user_study_process', methods: ['GET', 'POST'])]
    public function studyProcess(Study $study, Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($study->getUser() !== $user) {
            $this->addFlash('error', 'You are not authorized to access this study.');
            return $this->redirectToRoute('user_study', ['_locale' => $request->getLocale()]);
        }

        $studyTypeCode = $study->getStudyType()?->getCode();
        /** @var array<string, array{category: ?\App\Entity\Category, categoryName: string, items: list<mixed>}> $buckets */
        $buckets = [];
        foreach ($study->getService()->getServiceQuestions() as $serviceQuestion) {
            if ($serviceQuestion->getDeletedAt() !== null) {
                continue;
            }
            if ($serviceQuestion->getStudyType()?->getCode() !== $studyTypeCode) {
                continue;
            }
            $question = $serviceQuestion->getQuestion();
            if ($question === null) {
                continue;
            }
            $formCodes = [];
            foreach ($question->getForms() as $form) {
                $code = $form->getCode();
                if ($code !== null && $code !== '') {
                    $formCodes[] = $code;
                }
            }
            $category = $question->getCategory();
            $bucketKey = $category !== null ? (string) $category->getId() : '0';
            if (!isset($buckets[$bucketKey])) {
                $buckets[$bucketKey] = [
                    'category' => $category,
                    'categoryName' => $category !== null ? (string) $category : '',
                    'items' => [],
                ];
            }
            $buckets[$bucketKey]['items'][] = [
                'question' => $question,
                'serviceQuestionId' => $serviceQuestion->getId(),
                'formCodes' => $formCodes,
            ];
        }

        foreach ($buckets as &$bucket) {
            usort(
                $bucket['items'],
                static fn (array $a, array $b): int => strcasecmp((string) $a['question'], (string) $b['question'])
            );
        }
        unset($bucket);

        uasort(
            $buckets,
            static function (array $a, array $b): int {
                $aCat = $a['category'] ?? null;
                $bCat = $b['category'] ?? null;
                if ($aCat === null && $bCat === null) {
                    return strcasecmp($a['categoryName'], $b['categoryName']);
                }
                if ($aCat === null) {
                    return 1;
                }
                if ($bCat === null) {
                    return -1;
                }
                $cmp = $aCat->getSortOrder() <=> $bCat->getSortOrder();
                if ($cmp !== 0) {
                    return $cmp;
                }

                return strcasecmp($a['categoryName'], $b['categoryName']);
            }
        );

        $studyProcessCategories = array_values($buckets);

        return $this->render('user/study/study.html.twig', [
            'user' => $user,
            'study' => $study,
            'studyProcessCategories' => $studyProcessCategories,
        ]);
    }

    #[Route('/study/{id}/question/{serviceQuestionId}/forms', name: 'user_study_question_forms', methods: ['GET'])]
    public function studyQuestionForms(
        Study $study,
        int $serviceQuestionId,
        StudyProcessFormFactory $studyProcessFormFactory,
        ServiceQuestionRepository $serviceQuestionRepository,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        if ($study->getUser() !== $user) {
            throw $this->createAccessDeniedException();
        }

        $serviceQuestion = $serviceQuestionRepository->findNonDeletedById($serviceQuestionId);
        if ($serviceQuestion === null) {
            throw $this->createNotFoundException();
        }
        if ($serviceQuestion->getService()?->getId() !== $study->getService()?->getId()) {
            throw $this->createNotFoundException();
        }
        if ($serviceQuestion->getStudyType()?->getCode() !== $study->getStudyType()?->getCode()) {
            throw $this->createNotFoundException();
        }

        $question = $serviceQuestion->getQuestion();
        if ($question === null) {
            throw $this->createNotFoundException();
        }

        $readOnly = $study->isSubmitted();

        $formCodes = [];
        foreach ($question->getForms() as $form) {
            $code = $form->getCode();
            if ($code !== null && $code !== '') {
                $formCodes[] = $code;
            }
        }

        $forms = [];
        foreach ($formCodes as $code) {
            $view = $studyProcessFormFactory->create($code, $study, $serviceQuestion);
            if ($view !== null) {
                $arr = $view->toArray();
                $arr['variables']['readOnly'] = $readOnly;
                $forms[] = $arr;
            }
        }

        return $this->render('user/study/_study_question_forms_fragment.html.twig', [
            'forms' => $forms,
            'formCodes' => $formCodes,
            'readOnly' => $readOnly,
        ]);
    }

    #[Route('/study/{id}/form-submit', name: 'user_study_form_submit', methods: ['POST'])]
    public function studyFormSubmit(
        Study $study,
        Request $request,
        StudyProcessFormSubmitHandler $studyProcessFormSubmitHandler,
    ): JsonResponse {
        /** @var User $user */
        $user = $this->getUser();

        if ($study->getUser() !== $user) {
            return new JsonResponse(['error' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        if ($study->isSubmitted()) {
            return new JsonResponse(
                ['error' => 'This study has been submitted and cannot be modified.'],
                Response::HTTP_CONFLICT,
            );
        }

        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return new JsonResponse(['error' => 'Invalid JSON body'], Response::HTTP_BAD_REQUEST);
        }

        $token = $data['_token'] ?? '';
        if (!$this->isCsrfTokenValid('study_process_form', (string) $token)) {
            return new JsonResponse(['error' => 'Invalid CSRF token'], Response::HTTP_FORBIDDEN);
        }

        $formCode = isset($data['formCode']) ? (string) $data['formCode'] : '';
        $serviceQuestionId = isset($data['serviceQuestionId']) ? (int) $data['serviceQuestionId'] : 0;
        if ($serviceQuestionId <= 0) {
            return new JsonResponse(['error' => 'Missing serviceQuestionId'], Response::HTTP_BAD_REQUEST);
        }
        $rows = $data['rows'] ?? [];
        if (!\is_array($rows)) {
            return new JsonResponse(['error' => 'Invalid rows'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $result = $studyProcessFormSubmitHandler->handle($study, $formCode, $serviceQuestionId, $rows);
        } catch (BadRequestHttpException $e) {
            return new JsonResponse(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        } catch (\JsonException $e) {
            return new JsonResponse(['error' => 'Invalid stored data'], Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse($result->toJsonResponseBody());
    }

    #[Route('/study/{id}/submit', name: 'user_study_submit', methods: ['POST'])]
    public function submitStudy(
        Study $study,
        Request $request,
        StudyStatusRepository $studyStatusRepository,
        EntityManagerInterface $em,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        if ($study->getUser() !== $user) {
            $this->addFlash('error', 'You are not authorized to access this study.');
            return $this->redirectToRoute('user_study', ['_locale' => $request->getLocale()]);
        }

        if (!$this->isCsrfTokenValid('user_study_submit', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Invalid security token.');
            return $this->redirectToRoute('user_study_process', ['id' => $study->getId(), '_locale' => $request->getLocale()]);
        }

        if ($study->isSubmitted()) {
            $this->addFlash('info', 'This study is already submitted.');
            return $this->redirectToRoute('user_study_process', ['id' => $study->getId(), '_locale' => $request->getLocale()]);
        }

        $submittedStatus = $studyStatusRepository->findOneNonDeletedByCode('SUBMITTED')
            ?? $studyStatusRepository->findOneNonDeletedByCode('SUBMITED');
        if ($submittedStatus === null) {
            $this->addFlash(
                'error',
                'The “Submitted” study status is not configured in the system. Please contact an administrator.',
            );
            return $this->redirectToRoute('user_study_process', ['id' => $study->getId(), '_locale' => $request->getLocale()]);
        }

        $now = new \DateTime();
        $study->setStudyStatus($submittedStatus);
        $study->setSubmittedAt($now);
        $study->setUpdatedAt($now);
        $em->flush();

        $this->addFlash('success', 'Your study has been submitted successfully. It is now saved in your study history and can no longer be edited.');

        return $this->redirectToRoute('user_study_process', ['id' => $study->getId(), '_locale' => $request->getLocale()]);
    }

    #[Route('/study/{id}/report', name: 'user_study_report', methods: ['GET'])]
    public function studyReport(Study $study, Request $request, StudyReportBuilder $studyReportBuilder): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($study->getUser() !== $user) {
            $this->addFlash('error', 'You are not authorized to access this study.');

            return $this->redirectToRoute('user_study', ['_locale' => $request->getLocale()]);
        }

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
            'backRoute' => 'user_study',
            'backUrl' => $backUrl,
            'isAdmin' => false,
        ]);
    }

    #[Route('/study-results-timeline', name: 'user_study_results_timeline', methods: ['GET'])]
    public function studyResultsTimeline(
        Request $request,
        StudyRepository $studyRepository,
        StudyTimelineComparisonBuilder $studyTimelineComparisonBuilder,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();

        $allStudies = $studyRepository->findNonDeletedForUser($user);
        $groups = $studyTimelineComparisonBuilder->distinctServiceStudyTypeGroups($allStudies);

        $group = $request->query->get('group');
        $serviceId = 0;
        $studyTypeId = 0;
        if (\is_string($group) && $group !== '' && str_contains($group, '__')) {
            $parts = explode('__', $group, 2);
            $serviceId = (int) trim($parts[0]);
            $studyTypeId = (int) trim($parts[1]);
        } else {
            $serviceId = (int) $request->query->get('service_id', 0);
            $studyTypeId = (int) $request->query->get('study_type_id', 0);
        }

        $comparison = null;
        $studyLibrary = [];
        /** @var list<int> $selectedStudyIds */
        $selectedStudyIds = [];
        $applyFilter = $request->query->getBoolean('apply_filter');

        if ($serviceId > 0 && $studyTypeId > 0) {
            $allowed = false;
            foreach ($groups as $g) {
                if ($g['serviceId'] === $serviceId && $g['studyTypeId'] === $studyTypeId) {
                    $allowed = true;
                    break;
                }
            }
            if ($allowed) {
                $pool = $studyRepository->findForUserByServiceAndStudyType($user, $serviceId, $studyTypeId);
                foreach ($pool as $study) {
                    $studyLibrary[] = [
                        'id' => (int) $study->getId(),
                        'name' => (string) $study->getName(),
                        'isSubmitted' => $study->isSubmitted(),
                        'statusLabel' => $study->getStudyStatus() !== null ? (string) $study->getStudyStatus()->getName() : '—',
                        'region' => $study->getRegion() !== null ? (string) $study->getRegion()->getName() : '—',
                        'start' => $study->getStartDate() !== null ? $study->getStartDate()->format('Y-m-d') : '',
                        'end' => $study->getEndDate() !== null ? $study->getEndDate()->format('Y-m-d') : '',
                    ];
                }

                $poolIds = array_map(static fn (Study $s): int => (int) $s->getId(), $pool);
                $requestedIds = [];
                // study_ids comes from checkboxes (study_ids[]=1&study_ids[]=2) — must not use query->get(),
                // which only allows scalars and throws for array values (Symfony InputBag).
                $queryAll = $request->query->all();
                $rawStudyIds = $queryAll['study_ids'] ?? null;
                if (\is_array($rawStudyIds)) {
                    foreach ($rawStudyIds as $v) {
                        $id = (int) $v;
                        if ($id > 0) {
                            $requestedIds[] = $id;
                        }
                    }
                } elseif ($rawStudyIds !== null && $rawStudyIds !== '') {
                    $id = (int) $rawStudyIds;
                    if ($id > 0) {
                        $requestedIds[] = $id;
                    }
                }
                $requestedIds = array_values(array_unique($requestedIds));

                if ($applyFilter) {
                    if ($requestedIds === []) {
                        $this->addFlash('warning', 'Select at least one study to compare.');
                        $selectedStudyIds = [];
                        $studies = [];
                    } else {
                        $requestedSet = array_fill_keys($requestedIds, true);
                        $picked = [];
                        foreach ($pool as $st) {
                            $sid = (int) $st->getId();
                            if (isset($requestedSet[$sid])) {
                                $picked[] = $st;
                            }
                        }
                        $selectedStudyIds = array_map(static fn (Study $s): int => (int) $s->getId(), $picked);
                        $studies = $picked;
                    }
                } else {
                    $studies = $pool;
                    $selectedStudyIds = $poolIds;
                }

                if ($studies !== []) {
                    $comparison = $studyTimelineComparisonBuilder->build($studies);
                }
            }
        }

        return $this->render('user/study/study_results_timeline.html.twig', [
            'groups' => $groups,
            'comparison' => $comparison,
            'selected_service_id' => $serviceId,
            'selected_study_type_id' => $studyTypeId,
            'study_library' => $studyLibrary,
            'selected_study_ids' => $selectedStudyIds,
            'apply_filter' => $applyFilter,
        ]);
    }

}
