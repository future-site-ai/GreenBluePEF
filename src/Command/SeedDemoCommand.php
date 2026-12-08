<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Category;
use App\Entity\Company;
use App\Entity\Country;
use App\Entity\Form;
use App\Entity\ImpactCategory;
use App\Entity\Material;
use App\Entity\Question;
use App\Entity\Region;
use App\Entity\Service;
use App\Entity\ServiceQuestion;
use App\Entity\ServiceType;
use App\Entity\Study;
use App\Entity\StudyStatus;
use App\Entity\StudyType;
use App\Entity\User;
use App\Service\StudyProcess\StudyProcessFormSubmitHandler;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Creates the questionnaire set-up (categories, questions, forms, study types) and, with --demo,
 * fictional companies, users, regions, services and studies. Every name and number is invented.
 * Study results are computed by the real form handlers, so they use the imported emission factors.
 */
#[AsCommand(name: 'app:seed', description: 'Create the questionnaire set-up and (with --demo) fictional demo data')]
final class SeedDemoCommand extends Command
{
    public const DEMO_PASSWORD = 'demo-password';

    private const CATEGORIES = [
        ['TRAVELLING', 'Travelling', 'How visitors travel to the destination and back.', 1],
        ['EQUIPMENT_AND_GEARS', 'Equipment', 'Equipment and gear provided to customers, by material.', 2],
        ['SERVICE_OPERATIONS', 'Service operations', 'Fuel and materials used to run the service itself.', 3],
        ['WASTE_MANAGEMENT', 'Waste management', 'Waste and wastewater produced, and how it is treated.', 4],
        ['WATER_AND_ENERGY_CONSUMPTION', 'Water and energy', 'Electricity and water used during the period.', 5],
        ['GREEN_PRACTICES', 'Green practices', 'Good practices already in place (not counted in the total).', 6],
        ['PRODUCT', 'Product', 'Quantity of product made or sold.', 7],
    ];

    /** question code, category code, question text, form code, form name */
    private const QUESTIONS = [
        ['Q_TRAVELLING_DOMESTIC', 'TRAVELLING', 'Domestic participants', 'TOTAL_N_O_DOMESTIC_PARTICIPANTS_PERIOD', 'Domestic participants and how they travelled'],
        ['Q_TRAVELLING_NON_DOMESTIC', 'TRAVELLING', 'International participants', 'TOTAL_N_O_N_DOMESTIC_PARTICIPANTS_PERIOD', 'International participants and how they travelled'],
        ['Q_DIVING_EQUIPMENT_GEAR_PERIOD', 'EQUIPMENT_AND_GEARS', 'Diving equipment and gear', 'DIVING_EQUIPMENT_GEAR_PERIOD', 'Quantity and material of diving equipment'],
        ['Q_DIVING_TANK_FILLING', 'EQUIPMENT_AND_GEARS', 'Scuba tank filling', 'DIVING_TANK_FILLING_PERIOD', 'Filling system and number of fills'],
        ['Q_GENERAL_EQUIPMENT', 'EQUIPMENT_AND_GEARS', 'General equipment', 'GENERAL_EQUIPMENT_PERIOD', 'General equipment used'],
        ['Q_BOAT_TRIPS', 'SERVICE_OPERATIONS', 'Boat trips', 'SERVICE_BOAT_TRIPS_PERIOD', 'Fuel used for boat trips'],
        ['Q_TOUR_OPERATION', 'SERVICE_OPERATIONS', 'Tour materials', 'SERVICE_TOUR_PERIOD', 'Materials and devices given to visitors'],
        ['Q_WASTE_MANAGEMENT_PERIOD', 'WASTE_MANAGEMENT', 'Office and service waste', 'SERVICE_WASTE_OFFICE_MANAGEMENT_PER_PERIOD', 'Waste by type: recycled or landfilled'],
        ['Q_WASTE_WATER_MANAGEMENT_PERIOD', 'WASTE_MANAGEMENT', 'Wastewater', 'SERVICE_WASTE_WATER_MANAGEMENT_PER_PERIOD', 'Wastewater volume and treatment'],
        ['Q_DIVING_WASTE_MANAGEMENT_PERIOD', 'WASTE_MANAGEMENT', 'Diving equipment waste', 'DIVING_WASTE_MANAGEMENT_PERIOD', 'Discarded diving equipment: recycled or landfilled'],
        ['Q_ENERGY_CONSUMPTION_PERIOD', 'WATER_AND_ENERGY_CONSUMPTION', 'Electricity', 'SERVICE_CONSUMPTION_ENERGY_PERIOD', 'Electricity used and its source'],
        ['Q_WATER_CONSUMPTION_PERIOD', 'WATER_AND_ENERGY_CONSUMPTION', 'Water', 'SERVICE_CONSUMPTION_WATER_PERIOD', 'Water used and its source'],
        ['Q_PRODUCT', 'PRODUCT', 'Product quantity', 'PRODUCT_PERIOD', 'Quantity of each product'],
    ];

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly StudyProcessFormSubmitHandler $formSubmitHandler,
        #[Autowire('%kernel.environment%')]
        private readonly string $environment,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('demo', null, InputOption::VALUE_NONE, 'Also create fictional companies, users and studies')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Allow --demo in the prod environment');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $now = new \DateTime();

        $this->seedSetup($now);
        $this->em->flush();
        // Reload relations (e.g. Question::getForms()) from the database before using them.
        $this->em->clear();
        $io->writeln('Questionnaire set-up ready (categories, questions, forms, study types and statuses).');

        if (!$input->getOption('demo')) {
            return Command::SUCCESS;
        }
        if ($this->environment === 'prod' && !$input->getOption('force')) {
            $io->error('Refusing to create demo users in prod. Add --force if this is a demo instance.');

            return Command::FAILURE;
        }
        if ($this->em->getRepository(User::class)->findOneBy(['email' => 'admin@example.org']) !== null) {
            $io->writeln('Demo data already present, skipped.');

            return Command::SUCCESS;
        }

        mt_srand(20251);
        $this->seedDemo($now, $io);
        $io->success(sprintf('Demo data created. Log in as admin@example.org or user@example.org, password "%s".', self::DEMO_PASSWORD));

        return Command::SUCCESS;
    }

    private function seedSetup(\DateTime $now): void
    {
        $impact = $this->findOrNew(ImpactCategory::class, 'CO2');
        $impact->setName('Climate change')->setUnit('kg CO2 eq')
            ->setDescription('<p>Global warming potential over 100 years, in kg CO2 equivalent.</p>');
        $impact->getCreatedAt() ?? $impact->setCreatedAt($now);

        foreach (['PER_UNIT' => 'Per Unit', 'PER_PERIOD' => 'Per Period'] as $code => $name) {
            $t = $this->findOrNew(StudyType::class, $code);
            $t->setName($name);
            $t->getCreatedAt() ?? $t->setCreatedAt($now);
        }
        foreach (['DRAFT' => 'Draft', 'SUBMITTED' => 'Submitted'] as $code => $name) {
            $s = $this->findOrNew(StudyStatus::class, $code);
            $s->setName($name);
            $s->getCreatedAt() ?? $s->setCreatedAt($now);
        }
        foreach (['PRODUCT' => 'Product', 'SERVICE' => 'Service'] as $code => $name) {
            $s = $this->findOrNew(ServiceType::class, $code);
            $s->setName($name);
            $s->getCreatedAt() ?? $s->setCreatedAt($now);
        }

        $categories = [];
        foreach (self::CATEGORIES as [$code, $name, $description, $order]) {
            $c = $this->findOrNew(Category::class, $code);
            $c->setSortOrder($order);
            $c->getCreatedAt() ?? $c->setCreatedAt($now);
            $c->translate('en')->setTranslatedName($name);
            $c->translate('en')->setTranslatedDescription('<p>' . $description . '</p>');
            $c->mergeNewTranslations();
            $categories[$code] = $c;
        }

        foreach (self::QUESTIONS as [$code, $categoryCode, $text, $formCode, $formName]) {
            $q = $this->findOrNew(Question::class, $code);
            $q->setCategory($categories[$categoryCode]);
            $q->getCreatedAt() ?? $q->setCreatedAt($now);
            $q->translate('en')->setTranslatedName($text);
            $q->mergeNewTranslations();
            $f = $this->findOrNew(Form::class, $formCode);
            $f->setQuestion($q)->setName($formName);
            $f->getCreatedAt() ?? $f->setCreatedAt($now);
        }
    }

    private function seedDemo(\DateTime $now, SymfonyStyle $io): void
    {
        $country = fn (string $iso) => $this->em->getRepository(Country::class)->findOneBy(['country_iso2' => $iso])
            ?? throw new \RuntimeException('Import reference data first: php bin/console app:reference:import');

        $regions = [];
        foreach ([
            'CORAL_COVE' => ['Coral Cove (demo)', 'GR'],
            'PINE_BAY' => ['Pine Bay (demo)', 'HR'],
            'SUNRISE_HARBOUR' => ['Sunrise Harbour (demo)', 'PT'],
            'OLD_TOWN' => ['Lantern Old Town (demo)', 'ES'],
            'GREEN_HILLS' => ['Green Hills (demo)', 'IT'],
        ] as $code => [$name, $iso]) {
            $r = (new Region())->setCode($code)->setName($name)->setCountry($country($iso))->setCreatedAt($now);
            $r->setCardPhoto($this->demoPhoto('region-' . strtolower(str_replace('_', '-', $code))));
            $this->em->persist($r);
            $regions[$code] = $r;
        }

        $serviceType = fn (string $c) => $this->em->getRepository(ServiceType::class)->findOneBy(['code' => $c]);
        $studyType = fn (string $c) => $this->em->getRepository(StudyType::class)->findOneBy(['code' => $c]);
        $question = fn (string $c) => $this->em->getRepository(Question::class)->findOneBy(['code' => $c]);
        $material = fn (string $c) => $this->em->getRepository(Material::class)->findOneBy(['code' => $c])
            ?? throw new \RuntimeException(sprintf('Material %s missing: run php bin/console app:factors:import first.', $c));

        $travel = ['Q_TRAVELLING_DOMESTIC', 'Q_TRAVELLING_NON_DOMESTIC'];
        $base = [...$travel, 'Q_WASTE_MANAGEMENT_PERIOD', 'Q_ENERGY_CONSUMPTION_PERIOD', 'Q_WATER_CONSUMPTION_PERIOD'];
        $tourMaterials = ['MATERIAL_PRINTED_GUIDE_MAPS', 'MATERIAL_PRINTED_FLYERS_BROCHURES', 'MATERIAL_TOUR_GUIDE_MICROPHONES',
            'MATERIAL_VISITOR_HEADSETS_GROUP_COMMUNICATION', 'MATERIAL_BRACELETS_TSHIRTS_TOURISTS', 'MATERIAL_PRINTED_TICKETS'];

        $serviceSpecs = [
            'DEMO_DIVING' => ['Scuba diving day (demo)', 'SERVICE', ['CORAL_COVE', 'PINE_BAY'], [
                'PER_PERIOD' => [...$base, 'Q_WASTE_WATER_MANAGEMENT_PERIOD', 'Q_BOAT_TRIPS', 'Q_DIVING_EQUIPMENT_GEAR_PERIOD',
                    'Q_DIVING_TANK_FILLING', 'Q_DIVING_WASTE_MANAGEMENT_PERIOD', 'Q_GENERAL_EQUIPMENT' => ['MATERIAL_LIFE_SAVING_JACKETS']],
                'PER_UNIT' => [...$travel, 'Q_BOAT_TRIPS', 'Q_DIVING_TANK_FILLING', 'Q_DIVING_EQUIPMENT_GEAR_PERIOD'],
            ]],
            'DEMO_BOAT_TOUR' => ['Harbour boat tour (demo)', 'SERVICE', ['SUNRISE_HARBOUR', 'CORAL_COVE'], [
                'PER_PERIOD' => [...$travel, 'Q_BOAT_TRIPS', 'Q_WASTE_MANAGEMENT_PERIOD',
                    'Q_GENERAL_EQUIPMENT' => ['MATERIAL_RAIN_JACKETS', 'MATERIAL_LIFE_SAVING_JACKETS'],
                    'Q_TOUR_OPERATION' => ['MATERIAL_PRINTED_GUIDE_MAPS', 'MATERIAL_PRINTED_TICKETS', 'MATERIAL_BRACELETS_TSHIRTS_TOURISTS']],
                'PER_UNIT' => [...$travel, 'Q_BOAT_TRIPS'],
            ]],
            'DEMO_WALKING_TOUR' => ['Old town walking tour (demo)', 'SERVICE', ['OLD_TOWN'], [
                'PER_PERIOD' => [...$base, 'Q_TOUR_OPERATION' => $tourMaterials],
                'PER_UNIT' => [...$travel, 'Q_TOUR_OPERATION' => $tourMaterials],
            ]],
            'DEMO_WINE' => ['Hillside wine, 1 kg (demo)', 'PRODUCT', ['GREEN_HILLS'], ['PER_UNIT' => ['Q_PRODUCT' => ['PRODUCT_DEMO_WINE']]]],
            'DEMO_TOMATOES' => ['Sun-dried tomatoes, 1 kg (demo)', 'PRODUCT', ['GREEN_HILLS', 'OLD_TOWN'], ['PER_UNIT' => ['Q_PRODUCT' => ['PRODUCT_DEMO_TOMATOES']]]],
            'DEMO_FISH' => ['Farmed sea fish, 1 kg (demo)', 'PRODUCT', ['PINE_BAY'], ['PER_UNIT' => ['Q_PRODUCT' => ['PRODUCT_DEMO_FISH']]]],
        ];

        $services = [];
        foreach ($serviceSpecs as $code => [$name, $type, $regionCodes, $byStudyType]) {
            $s = (new Service())->setCode($code)->setName($name)->setServiceType($serviceType($type))
                ->setActive(true)->setUnderStudy(false)->setCreatedAt($now);
            $s->setCardPhoto($this->demoPhoto(['DEMO_DIVING' => 'service-diving', 'DEMO_BOAT_TOUR' => 'service-boat-tour',
                'DEMO_WALKING_TOUR' => 'service-walking-tour', 'DEMO_WINE' => 'product-wine', 'DEMO_FISH' => 'product-fish'][$code] ?? null));
            foreach ($regionCodes as $rc) {
                $s->addRegion($regions[$rc]);
            }
            $this->em->persist($s);
            foreach ($byStudyType as $st => $questions) {
                foreach ($questions as $k => $v) {
                    [$qCode, $materials] = \is_int($k) ? [$v, []] : [$k, $v];
                    $sq = (new ServiceQuestion())->setService($s)->setStudyType($studyType($st))
                        ->setQuestion($question($qCode))->setCreatedAt($now);
                    foreach ($materials as $m) {
                        $sq->addMaterial($material($m));
                    }
                    $this->em->persist($sq);
                    $s->addServiceQuestion($sq);
                }
            }
            $services[$code] = [$s, $regionCodes];
        }

        $companies = [
            ['Blue Lantern Divers (demo)', 'GR', ['DEMO_DIVING', 'DEMO_BOAT_TOUR']],
            ['Seagull Bay Tours (demo)', 'PT', ['DEMO_BOAT_TOUR']],
            ['Cobblestone Walks (demo)', 'ES', ['DEMO_WALKING_TOUR']],
            ['Green Hills Farm (demo)', 'IT', ['DEMO_WINE', 'DEMO_TOMATOES']],
            ['Pine Bay Aquaculture (demo)', 'HR', ['DEMO_FISH', 'DEMO_DIVING']],
        ];
        $firstNames = ['Alex', 'Sam', 'Robin', 'Kim', 'Jordan', 'Noa', 'Eli', 'Mika'];
        $lastNames = ['Rivers', 'Stone', 'Fields', 'Brook', 'Hill', 'Wood', 'Lake', 'Shore'];

        $admin = $this->newUser('admin@example.org', 'Ada', 'Admin', ['ROLE_ADMIN'], null, $now);
        unset($admin);

        $studyCount = 0;
        foreach ($companies as $i => [$companyName, $iso, $serviceCodes]) {
            $company = (new Company())->setCompanyName($companyName)->setCountry($country($iso))
                ->setAddress(sprintf('%d Example Street', 10 + $i))->setCreatedAt($now);
            $this->em->persist($company);
            $email = $i === 0 ? 'user@example.org' : sprintf('user%d@example.org', $i + 1);
            $user = $this->newUser($email, $firstNames[$i], $lastNames[$i], ['ROLE_USER'], $company, $now);
            $this->em->flush();

            foreach ($serviceCodes as $serviceCode) {
                [$service, $regionCodes] = $services[$serviceCode];
                foreach ([2025, 2026] as $year) {
                    $types = $serviceCode === 'DEMO_DIVING' || $serviceCode === 'DEMO_WALKING_TOUR' ? ['PER_PERIOD', 'PER_UNIT'] : ['PER_PERIOD'];
                    if (str_starts_with($serviceCode, 'DEMO_WINE') || \in_array($serviceCode, ['DEMO_TOMATOES', 'DEMO_FISH'], true)) {
                        $types = ['PER_UNIT'];
                    }
                    foreach ($types as $st) {
                        $study = $this->newStudy($user, $service, $regions[$regionCodes[0]], $studyType($st), $year, $now);
                        $this->fillStudy($study, $st);
                        if ($year === 2025) {
                            $study->setStudyStatus($this->em->getRepository(StudyStatus::class)->findOneBy(['code' => 'SUBMITTED']))
                                ->setSubmittedAt(new \DateTime('2026-01-15'));
                        }
                        ++$studyCount;
                    }
                }
            }
        }
        $this->em->flush();
        $io->writeln(sprintf('%d companies, %d users, %d studies.', \count($companies), \count($companies) + 1, $studyCount));
    }

    private function newUser(string $email, string $first, string $last, array $roles, ?Company $company, \DateTime $now): User
    {
        $u = (new User())->setEmail($email)->setFirstName($first)->setLastName($last)->setFullName($first . ' ' . $last)
            ->setRoles($roles)->setIsVerified(true)->setCreatedAt($now);
        if ($company !== null) {
            $u->setCompany($company);
        }
        $u->setPassword($this->hasher->hashPassword($u, self::DEMO_PASSWORD));
        $this->em->persist($u);

        return $u;
    }

    private function newStudy(User $user, Service $service, Region $region, StudyType $type, int $year, \DateTime $now): Study
    {
        $perUnit = $type->getCode() === 'PER_UNIT';
        $study = (new Study())
            ->setUser($user)
            ->setService($service)
            ->setRegion($region)
            ->setStudyType($type)
            ->setStudyStatus($this->em->getRepository(StudyStatus::class)->findOneBy(['code' => 'DRAFT']))
            ->setName(sprintf('%s %s %d', $service->getName(), $perUnit ? 'per unit' : 'season', $year))
            ->setDescription('Fictional demo study. All numbers are random.')
            ->setStartDate(new \DateTime($year . '-04-01'))
            ->setEndDate(new \DateTime($year . '-10-31'))
            ->setUnitNumber($perUnit ? 1 : (float) mt_rand(800, 6000))
            ->setCreatedAt($now);
        $this->em->persist($study);
        $this->em->flush();

        return $study;
    }

    /** Sends random answers through the real form handlers. */
    private function fillStudy(Study $study, string $studyType): void
    {
        $scale = $studyType === 'PER_UNIT' ? 0.01 : 1.0;
        $r = static fn (int $min, int $max): int => max(0, (int) round(mt_rand($min, $max) * $scale));
        $wasteKg = static fn () => ['recyclingKg' => $r(20, 400), 'landfillKg' => $r(10, 300)];
        // Travellers add up to at most the study's unit number (a rule of the travel forms).
        $units = (float) $study->getUnitNumber();
        $leg = static fn (string $vehicle, float $share, int $minKm, int $maxKm): array => [
            'vehicle' => $vehicle,
            'participants' => $units >= 10 ? floor($units * $share) : $units * $share,
            'label' => 'Demo origin (' . $vehicle . ')',
            'latitude' => round(mt_rand(3600, 5400) / 100, 4),
            'longitude' => round(mt_rand(-900, 2800) / 100, 4),
            'distanceKm' => mt_rand($minKm, $maxKm),
        ];

        foreach ($study->getService()->getServiceQuestions() as $sq) {
            if ($sq->getStudyType() !== $study->getStudyType() || $sq->getDeletedAt() !== null) {
                continue;
            }
            $form = $sq->getQuestion()?->getForms()->first();
            if (!$form instanceof Form) {
                continue;
            }
            $materialRows = [];
            foreach ($sq->getMaterials() as $m) {
                $materialRows[] = ['materialId' => $m->getId(), 'quantity' => $form->getCode() === 'PRODUCT_PERIOD' ? 1 : max(1, $r(20, 900))];
            }

            $rows = match ($form->getCode()) {
                'TOTAL_N_O_DOMESTIC_PARTICIPANTS_PERIOD' => [
                    $leg('car', 0.25, 40, 400),
                    $leg('train', 0.15, 80, 600),
                ],
                'TOTAL_N_O_N_DOMESTIC_PARTICIPANTS_PERIOD' => [
                    $leg('plane', 0.5, 800, 3000),
                    $leg('boat', 0.1, 50, 300),
                ],
                'SERVICE_WASTE_OFFICE_MANAGEMENT_PER_PERIOD' => [['categories' => array_fill_keys(
                    ['plastic', 'metal', 'paper', 'glass', 'organic', 'dangerous-products', 'electronic-devices'], null,
                )]],
                'SERVICE_WASTE_WATER_MANAGEMENT_PER_PERIOD' => [['managementOption' => ['collected', 'reused', 'discharge_sea'][mt_rand(0, 2)], 'amountM3' => $r(50, 900)]],
                'SERVICE_CONSUMPTION_ENERGY_PERIOD' => [['energySource' => ['grid', 'green', 'diesel_generator'][mt_rand(0, 2)], 'energyKwh' => $r(2000, 40000)]],
                'SERVICE_CONSUMPTION_WATER_PERIOD' => [['waterSource' => ['municipal', 'desalinated', 'imported_mainland'][mt_rand(0, 2)], 'waterM3' => $r(100, 3000), 'distanceKm' => mt_rand(5, 80)]],
                'SERVICE_BOAT_TRIPS_PERIOD' => [[
                    'workingDays' => $studyType === 'PER_UNIT' ? 1 : mt_rand(90, 200),
                    // per unit = one visitor's share of a trip
                    'dieselQtyPerTrip' => $studyType === 'PER_UNIT' ? mt_rand(1, 4) : mt_rand(20, 120), 'dieselTripsPerDay' => mt_rand(1, 3),
                    'gasolineQtyPerTrip' => $studyType === 'PER_UNIT' ? 0 : mt_rand(0, 30), 'gasolineTripsPerDay' => mt_rand(0, 2),
                    'biodieselQtyPerTrip' => 0, 'biodieselTripsPerDay' => 0, 'lpgQtyPerTrip' => 0, 'lpgTripsPerDay' => 0,
                ]],
                'DIVING_EQUIPMENT_GEAR_PERIOD' => [[
                    'suits' => ['materialCode' => 'EQUIP_SUITS_NEOPRENE', 'count' => max(1, $r(10, 60))],
                    'fins' => ['materialCode' => 'EQUIP_FINS_RUBBER', 'count' => max(1, $r(10, 60))],
                    'tools' => ['materialCode' => 'EQUIP_TOOLS_SILICONE', 'count' => max(1, $r(10, 60))],
                    'tanks' => ['materialCode' => 'EQUIP_TANKS_ALUMINIUM', 'count' => max(1, $r(10, 40))],
                    'bcd' => ['count' => max(1, $r(5, 40))],
                    'regulator' => ['count' => max(1, $r(5, 40))],
                ]],
                'DIVING_TANK_FILLING_PERIOD' => [['fillingSystemCode' => 'EQUIP_FILLING_STANDARD_HP', 'fillCount' => max(1, $r(500, 5000))]],
                'DIVING_WASTE_MANAGEMENT_PERIOD' => [['categories' => array_fill_keys(
                    ['suits', 'tools', 'bcds', 'regulators', 'aluminium-tanks', 'steel-tanks'], null,
                )]],
                'GENERAL_EQUIPMENT_PERIOD', 'SERVICE_TOUR_PERIOD', 'PRODUCT_PERIOD' => $materialRows,
                default => null,
            };
            if ($rows === null) {
                continue;
            }
            if (isset($rows[0]['categories'])) {
                $rows[0]['categories'] = array_map(static fn () => $wasteKg(), $rows[0]['categories']);
            }

            $this->formSubmitHandler->handle($study, (string) $form->getCode(), (int) $sq->getId(), $rows);
        }
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function findOrNew(string $class, string $code): object
    {
        $entity = $this->em->getRepository($class)->findOneBy(['code' => $code]);
        if ($entity === null) {
            $entity = new $class();
            $entity->setCode($code);
            $this->em->persist($entity);
        }

        return $entity;
    }

    /**
     * Copies a demo card photo (AI-generated, public/images/photos/demo) into the uploads folder
     * and returns its file name, or null when there is no photo for it.
     */
    private function demoPhoto(?string $name): ?string
    {
        $root = \dirname(__DIR__, 2);
        $src = $root . '/public/images/photos/demo/' . $name . '.webp';
        if ($name === null || !is_file($src)) {
            return null;
        }
        $dir = $root . '/public/uploads/cards';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        $file = 'demo-' . $name . '.webp';
        @copy($src, $dir . '/' . $file);

        return $file;
    }
}
