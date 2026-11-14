<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\EmissionFactor;
use App\Service\EmissionFactorCsv;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class EmissionFactorCsvTest extends KernelTestCase
{
    use DatabaseTrait;

    public static function setUpBeforeClass(): void
    {
        self::buildDatabase(self::bootKernel());
        self::ensureKernelShutdown();
    }

    private function csvFile(string $content): string
    {
        $path = tempnam(sys_get_temp_dir(), 'gbp') . '.csv';
        file_put_contents($path, $content);

        return $path;
    }

    public function testImportCreatesThenUpdatesInsteadOfDuplicating(): void
    {
        $csv = self::getContainer()->get(EmissionFactorCsv::class);
        $dataset = $csv->findOrCreateDataset('MY_TEST', 'My test data');
        $header = implode(',', EmissionFactorCsv::COLUMNS) . "\n";

        $r = $csv->import($this->csvFile($header . "MY_BOAT,My boat,SERVICE,CO2,1.5,kgCO2eq/km,GR,2024,OWN DATA,My measurement,,CC BY 4.0,\n"), $dataset);
        self::assertSame([1, 0, 0], [$r['created'], $r['updated'], $r['skipped']]);

        $r = $csv->import($this->csvFile($header . "MY_BOAT,My boat,SERVICE,CO2,1.7,kgCO2eq/km,GR,2024,OWN DATA,My measurement v2,,CC BY 4.0,\n"), $dataset);
        self::assertSame([0, 1], [$r['created'], $r['updated']]);

        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $rows = $em->getRepository(EmissionFactor::class)->findBy(['dataset' => $em->getReference(\App\Entity\Dataset::class, $dataset->getId())]);
        self::assertCount(1, $rows);
        self::assertSame(1.7, $rows[0]->getEmissionFactorValues()->first()->getValue());
    }

    public function testInvalidRowsAreReportedNotImported(): void
    {
        $csv = self::getContainer()->get(EmissionFactorCsv::class);
        $dataset = $csv->findOrCreateDataset('MY_BAD', 'Bad rows');
        $header = implode(',', EmissionFactorCsv::COLUMNS) . "\n";

        $r = $csv->import($this->csvFile($header . "X1,X,SERVICE,CO2,abc,u,,2025,,,,,\nX2,X,SERVICE,CO2,1,u,ZZ,2025,,,,,\n"), $dataset);
        self::assertSame(0, $r['created']);
        self::assertSame(2, $r['skipped']);
        self::assertCount(2, $r['errors']);
    }

    public function testExportContainsTheOpenDatasetWithSources(): void
    {
        $csv = self::getContainer()->get(EmissionFactorCsv::class);
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $dataset = $em->getRepository(\App\Entity\Dataset::class)->findOneBy(['code' => 'OPEN_2025']);

        $lines = array_filter(explode("\n", stream_get_contents($csv->export($dataset))));
        self::assertSame(implode(',', EmissionFactorCsv::COLUMNS), $lines[0]);
        self::assertCount(141, $lines, 'header + 140 factors');
        self::assertStringContainsString('Open Government Licence v3.0', implode("\n", $lines));
    }
}
