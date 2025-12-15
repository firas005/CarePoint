<?php

namespace App\Security;

use App\Entity\Appointment;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Appointment Access Voter
 * 
 * Controls access to appointments based on user role and ownership:
 * - Patients can only view/edit/delete their own appointments
 * - Doctors can only view appointments assigned to them
 * - Prevents unauthorized access to other users' appointments
 */
class AppointmentVoter extends Voter
{
    public const VIEW = 'view';
    public const EDIT = 'edit';
    public const DELETE = 'delete';
    public const APPROVE = 'approve';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT, self::DELETE, self::APPROVE])
            && $subject instanceof Appointment;
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token
    ): bool {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        /** @var Appointment $appointment */
        $appointment = $subject;

        return match($attribute) {
            self::VIEW => $this->canView($appointment, $user),
            self::EDIT => $this->canEdit($appointment, $user),
            self::DELETE => $this->canDelete($appointment, $user),
            self::APPROVE => $this->canApprove($appointment, $user),
            default => false,
        };
    }

    /**
     * Determine if user can view the appointment
     * 
     * @param Appointment $appointment
     * @param User $user
     * @return bool
     */
    private function canView(Appointment $appointment, User $user): bool
    {
        // Patient can view their own appointments
        if ($user->getPatient() && $appointment->getPatient() === $user->getPatient()) {
            return true;
        }

        // Doctor can view appointments assigned to them
        if ($user->getDoctor() && $appointment->getDoctor() === $user->getDoctor()) {
            return true;
        }

        // Admin can view all appointments
        if (in_array('ROLE_ADMIN', $user->getRoles())) {
            return true;
        }

        return false;
    }

    /**
     * Determine if user can edit the appointment
     * 
     * @param Appointment $appointment
     * @param User $user
     * @return bool
     */
    private function canEdit(Appointment $appointment, User $user): bool
    {
        // Only allow editing if user can view it
        if (!$this->canView($appointment, $user)) {
            return false;
        }

        // Patients can only edit pending appointments
        if ($user->getPatient() && $appointment->getPatient() === $user->getPatient()) {
            return $appointment->getStatus() === 'pending';
        }

        // Doctors can edit confirmed appointments
        if ($user->getDoctor() && $appointment->getDoctor() === $user->getDoctor()) {
            return $appointment->getStatus() !== 'completed';
        }

        return false;
    }

    /**
     * Determine if user can delete the appointment
     * 
     * @param Appointment $appointment
     * @param User $user
     * @return bool
     */
    private function canDelete(Appointment $appointment, User $user): bool
    {
        // Only allow deletion if user can view it
        if (!$this->canView($appointment, $user)) {
            return false;
        }

        // Patients can only delete pending/confirmed appointments
        if ($user->getPatient() && $appointment->getPatient() === $user->getPatient()) {
            return in_array($appointment->getStatus(), ['pending', 'confirmed']);
        }

        // Doctors cannot delete appointments
        if ($user->getDoctor()) {
            return false;
        }

        // Admins can delete any appointment
        if (in_array('ROLE_ADMIN', $user->getRoles())) {
            return true;
        }

        return false;
    }

    /**
     * Determine if user can approve the appointment
     * Only doctors can approve appointments
     * 
     * @param Appointment $appointment
     * @param User $user
     * @return bool
     */
    private function canApprove(Appointment $appointment, User $user): bool
    {
        // Only doctor assigned to the appointment can approve
        if (!$user->getDoctor()) {
            return false;
        }

        if ($appointment->getDoctor() !== $user->getDoctor()) {
            return false;
        }

        // Can only approve pending appointments
        return $appointment->getStatus() === 'pending';
    }
}
