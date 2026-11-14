<?php

namespace App\Repository;

use App\Entity\StudyStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<StudyStatus>
 */
class StudyStatusRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StudyStatus::class);
    }

    public function findOneNonDeletedByCode(string $code): ?StudyStatus
    {
        $result = $this->createQueryBuilder('s')
            ->where('s.deleted_at IS NULL')
            ->andWhere('UPPER(TRIM(s.code)) = :code')
            ->setParameter('code', strtoupper(trim($code)))
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $result instanceof StudyStatus ? $result : null;
    }
}
