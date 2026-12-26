<?php

namespace App\Tests;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class RegistrationControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private UserRepository $userRepository;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $container = static::getContainer();

        $this->em = $container->get('doctrine')->getManager();
        $this->userRepository = $container->get(UserRepository::class);

        foreach ($this->userRepository->findAll() as $user) {
            $this->em->remove($user);
        }
        $this->em->flush();
    }

    public function testRegisterChoicePage(): void
    {
        $this->client->request('GET', '/register');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Rejoignez');
    }

    public function testRegisterStudent(): void
    {
        $this->client->request('GET', '/register/etudiant');
        self::assertResponseIsSuccessful();

        $this->client->request('POST', '/register/etudiant', [
            'email' => 'nouveau.etudiant@example.com',
            'password' => 'secret123',
            'firstName' => 'Karim',
            'lastName' => 'Tazi',
            'university' => 'EMSI',
            'speciality' => 'Développement Web & Mobile',
            'educationLevel' => 'Bac+5',
            'location' => 'Casablanca',
        ]);

        self::assertResponseRedirects('/login');

        /** @var User|null $user */
        $user = $this->userRepository->findOneBy(['email' => 'nouveau.etudiant@example.com']);
        self::assertNotNull($user);
        self::assertTrue($user->isStudent());
        self::assertNotNull($user->getStudentProfile());
        self::assertSame('Karim', $user->getStudentProfile()->getFirstName());
    }

    public function testRegisterCompany(): void
    {
        $this->client->request('GET', '/register/entreprise');
        self::assertResponseIsSuccessful();

        $this->client->request('POST', '/register/entreprise', [
            'email' => 'contact@nouvelle-startup.ma',
            'password' => 'secret123',
            'companyName' => 'Nouvelle Startup',
            'sector' => 'Technologies & Informatique',
            'location' => 'Rabat',
        ]);

        self::assertResponseRedirects('/login');

        /** @var User|null $user */
        $user = $this->userRepository->findOneBy(['email' => 'contact@nouvelle-startup.ma']);
        self::assertNotNull($user);
        self::assertTrue($user->isCompany());
        self::assertNotNull($user->getCompanyProfile());
        self::assertSame('Nouvelle Startup', $user->getCompanyProfile()->getCompanyName());
    }
}
