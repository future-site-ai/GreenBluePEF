<?php

namespace App\Twig;

use App\Repository\CategoryRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\Extension\GlobalsInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class TwigExtension extends AbstractExtension implements GlobalsInterface
{
    private EntityManagerInterface $entityManager;
    private RequestStack $requestStack;
    private CategoryRepository $categoryRepository;

    public function __construct(
        EntityManagerInterface $entityManager,
        RequestStack $requestStack,
        CategoryRepository $categoryRepository,
        #[Autowire('%env(APP_NAME)%')]
        private readonly string $appName,
        #[Autowire('%env(APP_URL)%')]
        private readonly string $appUrl,
        #[Autowire('%env(bool:REGISTRATION_ENABLED)%')]
        private readonly bool $registrationEnabled,
    ) {
        $this->entityManager = $entityManager;
        $this->requestStack = $requestStack;
        $this->categoryRepository = $categoryRepository;

    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('humanize_date', [$this, 'humanizeDate']),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('climate_impact_summary', [$this, 'climateImpactSummary']),
        ];
    }

    /**
     * @return array{
     *     kgco2e: float,
     *     tree_years: float,
     *     rating: string,
     *     icon: string,
     *     is_removal: bool
     * }
     */
    public function climateImpactSummary(float $kgCo2e): array
    {
        $ratio = 22;

        if ($kgCo2e < 0) {
            return [
                'kgco2e' => $kgCo2e,
                'tree_years' => $ratio > 0 ? abs($kgCo2e) / $ratio : 0.0,
                'rating' => 'Super Good',
                'icon' => '💚',
                'is_removal' => true,
            ];
        }

        $treeYears = $ratio > 0 ? $kgCo2e / $ratio : 0.0;

        $level = null;
        foreach ($this->getImpactLevels() as $impactLevel) {
            if ($kgCo2e < $impactLevel['min_kgco2e']) {
                continue;
            }

            if ($impactLevel['max_kgco2e'] === null || $kgCo2e < $impactLevel['max_kgco2e']) {
                $level = $impactLevel;
                break;
            }
        }

        if ($level === null) {
            $levels = $this->getImpactLevels();
            $level = $levels[\count($levels) - 1];
        }

        return [
            'kgco2e' => $kgCo2e,
            'tree_years' => $treeYears,
            'rating' => $level['rating'],
            'icon' => $level['icon'],
            'is_removal' => false,
        ];
    }

    /**
     * @return list<array{
     *     min_kgco2e: int,
     *     max_kgco2e: ?int,
     *     min_trees: int,
     *     max_trees: ?int,
     *     rating: string,
     *     icon: string
     * }>
     */
    private function getImpactLevels(): array
    {
        return [
            [
                'min_kgco2e' => 0,
                'max_kgco2e' => 2200,
                'min_trees' => 0,
                'max_trees' => 100,
                'rating' => 'Good',
                'icon' => '🟢',
            ],
            [
                'min_kgco2e' => 2200,
                'max_kgco2e' => 11000,
                'min_trees' => 100,
                'max_trees' => 500,
                'rating' => 'Moderate',
                'icon' => '🟡',
            ],
            [
                'min_kgco2e' => 11000,
                'max_kgco2e' => 22000,
                'min_trees' => 500,
                'max_trees' => 1000,
                'rating' => 'High',
                'icon' => '🟠',
            ],
            [
                'min_kgco2e' => 22000,
                'max_kgco2e' => 110000,
                'min_trees' => 1000,
                'max_trees' => 5000,
                'rating' => 'Very High',
                'icon' => '🔴',
            ],
            [
                'min_kgco2e' => 110000,
                'max_kgco2e' => null,
                'min_trees' => 5000,
                'max_trees' => null,
                'rating' => 'Critical',
                'icon' => '⚫',
            ],
        ];
    }

    public function humanizeDate(\DateTime $dateTime): string
    {
        $now = new \DateTime();
        $interval = $dateTime->diff($now);

        $req = $this->requestStack->getCurrentRequest();
        $locale = $req?->getLocale()?: null;
        if($locale == 'en'){
            if ($interval->y > 0) {
                if ($interval->y == 1) {
                    return $interval->format('%y year ago');
                }
                return $interval->format('%y years ago');
            }
            elseif ($interval->m > 0) {
                if ($interval->m == 1) {
                    return $interval->format('%m month ago');
                }
                return $interval->format('%m months ago');
            }
            elseif ($interval->d > 0) {
                if ($interval->d == 1) {
                    return $interval->format('%d day ago');
                }
                return $interval->format('%d days ago');
            }
            elseif ($interval->h > 0) {
                if ($interval->h == 1) {
                    return $interval->format('%h hour ago');
                }
                return $interval->format('%h hours ago');
            }
            elseif ($interval->i > 0) {
                if ($interval->i == 1) {
                    return $interval->format('%i minute ago');
                }
                return $interval->format('%i minutes ago');
            }
            else {
                return 'now';
            }
        }else{
            // helper to handle singular, dual, few (3–10) and many (11+)
            $form = function(int $n, string $singular, string $dual, string $few, string $many): string {
                if ($n === 1) {
                    return "منذ {$singular}";
                }
                if ($n === 2) {
                    return "منذ {$dual}";
                }
                if ($n >= 3 && $n <= 10) {
                    return "منذ {$n} {$few}";
                }
                // 0 or >=11
                return "منذ {$n} {$many}";
            };

            if ($interval->y > 0) {
                // سنة، سنتين، 3–10 سنوات، 11+ عاماً
                return $form(
                    $interval->y,
                    'سنة واحدة',
                    'سنتين',
                    'سنوات',
                    'عاماً'
                );
            }

            if ($interval->m > 0) {
                // شهر، شهرين، 3–10 أشهر، 11+ شهراً
                return $form(
                    $interval->m,
                    'شهر واحد',
                    'شهرين',
                    'أشهر',
                    'شهراً'
                );
            }

            if ($interval->d > 0) {
                // يوم، يومين، 3–10 أيام، 11+ يوماً
                return $form(
                    $interval->d,
                    'يوم واحد',
                    'يومين',
                    'أيام',
                    'يوماً'
                );
            }

            if ($interval->h > 0) {
                // ساعة، ساعتين، 3–10 ساعات، 11+ ساعة
                return $form(
                    $interval->h,
                    'ساعة واحدة',
                    'ساعتين',
                    'ساعات',
                    'ساعة'
                );
            }

            if ($interval->i > 0) {
                // دقيقة، دقيقتين، 3–10 دقائق، 11+ دقيقة
                return $form(
                    $interval->i,
                    'دقيقة واحدة',
                    'دقيقتين',
                    'دقائق',
                    'دقيقة'
                );
            }

            // أقل من دقيقة
            return 'الآن';
        }


    }



    public function getGlobals(): array
    {
        $ratio = 22; // 1 tree ≈ 22 kgCO2e per year

        return [
            'app_name' => $this->appName,
            'app_url' => rtrim($this->appUrl, '/') . '/',
            'email_logo_url' => rtrim($this->appUrl, '/') . '/images/logo.png',
            'registration_enabled' => $this->registrationEnabled,
            'ratio' => $ratio,
            'impact_levels' => $this->getImpactLevels(),
        ];
    }
}