<?php

namespace App\Repository;

use App\Entity\Internship;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Internship>
 */
class InternshipRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Internship::class);
    }

    /**
     * Find published internships with company & skills eagerly loaded,
     * excluding expired offers (deadline < today).
     * Fixes N+1 queries for the student dashboard recommendations.
     *
     * @return Internship[]
     */
    public function findPublishedForMatching(): array
    {
        $today = new \DateTimeImmutable('today');

        return $this->createQueryBuilder('i')
            ->leftJoin('i.company', 'c')
            ->addSelect('c')
            ->leftJoin('i.skills', 'is_')
            ->addSelect('is_')
            ->leftJoin('is_.skill', 's')
            ->addSelect('s')
            ->where('i.status = :status')
            ->setParameter('status', 'published')
            // Exclude offers whose deadline has passed
            ->andWhere('i.deadline IS NULL OR i.deadline >= :today')
            ->setParameter('today', $today)
            ->orderBy('i.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Search internships with multiple filters
     *
     * @return Internship[]
     */
    public function searchWithFilters(
        ?string $query = null,
        ?string $speciality = null,
        ?string $location = null,
        ?string $workArrangement = null,
        ?string $educationLevel = null,
        ?string $duration = null,
        string $sort = 'newest',
        int $limit = 12,
        int $offset = 0
    ): array {
        $qb = $this->createQueryBuilder('i')
            ->leftJoin('i.company', 'c')
            ->addSelect('c')
            ->where('i.status = :status')
            ->setParameter('status', 'published');

        if ($query) {
            $qb->andWhere('LOWER(i.title) LIKE :query OR LOWER(i.description) LIKE :query OR LOWER(c.companyName) LIKE :query')
               ->setParameter('query', '%' . strtolower(trim($query)) . '%');
        }

        if ($speciality && $speciality !== 'all') {
            $qb->andWhere('i.speciality = :speciality')
               ->setParameter('speciality', $speciality);
        }

        if ($location && $location !== 'all') {
            $qb->andWhere('LOWER(i.location) LIKE :location')
               ->setParameter('location', '%' . strtolower(trim($location)) . '%');
        }

        if ($workArrangement && $workArrangement !== 'all') {
            $qb->andWhere('i.workArrangement = :workArrangement')
               ->setParameter('workArrangement', $workArrangement);
        }

        if ($educationLevel && $educationLevel !== 'all') {
            $qb->andWhere('i.educationLevel = :educationLevel')
               ->setParameter('educationLevel', $educationLevel);
        }

        if ($duration && $duration !== 'all') {
            $qb->andWhere('i.duration LIKE :duration')
               ->setParameter('duration', '%' . $duration . '%');
        }

        switch ($sort) {
            case 'deadline':
                $qb->orderBy('i.deadline', 'ASC');
                break;
            case 'views':
                $qb->orderBy('i.viewsCount', 'DESC');
                break;
            case 'newest':
            default:
                $qb->orderBy('i.createdAt', 'DESC');
                break;
        }

        $qb->setMaxResults($limit)
           ->setFirstResult($offset);

        return $qb->getQuery()->getResult();
    }

    public function countWithFilters(
        ?string $query = null,
        ?string $speciality = null,
        ?string $location = null,
        ?string $workArrangement = null,
        ?string $educationLevel = null,
        ?string $duration = null
    ): int {
        $qb = $this->createQueryBuilder('i')
            ->select('COUNT(i.id)')
            ->leftJoin('i.company', 'c')
            ->where('i.status = :status')
            ->setParameter('status', 'published');

        if ($query) {
            $qb->andWhere('LOWER(i.title) LIKE :query OR LOWER(i.description) LIKE :query OR LOWER(c.companyName) LIKE :query')
               ->setParameter('query', '%' . strtolower(trim($query)) . '%');
        }

        if ($speciality && $speciality !== 'all') {
            $qb->andWhere('i.speciality = :speciality')
               ->setParameter('speciality', $speciality);
        }

        if ($location && $location !== 'all') {
            $qb->andWhere('LOWER(i.location) LIKE :location')
               ->setParameter('location', '%' . strtolower(trim($location)) . '%');
        }

        if ($workArrangement && $workArrangement !== 'all') {
            $qb->andWhere('i.workArrangement = :workArrangement')
               ->setParameter('workArrangement', $workArrangement);
        }

        if ($educationLevel && $educationLevel !== 'all') {
            $qb->andWhere('i.educationLevel = :educationLevel')
               ->setParameter('educationLevel', $educationLevel);
        }

        if ($duration && $duration !== 'all') {
            $qb->andWhere('i.duration LIKE :duration')
               ->setParameter('duration', '%' . $duration . '%');
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * @return array<string, int>
     */
    public function getPopularSpecialitiesWithCount(): array
    {
        $qb = $this->createQueryBuilder('i')
            ->select('i.speciality, COUNT(i.id) as count')
            ->where('i.status = :status')
            ->setParameter('status', 'published')
            ->groupBy('i.speciality')
            ->orderBy('count', 'DESC')
            ->setMaxResults(8);

        $results = $qb->getQuery()->getArrayResult();
        $list = [];
        foreach ($results as $row) {
            $list[$row['speciality']] = (int) $row['count'];
        }
        return $list;
    }
}
