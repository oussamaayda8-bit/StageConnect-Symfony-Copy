<?php

namespace App\Controller;

use App\Entity\CompanyProfile;
use App\Entity\StudentProfile;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\EmailVerifier;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    public function __construct(private EmailVerifier $emailVerifier)
    {
    }

    #[Route('/register', name: 'app_register')]
    public function registerChoice(): Response
    {
        return $this->render('registration/choice.html.twig');
    }

    #[Route('/register/etudiant', name: 'app_register_student', methods: ['GET', 'POST'])]
    public function registerStudent(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        UserRepository $userRepo,
        EntityManagerInterface $entityManager
    ): Response {
        if ($request->isMethod('POST')) {
            if ($this->getUser()) {
                $this->addFlash('error', 'Vous êtes déjà connecté en tant que ' . $this->getUser()->getDisplayName() . '. Veuillez vous déconnecter pour créer un nouveau compte.');
                return $this->render('registration/register_student.html.twig', [
                    'formData' => $request->request->all(),
                ], new Response(null, 422));
            }

            $email = trim($request->request->getString('email'));
            $plainPassword = $request->request->getString('password');
            $firstName = trim($request->request->getString('firstName'));
            $lastName = trim($request->request->getString('lastName'));
            $phone = trim($request->request->getString('phone'));
            $university = trim($request->request->getString('university'));
            $speciality = trim($request->request->getString('speciality'));
            $educationLevel = trim($request->request->getString('educationLevel'));
            $location = trim($request->request->getString('location'));

            // Validation
            if (empty($email) || empty($plainPassword) || empty($firstName) || empty($lastName)) {
                $this->addFlash('error', 'Veuillez renseigner tous les champs obligatoires.');
                return $this->render('registration/register_student.html.twig', [
                    'formData' => $request->request->all(),
                ], new Response(null, 422));
            }

            if (strlen($plainPassword) < 6) {
                $this->addFlash('error', 'Le mot de passe doit comporter au moins 6 caractères.');
                return $this->render('registration/register_student.html.twig', [
                    'formData' => $request->request->all(),
                ], new Response(null, 422));
            }

            if ($userRepo->findOneBy(['email' => $email])) {
                $this->addFlash('error', 'Un compte existe déjà avec cette adresse email.');
                return $this->render('registration/register_student.html.twig', [
                    'formData' => $request->request->all(),
                ], new Response(null, 422));
            }

            // Create User
            $user = new User();
            $user->setEmail($email);
            $user->setRoles(['ROLE_STUDENT']);
            $user->setIsVerified(true);
            $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));

            // Create Student Profile
            $profile = new StudentProfile();
            $profile->setUser($user);
            $profile->setFirstName($firstName);
            $profile->setLastName($lastName);
            $profile->setPhone($phone ?: null);
            $profile->setUniversity($university ?: null);
            $profile->setSpeciality($speciality ?: null);
            $profile->setEducationLevel($educationLevel ?: null);
            $profile->setLocation($location ?: null);

            $user->setStudentProfile($profile);

            $entityManager->persist($user);
            $entityManager->persist($profile);
            $entityManager->flush();

            $this->addFlash('success', 'Votre compte étudiant a été créé avec succès ! Vous pouvez maintenant vous connecter.');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register_student.html.twig', [
            'formData' => [],
        ]);
    }

    #[Route('/register/entreprise', name: 'app_register_company', methods: ['GET', 'POST'])]
    public function registerCompany(
        Request $request,
        UserPasswordHasherInterface $userPasswordHasher,
        UserRepository $userRepo,
        EntityManagerInterface $entityManager
    ): Response {
        if ($request->isMethod('POST')) {
            if ($this->getUser()) {
                $this->addFlash('error', 'Vous êtes déjà connecté en tant que ' . $this->getUser()->getDisplayName() . '. Veuillez vous déconnecter pour créer un nouveau compte.');
                return $this->render('registration/register_company.html.twig', [
                    'formData' => $request->request->all(),
                ], new Response(null, 422));
            }

            $email = trim($request->request->getString('email'));
            $plainPassword = $request->request->getString('password');
            $companyName = trim($request->request->getString('companyName'));
            $sector = trim($request->request->getString('sector'));
            $location = trim($request->request->getString('location'));
            $websiteUrl = trim($request->request->getString('websiteUrl'));
            $contactPhone = trim($request->request->getString('contactPhone'));

            // Validation
            if (empty($email) || empty($plainPassword) || empty($companyName) || empty($location)) {
                $this->addFlash('error', 'Veuillez renseigner tous les champs obligatoires.');
                return $this->render('registration/register_company.html.twig', [
                    'formData' => $request->request->all(),
                ], new Response(null, 422));
            }

            if (strlen($plainPassword) < 6) {
                $this->addFlash('error', 'Le mot de passe doit comporter au moins 6 caractères.');
                return $this->render('registration/register_company.html.twig', [
                    'formData' => $request->request->all(),
                ], new Response(null, 422));
            }

            if ($userRepo->findOneBy(['email' => $email])) {
                $this->addFlash('error', 'Un compte existe déjà avec cette adresse email.');
                return $this->render('registration/register_company.html.twig', [
                    'formData' => $request->request->all(),
                ], new Response(null, 422));
            }

            // Create User
            $user = new User();
            $user->setEmail($email);
            $user->setRoles(['ROLE_COMPANY']);
            $user->setIsVerified(true);
            $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));

            // Create Company Profile
            $profile = new CompanyProfile();
            $profile->setUser($user);
            $profile->setCompanyName($companyName);
            $profile->setSector($sector ?: null);
            $profile->setLocation($location ?: null);
            $profile->setWebsiteUrl($websiteUrl ?: null);
            $profile->setContactPhone($contactPhone ?: null);
            $profile->setContactEmail($email);
            $profile->setVerificationStatus('pending');

            $user->setCompanyProfile($profile);

            $entityManager->persist($user);
            $entityManager->persist($profile);
            $entityManager->flush();

            $this->addFlash('success', 'Votre compte entreprise a été créé avec succès ! Connectez-vous pour commencer à publier vos offres.');
            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register_company.html.twig', [
            'formData' => [],
        ]);
    }
}
