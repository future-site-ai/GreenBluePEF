<?php

namespace App\Controller;


use App\Entity\UserAnswers;
use App\Repository\CityRepository;
use App\Repository\CountryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/ajax')]
class AjaxController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }

    #[Route('/get/city', name: 'app_get_cities', methods: ['GET','POST'])]
    public function get_models(Request $request, CountryRepository $countryRepository, CityRepository $cityRepository): Response
    {
        if ($request->isXmlHttpRequest()) {
            $countryId = $request->query->get('country');
            $context = $request->query->get('context', 'company');
            $country = $countryId ? $countryRepository->find((int) $countryId) : null;
            $cities = [];
            if ($country) {
                $cities = $cityRepository->findBy(
                    ['country_iso2' => $country->getCountryIso2()],
                    ['city' => 'ASC']
                );
            }

            $template = $context === 'region' ? 'admin/region/_city_list_ajax.html.twig' : 'admin/company/_city_list.html.twig';
            $selectedCityId = $request->query->get('selected_city');
            $templateParams = [
                'cities' => $cities,
                'selected_city_id' => $selectedCityId ? (int) $selectedCityId : null,
            ];

            return $this->render($template, $templateParams);
        }

        return $this->render('admin/company/_city_list.html.twig', ['cities' => []]);
    }


    #[Route('/get/distance', name: 'app_get_distance', methods: ['GET','POST'])]
    public function get_distance(Request $request):JsonResponse
    {
        $allowedFilters = ['obj'];
        $filter_data = array_filter(
            $request->request->all(),
            fn($key) => in_array($key, $allowedFilters),
            ARRAY_FILTER_USE_KEY
        );

        $distance = [];
        $status = false;
        if(isset($filter_data['obj'])){
            $data = json_decode($filter_data['obj'], true);

            $center = $data['center'];
            foreach ($data as $key => $value){
                if($key != 'center'){
                    if (
                        !empty($center['latitude']) &&
                        !empty($center['longitude']) &&
                        !empty($value['latitude']) &&
                        !empty($value['longitude'])
                    ) {
                        // All not zero and not empty

                        $distance[$key."_distance"] = $this->haversineDistance($center['latitude'],$center['longitude'],$value['latitude'],$value['longitude']);
                        $status = true;
                    }

                }
            }
        }

        return new JsonResponse([
            'response' => [
                'data' => $distance
            ],
            'status' => $status,

        ]);
    }


    private function haversineDistance($lat1, $lon1, $lat2, $lon2): float|int
    {
        $earthRadius = 6371; // km
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $lat1 = deg2rad($lat1);
        $lat2 = deg2rad($lat2);

        $a = sin($dLat / 2)**2 + cos($lat1) * cos($lat2) * sin($dLon / 2)**2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c,2);
    }


}