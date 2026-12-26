<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class OussController extends AbstractController
{
    #[Route('/ouss', name: 'app_ouss')]
    public function index(): Response
    {
        return $this->redirectToRoute('app_home');
    }

    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        $user = $this->getUser();
        if ($user instanceof User) {
            if ($user->isAdmin()) {
                return $this->redirectToRoute('admin_dashboard');
            }
            if ($user->isCompany()) {
                return $this->redirectToRoute('company_dashboard');
            }
            if ($user->isStudent()) {
                return $this->redirectToRoute('student_dashboard');
            }
            return $this->redirectToRoute('app_home');
        }

        $error = $authenticationUtils->getLastAuthenticationError();
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        throw new \LogicException('Intercepted by the security firewall.');
    }
}
