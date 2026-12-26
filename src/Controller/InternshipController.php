<?php

namespace App\Controller;

use App\Entity\Application;
use App\Entity\Internship;
use App\Entity\SavedInternship;
use App\Entity\User;
use App\Repository\InternshipRepository;
use App\Service\FileUploaderService;
use App\Service\MatchingService;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class InternshipController extends AbstractController
{
    #[Route('/stages', name: 'internship_index')]
    public function index(
        Request $request,
        InternshipRepository $internshipRepo,
        MatchingService $matchingService
    ): Response {
        $q = $request->query->get('q');
        $speciality = $request->query->get('speciality');
        $location = $request->query->get('location');
        $workArrangement = $request->query->get('work_arrangement');
        $educationLevel = $request->query->get('education_level');
        $duration = $request->query->get('duration');
        $sort = $request->query->get('sort', 'newest');
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = 9;
        $offset = ($page - 1) * $limit;

        $totalCount = $internshipRepo->countWithFilters(
            $q, $speciality, $location, $workArrangement, $educationLevel, $duration
        );
        $totalPages = max(1, (int) ceil($totalCount / $limit));

        $internships = $internshipRepo->searchWithFilters(
            $q, $speciality, $location, $workArrangement, $educationLevel, $duration, $sort, $limit, $offset
        );

        // Smart matching for logged-in students
        $matches = [];
        $user = $this->getUser();
        if ($user instanceof User && $user->isStudent() && $user->getStudentProfile()) {
            $student = $user->getStudentProfile();
            foreach ($internships as $internship) {
                $matches[$internship->getId()] = $matchingService->calculateMatch($student, $internship);
            }

            // If sort by match requested
            if ($sort === 'match') {
                usort($internships, function (Internship $a, Internship $b) use ($matches) {
                    $scoreA = $matches[$a->getId()]['score'] ?? 0;
                    $scoreB = $matches[$b->getId()]['score'] ?? 0;
                    return $scoreB <=> $scoreA;
                });
            }
        }

        return $this->render('internship/index.html.twig', [
            'internships' => $internships,
            'matches' => $matches,
            'totalCount' => $totalCount,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'filters' => [
                'q' => $q,
                'speciality' => $speciality,
                'location' => $location,
                'work_arrangement' => $workArrangement,
                'education_level' => $educationLevel,
                'duration' => $duration,
                'sort' => $sort,
            ],
        ]);
    }

    #[Route('/stages/{id}', name: 'internship_show', requirements: ['id' => '\d+'])]
    public function show(
        int $id,
        InternshipRepository $internshipRepo,
        MatchingService $matchingService,
        EntityManagerInterface $em
    ): Response {
        $internship = $internshipRepo->find($id);
        if (!$internship) {
            throw $this->createNotFoundException("Cette offre de stage n'existe pas ou a été supprimée.");
        }

        // Increment views count
        $internship->incrementViews();
        $em->flush();

        // Calculate matching details if user is student
        $matchDetails = null;
        $existingApplication = null;
        $isSaved = false;

        $user = $this->getUser();
        if ($user instanceof User && $user->isStudent() && $user->getStudentProfile()) {
            $student = $user->getStudentProfile();
            $matchDetails = $matchingService->calculateMatch($student, $internship);
            $existingApplication = $student->getApplicationFor($internship);
            $isSaved = $student->isInternshipSaved($internship);
        }

        // Related offers in same speciality or location
        $relatedInternships = $internshipRepo->createQueryBuilder('i')
            ->where('i.status = :status')
            ->andWhere('i.id != :currentId')
            ->andWhere('i.speciality = :speciality OR i.location = :location')
            ->setParameter('status', 'published')
            ->setParameter('currentId', $internship->getId())
            ->setParameter('speciality', $internship->getSpeciality())
            ->setParameter('location', $internship->getLocation())
            ->setMaxResults(3)
            ->getQuery()
            ->getResult();

        return $this->render('internship/show.html.twig', [
            'internship' => $internship,
            'matchDetails' => $matchDetails,
            'existingApplication' => $existingApplication,
            'isSaved' => $isSaved,
            'relatedInternships' => $relatedInternships,
        ]);
    }

    #[Route('/stages/{id}/postuler', name: 'internship_apply', methods: ['POST'])]
    #[IsGranted('ROLE_STUDENT')]
    public function apply(
        int $id,
        Request $request,
        InternshipRepository $internshipRepo,
        FileUploaderService $fileUploader,
        NotificationService $notificationService,
        EntityManagerInterface $em
    ): Response {
        $internship = $internshipRepo->find($id);
        if (!$internship) {
            throw $this->createNotFoundException("Offre introuvable.");
        }

        if (!$internship->isOpen()) {
            $this->addFlash('error', 'Cette offre de stage est fermée ou arrivée à expiration.');
            return $this->redirectToRoute('internship_show', ['id' => $id]);
        }

        /** @var User $user */
        $user = $this->getUser();
        $student = $user->getStudentProfile();

        if (!$student) {
            $this->addFlash('error', 'Veuillez compléter votre profil étudiant avant de postuler.');
            return $this->redirectToRoute('student_profile');
        }

        // Prevent duplicate applications
        if ($student->hasAppliedTo($internship)) {
            $this->addFlash('warning', 'Vous avez déjà soumis une candidature pour cette offre.');
            return $this->redirectToRoute('internship_show', ['id' => $id]);
        }

        $coverLetter = $request->request->get('coverLetter');
        $resumeFile = $request->files->get('resumeFile');
        $resumePath = $student->getCvPath();

        if ($resumeFile) {
            try {
                $uploaded = $fileUploader->uploadCv($resumeFile);
                if ($uploaded) {
                    $resumePath = $uploaded;
                }
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());
                return $this->redirectToRoute('internship_show', ['id' => $id]);
            }
        }

        $application = new Application();
        $application->setStudent($student);
        $application->setInternship($internship);
        $application->setCoverLetter($coverLetter);
        $application->setResumePath($resumePath);
        $application->setStatus(Application::STATUS_ENVOYEE);

        $em->persist($application);
        $em->flush();

        // Notify company
        if ($internship->getCompany() && $internship->getCompany()->getUser()) {
            $notificationService->notify(
                $internship->getCompany()->getUser(),
                'new_application',
                'Nouvelle candidature reçue',
                $student->getFullName() . ' a postulé à votre offre "' . $internship->getTitle() . '".',
                '/entreprise/candidatures'
            );
        }

        $this->addFlash('success', 'Votre candidature a été envoyée avec succès ! L\'entreprise a été notifiée.');
        return $this->redirectToRoute('student_applications');
    }

    #[Route('/stages/{id}/sauvegarder', name: 'internship_save_toggle', methods: ['POST'])]
    #[IsGranted('ROLE_STUDENT')]
    public function toggleSave(
        int $id,
        Request $request,
        InternshipRepository $internshipRepo,
        EntityManagerInterface $em
    ): Response {
        $internship = $internshipRepo->find($id);
        if (!$internship) {
            throw $this->createNotFoundException("Offre introuvable.");
        }

        /** @var User $user */
        $user = $this->getUser();
        $student = $user->getStudentProfile();

        if (!$student) {
            return $this->redirectToRoute('student_profile');
        }

        $savedRepo = $em->getRepository(SavedInternship::class);
        $existing = $savedRepo->findOneBy(['student' => $student, 'internship' => $internship]);

        if ($existing) {
            $em->remove($existing);
            $this->addFlash('info', 'Offre retirée de vos favoris.');
        } else {
            $saved = new SavedInternship();
            $saved->setStudent($student);
            $saved->setInternship($internship);
            $em->persist($saved);
            $this->addFlash('success', 'Offre ajoutée à vos favoris !');
        }

        $em->flush();

        $referer = $request->headers->get('referer');
        return $referer ? $this->redirect($referer) : $this->redirectToRoute('internship_show', ['id' => $id]);
    }
}
