<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Entity\User;
use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class NotificationController extends AbstractController
{
    #[Route('/notifications', name: 'app_notifications')]
    public function index(NotificationRepository $notifRepo): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $notifications = $notifRepo->findBy(['user' => $user], ['createdAt' => 'DESC']);

        return $this->render('notification/index.html.twig', [
            'notifications' => $notifications,
        ]);
    }

    #[Route('/notifications/{id}/lire', name: 'app_notification_read', methods: ['POST'])]
    public function markAsRead(int $id, NotificationRepository $notifRepo, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $notif = $notifRepo->find($id);

        if ($notif && $notif->getUser() === $user) {
            $notif->setIsRead(true);
            $em->flush();
        }

        return $this->redirectToRoute('app_notifications');
    }

    #[Route('/notifications/tout-lire', name: 'app_notifications_read_all', methods: ['POST'])]
    public function markAllAsRead(NotificationRepository $notifRepo, EntityManagerInterface $em): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $unread = $notifRepo->findBy(['user' => $user, 'isRead' => false]);

        foreach ($unread as $notif) {
            $notif->setIsRead(true);
        }
        $em->flush();

        $this->addFlash('success', 'Toutes les notifications ont été marquées comme lues.');
        return $this->redirectToRoute('app_notifications');
    }
}
