<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Country;
use App\Entity\Form;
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
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Sends answers through the real form handlers and checks the result against the published factor.
 */
final class StudyCalculationTest extends KernelTestCase
{
    use DatabaseTrait;

    public static function setUpBeforeClass(): void
    {
        self::buildDatabase(self::bootKernel(), demo: true);
        self::ensureKernelShutdown();
    }

    private function em(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }

    /**
     * @return array{Study, ServiceQuestion}
     */
    private function studyWithQuestion(string $questionCode, string $countryIso, array $materials = []): array
    {
        $em = $this->em();
        $now = new \DateTime();
        $region = (new Region())->setCode('T_' . $countryIso . uniqid())->setName('Test region')
            ->setCountry($em->getRepository(Country::class)->findOneBy(['country_iso2' => $countryIso]))->setCreatedAt($now);
        $type = $em->getRepository(StudyType::class)->findOneBy(['code' => 'PER_PERIOD']);
        $service = (new Service())->setCode('T_' . uniqid())->setName('Test service')->setActive(true)
            ->setServiceType($em->getRepository(ServiceType::class)->findOneBy(['code' => 'SERVICE']))->setCreatedAt($now);
        $service->addRegion($region);
        $sq = (new ServiceQuestion())->setService($service)->setStudyType($type)
            ->setQuestion($em->getRepository(Question::class)->findOneBy(['code' => $questionCode]))->setCreatedAt($now);
        foreach ($materials as $code) {
            $sq->addMaterial($em->getRepository(Material::class)->findOneBy(['code' => $code]));
        }
        $study = (new Study())->setUser($em->getRepository(User::class)->findOneBy(['email' => 'user@example.org']))
            ->setService($service)->setRegion($region)->setStudyType($type)
            ->setStudyStatus($em->getRepository(StudyStatus::class)->findOneBy(['code' => 'DRAFT']))
            ->setName('Test study')->setStartDate(new \DateTime('2025-01-01'))->setEndDate(new \DateTime('2025-12-31'))
            ->setUnitNumber(1000)->setCreatedAt($now);
        foreach ([$region, $service, $sq, $study] as $e) {
            $em->persist($e);
        }
        $em->flush();

        return [$study, $sq];
    }

    private function formCode(ServiceQuestion $sq): string
    {
        return (string) $this->em()->getRepository(Form::class)->findOneBy(['question' => $sq->getQuestion()])->getCode();
    }

    public function testCarTravelUsesDesnzFactor(): void
    {
        [$study, $sq] = $this->studyWithQuestion('Q_TRAVELLING_DOMESTIC', 'IT');
        $result = self::getContainer()->get(StudyProcessFormSubmitHandler::class)->handle($study, $this->formCode($sq), (int) $sq->getId(), [
            ['vehicle' => 'car', 'participants' => 100, 'label' => 'Test', 'latitude' => 45.0, 'longitude' => 9.0, 'distanceKm' => 50],
        ]);

        self::assertEqualsWithDelta(100 * 50 * 0.16725, $result->totalEmissions, 1e-6);
    }

    public function testElectricityUsesTheStudyCountryGrid(): void
    {
        $handler = self::getContainer()->get(StudyProcessFormSubmitHandler::class);
        [$fr, $sqFr] = $this->studyWithQuestion('Q_ENERGY_CONSUMPTION_PERIOD', 'FR');
        [$pl, $sqPl] = $this->studyWithQuestion('Q_ENERGY_CONSUMPTION_PERIOD', 'PL');
        $rows = [['energySource' => 'grid', 'energyKwh' => 1000]];

        $france = $handler->handle($fr, $this->formCode($sqFr), (int) $sqFr->getId(), $rows)->totalEmissions;
        $poland = $handler->handle($pl, $this->formCode($sqPl), (int) $sqPl->getId(), $rows)->totalEmissions;

        self::assertGreaterThan($france * 5, $poland, 'Polish grid electricity is far more carbon intensive than French.');
    }

    public function testWasteRecyclingIsLowerThanLandfillForPaper(): void
    {
        [$study, $sq] = $this->studyWithQuestion('Q_WASTE_MANAGEMENT_PERIOD', 'GR');
        $zero = ['recyclingKg' => 0, 'landfillKg' => 0];
        $categories = array_fill_keys(['plastic', 'metal', 'glass', 'organic', 'dangerous-products', 'electronic-devices'], $zero);
        $handler = self::getContainer()->get(StudyProcessFormSubmitHandler::class);

        $recycled = $handler->handle($study, $this->formCode($sq), (int) $sq->getId(), [['categories' => $categories + ['paper' => ['recyclingKg' => 100, 'landfillKg' => 0]]]])->totalEmissions;
        $landfill = $handler->handle($study, $this->formCode($sq), (int) $sq->getId(), [['categories' => $categories + ['paper' => ['recyclingKg' => 0, 'landfillKg' => 100]]]])->totalEmissions;

        self::assertLessThan($landfill, $recycled);
        self::assertEqualsWithDelta(100 * 1.164489, $landfill, 1e-3);
    }

    public function testDemoDataHasResultsForEveryStudy(): void
    {
        $conn = $this->em()->getConnection();
        $studies = (int) $conn->fetchOne("SELECT COUNT(*) FROM study WHERE name LIKE '%(demo)%'");
        $withResults = (int) $conn->fetchOne(
            "SELECT COUNT(DISTINCT s.id) FROM study s JOIN form_submission fs ON fs.study_id = s.id
             JOIN form_submission_impact_total t ON t.form_submission_id = fs.id WHERE s.name LIKE '%(demo)%' AND t.total_value > 0",
        );
        self::assertSame(22, $studies);
        self::assertSame($studies, $withResults);
    }
}
