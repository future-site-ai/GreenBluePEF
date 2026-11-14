<?php

namespace App\Repository;

use App\Entity\EmissionFactorValue;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EmissionFactorValue>
 */
class EmissionFactorValueRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EmissionFactorValue::class);
    }

    public function existsDuplicate(int $emissionFactorId, int $impactCategoryId, ?int $excludeId = null): bool
    {
        $qb = $this->createQueryBuilder('efv')
            ->innerJoin('efv.emissionFactor', 'ef')
            ->innerJoin('efv.impactCategory', 'ic')
            ->where('ef.id = :emissionFactorId')
            ->andWhere('ic.id = :impactCategoryId')
            ->setParameter('emissionFactorId', $emissionFactorId)
            ->setParameter('impactCategoryId', $impactCategoryId);

        if (null !== $excludeId) {
            $qb->andWhere('efv.id != :excludeId')
                ->setParameter('excludeId', $excludeId);
        }

        return null !== $qb->select('1')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
