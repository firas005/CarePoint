<?php

namespace App\Service;

use App\Entity\Appointment;
use App\Entity\Doctor;
use App\Entity\Patient;
use App\Entity\Service as MedicalService;
use App\Entity\TimeSlot;
use App\Repository\AppointmentRepository;
use App\Repository\TimeSlotRepository;
use Doctrine\ORM\EntityManagerInterface;

class AppointmentService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private AppointmentRepository $appointmentRepository,
        private TimeSlotRepository $timeSlotRepository
    ) {
    }

    public function bookAppointment(Patient $patient, Doctor $doctor, MedicalService $service, TimeSlot $slot): ?Appointment
    {
        if ($slot->isBooked()) {
            return null;
        }

        if ($slot->getAvailability() && $slot->getAvailability()->getDoctor()?->getId() !== $doctor->getId()) {
            return null;
        }

        // Check if patient already has an appointment with this doctor on the same day
        $slotDate = $slot->getStartTime();
        $startOfDay = (clone $slotDate)->setTime(0, 0, 0);
        $endOfDay = (clone $slotDate)->setTime(23, 59, 59);
        
        $existingAppointment = $this->appointmentRepository
            ->createQueryBuilder('a')
            ->leftJoin('a.timeSlot', 't')
            ->andWhere('a.patient = :patient')
            ->andWhere('a.doctor = :doctor')
            ->andWhere('t.startTime BETWEEN :startOfDay AND :endOfDay')
            ->andWhere('a.status NOT IN (:statuses)')
            ->setParameter('patient', $patient)
            ->setParameter('doctor', $doctor)
            ->setParameter('startOfDay', $startOfDay)
            ->setParameter('endOfDay', $endOfDay)
            ->setParameter('statuses', ['cancelled', 'rejected'])
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if ($existingAppointment) {
            return null; // Patient already has an appointment with this doctor on the same day
        }

        $appointment = new Appointment();
        $appointment->setPatient($patient);
        $appointment->setDoctor($doctor);
        $appointment->setService($service);
        $appointment->setTimeSlot($slot);
        // Default to pending so an admin/doctor can approve before confirming
        $appointment->setStatus('pending');

        $slot->setIsBooked(true);
        $slot->setAppointment($appointment);

        $this->entityManager->persist($appointment);
        $this->entityManager->flush();

        return $appointment;
    }

    public function cancelAppointment(int $appointmentId): bool
    {
        $appointment = $this->appointmentRepository->find($appointmentId);
        if (!$appointment) {
            return false;
        }

        $appointment->setStatus('cancelled');
        $slot = $appointment->getTimeSlot();
        if ($slot) {
            $slot->setIsBooked(false);
        }

        $this->entityManager->flush();

        return true;
    }

    public function rescheduleAppointment(int $appointmentId, TimeSlot $newSlot): bool
    {
        $appointment = $this->appointmentRepository->find($appointmentId);
        if (!$appointment || $newSlot->isBooked()) {
            return false;
        }

        $oldSlot = $appointment->getTimeSlot();
        if ($oldSlot) {
            $oldSlot->setIsBooked(false);
        }

        $appointment->setTimeSlot($newSlot);
        $appointment->setStatus('rescheduled');
        $newSlot->setIsBooked(true);
        $newSlot->setAppointment($appointment);

        $this->entityManager->flush();

        return true;
    }

    public function approveAppointment(int $appointmentId): bool
    {
        $appointment = $this->appointmentRepository->find($appointmentId);
        if (!$appointment || $appointment->getStatus() !== 'pending') {
            return false;
        }

        $appointment->setStatus('scheduled');
        $this->entityManager->flush();

        return true;
    }

    public function rejectAppointment(int $appointmentId): bool
    {
        $appointment = $this->appointmentRepository->find($appointmentId);
        if (!$appointment || $appointment->getStatus() !== 'pending') {
            return false;
        }

        $appointment->setStatus('rejected');
        
        // Free up the time slot
        $slot = $appointment->getTimeSlot();
        if ($slot) {
            $slot->setIsBooked(false);
            $slot->setAppointment(null);
        }

        $this->entityManager->flush();

        return true;
    }
}
