<?php

namespace App\Repository;

use App\Entity\LogTransaction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LogTransaction>
 *
 * @method LogTransaction|null find($id, $lockMode = null, $lockVersion = null)
 * @method LogTransaction|null findOneBy(array $criteria, array $orderBy = null)
 * @method LogTransaction[]    findAll()
 * @method LogTransaction[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class LogTransactionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LogTransaction::class);
    }

    /**
     * Writes the log row with a plain DBAL insert, so it is saved even when the ORM entity manager
     * was closed by the exception being logged. $flush is kept for compatibility.
     */
    public function save(LogTransaction $entity, bool $flush = false): void
    {
        $this->getEntityManager()->getConnection()->insert('log_transaction', [
            'message' => $entity->getMessage(),
            'datecreation' => ($entity->getDatecreation() ?? new \DateTime())->format('Y-m-d H:i:s'),
            'user_id' => $entity->getUserId(),
            'code' => $entity->getCode() !== null ? (string) $entity->getCode() : null,
            'file' => $entity->getFile(),
            'line' => $entity->getLine() !== null ? (string) $entity->getLine() : null,
            'user_ip' => $entity->getUserIp(),
        ]);
    }

    public function remove(LogTransaction $entity, bool $flush = false): void
    {

        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();

        }

    }

}
