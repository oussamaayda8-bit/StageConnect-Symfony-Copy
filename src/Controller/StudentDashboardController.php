<?php

namespace App\Controller;

use App\Entity\Application;
use App\Entity\Skill;
use App\Entity\StudentSkill;
use App\Entity\User;
use App\Repository\ApplicationRepository;
use App\Repository\InternshipRepository;
use App\Repository\SavedInternshipRepository;
use App\Repository\SkillRepository;
use App\Service\FileUploaderService;
use App\Service\MatchingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/etudiant')]
#[IsGranted('ROLE_STUDENT')]
class StudentDashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'student_dashboard')]
    public function dashboard(
        InternshipRepository $internshipRepo,
        ApplicationRepository $appRepo,
        MatchingService $matchingService
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $student = $user->getStudentProfile();

        if (!$student) {
            return $this->redirectToRoute('student_profile');
        }

        // --- Stat counters (single pass over already-loaded collection) ---
        $applications = $student->getApplications();
        $countTotal      = $applications->count();
        $countReview     = 0;
        $countInterviews = 0;
        $countAccepted   = 0;
        $upcomingInterview = null;

        foreach ($applications as $app) {
            $status = $app->getStatus();
            if (in_array($status, [
                Application::STATUS_ENVOYEE,
                Application::STATUS_EN_EXAMEN,
                Application::STATUS_PRESELECTIONNEE,
            ], true)) {
                $countReview++;
            } elseif ($status === Application::STATUS_ENTRETIEN) {
                $countInterviews++;
                // Track the soonest upcoming interview
                if ($app->getInterviewDate() && $app->getInterviewDate() >= new \DateTimeImmutable()) {
                    if (!$upcomingInterview || $app->getInterviewDate() < $upcomingInterview->getInterviewDate()) {
                        $upcomingInterview = $app;
                    }
                }
            } elseif ($status === Application::STATUS_ACCEPTEE) {
                $countAccepted++;
            }
        }

        // --- Recommendations: use optimised query (JOIN company+skills, exclude expired) ---
        $allInternships = $internshipRepo->findPublishedForMatching();
        $scoredInternships = [];
        foreach ($allInternships as $internship) {
            if (!$student->hasAppliedTo($internship)) {
                $match = $matchingService->calculateMatch($student, $internship);
                $scoredInternships[] = [
                    'internship' => $internship,
                    'match'      => $match,
                ];
            }
        }

        usort($scoredInternships, fn ($a, $b) => $b['match']['score'] <=> $a['match']['score']);
        $topRecommendations = array_slice($scoredInternships, 0, 3);

        // --- Profile completion gaps (for the modal) ---
        $profileGaps = [];
        if (!$student->getCvPath()) {
            $profileGaps[] = ['label' => 'CV (PDF)', 'route' => 'student_profile', 'icon' => 'file-text'];
        }
        if (!$student->getBio()) {
            $profileGaps[] = ['label' => 'Biographie', 'route' => 'student_profile', 'icon' => 'align-left'];
        }
        if (!$student->getLinkedinUrl()) {
            $profileGaps[] = ['label' => 'Lien LinkedIn', 'route' => 'student_profile', 'icon' => 'linkedin'];
        }
        if (!$student->getGithubUrl()) {
            $profileGaps[] = ['label' => 'Lien GitHub', 'route' => 'student_profile', 'icon' => 'github'];
        }
        if ($student->getSkills()->count() === 0) {
            $profileGaps[] = ['label' => 'Compétences techniques', 'route' => 'student_skills', 'icon' => 'code-2'];
        }
        if (!$student->getPhone()) {
            $profileGaps[] = ['label' => 'Numéro de téléphone', 'route' => 'student_profile', 'icon' => 'phone'];
        }
        if (!$student->getSpeciality()) {
            $profileGaps[] = ['label' => 'Spécialité', 'route' => 'student_profile', 'icon' => 'graduation-cap'];
        }

        return $this->render('student/dashboard.html.twig', [
            'student'           => $student,
            'countTotal'        => $countTotal,
            'countReview'       => $countReview,
            'countInterviews'   => $countInterviews,
            'countAccepted'     => $countAccepted,
            'topRecommendations'=> $topRecommendations,
            'recentApplications'=> $applications->slice(0, 5),
            'upcomingInterview' => $upcomingInterview,
            'profileGaps'       => $profileGaps,
        ]);
    }

    #[Route('/candidatures', name: 'student_applications')]
    public function applications(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $student = $user->getStudentProfile();

        // Map URL-friendly filter values → real DB status constants
        $statusMap = [
            'submitted'     => [Application::STATUS_ENVOYEE],
            'under_review'  => [Application::STATUS_EN_EXAMEN, Application::STATUS_PRESELECTIONNEE],
            'interview'     => [Application::STATUS_ENTRETIEN],
            'accepted'      => [Application::STATUS_ACCEPTEE],
        ];

        $filterKey = $request->query->get('status', ''); // e.g. "interview"
        $activeStatuses = isset($statusMap[$filterKey]) ? $statusMap[$filterKey] : [];

        $allApplications = $student ? $student->getApplications() : new \Doctrine\Common\Collections\ArrayCollection();

        // Filter collection in PHP (no extra query; collection is already loaded)
        if ($activeStatuses) {
            $applications = $allApplications->filter(
                fn (Application $a) => in_array($a->getStatus(), $activeStatuses, true)
            );
        } else {
            $applications = $allApplications;
        }

        return $this->render('student/applications.html.twig', [
            'student'      => $student,
            'applications' => $applications,
            'activeFilter' => $filterKey,
            'filterCounts' => [
                'submitted'    => $allApplications->filter(fn ($a) => $a->getStatus() === Application::STATUS_ENVOYEE)->count(),
                'under_review' => $allApplications->filter(fn ($a) => in_array($a->getStatus(), [Application::STATUS_EN_EXAMEN, Application::STATUS_PRESELECTIONNEE], true))->count(),
                'interview'    => $allApplications->filter(fn ($a) => $a->getStatus() === Application::STATUS_ENTRETIEN)->count(),
                'accepted'     => $allApplications->filter(fn ($a) => $a->getStatus() === Application::STATUS_ACCEPTEE)->count(),
                'all'          => $allApplications->count(),
            ],
        ]);
    }

    #[Route('/candidatures/{id}/retirer', name: 'student_application_withdraw', methods: ['POST'])]
    public function withdrawApplication(int $id, ApplicationRepository $appRepo, EntityManagerInterface $em): Response
    {
        $app = $appRepo->find($id);
        if (!$app) {
            throw $this->createNotFoundException('Candidature introuvable.');
        }

        // Voter: only the owning student may delete their application
        $this->denyAccessUnlessGranted('APP_DELETE', $app);

        $app->setStatus(Application::STATUS_RETIREE);
        $em->flush();

        $this->addFlash('info', 'Votre candidature a été retirée avec succès.');
        return $this->redirectToRoute('student_applications');
    }

    #[Route('/favoris', name: 'student_saved')]
    public function savedInternships(): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $student = $user->getStudentProfile();

        return $this->render('student/saved.html.twig', [
            'student' => $student,
            'savedInternships' => $student ? $student->getSavedInternships() : [],
        ]);
    }

    #[Route('/profil', name: 'student_profile', methods: ['GET', 'POST'])]
    public function profile(
        Request $request,
        FileUploaderService $fileUploader,
        EntityManagerInterface $em
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $student = $user->getStudentProfile();

        if ($request->isMethod('POST')) {
            $student->setFirstName($request->request->getString('firstName'));
            $student->setLastName($request->request->getString('lastName'));
            $student->setPhone($request->request->get('phone'));
            $student->setUniversity($request->request->get('university'));
            $student->setSpeciality($request->request->get('speciality'));
            $student->setEducationLevel($request->request->get('educationLevel'));
            $student->setLocation($request->request->get('location'));
            $student->setPreferredLocation($request->request->get('preferredLocation'));
            $student->setPreferredType($request->request->getString('preferredType', 'indifferent'));
            $student->setPreferredDuration($request->request->get('preferredDuration'));
            $student->setBio($request->request->get('bio'));
            $student->setGithubUrl($request->request->get('githubUrl'));
            $student->setLinkedinUrl($request->request->get('linkedinUrl'));
            $student->setPortfolioUrl($request->request->get('portfolioUrl'));
            $student->setIsAvailable($request->request->getBoolean('isAvailable', true));

            $cvFile = $request->files->get('cvFile');
            if ($cvFile) {
                try {
                    $cvPath = $fileUploader->uploadCv($cvFile);
                    if ($cvPath) {
                        $student->setCvPath($cvPath);
                    }
                } catch (\InvalidArgumentException $e) {
                    $this->addFlash('error', $e->getMessage());
                    return $this->redirectToRoute('student_profile');
                }
            }

            $student->setUpdatedAt(new \DateTimeImmutable());
            $em->flush();

            $this->addFlash('success', 'Votre profil a été mis à jour avec succès !');
            return $this->redirectToRoute('student_profile');
        }

        return $this->render('student/profile.html.twig', [
            'student' => $student,
        ]);
    }

    #[Route('/competences', name: 'student_skills', methods: ['GET', 'POST'])]
    public function skills(
        Request $request,
        SkillRepository $skillRepo,
        EntityManagerInterface $em
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $student = $user->getStudentProfile();

        if ($request->isMethod('POST')) {
            $action = $request->request->getString('action');

            if ($action === 'add') {
                $skillName = trim($request->request->getString('skillName'));
                $level = $request->request->getString('level', 'intermédiaire');
                $category = $request->request->getString('category', 'Technique');

                if (!empty($skillName)) {
                    $skill = $skillRepo->findOneBy(['name' => $skillName]);
                    if (!$skill) {
                        $skill = new Skill();
                        $skill->setName($skillName);
                        $skill->setCategory($category);
                        $em->persist($skill);
                        $em->flush();
                    }

                    // Check if student already has this skill
                    $alreadyHas = false;
                    foreach ($student->getSkills() as $stSkill) {
                        if ($stSkill->getSkill() && $stSkill->getSkill()->getId() === $skill->getId()) {
                            $stSkill->setLevel($level);
                            $alreadyHas = true;
                            break;
                        }
                    }

                    if (!$alreadyHas) {
                        $studentSkill = new StudentSkill();
                        $studentSkill->setStudent($student);
                        $studentSkill->setSkill($skill);
                        $studentSkill->setLevel($level);
                        $student->addSkill($studentSkill);
                        $em->persist($studentSkill);
                    }

                    $em->flush();
                    $this->addFlash('success', 'Compétence "' . $skillName . '" enregistrée !');
                }
            } elseif ($action === 'delete') {
                $skillId = (int) $request->request->get('skillId');
                foreach ($student->getSkills() as $stSkill) {
                    if ($stSkill->getId() === $skillId) {
                        $student->removeSkill($stSkill);
                        $em->remove($stSkill);
                        $em->flush();
                        $this->addFlash('info', 'Compétence supprimée.');
                        break;
                    }
                }
            }

            return $this->redirectToRoute('student_skills');
        }

        $allSkills = $skillRepo->findBy([], ['name' => 'ASC']);

        return $this->render('student/skills.html.twig', [
            'student' => $student,
            'allSkills' => $allSkills,
        ]);
    }

    #[Route('/cv-builder', name: 'student_cv_builder')]
    public function cvBuilder(): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $student = $user->getStudentProfile();

        return $this->render('student/cv_builder.html.twig', [
            'student' => $student,
        ]);
    }
}
