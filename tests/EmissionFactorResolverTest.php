<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Country;
use App\Service\StudyProcess\EmissionFactorResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class EmissionFactorResolverTest extends KernelTestCase
{
    use DatabaseTrait;

    public static function setUpBeforeClass(): void
    {
        self::buildDatabase(self::bootKernel());
        self::ensureKernelShutdown();
    }

    private function resolver(): EmissionFactorResolver
    {
        return self::getContainer()->get(EmissionFactorResolver::class);
    }

    private function country(string $iso): Country
    {
        return self::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(Country::class)->findOneBy(['country_iso2' => $iso]);
    }

    private function value(?\App\Entity\EmissionFactor $ef): float
    {
        self::assertNotNull($ef);

        return (float) $ef->getEmissionFactorValues()->first()->getValue();
    }

    public function testCountryFactorIsUsedWhenTheCountryHasOne(): void
    {
        $ef = $this->resolver()->findForCountryOrGeneric('ENERGY_GRID', $this->country('FR'), 2025);
        self::assertSame('FR', $ef->getCountry()?->getCountryIso2());
        self::assertLessThan(0.1, $this->value($ef), 'France has a low-carbon grid (Ember).');
    }

    public function testGenericFactorIsUsedForOtherCountries(): void
    {
        $ef = $this->resolver()->findForCountryOrGeneric('ENERGY_GRID', $this->country('NO'), 2025);
        self::assertNull($ef->getCountry(), 'Norway has no own row, so the generic EU-27 value applies.');
        self::assertEqualsWithDelta(0.21, $this->value($ef), 0.02);

        $diesel = $this->resolver()->findForCountryOrGeneric('FUEL_DIESEL', $this->country('IT'), 2025);
        self::assertNull($diesel->getCountry());
        self::assertEqualsWithDelta(2.66155, $this->value($diesel), 1e-6, 'DESNZ 2025, 100% mineral diesel per litre');
    }

    public function testOlderStudyYearFallsBackToTheOldestAvailableFactor(): void
    {
        $ef = $this->resolver()->findForCountryOrGeneric('TRAVEL_CAR', null, 2019);
        self::assertSame(2025, $ef->getYear());
    }

    public function testUnknownMaterialReturnsNull(): void
    {
        self::assertNull($this->resolver()->findForCountryOrGeneric('DOES_NOT_EXIST', null, 2025));
    }

    public function testEveryFactorHasASourceAndQuality(): void
    {
        $factors = self::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(\App\Entity\EmissionFactor::class)->findAll();
        self::assertCount(140, $factors);
        foreach ($factors as $ef) {
            self::assertNotEmpty($ef->getSource(), $ef->getMaterial()->getCode() . ' has no source');
            self::assertContains($ef->getQuality(), ['DESNZ', 'EMBER', 'IPCC', 'OWID', 'DERIVED', 'ILLUSTRATIVE']);
        }
    }
}
