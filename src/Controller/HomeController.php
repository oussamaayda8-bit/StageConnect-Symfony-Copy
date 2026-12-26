<?php

namespace App\Controller;

use App\Entity\CompanyProfile;
use App\Entity\Internship;
use App\Entity\StudentProfile;
use App\Entity\User;
use App\Repository\InternshipRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(InternshipRepository $internshipRepo, EntityManagerInterface $em): Response
    {
        // Real platform statistics from Database
        $totalInternships = $internshipRepo->count(['status' => 'published']);
        $totalCompanies = $em->getRepository(CompanyProfile::class)->count([]);
        $totalStudents = $em->getRepository(StudentProfile::class)->count([]);

        // Featured recent internships
        $featuredInternships = $internshipRepo->findBy(
            ['status' => 'published'],
            ['createdAt' => 'DESC'],
            6
        );

        // Popular specialities with counts
        $popularSpecialities = $internshipRepo->getPopularSpecialitiesWithCount();

        return $this->render('home/index.html.twig', [
            'totalInternships' => $totalInternships,
            'totalCompanies' => $totalCompanies,
            'totalStudents' => $totalStudents,
            'featuredInternships' => $featuredInternships,
            'popularSpecialities' => $popularSpecialities,
        ]);
    }

    #[Route('/comment-ca-marche', name: 'app_how_it_works')]
    public function howItWorks(): Response
    {
        return $this->render('home/how_it_works.html.twig');
    }
}
