<?php

namespace App\Tests;

use App\Entity\CompanyProfile;
use App\Entity\StudentProfile;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class DashboardSecurityTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get('doctrine')->getManager();
    }

    public function testStudentDashboardRequiresAuth(): void
    {
        $this->client->request('GET', '/etudiant/dashboard');
        self::assertResponseRedirects('/login');
    }

    public function testCompanyDashboardRequiresAuth(): void
    {
        $this->client->request('GET', '/entreprise/dashboard');
        self::assertResponseRedirects('/login');
    }

    public function testAdminDashboardRequiresAuth(): void
    {
        $this->client->request('GET', '/admin/dashboard');
        self::assertResponseRedirects('/login');
    }

    public function testStudentAccessGranted(): void
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail('test.student@domain.ma');
        $user->setRoles(['ROLE_STUDENT']);
        $user->setPassword($hasher->hashPassword($user, 'password'));
        $user->setIsVerified(true);

        $student = new StudentProfile();
        $student->setUser($user);
        $student->setFirstName('Amine');
        $student->setLastName('Berrada');
        $student->setSpeciality('Développement Web');
        $user->setStudentProfile($student);

        $this->em->persist($user);
        $this->em->persist($student);
        $this->em->flush();

        $this->client->loginUser($user);
        $this->client->request('GET', '/etudiant/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Bonjour, Amine');

        $this->client->request('GET', '/etudiant/candidatures');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/etudiant/profil');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/etudiant/cv-builder');
        self::assertResponseIsSuccessful();
    }

    public function testCompanyAccessGranted(): void
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail('test.company@domain.ma');
        $user->setRoles(['ROLE_COMPANY']);
        $user->setPassword($hasher->hashPassword($user, 'password'));
        $user->setIsVerified(true);

        $company = new CompanyProfile();
        $company->setUser($user);
        $company->setCompanyName('Maroc Telecom Test');
        $company->setLocation('Rabat');
        $user->setCompanyProfile($company);

        $this->em->persist($user);
        $this->em->persist($company);
        $this->em->flush();

        $this->client->loginUser($user);
        $this->client->request('GET', '/entreprise/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Tableau de bord Recruteur');

        $this->client->request('GET', '/entreprise/offres');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/entreprise/offres/nouvelle');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/entreprise/candidatures');
        self::assertResponseIsSuccessful();
    }

    public function testAdminAccessGranted(): void
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setEmail('test.admin@domain.ma');
        $user->setRoles(['ROLE_ADMIN']);
        $user->setPassword($hasher->hashPassword($user, 'password'));
        $user->setIsVerified(true);

        $this->em->persist($user);
        $this->em->flush();

        $this->client->loginUser($user);
        $this->client->request('GET', '/admin/dashboard');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Administration de la plateforme');

        $this->client->request('GET', '/admin/utilisateurs');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/admin/entreprises');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/admin/offres');
        self::assertResponseIsSuccessful();
    }
}
