<?php

namespace App\Controller;

use App\Entity\Application;
use App\Entity\CompanyProfile;
use App\Entity\Internship;
use App\Entity\StudentProfile;
use App\Entity\User;
use App\Repository\ApplicationRepository;
use App\Repository\CompanyProfileRepository;
use App\Repository\InternshipRepository;
use App\Repository\StudentProfileRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminDashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'admin_dashboard')]
    public function dashboard(
        UserRepository $userRepo,
        InternshipRepository $internshipRepo,
        ApplicationRepository $appRepo,
        CompanyProfileRepository $companyRepo,
        StudentProfileRepository $studentRepo
    ): Response {
        $totalUsers = $userRepo->count([]);
        $totalStudents = $studentRepo->count([]);
        $totalCompanies = $companyRepo->count([]);
        $totalInternships = $internshipRepo->count([]);
        $activeInternships = $internshipRepo->count(['status' => 'published']);
        $totalApplications = $appRepo->count([]);

        $pendingCompanies = $companyRepo->findBy(['verificationStatus' => 'pending']);

        // Recent users
        $recentUsers = $userRepo->findBy([], ['createdAt' => 'DESC'], 5);

        // Recent internships
        $recentInternships = $internshipRepo->findBy([], ['createdAt' => 'DESC'], 5);

        return $this->render('admin/dashboard.html.twig', [
            'totalUsers' => $totalUsers,
            'totalStudents' => $totalStudents,
            'totalCompanies' => $totalCompanies,
            'totalInternships' => $totalInternships,
            'activeInternships' => $activeInternships,
            'totalApplications' => $totalApplications,
            'pendingCompanies' => $pendingCompanies,
            'recentUsers' => $recentUsers,
            'recentInternships' => $recentInternships,
        ]);
    }

    #[Route('/utilisateurs', name: 'admin_users')]
    public function users(UserRepository $userRepo): Response
    {
        $users = $userRepo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/users.html.twig', [
            'users' => $users,
        ]);
    }

    #[Route('/utilisateurs/{id}/supprimer', name: 'admin_user_delete', methods: ['POST'])]
    public function deleteUser(int $id, UserRepository $userRepo, EntityManagerInterface $em): Response
    {
        $user = $userRepo->find($id);
        if (!$user) {
            throw $this->createNotFoundException('Utilisateur introuvable.');
        }

        if ($user === $this->getUser()) {
            $this->addFlash('error', 'Vous ne pouvez pas supprimer votre propre compte administrateur.');
            return $this->redirectToRoute('admin_users');
        }

        $em->remove($user);
        $em->flush();

        $this->addFlash('info', 'Compte utilisateur supprimé avec succès.');
        return $this->redirectToRoute('admin_users');
    }

    #[Route('/entreprises', name: 'admin_companies')]
    public function companies(CompanyProfileRepository $companyRepo): Response
    {
        $companies = $companyRepo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/companies.html.twig', [
            'companies' => $companies,
        ]);
    }

    #[Route('/entreprises/{id}/statut', name: 'admin_company_status', methods: ['POST'])]
    public function updateCompanyStatus(
        int $id,
        Request $request,
        CompanyProfileRepository $companyRepo,
        EntityManagerInterface $em
    ): Response {
        $company = $companyRepo->find($id);
        if (!$company) {
            throw $this->createNotFoundException('Entreprise introuvable.');
        }

        $status = $request->request->getString('status');
        if (in_array($status, ['verified', 'rejected', 'pending'], true)) {
            $company->setVerificationStatus($status);
            $em->flush();
            $this->addFlash('success', 'Statut de vérification mis à jour pour "' . $company->getCompanyName() . '".');
        }

        return $this->redirectToRoute('admin_companies');
    }

    #[Route('/offres', name: 'admin_internships')]
    public function internships(InternshipRepository $internshipRepo): Response
    {
        $internships = $internshipRepo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/internships.html.twig', [
            'internships' => $internships,
        ]);
    }

    #[Route('/offres/{id}/statut', name: 'admin_internship_status', methods: ['POST'])]
    public function updateInternshipStatus(
        int $id,
        Request $request,
        InternshipRepository $internshipRepo,
        EntityManagerInterface $em
    ): Response {
        $internship = $internshipRepo->find($id);
        if (!$internship) {
            throw $this->createNotFoundException('Offre introuvable.');
        }

        $action = $request->request->getString('action');
        if ($action === 'delete') {
            $em->remove($internship);
            $em->flush();
            $this->addFlash('info', 'Offre modérée et supprimée.');
        } elseif ($action === 'close') {
            $internship->setStatus('closed');
            $em->flush();
            $this->addFlash('success', 'Offre clôturée.');
        } elseif ($action === 'publish') {
            $internship->setStatus('published');
            $em->flush();
            $this->addFlash('success', 'Offre publiée.');
        }

        return $this->redirectToRoute('admin_internships');
    }
}
