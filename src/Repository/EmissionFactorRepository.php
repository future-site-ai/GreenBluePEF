<?php

namespace App\Repository;

use App\Entity\Country;
use App\Entity\Dataset;
use App\Entity\EmissionFactor;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EmissionFactor>
 */
class EmissionFactorRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EmissionFactor::class);
    }

    /**
     * Latest emission factor for a material (by code), dataset and country, with year ≤ $maxYear.
     * Eager-loads values and impact categories for per–impact-category calculations.
     */
    /**
     * Newest factor with year <= $maxYear for this material, dataset and country (null = generic factor).
     * When every factor is newer than $maxYear, the oldest one is returned, so older studies still compute.
     */
    public function findLatestForMaterialCodeDatasetCountryBeforeOrEqualYear(
        string $materialCode,
        Dataset $dataset,
        ?Country $country,
        int $maxYear,
    ): ?EmissionFactor {
        $base = function () use ($materialCode, $dataset, $country) {
            $qb = $this->createQueryBuilder('ef')
                ->distinct()
                ->innerJoin('ef.material', 'm')->addSelect('m')
                ->leftJoin('ef.emissionFactorValues', 'efv')->addSelect('efv')
                ->leftJoin('efv.impactCategory', 'ic')->addSelect('ic')
                ->andWhere('m.code = :code')
                ->andWhere('ef.dataset = :dataset')
                ->andWhere('ef.deleted_at IS NULL')
                ->setParameter('code', $materialCode)
                ->setParameter('dataset', $dataset)
                ->setMaxResults(1);
            if ($country === null) {
                $qb->andWhere('ef.country IS NULL');
            } else {
                $qb->andWhere('ef.country = :country')->setParameter('country', $country);
            }

            return $qb;
        };

        $found = $base()
            ->andWhere('ef.year <= :maxYear')
            ->setParameter('maxYear', $maxYear)
            ->orderBy('ef.year', 'DESC')
            ->getQuery()
            ->getOneOrNullResult();

        return $found ?? $base()->orderBy('ef.year', 'ASC')->getQuery()->getOneOrNullResult();
    }
}
