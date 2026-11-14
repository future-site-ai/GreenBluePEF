<?php

namespace App\Controller\admin;

use App\Entity\City;
use App\Entity\Region;
use App\Form\RegionType;
use App\Repository\CityRepository;
use App\Repository\RegionRepository;
use App\Service\CardPhotoUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin/region')]
final class RegionController extends AbstractController
{
    #[Route('/', name: 'app_region_index', methods: ['GET'])]
    public function index(RegionRepository $regionRepository): Response
    {
        return $this->render('admin/region/index.html.twig', [
            'regions' => $regionRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_region_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, CityRepository $cityRepository, CardPhotoUploader $cardPhotoUploader): Response
    {
        $region = new Region();
        $region->setCreatedAt(new \DateTime());
        $form = $this->createForm(RegionType::class, $region);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleCityForRegion($request, $region, $entityManager);
            $this->handleCardPhoto($form, $region, $cardPhotoUploader);
            $entityManager->persist($region);
            $entityManager->flush();

            return $this->redirectToRoute('app_region_index', [], Response::HTTP_SEE_OTHER);
        }

        $cities = [];
        if ($region->getCountry()) {
            $cities = $cityRepository->findBy(
                ['country_iso2' => $region->getCountry()->getCountryIso2()],
                ['city' => 'ASC']
            );
        }

        return $this->render('admin/region/new.html.twig', [
            'region' => $region,
            'form' => $form,
            'cities' => $cities,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_region_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Region $region, EntityManagerInterface $entityManager, CityRepository $cityRepository, CardPhotoUploader $cardPhotoUploader): Response
    {
        $form = $this->createForm(RegionType::class, $region);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleCityForRegion($request, $region, $entityManager);
            $this->handleCardPhoto($form, $region, $cardPhotoUploader);
            $region->setUpdatedAt(new \DateTime());
            $entityManager->flush();

            return $this->redirectToRoute('app_region_index', [], Response::HTTP_SEE_OTHER);
        }

        $cities = [];
        if ($region->getCountry()) {
            $cities = $cityRepository->findBy(
                ['country_iso2' => $region->getCountry()->getCountryIso2()],
                ['city' => 'ASC']
            );
        }

        return $this->render('admin/region/edit.html.twig', [
            'region' => $region,
            'form' => $form,
            'cities' => $cities,
        ]);
    }

    private function handleCardPhoto(\Symfony\Component\Form\FormInterface $form, Region $region, CardPhotoUploader $cardPhotoUploader): void
    {
        /** @var UploadedFile|null $file */
        $file = $form->get('cardPhoto')->getData();
        if ($file instanceof UploadedFile) {
            $cardPhotoUploader->delete($region->getCardPhoto());
            $filename = $cardPhotoUploader->upload($file);
            $region->setCardPhoto($filename);
        }
    }

    private function handleCityForRegion(Request $request, Region $region, EntityManagerInterface $entityManager): void
    {
        $country = $region->getCountry();
        if (!$country) {
            $region->setCity(null);
            return;
        }

        if ($request->request->get('add_new_city') === '1') {
            $name = trim((string) $request->request->get('new_city_name', ''));
            $latitude = trim((string) $request->request->get('new_city_latitude', ''));
            $longitude = trim((string) $request->request->get('new_city_longitude', ''));
            if ($name !== '') {
                $city = new City();
                $city->setCity($name);
                $city->setCountry($country->getName());
                $city->setCountryIso2($country->getCountryIso2());
                $city->setLatitude($latitude ?: '0');
                $city->setLongitude($longitude ?: '0');
                $entityManager->persist($city);
                $region->setCity($city);
            } else {
                $region->setCity(null);
            }
        } else {
            $cityId = $request->request->get('city');
            if ($cityId && is_numeric($cityId)) {
                $city = $entityManager->getRepository(City::class)->find((int) $cityId);
                $region->setCity($city);
            } else {
                $region->setCity(null);
            }
        }
    }

    #[Route('/{id}/delete-card-photo', name: 'app_region_delete_card_photo', methods: ['POST'])]
    public function deleteCardPhoto(Request $request, Region $region, EntityManagerInterface $entityManager, CardPhotoUploader $cardPhotoUploader): JsonResponse
    {
        $token = $request->request->get('_token') ?? $request->getPayload()->get('_token');
        if (!$this->isCsrfTokenValid('delete_card_photo' . $region->getId(), $token)) {
            return new JsonResponse(['success' => false, 'error' => 'Invalid CSRF token'], Response::HTTP_FORBIDDEN);
        }

        $cardPhotoUploader->delete($region->getCardPhoto());
        $region->setCardPhoto(null);
        $region->setUpdatedAt(new \DateTime());
        $entityManager->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/{id}', name: 'app_region_delete', methods: ['POST'])]
    public function delete(Request $request, Region $region, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$region->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($region);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_region_index', [], Response::HTTP_SEE_OTHER);
    }
}
