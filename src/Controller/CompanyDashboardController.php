<?php

namespace App\Controller;

use App\Entity\Application;
use App\Entity\CompanyProfile;
use App\Entity\Internship;
use App\Entity\InternshipSkill;
use App\Entity\Skill;
use App\Entity\User;
use App\Repository\ApplicationRepository;
use App\Repository\InternshipRepository;
use App\Repository\SkillRepository;
use App\Service\FileUploaderService;
use App\Service\MatchingService;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/entreprise')]
#[IsGranted('ROLE_COMPANY')]
class CompanyDashboardController extends AbstractController
{
    private function getCompany(): CompanyProfile
    {
        /** @var User $user */
        $user = $this->getUser();
        $company = $user->getCompanyProfile();

        if (!$company) {
            throw $this->createAccessDeniedException('Profil entreprise introuvable.');
        }

        return $company;
    }

    #[Route('/dashboard', name: 'company_dashboard')]
    public function dashboard(ApplicationRepository $appRepo): Response
    {
        $company = $this->getCompany();

        $internships = $company->getInternships();
        $totalOffers = $internships->count();
        $activeOffers = $company->getActiveInternshipsCount();
        $totalApplications = $company->getTotalApplicationsCount();

        // Count pending and interviews
        $pendingCount = 0;
        $interviewCount = 0;
        $allApplications = [];

        foreach ($internships as $internship) {
            foreach ($internship->getApplications() as $app) {
                $allApplications[] = $app;
                if (in_array($app->getStatus(), [Application::STATUS_ENVOYEE, Application::STATUS_EN_EXAMEN], true)) {
                    $pendingCount++;
                } elseif ($app->getStatus() === Application::STATUS_ENTRETIEN) {
                    $interviewCount++;
                }
            }
        }

        // Sort applications by appliedAt DESC
        usort($allApplications, function (Application $a, Application $b) {
            return $b->getAppliedAt() <=> $a->getAppliedAt();
        });

        return $this->render('company/dashboard.html.twig', [
            'company' => $company,
            'totalOffers' => $totalOffers,
            'activeOffers' => $activeOffers,
            'totalApplications' => $totalApplications,
            'pendingCount' => $pendingCount,
            'interviewCount' => $interviewCount,
            'recentApplications' => array_slice($allApplications, 0, 6),
        ]);
    }

    #[Route('/offres', name: 'company_internships')]
    public function internships(): Response
    {
        $company = $this->getCompany();

        return $this->render('company/internships.html.twig', [
            'company' => $company,
            'internships' => $company->getInternships(),
        ]);
    }

    #[Route('/offres/nouvelle', name: 'company_internship_new', methods: ['GET', 'POST'])]
    public function newInternship(
        Request $request,
        SkillRepository $skillRepo,
        EntityManagerInterface $em
    ): Response {
        $company = $this->getCompany();

        if ($request->isMethod('POST')) {
            $internship = new Internship();
            $internship->setCompany($company);
            $internship->setTitle($request->request->getString('title'));
            $internship->setSpeciality($request->request->getString('speciality'));
            $internship->setDescription($request->request->getString('description'));
            $internship->setMissions($request->request->get('missions'));
            $internship->setProfileRequired($request->request->get('profileRequired'));
            $internship->setLocation($request->request->getString('location'));
            $internship->setWorkArrangement($request->request->getString('workArrangement', 'sur_site'));
            $internship->setDuration($request->request->getString('duration', '3 mois'));
            $internship->setEducationLevel($request->request->getString('educationLevel', 'Bac+5'));
            $internship->setCompensation($request->request->get('compensation'));
            $internship->setPositionsCount(max(1, (int) $request->request->get('positionsCount', 1)));
            $internship->setStatus($request->request->getString('status', 'published'));

            if ($start = $request->request->get('startDate')) {
                $internship->setStartDate(new \DateTime($start));
            }
            if ($deadline = $request->request->get('deadline')) {
                $internship->setDeadline(new \DateTime($deadline));
            }

            // Required skills (comma separated or tags)
            $skillsInput = $request->request->getString('skills');
            if ($skillsInput) {
                $skillNames = array_map('trim', explode(',', $skillsInput));
                foreach ($skillNames as $sName) {
                    if (empty($sName)) continue;
                    $skill = $skillRepo->findOneBy(['name' => $sName]);
                    if (!$skill) {
                        $skill = new Skill();
                        $skill->setName($sName);
                        $em->persist($skill);
                    }
                    $iSkill = new InternshipSkill();
                    $iSkill->setInternship($internship);
                    $iSkill->setSkill($skill);
                    $iSkill->setIsRequired(true);
                    $internship->addSkill($iSkill);
                    $em->persist($iSkill);
                }
            }

            $em->persist($internship);
            $em->flush();

            $this->addFlash('success', 'Votre offre de stage "' . $internship->getTitle() . '" a été créée avec succès !');
            return $this->redirectToRoute('company_internships');
        }

        $allSkills = $skillRepo->findBy([], ['name' => 'ASC']);

        return $this->render('company/internship_form.html.twig', [
            'company' => $company,
            'internship' => null,
            'allSkills' => $allSkills,
        ]);
    }

    #[Route('/offres/{id}/editer', name: 'company_internship_edit', methods: ['GET', 'POST'])]
    public function editInternship(
        int $id,
        Request $request,
        InternshipRepository $internshipRepo,
        SkillRepository $skillRepo,
        EntityManagerInterface $em
    ): Response {
        $company = $this->getCompany();
        $internship = $internshipRepo->find($id);

        if (!$internship || $internship->getCompany() !== $company) {
            throw $this->createNotFoundException('Offre introuvable.');
        }

        if ($request->isMethod('POST')) {
            $internship->setTitle($request->request->getString('title'));
            $internship->setSpeciality($request->request->getString('speciality'));
            $internship->setDescription($request->request->getString('description'));
            $internship->setMissions($request->request->get('missions'));
            $internship->setProfileRequired($request->request->get('profileRequired'));
            $internship->setLocation($request->request->getString('location'));
            $internship->setWorkArrangement($request->request->getString('workArrangement'));
            $internship->setDuration($request->request->getString('duration'));
            $internship->setEducationLevel($request->request->getString('educationLevel'));
            $internship->setCompensation($request->request->get('compensation'));
            $internship->setPositionsCount(max(1, (int) $request->request->get('positionsCount', 1)));
            $internship->setStatus($request->request->getString('status'));

            if ($start = $request->request->get('startDate')) {
                $internship->setStartDate(new \DateTime($start));
            }
            if ($deadline = $request->request->get('deadline')) {
                $internship->setDeadline(new \DateTime($deadline));
            }

            $internship->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('success', 'Offre de stage mise à jour.');
            return $this->redirectToRoute('company_internships');
        }

        $allSkills = $skillRepo->findBy([], ['name' => 'ASC']);

        return $this->render('company/internship_form.html.twig', [
            'company' => $company,
            'internship' => $internship,
            'allSkills' => $allSkills,
        ]);
    }

    #[Route('/offres/{id}/statut', name: 'company_internship_toggle_status', methods: ['POST'])]
    public function toggleInternshipStatus(
        int $id,
        Request $request,
        InternshipRepository $internshipRepo,
        EntityManagerInterface $em
    ): Response {
        $company = $this->getCompany();
        $internship = $internshipRepo->find($id);

        if (!$internship || $internship->getCompany() !== $company) {
            throw $this->createNotFoundException('Offre introuvable.');
        }

        $newStatus = $request->request->getString('status');
        if (in_array($newStatus, ['published', 'closed', 'draft'], true)) {
            $internship->setStatus($newStatus);
            $em->flush();
            $this->addFlash('success', 'Statut de l\'offre actualisé.');
        }

        return $this->redirectToRoute('company_internships');
    }

    #[Route('/offres/{id}/supprimer', name: 'company_internship_delete', methods: ['POST'])]
    public function deleteInternship(
        int $id,
        InternshipRepository $internshipRepo,
        EntityManagerInterface $em
    ): Response {
        $company = $this->getCompany();
        $internship = $internshipRepo->find($id);

        if (!$internship || $internship->getCompany() !== $company) {
            throw $this->createNotFoundException('Offre introuvable.');
        }

        $em->remove($internship);
        $em->flush();

        $this->addFlash('info', 'L\'offre a été supprimée.');
        return $this->redirectToRoute('company_internships');
    }

    #[Route('/candidatures', name: 'company_applications')]
    public function applications(
        Request $request,
        MatchingService $matchingService
    ): Response {
        $company = $this->getCompany();

        $offerFilter = $request->query->get('offer');
        $statusFilter = $request->query->get('status');

        $allApplications = [];
        $scores = [];

        foreach ($company->getInternships() as $internship) {
            if ($offerFilter && $internship->getId() != $offerFilter) {
                continue;
            }

            foreach ($internship->getApplications() as $app) {
                if ($statusFilter && $app->getStatus() !== $statusFilter) {
                    continue;
                }

                $allApplications[] = $app;
                if ($app->getStudent()) {
                    $scores[$app->getId()] = $matchingService->calculateMatch($app->getStudent(), $internship);
                }
            }
        }

        // Sort by appliedAt DESC
        usort($allApplications, function (Application $a, Application $b) {
            return $b->getAppliedAt() <=> $a->getAppliedAt();
        });

        return $this->render('company/applications.html.twig', [
            'company' => $company,
            'applications' => $allApplications,
            'scores' => $scores,
            'selectedOffer' => $offerFilter,
            'selectedStatus' => $statusFilter,
        ]);
    }

    #[Route('/candidatures/{id}/statut', name: 'company_application_update_status', methods: ['POST'])]
    public function updateApplicationStatus(
        int $id,
        Request $request,
        ApplicationRepository $appRepo,
        NotificationService $notificationService,
        EntityManagerInterface $em
    ): Response {
        $company = $this->getCompany();
        $app = $appRepo->find($id);

        if (!$app || $app->getInternship()->getCompany() !== $company) {
            throw $this->createNotFoundException('Candidature introuvable.');
        }

        $newStatus = $request->request->getString('status');
        $notes = $request->request->get('companyNotes');

        $validStatuses = [
            Application::STATUS_ENVOYEE,
            Application::STATUS_EN_EXAMEN,
            Application::STATUS_PRESELECTIONNEE,
            Application::STATUS_ENTRETIEN,
            Application::STATUS_ACCEPTEE,
            Application::STATUS_REFUSEE,
        ];

        if (in_array($newStatus, $validStatuses, true)) {
            $app->setStatus($newStatus);
            if ($notes !== null) {
                $app->setCompanyNotes($notes);
            }
            $em->flush();

            // Notify student
            if ($app->getStudent() && $app->getStudent()->getUser()) {
                $notificationService->notify(
                    $app->getStudent()->getUser(),
                    'application_status',
                    'Mise à jour de votre candidature',
                    $company->getCompanyName() . ' a mis à jour votre statut pour l\'offre "' . $app->getInternship()->getTitle() . '" : ' . $app->getStatusLabel(),
                    '/etudiant/candidatures'
                );
            }

            $this->addFlash('success', 'Statut du candidat actualisé avec succès.');
        }

        return $this->redirectToRoute('company_applications');
    }

    #[Route('/candidatures/{id}/entretien', name: 'company_application_schedule_interview', methods: ['POST'])]
    public function scheduleInterview(
        int $id,
        Request $request,
        ApplicationRepository $appRepo,
        NotificationService $notificationService,
        EntityManagerInterface $em
    ): Response {
        $company = $this->getCompany();
        $app = $appRepo->find($id);

        if (!$app || $app->getInternship()->getCompany() !== $company) {
            throw $this->createNotFoundException('Candidature introuvable.');
        }

        $dateStr = $request->request->getString('interviewDate');
        $location = $request->request->getString('interviewLocation');

        if ($dateStr) {
            $date = new \DateTime($dateStr);
            $app->setInterviewDate($date);
            $app->setInterviewLocation($location);
            $app->setStatus(Application::STATUS_ENTRETIEN);
            $em->flush();

            if ($app->getStudent() && $app->getStudent()->getUser()) {
                $notificationService->notify(
                    $app->getStudent()->getUser(),
                    'interview_scheduled',
                    'Entretien de stage planifié !',
                    $company->getCompanyName() . ' vous a invité(e) à un entretien le ' . $date->format('d/m/Y à H:i') . '.',
                    '/etudiant/candidatures'
                );
            }

            $this->addFlash('success', 'Entretien programmé avec succès.');
        }

        return $this->redirectToRoute('company_applications');
    }

    #[Route('/profil', name: 'company_profile', methods: ['GET', 'POST'])]
    public function profile(
        Request $request,
        FileUploaderService $fileUploader,
        EntityManagerInterface $em
    ): Response {
        $company = $this->getCompany();

        if ($request->isMethod('POST')) {
            $company->setCompanyName($request->request->getString('companyName'));
            $company->setSector($request->request->get('sector'));
            $company->setLocation($request->request->get('location'));
            $company->setCompanySize($request->request->get('companySize'));
            $company->setWebsiteUrl($request->request->get('websiteUrl'));
            $company->setContactEmail($request->request->get('contactEmail'));
            $company->setContactPhone($request->request->get('contactPhone'));
            $company->setDescription($request->request->get('description'));

            $logoFile = $request->files->get('logoFile');
            if ($logoFile) {
                try {
                    $logoPath = $fileUploader->uploadLogo($logoFile);
                    if ($logoPath) {
                        $company->setLogoPath($logoPath);
                    }
                } catch (\InvalidArgumentException $e) {
                    $this->addFlash('error', $e->getMessage());
                    return $this->redirectToRoute('company_profile');
                }
            }

            $company->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('success', 'Profil entreprise mis à jour avec succès !');
            return $this->redirectToRoute('company_profile');
        }

        return $this->render('company/profile.html.twig', [
            'company' => $company,
        ]);
    }
}
