<?php

namespace App\Repository;

use App\Entity\Study;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Study>
 */
class StudyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Study::class);
    }

    public function countNonDeletedForUser(User $user): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.user = :user')
            ->andWhere('s.deleted_at IS NULL')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Matches {@see Study::isSubmitted()} (status code SUBMITTED / SUBMITED).
     */
    public function countSubmittedForUser(User $user): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->join('s.studyStatus', 'sts')
            ->where('s.user = :user')
            ->andWhere('s.deleted_at IS NULL')
            ->andWhere('UPPER(sts.code) = :submitted OR UPPER(sts.code) = :submittedAlt')
            ->setParameter('user', $user)
            ->setParameter('submitted', 'SUBMITTED')
            ->setParameter('submittedAlt', 'SUBMITED')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Studies that are not in submitted status (draft / in progress).
     */
    public function countDraftForUser(User $user): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->join('s.studyStatus', 'sts')
            ->where('s.user = :user')
            ->andWhere('s.deleted_at IS NULL')
            ->andWhere('(sts.code IS NULL OR (UPPER(sts.code) <> :submitted AND UPPER(sts.code) <> :submittedAlt))')
            ->setParameter('user', $user)
            ->setParameter('submitted', 'SUBMITTED')
            ->setParameter('submittedAlt', 'SUBMITED')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<Study>
     */
    public function findDraftStudiesForUser(User $user): array
    {
        return $this->createQueryBuilder('s')
            ->join('s.studyStatus', 'sts')
            ->addSelect('sts')
            ->join('s.service', 'srv')
            ->addSelect('srv')
            ->leftJoin('s.region', 'reg')
            ->addSelect('reg')
            ->where('s.user = :user')
            ->andWhere('s.deleted_at IS NULL')
            ->andWhere('(sts.code IS NULL OR (UPPER(sts.code) <> :submitted AND UPPER(sts.code) <> :submittedAlt))')
            ->setParameter('user', $user)
            ->setParameter('submitted', 'SUBMITTED')
            ->setParameter('submittedAlt', 'SUBMITED')
            ->orderBy('CASE WHEN s.updated_at IS NOT NULL THEN s.updated_at ELSE s.created_at END', 'DESC')
            ->addOrderBy('s.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * All non-deleted studies for a user (draft and submitted), with status, service, study type, region.
     *
     * @return list<Study>
     */
    public function findNonDeletedForUser(User $user): array
    {
        return $this->createQueryBuilder('s')
            ->join('s.studyStatus', 'sts')
            ->join('s.service', 'srv')
            ->join('s.studyType', 'st')
            ->leftJoin('s.region', 'reg')
            ->addSelect('sts', 'srv', 'st', 'reg')
            ->where('s.user = :user')
            ->andWhere('s.deleted_at IS NULL')
            ->setParameter('user', $user)
            ->orderBy('s.start_date', 'ASC')
            ->addOrderBy('s.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Non-deleted studies for a user matching service and study type (draft and submitted).
     *
     * @return list<Study>
     */
    public function findForUserByServiceAndStudyType(User $user, int $serviceId, int $studyTypeId): array
    {
        return $this->createQueryBuilder('s')
            ->join('s.studyStatus', 'sts')
            ->join('s.service', 'srv')
            ->join('s.studyType', 'st')
            ->leftJoin('s.region', 'reg')
            ->addSelect('sts', 'srv', 'st', 'reg')
            ->where('s.user = :user')
            ->andWhere('s.deleted_at IS NULL')
            ->andWhere('srv.id = :serviceId')
            ->andWhere('st.id = :studyTypeId')
            ->setParameter('user', $user)
            ->setParameter('serviceId', $serviceId)
            ->setParameter('studyTypeId', $studyTypeId)
            ->orderBy('s.start_date', 'ASC')
            ->addOrderBy('s.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Submitted studies for a user (not deleted), with service, study type, region loaded.
     *
     * @return list<Study>
     */
    public function findSubmittedForUser(User $user): array
    {
        return $this->createQueryBuilder('s')
            ->join('s.studyStatus', 'sts')
            ->join('s.service', 'srv')
            ->join('s.studyType', 'st')
            ->leftJoin('s.region', 'reg')
            ->addSelect('sts', 'srv', 'st', 'reg')
            ->where('s.user = :user')
            ->andWhere('s.deleted_at IS NULL')
            ->andWhere('UPPER(sts.code) = :submitted OR UPPER(sts.code) = :submittedAlt')
            ->setParameter('user', $user)
            ->setParameter('submitted', 'SUBMITTED')
            ->setParameter('submittedAlt', 'SUBMITED')
            ->orderBy('s.start_date', 'ASC')
            ->addOrderBy('s.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Study>
     */
    public function findSubmittedForUserByServiceAndStudyType(User $user, int $serviceId, int $studyTypeId): array
    {
        return $this->createQueryBuilder('s')
            ->join('s.studyStatus', 'sts')
            ->join('s.service', 'srv')
            ->join('s.studyType', 'st')
            ->leftJoin('s.region', 'reg')
            ->addSelect('sts', 'srv', 'st', 'reg')
            ->where('s.user = :user')
            ->andWhere('s.deleted_at IS NULL')
            ->andWhere('UPPER(sts.code) = :submitted OR UPPER(sts.code) = :submittedAlt')
            ->andWhere('srv.id = :serviceId')
            ->andWhere('st.id = :studyTypeId')
            ->setParameter('user', $user)
            ->setParameter('submitted', 'SUBMITTED')
            ->setParameter('submittedAlt', 'SUBMITED')
            ->setParameter('serviceId', $serviceId)
            ->setParameter('studyTypeId', $studyTypeId)
            ->orderBy('s.start_date', 'ASC')
            ->addOrderBy('s.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
