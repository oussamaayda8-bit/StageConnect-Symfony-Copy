<?php

namespace App\Security\Voter;

use App\Entity\Application;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Controls access to individual Application objects.
 *
 * Supported attributes:
 *   APP_VIEW   — student may view their own application
 *   APP_EDIT   — student may edit (cover letter etc.) their own application
 *   APP_DELETE — student may withdraw their own application
 *
 * Company users and admins bypass this voter through ROLE checks in the firewall.
 */
class ApplicationVoter extends Voter
{
    public const VIEW   = 'APP_VIEW';
    public const EDIT   = 'APP_EDIT';
    public const DELETE = 'APP_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT, self::DELETE], true)
            && $subject instanceof Application;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        // Must be logged in
        if (!$user instanceof User) {
            return false;
        }

        /** @var Application $application */
        $application = $subject;

        // Admins always pass
        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        // The owning student
        $student = $user->getStudentProfile();
        if (!$student) {
            return false;
        }

        return match ($attribute) {
            self::VIEW, self::EDIT, self::DELETE => $application->getStudent() === $student,
            default => false,
        };
    }
}
