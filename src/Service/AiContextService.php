<?php

namespace App\Service;

use App\Entity\Application;
use App\Entity\CompanyProfile;
use App\Entity\Internship;
use App\Entity\StudentProfile;
use App\Entity\User;
use App\Repository\ApplicationRepository;
use App\Repository\CompanyProfileRepository;
use App\Repository\InternshipRepository;
use App\Repository\SkillRepository;
use App\Repository\StudentProfileRepository;
use App\Repository\UserRepository;

/**
 * Service providing factual, role-scoped context data from Doctrine repositories
 * to inject into the AI prompt. Strictly prevents data leakage between users.
 */
class AiContextService
{
    public function __construct(
        private InternshipRepository $internshipRepo,
        private ApplicationRepository $applicationRepo,
        private StudentProfileRepository $studentProfileRepo,
        private CompanyProfileRepository $companyProfileRepo,
        private UserRepository $userRepo,
        private SkillRepository $skillRepo,
        private MatchingService $matchingService
    ) {
    }

    /**
     * Builds role-based contextual factual data for the AI system prompt.
     *
     * @return array<string, mixed>
     */
    public function buildContextForUser(User $user, ?string $userQuery = null): array
    {
        $roles = $user->getRoles();

        if (in_array('ROLE_ADMIN', $roles, true)) {
            return $this->getAdminContext($user, $userQuery);
        }

        if (in_array('ROLE_COMPANY', $roles, true)) {
            return $this->getCompanyContext($user, $userQuery);
        }

        if (in_array('ROLE_STUDENT', $roles, true)) {
            return $this->getStudentContext($user, $userQuery);
        }

        return [
            'role' => 'ROLE_USER',
            'user_email' => $user->getEmail(),
            'platform' => 'StageConnect',
        ];
    }

    /**
     * Context for Student role.
     */
    private function getStudentContext(User $user, ?string $userQuery): array
    {
        /** @var StudentProfile|null $student */
        $student = $user->getStudentProfile();

        $context = [
            'role' => 'ROLE_STUDENT',
            'has_profile' => $student !== null,
        ];

        if (!$student) {
            $context['message'] = "L'étudiant n'a pas encore complété son profil.";
            return $context;
        }

        // 1. Student identity & details
        $skillsList = [];
        foreach ($student->getSkills() as $studentSkill) {
            if ($studentSkill->getSkill()) {
                $skillsList[] = [
                    'name' => $studentSkill->getSkill()->getName(),
                    'level' => $studentSkill->getLevel(),
                ];
            }
        }

        $context['student_profile'] = [
            'first_name' => $student->getFirstName(),
            'last_name' => $student->getLastName(),
            'university' => $student->getUniversity() ?? 'Non renseigné',
            'speciality' => $student->getSpeciality() ?? 'Non renseigné',
            'education_level' => $student->getEducationLevel() ?? 'Non renseigné',
            'location' => $student->getLocation() ?? 'Non renseigné',
            'preferred_location' => $student->getPreferredLocation() ?? 'Indifférent',
            'preferred_type' => $student->getPreferredType() ?? 'Indifférent',
            'has_cv' => !empty($student->getCvPath()),
            'bio' => $student->getBio() ? mb_substr($student->getBio(), 0, 300) : null,
            'skills' => $skillsList,
        ];

        // 2. Student applications
        $applications = [];
        foreach ($student->getApplications() as $app) {
            $internship = $app->getInternship();
            $companyName = $internship && $internship->getCompany() ? $internship->getCompany()->getCompanyName() : 'Inconnue';
            $applications[] = [
                'internship_id' => $internship ? $internship->getId() : null,
                'internship_title' => $internship ? $internship->getTitle() : 'Offre archivée',
                'company' => $companyName,
                'status' => $app->getStatus(),
                'status_label' => $this->formatApplicationStatus($app->getStatus()),
                'applied_at' => $app->getAppliedAt()->format('d/m/Y'),
                'interview_date' => $app->getInterviewDate() ? $app->getInterviewDate()->format('d/m/Y H:i') : null,
                'interview_location' => $app->getInterviewLocation(),
            ];
        }
        $context['my_applications'] = $applications;

        // 3. Available internships (limit to latest 10 published offers or filtered if query provided)
        $publishedInternships = $this->internshipRepo->findBy(
            ['status' => 'published'],
            ['createdAt' => 'DESC'],
            15
        );

        $offers = [];
        $recommendations = [];

        foreach ($publishedInternships as $offer) {
            $comp = $offer->getCompany();
            $reqSkills = [];
            foreach ($offer->getSkills() as $iSkill) {
                if ($iSkill->getSkill()) {
                    $reqSkills[] = $iSkill->getSkill()->getName() . ($iSkill->isRequired() ? ' (requis)' : '');
                }
            }

            // Calculate match score
            $matchResult = $this->matchingService->calculateMatch($student, $offer);

            $offerData = [
                'id' => $offer->getId(),
                'title' => $offer->getTitle(),
                'company' => $comp ? $comp->getCompanyName() : 'Entreprise',
                'location' => $offer->getLocation(),
                'work_arrangement' => $offer->getWorkArrangement(),
                'duration' => $offer->getDuration(),
                'education_level' => $offer->getEducationLevel(),
                'compensation' => $offer->getCompensation() ?? 'Non précisé',
                'deadline' => $offer->getDeadline() ? $offer->getDeadline()->format('d/m/Y') : null,
                'skills' => $reqSkills,
                'match_score' => $matchResult['score'],
                'matched_skills' => $matchResult['matched_skills'],
                'missing_skills' => $matchResult['missing_skills'],
            ];

            $offers[] = $offerData;

            if ($matchResult['score'] >= 50) {
                $recommendations[] = $offerData;
            }
        }

        // Sort recommendations by score descending
        usort($recommendations, fn ($a, $b) => $b['match_score'] <=> $a['match_score']);

        $context['recommended_internships'] = array_slice($recommendations, 0, 5);
        $context['available_internships'] = array_slice($offers, 0, 8);

        return $context;
    }

    /**
     * Context for Company role.
     */
    private function getCompanyContext(User $user, ?string $userQuery): array
    {
        /** @var CompanyProfile|null $company */
        $company = $user->getCompanyProfile();

        $context = [
            'role' => 'ROLE_COMPANY',
            'has_profile' => $company !== null,
        ];

        if (!$company) {
            $context['message'] = "Le profil de l'entreprise n'est pas encore configuré.";
            return $context;
        }

        $context['company_profile'] = [
            'name' => $company->getCompanyName(),
            'sector' => $company->getSector() ?? 'Non précisé',
            'location' => $company->getLocation() ?? 'Non précisé',
            'size' => $company->getCompanySize() ?? 'Non précisé',
            'verification_status' => $company->getVerificationStatus(),
            'website' => $company->getWebsiteUrl(),
        ];

        // Published offers and their received applications
        $myOffers = [];
        $totalApps = 0;
        $statusCounts = [
            'envoyee' => 0,
            'en_examen' => 0,
            'preselectionnee' => 0,
            'entretien' => 0,
            'acceptee' => 0,
            'refusee' => 0,
        ];

        foreach ($company->getInternships() as $offer) {
            $offerApps = [];
            foreach ($offer->getApplications() as $app) {
                $totalApps++;
                $st = $app->getStatus();
                if (isset($statusCounts[$st])) {
                    $statusCounts[$st]++;
                }

                $stud = $app->getStudent();
                $offerApps[] = [
                    'id' => $app->getId(),
                    'student_name' => $stud ? ($stud->getFirstName() . ' ' . $stud->getLastName()) : 'Candidat',
                    'university' => $stud ? ($stud->getUniversity() ?? 'Inconnue') : 'Inconnue',
                    'education_level' => $stud ? ($stud->getEducationLevel() ?? 'Inconnu') : 'Inconnu',
                    'status' => $app->getStatus(),
                    'status_label' => $this->formatApplicationStatus($app->getStatus()),
                    'applied_at' => $app->getAppliedAt()->format('d/m/Y'),
                    'interview_date' => $app->getInterviewDate() ? $app->getInterviewDate()->format('d/m/Y H:i') : null,
                ];
            }

            $skills = [];
            foreach ($offer->getSkills() as $iSkill) {
                if ($iSkill->getSkill()) {
                    $skills[] = $iSkill->getSkill()->getName();
                }
            }

            $myOffers[] = [
                'id' => $offer->getId(),
                'title' => $offer->getTitle(),
                'status' => $offer->getStatus(),
                'location' => $offer->getLocation(),
                'duration' => $offer->getDuration(),
                'views_count' => $offer->getViewsCount(),
                'applications_count' => count($offerApps),
                'required_skills' => $skills,
                'deadline' => $offer->getDeadline() ? $offer->getDeadline()->format('d/m/Y') : null,
                'recent_applications' => array_slice($offerApps, 0, 5),
            ];
        }

        $context['my_offers'] = $myOffers;
        $context['statistics'] = [
            'total_offers' => count($myOffers),
            'total_applications' => $totalApps,
            'pending_review' => $statusCounts['envoyee'] + $statusCounts['en_examen'],
            'interviews_scheduled' => $statusCounts['entretien'],
            'accepted' => $statusCounts['acceptee'],
            'status_breakdown' => $statusCounts,
        ];

        // Top skills available on platform for guidance
        $allSkills = $this->skillRepo->findAll();
        $skillNames = array_map(fn ($s) => $s->getName(), array_slice($allSkills, 0, 25));
        $context['suggested_skills_reference'] = $skillNames;

        return $context;
    }

    /**
     * Context for Administrator role.
     */
    private function getAdminContext(User $user, ?string $userQuery): array
    {
        $totalUsers = $this->userRepo->count([]);
        $totalStudents = $this->studentProfileRepo->count([]);
        $totalCompanies = $this->companyProfileRepo->count([]);
        $totalInternships = $this->internshipRepo->count([]);
        $publishedInternships = $this->internshipRepo->count(['status' => 'published']);
        $draftInternships = $this->internshipRepo->count(['status' => 'draft']);
        $closedInternships = $this->internshipRepo->count(['status' => 'closed']);
        $totalApplications = $this->applicationRepo->count([]);

        // Application status breakdown
        $appsByStatus = [
            'envoyee' => $this->applicationRepo->count(['status' => Application::STATUS_ENVOYEE]),
            'en_examen' => $this->applicationRepo->count(['status' => Application::STATUS_EN_EXAMEN]),
            'preselectionnee' => $this->applicationRepo->count(['status' => Application::STATUS_PRESELECTIONNEE]),
            'entretien' => $this->applicationRepo->count(['status' => Application::STATUS_ENTRETIEN]),
            'acceptee' => $this->applicationRepo->count(['status' => Application::STATUS_ACCEPTEE]),
            'refusee' => $this->applicationRepo->count(['status' => Application::STATUS_REFUSEE]),
        ];

        // Companies pending verification
        $pendingCompaniesEntities = $this->companyProfileRepo->findBy(['verificationStatus' => 'pending'], null, 5);
        $pendingCompanies = [];
        foreach ($pendingCompaniesEntities as $c) {
            $pendingCompanies[] = [
                'id' => $c->getId(),
                'name' => $c->getCompanyName(),
                'sector' => $c->getSector(),
                'created_at' => $c->getCreatedAt()->format('d/m/Y'),
            ];
        }

        // Recent internships
        $recentInternshipsEntities = $this->internshipRepo->findBy([], ['createdAt' => 'DESC'], 5);
        $recentInternships = [];
        foreach ($recentInternshipsEntities as $i) {
            $recentInternships[] = [
                'id' => $i->getId(),
                'title' => $i->getTitle(),
                'company' => $i->getCompany() ? $i->getCompany()->getCompanyName() : 'N/A',
                'status' => $i->getStatus(),
                'created_at' => $i->getCreatedAt()->format('d/m/Y'),
            ];
        }

        return [
            'role' => 'ROLE_ADMIN',
            'global_statistics' => [
                'total_users' => $totalUsers,
                'total_students' => $totalStudents,
                'total_companies' => $totalCompanies,
                'total_internships' => $totalInternships,
                'published_internships' => $publishedInternships,
                'draft_internships' => $draftInternships,
                'closed_internships' => $closedInternships,
                'total_applications' => $totalApplications,
                'applications_by_status' => $appsByStatus,
                'pending_companies_count' => count($pendingCompaniesEntities),
            ],
            'pending_companies' => $pendingCompanies,
            'recent_internships' => $recentInternships,
        ];
    }

    private function formatApplicationStatus(string $status): string
    {
        return match ($status) {
            Application::STATUS_ENVOYEE => 'Envoyée (en attente)',
            Application::STATUS_EN_EXAMEN => 'En cours d\'examen',
            Application::STATUS_PRESELECTIONNEE => 'Pré-sélectionnée',
            Application::STATUS_ENTRETIEN => 'Entretien programmé',
            Application::STATUS_ACCEPTEE => 'Acceptée',
            Application::STATUS_REFUSEE => 'Non retenue',
            Application::STATUS_RETIREE => 'Candidature retirée',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }
}
