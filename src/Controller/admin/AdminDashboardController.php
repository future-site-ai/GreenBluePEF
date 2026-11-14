<?php

namespace App\Controller\admin;

use App\Entity\Study;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/{_locale}/admin')]
class AdminDashboardController extends AbstractController
{
    #[Route('/', name: 'admin_dashboard')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $activeUsers = $entityManager->getRepository(User::class)->count(['deleted_at' => null]);
        $verifiedUsers = $entityManager->getRepository(User::class)->count([
            'deleted_at' => null,
            'isVerified' => true,
        ]);
        $roleUsers = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(u.id)')
            ->from(User::class, 'u')
            ->where('u.deleted_at IS NULL')
            ->andWhere('u.roles LIKE :role')
            ->setParameter('role', '%ROLE_USER%')
            ->getQuery()
            ->getSingleScalarResult();

        $totalStudies = $entityManager->getRepository(Study::class)->count(['deleted_at' => null]);
        $submittedStudies = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(st.id)')
            ->from(Study::class, 'st')
            ->where('st.deleted_at IS NULL')
            ->andWhere('st.submitted_at IS NOT NULL')
            ->getQuery()
            ->getSingleScalarResult();
        $studiesLast30Days = (int) $entityManager->createQueryBuilder()
            ->select('COUNT(st.id)')
            ->from(Study::class, 'st')
            ->where('st.deleted_at IS NULL')
            ->andWhere('st.created_at >= :last30Days')
            ->setParameter('last30Days', new \DateTimeImmutable('-30 days'))
            ->getQuery()
            ->getSingleScalarResult();

        $totalServices = $entityManager->getRepository(\App\Entity\Service::class)->count(['deleted_at' => null]);
        $activeServices = $entityManager->getRepository(\App\Entity\Service::class)->count([
            'deleted_at' => null,
            'active' => true,
        ]);
        $totalMaterials = $entityManager->getRepository(\App\Entity\Material::class)->count(['deleted_at' => null]);
        $totalFormSubmissions = $entityManager->getRepository(\App\Entity\FormSubmission::class)->count(['deleted_at' => null]);

        $topServicesByStudies = $entityManager->createQueryBuilder()
            ->select('s.name AS serviceName, COUNT(st.id) AS studiesCount')
            ->from(\App\Entity\Study::class, 'st')
            ->join('st.service', 's')
            ->where('st.deleted_at IS NULL')
            ->groupBy('s.id, s.name')
            ->orderBy('studiesCount', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getArrayResult();

        return $this->render('admin/admin_dashboard/index.html.twig', [
            'stats' => [
                'activeUsers' => $activeUsers,
                'verifiedUsers' => $verifiedUsers,
                'roleUsers' => $roleUsers,
                'totalStudies' => $totalStudies,
                'submittedStudies' => $submittedStudies,
                'draftStudies' => max($totalStudies - $submittedStudies, 0),
                'studiesLast30Days' => $studiesLast30Days,
                'totalServices' => $totalServices,
                'activeServices' => $activeServices,
                'totalMaterials' => $totalMaterials,
                'totalFormSubmissions' => $totalFormSubmissions,
            ],
            'topServicesByStudies' => $topServicesByStudies,
        ]);
    }
}

