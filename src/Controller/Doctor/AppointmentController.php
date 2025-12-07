<?php

namespace App\Controller\Doctor;

use App\Repository\AppointmentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Doctor-facing appointment management (filter, complete, cancel, reject).
 * Allows doctors to manage their own appointments with multiple filters.
 */
#[Route('/doctor/appointments')]
#[IsGranted('ROLE_DOCTOR')]
class AppointmentController extends AbstractController
{
    public function __construct(
        private AppointmentRepository $appointmentRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    #[Route('', name: 'doctor_appointments', methods: ['GET'])]
    public function list(\Symfony\Component\HttpFoundation\Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException();
        }

        $doctor = $user->getDoctor();
        $filter = $request->query->get('filter', 'all'); // all, upcoming, completed, cancelled

        $qb = $this->appointmentRepository
            ->createQueryBuilder('a')
            ->leftJoin('a.patient', 'p')
            ->leftJoin('p.user', 'pu')
            ->leftJoin('a.service', 's')
            ->leftJoin('a.timeSlot', 't')
            ->andWhere('a.doctor = :doctor')
            ->setParameter('doctor', $doctor);

        // Apply filters based on the filter parameter
        if ($filter === 'upcoming') {
            $qb->andWhere('t.startTime > :now')
                ->andWhere('a.status NOT IN (:statuses)')
                ->setParameter('now', new \DateTime())
                ->setParameter('statuses', ['completed', 'cancelled', 'pending', 'rejected']);
        } elseif ($filter === 'completed') {
            $qb->andWhere('a.status = :completed')
                ->setParameter('completed', 'completed');
        } elseif ($filter === 'cancelled') {
            $qb->andWhere('a.status = :cancelled')
                ->setParameter('cancelled', 'cancelled');
        } elseif ($filter === 'month') {
            $startOfMonth = new \DateTime('first day of this month 00:00:00');
            $endOfMonth = new \DateTime('last day of this month 23:59:59');
            $qb->andWhere('t.startTime BETWEEN :start AND :end')
                ->setParameter('start', $startOfMonth)
                ->setParameter('end', $endOfMonth);
        }

        $appointments = $qb->orderBy('t.startTime', 'ASC')
            ->getQuery()
            ->getResult();

        return $this->render('doctor/appointments.html.twig', [
            'appointments' => $appointments,
            'filter' => $filter,
        ]);
    }

    #[Route('/{id}/complete', name: 'doctor_appointment_complete', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function complete(int $id): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException();
        }

        $doctor = $user->getDoctor();

        // Fetch the appointment and verify it belongs to this doctor
        $appointment = $this->appointmentRepository->find($id);

        if (!$appointment || $appointment->getDoctor() !== $doctor) {
            throw $this->createAccessDeniedException('Appointment not found or does not belong to you.');
        }

        // Update the appointment status to completed
        $appointment->setStatus('completed');
        $this->entityManager->flush();

        $this->addFlash('success', 'Appointment marked as completed successfully!');

        return $this->redirectToRoute('doctor_appointments');
    }

    #[Route('/{id}/cancel', name: 'doctor_appointment_cancel', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function cancel(int $id): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException();
        }

        $doctor = $user->getDoctor();
        $appointment = $this->appointmentRepository->find($id);

        if (!$appointment || $appointment->getDoctor() !== $doctor) {
            throw $this->createAccessDeniedException('Appointment not found or does not belong to you.');
        }

        $reason = $_POST['cancellationReason'] ?? 'No reason provided';
        
        $appointment->setStatus('cancelled');
        $appointment->setCancellationReason($reason);
        $this->entityManager->flush();

        $this->addFlash('warning', 'Appointment cancelled successfully.');

        return $this->redirectToRoute('doctor_appointments');
    }

    #[Route('/{id}/delay', name: 'doctor_appointment_delay', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function delay(int $id): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException();
        }

        $doctor = $user->getDoctor();
        $appointment = $this->appointmentRepository->find($id);

        if (!$appointment || $appointment->getDoctor() !== $doctor) {
            throw $this->createAccessDeniedException('Appointment not found or does not belong to you.');
        }

        $delayMinutes = (int)($_POST['delayMinutes'] ?? 15);
        $delayReason = $_POST['delayReason'] ?? 'Running late';
        
        $appointment->setStatus('delayed');
        $appointment->setDelayMinutes($delayMinutes);
        $appointment->setDelayReason($delayReason);
        $this->entityManager->flush();

        $this->addFlash('info', "Appointment delayed by {$delayMinutes} minutes. Patient notification sent.");

        return $this->redirectToRoute('doctor_appointments');
    }

    #[Route('/{id}/notes', name: 'doctor_appointment_notes', requirements: ['id' => '\\d+'], methods: ['GET', 'POST'])]
    public function notes(int $id): Response
    {
        return $this->render('doctor/appointment_notes.html.twig', [
            'appointmentId' => $id,
        ]);
    }

    #[Route('/{id}/approve', name: 'doctor_appointment_approve', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function approve(int $id, \App\Service\AppointmentService $appointmentService): Response
    {
        $appointment = $this->appointmentRepository->find($id);
        
        if (!$appointment) {
            throw $this->createNotFoundException('Appointment not found');
        }

        // Verify this appointment belongs to the current doctor
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User || $appointment->getDoctor() !== $user->getDoctor()) {
            throw $this->createAccessDeniedException();
        }

        if ($appointment->getStatus() !== 'pending') {
            $this->addFlash('warning', 'Only pending appointments can be approved.');
        } else {
            $appointmentService->approveAppointment($id);
            $this->addFlash('success', 'Appointment approved successfully. Patient will be notified.');
        }

        return $this->redirectToRoute('doctor_appointments');
    }

    #[Route('/{id}/reject', name: 'doctor_appointment_reject', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function reject(int $id, \App\Service\AppointmentService $appointmentService): Response
    {
        $appointment = $this->appointmentRepository->find($id);
        
        if (!$appointment) {
            throw $this->createNotFoundException('Appointment not found');
        }

        // Verify this appointment belongs to the current doctor
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User || $appointment->getDoctor() !== $user->getDoctor()) {
            throw $this->createAccessDeniedException();
        }

        if ($appointment->getStatus() !== 'pending') {
            $this->addFlash('warning', 'Only pending appointments can be rejected.');
        } else {
            $appointmentService->rejectAppointment($id);
            $this->addFlash('success', 'Appointment rejected. Patient will be notified.');
        }

        return $this->redirectToRoute('doctor_appointments');
    }

    #[Route('/{id}/delete', name: 'doctor_appointment_delete', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function delete(int $id): Response
    {
        $appointment = $this->appointmentRepository->find($id);
        
        if (!$appointment) {
            throw $this->createNotFoundException('Appointment not found');
        }

        // Verify this appointment belongs to the current doctor
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User || $appointment->getDoctor() !== $user->getDoctor()) {
            throw $this->createAccessDeniedException();
        }

        // Only allow deletion of completed or cancelled appointments
        if (!in_array($appointment->getStatus(), ['completed', 'cancelled', 'rejected'])) {
            $this->addFlash('error', 'Only completed, cancelled, or rejected appointments can be deleted.');
            return $this->redirectToRoute('doctor_appointments');
        }

        $this->entityManager->remove($appointment);
        $this->entityManager->flush();
        $this->addFlash('success', 'Appointment deleted successfully.');

        return $this->redirectToRoute('doctor_appointments');
    }
}
