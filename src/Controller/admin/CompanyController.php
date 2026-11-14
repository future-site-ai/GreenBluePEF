<?php

namespace App\Controller\admin;

use App\Entity\Company;
use App\Form\CompanyType;
use App\Repository\CityRepository;
use App\Repository\CompanyRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/company')]
final class CompanyController extends AbstractController
{
    #[Route(name: 'app_company_index', methods: ['GET'])]
    public function index(CompanyRepository $companyRepository): Response
    {
        return $this->render('admin/company/index.html.twig', [
            'companies' => $companyRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_company_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, CityRepository $cityRepository): Response
    {
        $company = new Company();
        $form = $this->createForm(CompanyType::class, $company);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (isset($_POST['city'])){
                $city = $cityRepository->findOneBy(['id'=>$_POST['city']]);
                $company->setCity($city);
            }
            $company->setCreatedAt(new \DateTime());
            $entityManager->persist($company);
            $entityManager->flush();

            return $this->redirectToRoute('app_company_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/company/new.html.twig', [
            'company' => $company,
            'form' => $form,
        ]);
    }



    #[Route('/{id}/edit', name: 'app_company_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Company $company, EntityManagerInterface $entityManager, CityRepository $cityRepository): Response
    {
        $form = $this->createForm(CompanyType::class, $company);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (isset($_POST['city'])){
                $city = $cityRepository->findOneBy(['id'=>$_POST['city']]);
                $company->setCity($city);
            }
            $entityManager->flush();

            return $this->redirectToRoute('app_company_index', [], Response::HTTP_SEE_OTHER);
        }

        $country = $company->getCountry();
        $cities = [];
        if($country){
            $cities = $cityRepository->findBy(['country_iso2' => $country->getCountryIso2()]);
        }


        return $this->render('admin/company/edit.html.twig', [
            'company' => $company,
            'form' => $form,
            'cities' => $cities,
        ]);
    }

    #[Route('/{id}', name: 'app_company_delete', methods: ['POST'])]
    public function delete(Request $request, Company $company, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$company->getId(), $request->getPayload()->getString('_token'))) {
            $company_users = $company->getUser();
            foreach ($company_users as $company_user) {
               $user_answers = $company_user->getUserAnswers();
               foreach ($user_answers as $user_answer) {
                   $entityManager->remove($user_answer);
               }

                $entityManager->remove($company_user);
            }
            $entityManager->remove($company);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_company_index', [], Response::HTTP_SEE_OTHER);
    }
}
