<?php

namespace App\Controller;

use App\Entity\Company;
use App\Entity\Country;
use App\Entity\User;
use App\Repository\CityRepository;
use App\Repository\CountryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Random\RandomException;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Translation\LocaleSwitcher;
use Twig\Environment;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class HomeController extends AbstractController
{
    private  LocaleSwitcher $localeSwitcher;
    public function __construct(LocaleSwitcher $localeSwitcher)
    {
        $this->localeSwitcher = $localeSwitcher;
    }

    #[Route('/', name: 'home_page', methods: ['GET','POST'])]
    public function index(Request $request ): Response
    {
        $user = $this->getUser();
        if($user){
            return $this->redirectToRoute('home');
        }
        return $this->render('home/index.html.twig', [

        ]);

    }

    #[Route('/{_locale}', name: 'home')]
    public function index_home(Request $request, string $_locale): Response
    {
        $request->setLocale($_locale);
        $request->getSession()->set('_locale', $_locale);

        if($this->getUser() != null) {
            if (in_array('ROLE_ADMIN', $this->getUser()->getRoles(), true)) {
                return $this->redirectToRoute("admin_dashboard",['_locale'=>$_locale]);
            }
            if (in_array('ROLE_USER', $this->getUser()->getRoles(), true)) {
                return $this->redirectToRoute("user_dashboard",['_locale'=>$_locale]);
            }
        }
        return $this->redirectToRoute('home_page',[]);
    }


    #[Route('/change/{_locale}', name: 'app_change_language', methods: ['GET', 'POST'])]
    public function changeLanguage(Request $request,string $_locale, RouterInterface $router): RedirectResponse
    {



        // Optionally validate the locale
        if (!in_array($_locale, ['en'], true)) {
            $_locale = 'en';
        }

        $this->localeSwitcher->setLocale($_locale);
        // Store the new locale in the session
        $request->getSession()->set('_locale', $_locale);

        $referrerUrl = $request->headers->get('referer');
        $referrerPath = parse_url($referrerUrl, PHP_URL_PATH);

        try {
            // Match the referrer path to get the route parameters
            $routeParams = $router->match($referrerPath);
            $routeName = $routeParams['_route'];

            // Update the _locale parameter with the new locale
            $routeParams['_locale'] = $_locale;

            // Remove keys not needed for URL generation
            unset($routeParams['_controller'], $routeParams['_route']);

            // Generate a new URL for the matched route with the updated locale
            $newUrl = $router->generate($routeName, $routeParams);
        } catch (\Exception $e) {
            // Fallback if matching fails (for example, if the URL is external)
            $newUrl = $router->generate('home', ['_locale' => $_locale]);
        }

        return $this->redirect($newUrl);
    }

    #[Route('/get/city', name: 'app_get_cities_public', methods: ['GET','POST'])]
    public function get_models(Request $request,CountryRepository $countryRepository, CityRepository $cityRepository):Response
    {
        if ($request->isXmlHttpRequest()) {
            $country_id = $_GET['country'];
            $country = $countryRepository->findOneBy(['id' => $country_id]);
            $cities = [];
            if($country){
                $cities = $cityRepository->findBy(['country_iso2' => $country->getCountryIso2()]);
            }



            return $this->render('admin/company/_city_list.html.twig', [

                'cities' => $cities
            ]);
        }

        return $this->render('admin/company/_city_list.html.twig', [

            'cities'=>[]
        ]);

    }

}
