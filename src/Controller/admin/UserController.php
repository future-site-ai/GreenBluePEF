<?php

namespace App\Controller\admin;

use App\Entity\Study;
use App\Entity\User;
use App\Form\UserType;
use App\Repository\CategoryRepository;
use App\Repository\CityRepository;
use App\Repository\CompanyRepository;
use App\Repository\QuestionRepository;
use App\Repository\StudyRepository;
use App\Repository\UserAnswersRepository;
use App\Repository\UserRepository;
use App\Service\StudyProcess\StudyTimelineComparisonBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/{_locale}/admin/user')]
class UserController extends AbstractController
{
    #[Route('/', name: 'app_user_index', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('admin/user/index.html.twig', [
            'users' => $userRepository->getUsers('ROLE_USER',false),
        ]);
    }

    #[Route('/{id}/study-results-timeline', name: 'app_user_study_results_timeline', methods: ['GET'])]
    public function studyResultsTimelineForUser(
        User $user,
        Request $request,
        StudyRepository $studyRepository,
        StudyTimelineComparisonBuilder $studyTimelineComparisonBuilder,
    ): Response {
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
            'timeline_route_name' => 'app_user_study_results_timeline',
            'timeline_route_params_base' => ['_locale' => $request->getLocale(), 'id' => $user->getId()],
            'back_route_name' => 'app_user_index',
            'back_route_params' => ['_locale' => $request->getLocale()],
            'back_route_label' => 'Back to users',
            'study_open_route_name' => 'app_study_edit',
            'study_open_route_params_base' => ['_locale' => $request->getLocale()],
            'study_report_route_name' => 'app_study_report',
            'study_report_route_params_base' => ['_locale' => $request->getLocale()],
            'timeline_subject_user' => $user,
        ]);
    }

    #[Route('/new/{company_id}', name: 'app_user_new', methods: ['GET', 'POST'])]
    public function new(Request $request, CompanyRepository $companyRepository,  EntityManagerInterface $entityManager, FormFactoryInterface $formFactory,UserPasswordHasherInterface $hasher,int $company_id = 0): Response
    {
        $user = new User();
        $form = $formFactory->create(UserType::class, $user);
        $form->handleRequest($request);
        $company = $companyRepository->findOneBy(['id'=>$company_id]);

        if ($form->isSubmitted() && $form->isValid()) {
            $user->setRoles(['ROLE_USER']);
            if($company){
                $user->setCompany($company);
            }


            $user->setIsVerified(true);

            if($form->get('password')->getData() != null && $form->get('password')->getData() != ""){

                $password = $hasher->hashPassword($user, $form->get('password')->getData());
                $user->setPassword($password);
            }


            $user->setCreatedAt(new \DateTime('now'));

            $entityManager->persist($user);
            $entityManager->flush();

            return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/user/new.html.twig', [
            'user' => $user,
            'form' => $form->createView(),
        ]);
    }



    #[Route('/{id}/edit', name: 'app_user_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, User $user, EntityManagerInterface $entityManager, FormFactoryInterface $formFactory,UserPasswordHasherInterface $hasher ): Response
    {
        $form = $formFactory->create(UserType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            if($form->get('password')->getData() != null && $form->get('password')->getData() != ""){
                $password = $hasher->hashPassword($user, $form->get('password')->getData());
                $user->setPassword($password);
            }
            $entityManager->flush();

            return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/user/edit.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }




    #[Route('/{id}', name: 'app_user_delete', methods: ['POST'])]
    public function delete(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$user->getId(), $request->request->get('_token'))) {

            $user->setFirstName('user');
            $user->setLastName('deleted');
            $user->setEmail('deleted_'.$user->getId().'@example.com');
            $user->setDeletedAt(new \DateTime());
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
    }


}
