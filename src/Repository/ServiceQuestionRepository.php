<?php

namespace App\Repository;

use App\Entity\ServiceQuestion;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ServiceQuestion>
 */
class ServiceQuestionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ServiceQuestion::class);
    }

    /**
     * @return list<ServiceQuestion>
     */
    public function findAllNonDeleted(): array
    {
        return $this->createQueryBuilder('sq')
            ->where('sq.deleted_at IS NULL')
            ->orderBy('sq.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findNonDeletedById(int $id): ?ServiceQuestion
    {
        return $this->createQueryBuilder('sq')
            ->where('sq.id = :id')
            ->andWhere('sq.deleted_at IS NULL')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
