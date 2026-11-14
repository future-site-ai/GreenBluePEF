<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Country;
use App\Entity\Dataset;
use App\Entity\EmissionFactor;
use App\Entity\EmissionFactorValue;
use App\Entity\ImpactCategory;
use App\Entity\Material;
use App\Entity\MaterialCategory;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Reads and writes emission factors as CSV (same columns as data/emission-factors/open-factors-2025.csv).
 *
 * A row is identified by (material code, country, year) inside one dataset; importing the same
 * row again updates it. Materials, material categories and impact categories are created when missing.
 */
final class EmissionFactorCsv
{
    public const COLUMNS = [
        'code', 'name', 'material_category', 'impact_category', 'value', 'unit', 'country_iso2', 'year',
        'quality', 'source', 'source_ref', 'licence', 'notes',
    ];

    private const REQUIRED = ['code', 'impact_category', 'value', 'year'];

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    /**
     * @return array{created: int, updated: int, skipped: int, errors: list<string>}
     */
    public function import(string $path, Dataset $dataset): array
    {
        $fh = @fopen($path, 'rb');
        if ($fh === false) {
            throw new \RuntimeException(sprintf('Cannot read "%s".', $path));
        }

        $header = fgetcsv($fh, escape: '');
        if ($header === false) {
            throw new \RuntimeException('The CSV file is empty.');
        }
        $header = array_map(static fn ($h) => strtolower(trim((string) $h, " \t\n\r\0\x0B\xEF\xBB\xBF")), $header);
        foreach (self::REQUIRED as $col) {
            if (!\in_array($col, $header, true)) {
                throw new \RuntimeException(sprintf('Missing column "%s". Expected: %s', $col, implode(', ', self::COLUMNS)));
            }
        }

        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
        $cache = ['material' => [], 'materialCategory' => [], 'impact' => [], 'country' => []];
        $line = 1;
        $now = new \DateTime();

        while (($cells = fgetcsv($fh, escape: '')) !== false) {
            ++$line;
            if ($cells === [null] || $cells === []) {
                continue;
            }
            $row = [];
            foreach ($header as $i => $col) {
                $row[$col] = isset($cells[$i]) ? trim((string) $cells[$i]) : '';
            }

            if ($row['code'] === '' || !is_numeric($row['value']) || !ctype_digit($row['year'])) {
                $result['errors'][] = sprintf('Line %d: code, numeric value and year are required.', $line);
                ++$result['skipped'];
                continue;
            }

            $country = null;
            $iso = strtoupper($row['country_iso2'] ?? '');
            if ($iso !== '') {
                $country = $cache['country'][$iso] ??= $this->em->getRepository(Country::class)->findOneBy(['country_iso2' => $iso]);
                if ($country === null) {
                    $result['errors'][] = sprintf('Line %d: unknown country "%s" (import reference data first).', $line, $iso);
                    ++$result['skipped'];
                    continue;
                }
            }

            $material = $cache['material'][$row['code']] ??= $this->findOrCreateMaterial($row, $cache, $now);
            $impact = $cache['impact'][$row['impact_category']] ??= $this->findOrCreateImpactCategory($row['impact_category'], $now);
            $year = (int) $row['year'];

            $ef = $this->em->getRepository(EmissionFactor::class)->findOneBy([
                'material' => $material,
                'dataset' => $dataset,
                'country' => $country,
                'year' => $year,
                'deleted_at' => null,
            ]);
            if ($ef === null) {
                $ef = (new EmissionFactor())
                    ->setMaterial($material)
                    ->setDataset($dataset)
                    ->setCountry($country)
                    ->setYear($year)
                    ->setCreatedAt($now);
                $this->em->persist($ef);
                ++$result['created'];
            } else {
                $ef->setUpdatedAt($now);
                ++$result['updated'];
            }

            $source = trim(($row['source'] ?? '') . (($row['source_ref'] ?? '') !== '' ? ' (' . $row['source_ref'] . ')' : ''));
            $ef->setSource($source !== '' ? $source : null)
                ->setQuality(($row['quality'] ?? '') ?: null)
                ->setLicence(($row['licence'] ?? '') ?: null)
                ->setNotes(($row['notes'] ?? '') ?: null);

            $efv = null;
            foreach ($ef->getEmissionFactorValues() as $existing) {
                if ($existing->getImpactCategory() === $impact) {
                    $efv = $existing;
                }
            }
            if ($efv === null) {
                $efv = (new EmissionFactorValue())->setImpactCategory($impact);
                $ef->addEmissionFactorValue($efv);
                $this->em->persist($efv);
            }
            $efv->setValue((float) $row['value'])->setUnit(($row['unit'] ?? '') ?: null);
        }
        fclose($fh);

        $this->em->flush();

        return $result;
    }

    /**
     * @return resource CSV stream positioned at the start
     */
    public function export(Dataset $dataset)
    {
        $out = fopen('php://temp', 'w+b');
        fputcsv($out, self::COLUMNS, escape: '');

        $factors = $this->em->createQueryBuilder()
            ->select('ef', 'm', 'mc', 'c', 'efv', 'ic')
            ->from(EmissionFactor::class, 'ef')
            ->join('ef.material', 'm')
            ->leftJoin('m.material_category', 'mc')
            ->leftJoin('ef.country', 'c')
            ->leftJoin('ef.emissionFactorValues', 'efv')
            ->leftJoin('efv.impactCategory', 'ic')
            ->where('ef.dataset = :dataset')
            ->andWhere('ef.deleted_at IS NULL')
            ->setParameter('dataset', $dataset)
            ->orderBy('m.code')
            ->addOrderBy('c.country_iso2')
            ->addOrderBy('ef.year')
            ->getQuery()
            ->getResult();

        /** @var EmissionFactor $ef */
        foreach ($factors as $ef) {
            foreach ($ef->getEmissionFactorValues() as $efv) {
                if ($efv->getDeletedAt() !== null) {
                    continue;
                }
                fputcsv($out, [
                    $ef->getMaterial()?->getCode(),
                    $ef->getMaterial()?->getName(),
                    $ef->getMaterial()?->getMaterialCategory()?->getCode(),
                    $efv->getImpactCategory()?->getCode(),
                    $efv->getValue(),
                    $efv->getUnit(),
                    $ef->getCountry()?->getCountryIso2(),
                    $ef->getYear(),
                    $ef->getQuality(),
                    $ef->getSource(),
                    '',
                    $ef->getLicence(),
                    $ef->getNotes(),
                ], escape: '');
            }
        }

        rewind($out);

        return $out;
    }

    public function findOrCreateDataset(string $code, ?string $name = null, ?string $description = null): Dataset
    {
        $dataset = $this->em->getRepository(Dataset::class)->findOneBy(['code' => $code]);
        if ($dataset === null) {
            $dataset = (new Dataset())
                ->setCode($code)
                ->setName($name ?? $code)
                ->setVersion('1')
                ->setSource('See DATA_SOURCES.md')
                ->setDescription($description)
                ->setCreatedAt(new \DateTime());
            $this->em->persist($dataset);
            $this->em->flush();
        }

        return $dataset;
    }

    /**
     * @param array<string, string> $row
     * @param array<string, array<string, mixed>> $cache
     */
    private function findOrCreateMaterial(array $row, array &$cache, \DateTime $now): Material
    {
        $material = $this->em->getRepository(Material::class)->findOneBy(['code' => $row['code']]);
        if ($material !== null) {
            return $material;
        }

        $catCode = strtoupper(($row['material_category'] ?? '') ?: 'SERVICE');
        $category = $cache['materialCategory'][$catCode] ??= $this->em->getRepository(MaterialCategory::class)->findOneBy(['code' => $catCode]);
        if ($category === null) {
            $category = (new MaterialCategory())->setCode($catCode)->setName(ucfirst(strtolower($catCode)))->setCreatedAt($now);
            $this->em->persist($category);
            $cache['materialCategory'][$catCode] = $category;
        }

        $unit = $row['unit'] ?? '';
        $material = (new Material())
            ->setCode($row['code'])
            ->setName(($row['name'] ?? '') ?: $row['code'])
            ->setUnit(str_contains($unit, '/') ? substr($unit, strpos($unit, '/') + 1) : null)
            ->setMaterialCategory($category)
            ->setCreatedAt($now);
        $this->em->persist($material);

        return $material;
    }

    private function findOrCreateImpactCategory(string $code, \DateTime $now): ImpactCategory
    {
        $code = $code !== '' ? strtoupper($code) : 'CO2';
        $impact = $this->em->getRepository(ImpactCategory::class)->findOneBy(['code' => $code]);
        if ($impact === null) {
            $impact = (new ImpactCategory())->setCode($code)->setName($code)->setUnit('kg ' . $code . ' eq')->setCreatedAt($now);
            $this->em->persist($impact);
        }

        return $impact;
    }
}
