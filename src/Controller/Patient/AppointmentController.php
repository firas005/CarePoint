<?php

namespace App\Controller\Patient;

use App\Entity\User;
use App\Repository\AppointmentRepository;
use App\Repository\DoctorRepository;
use App\Repository\ServiceRepository;
use App\Repository\SpecialityRepository;
use App\Repository\TimeSlotRepository;
use App\Service\AppointmentService;
use App\Service\TimeSlotService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Patient-facing appointment booking flow (multi-step wizard).
 * Steps: select speciality → select doctor → select slot → select service → confirm booking.
 * Also uses services to reserve slots and create appointments for the logged-in patient.
 */
#[Route('/patient')]
class AppointmentController extends AbstractController
{
    public function __construct(
        private SpecialityRepository $specialityRepository,
        private DoctorRepository $doctorRepository,
        private ServiceRepository $serviceRepository,
        private TimeSlotRepository $timeSlotRepository,
        private AppointmentRepository $appointmentRepository,
        private TimeSlotService $timeSlotService,
        private AppointmentService $appointmentService,
        private EntityManagerInterface $entityManager
    ) {
    }

    #[Route('/book-appointment', name: 'patient_book_appointment', methods: ['GET'])]
    public function selectSpeciality(): Response
    {
        $specialities = $this->specialityRepository->findBy([], ['name' => 'ASC']);

        return $this->render('patient/book_appointment/step1_speciality.html.twig', [
            'specialities' => $specialities,
        ]);
    }

    #[Route('/select-doctor/{specialitySlug}', name: 'patient_select_doctor', requirements: ['specialitySlug' => '[A-Za-z0-9\-]+' ], methods: ['GET'])]
    public function selectDoctor(string $specialitySlug): Response
    {
        if ($specialitySlug === 'all') {
            return $this->redirectToRoute('patient_book_appointment');
        }

        $speciality = $this->findSpecialityBySlugOrId($specialitySlug);
        if (!$speciality) {
            $this->addFlash('error', 'Speciality not found.');

            return $this->redirectToRoute('patient_book_appointment');
        }

        $doctors = $speciality->getDoctors()->toArray();

        return $this->render('patient/book_appointment/step2_doctor.html.twig', [
            'speciality' => $speciality,
            'doctors' => $doctors,
        ]);
    }

    private function slugify(string $text): string
    {
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $text), '-'));
        return $slug !== '' ? $slug : 'item';
    }

    private function findSpecialityBySlugOrId(string $value)
    {
        // Try slug match first
        $all = $this->specialityRepository->findAll();
        foreach ($all as $spec) {
            if ($this->slugify((string) $spec->getName()) === strtolower($value)) {
                return $spec;
            }
        }

        // Fallback: numeric ID
        if (ctype_digit($value)) {
            return $this->specialityRepository->find((int) $value);
        }

        return null;
    }

    #[Route('/select-slot/{doctorId}', name: 'patient_select_slot', requirements: ['doctorId' => '\\d+'], methods: ['GET'])]
    public function selectSlot(int $doctorId): Response
    {
        $doctor = $this->doctorRepository->find($doctorId);
        if (!$doctor) {
            $this->addFlash('error', 'Doctor not found.');

            return $this->redirectToRoute('patient_book_appointment');
        }

        $slots = $this->timeSlotService->getAvailableSlots($doctorId, 30, true);

        return $this->render('patient/book_appointment/step3_time_slot.html.twig', [
            'doctor' => $doctor,
            'slots' => $slots,
        ]);
    }

    #[Route('/select-service/{doctorId}/{slotId}', name: 'patient_select_service_legacy', requirements: ['doctorId' => '\\d+', 'slotId' => '\\d+'])]
    public function selectServiceLegacy(int $doctorId): Response
    {
        // Legacy route for old URL pattern - redirect back to slots for this doctor
        return $this->redirectToRoute('patient_select_slot', ['doctorId' => $doctorId]);
    }

    #[Route('/select-service', name: 'patient_select_service', methods: ['POST'])]
    public function selectService(Request $request): Response
    {
        $doctorId = $request->request->getInt('doctor_id');
        $slotId = $request->request->getInt('slot_id');

        $doctor = $this->doctorRepository->find($doctorId);
        $slot = $this->timeSlotRepository->find($slotId);
        if (!$doctor || !$slot) {
            $this->addFlash('error', 'Doctor or slot not found.');

            return $this->redirectToRoute('patient_book_appointment');
        }

        $services = $this->serviceRepository->findAll();

        return $this->render('patient/book_appointment/step4_confirm.html.twig', [
            'doctor' => $doctor,
            'slot' => $slot,
            'services' => $services,
        ]);
    }

    #[Route('/confirm-appointment', name: 'patient_confirm_appointment', methods: ['POST'])]
    public function confirm(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$user->getPatient()) {
            $this->addFlash('error', 'You need a patient account to book.');

            return $this->redirectToRoute('patient_book_appointment');
        }

        $timeSlotId = $request->request->getInt('time_slot_id');
        $serviceId = $request->request->getInt('service_id');
        $doctorId = $request->request->getInt('doctor_id');

        $doctor = $this->doctorRepository->find($doctorId);
        $service = $this->serviceRepository->find($serviceId);
        $slot = $this->timeSlotRepository->find($timeSlotId);

        if (!$doctor || !$service || !$slot) {
            $this->addFlash('error', 'Missing booking information.');

            return $this->redirectToRoute('patient_book_appointment');
        }

        $appointment = $this->appointmentService->bookAppointment(
            $user->getPatient(),
            $doctor,
            $service,
            $slot
        );

        if (!$appointment) {
            // Check if patient already has an appointment with this doctor on the same day
            $slotDate = $slot->getStartTime()->format('Y-m-d');
            $existingAppointment = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->leftJoin('a.timeSlot', 't')
                ->andWhere('a.patient = :patient')
                ->andWhere('a.doctor = :doctor')
                ->andWhere('DATE(t.startTime) = :date')
                ->andWhere('a.status NOT IN (:statuses)')
                ->setParameter('patient', $user->getPatient())
                ->setParameter('doctor', $doctor)
                ->setParameter('date', $slotDate)
                ->setParameter('statuses', ['cancelled', 'rejected'])
                ->setMaxResults(1)
                ->getQuery()
                ->getOneOrNullResult();

            if ($existingAppointment) {
                $this->addFlash('error', 'You already have an appointment with this doctor on ' . (new \DateTime($slotDate))->format('M d, Y') . '. Please choose a different day.');
            } else {
                $this->addFlash('error', 'Unable to book this slot. This time may no longer be available.');
            }

            return $this->redirectToRoute('patient_book_appointment');
        }

        $this->addFlash('success', 'Appointment requested! Waiting for doctor approval.');

        return $this->redirectToRoute('patient_appointment_view', ['id' => $appointment->getId()]);
    }

    #[Route('/appointments', name: 'patient_my_appointments', methods: ['GET'])]
    public function list(Request $request): Response
    {
        $user = $this->getUser();
        $appointments = [];
        $filter = $request->query->get('filter', 'all');

        if ($user instanceof User && $user->getPatient()) {
            // Auto-mark past pending appointments as no-show
            $now = new \DateTime();
            $pastPendingAppointments = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->leftJoin('a.timeSlot', 't')
                ->andWhere('a.patient = :patient')
                ->andWhere('a.status = :pending')
                ->andWhere('t.startTime < :now')
                ->setParameter('patient', $user->getPatient())
                ->setParameter('pending', 'pending')
                ->setParameter('now', $now)
                ->getQuery()
                ->getResult();

            // Update them to no-show
            foreach ($pastPendingAppointments as $appointment) {
                $appointment->setStatus('no-show');
            }
            if (!empty($pastPendingAppointments)) {
                $this->entityManager->flush();
            }

            $qb = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->leftJoin('a.doctor', 'd')
                ->leftJoin('d.user', 'du')
                ->leftJoin('a.service', 's')
                ->leftJoin('a.timeSlot', 't')
                ->andWhere('a.patient = :patient')
                ->setParameter('patient', $user->getPatient());

            // Apply filters
            if ($filter === 'upcoming') {
                $qb->andWhere('t.startTime > :now')
                    ->andWhere('a.status NOT IN (:statuses)')
                    ->setParameter('now', $now)
                    ->setParameter('statuses', ['completed', 'cancelled', 'pending', 'rejected']);
            } elseif ($filter === 'completed') {
                $qb->andWhere('a.status = :completed')
                    ->setParameter('completed', 'completed');
            } elseif ($filter === 'cancelled') {
                $qb->andWhere('a.status = :cancelled')
                    ->setParameter('cancelled', 'cancelled');
            }

            $appointments = $qb->orderBy('t.startTime', 'DESC')
                ->getQuery()
                ->getResult();
        }

        return $this->render('patient/my_appointments.html.twig', [
            'appointments' => $appointments,
            'filter' => $filter,
        ]);
    }

    #[Route('/appointments/{id}', name: 'patient_appointment_view', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function view(int $id): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$user->getPatient()) {
            $this->addFlash('error', 'You need a patient account to view appointments.');

            return $this->redirectToRoute('patient_my_appointments');
        }

        $appointment = $this->appointmentRepository->find($id);
        if (!$appointment || $appointment->getPatient() !== $user->getPatient()) {
            $this->addFlash('error', 'Appointment not found.');

            return $this->redirectToRoute('patient_my_appointments');
        }

        return $this->render('patient/view_appointment.html.twig', [
            'appointment' => $appointment,
        ]);
    }

    #[Route('/appointments/{id}/cancel', name: 'patient_appointment_cancel', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function cancel(int $id): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$user->getPatient()) {
            $this->addFlash('error', 'You need a patient account to cancel appointments.');
            return $this->redirectToRoute('patient_my_appointments');
        }

        $appointment = $this->appointmentRepository->find($id);
        if (!$appointment || $appointment->getPatient() !== $user->getPatient()) {
            $this->addFlash('error', 'Appointment not found.');
            return $this->redirectToRoute('patient_my_appointments');
        }

        // Block cancellation for final states
        if (in_array($appointment->getStatus(), ['completed', 'cancelled', 'rejected'], true)) {
            $this->addFlash('error', 'This appointment cannot be cancelled.');
            return $this->redirectToRoute('patient_my_appointments');
        }

        $appointment->setStatus('cancelled');
        $appointment->setCancellationReason('Cancelled by patient');

        // release slot
        $slot = $appointment->getTimeSlot();
        if ($slot) {
            $slot->setIsBooked(false);
            $slot->setAppointment(null);
        }

        $this->entityManager->flush();

        $this->addFlash('success', 'Appointment cancelled.');

        return $this->redirectToRoute('patient_my_appointments');
    }

    #[Route('/appointments/{id}/delete', name: 'patient_appointment_delete', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function delete(int $id): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$user->getPatient()) {
            $this->addFlash('error', 'You need a patient account to delete appointments.');
            return $this->redirectToRoute('patient_my_appointments');
        }

        $appointment = $this->appointmentRepository->find($id);
        if (!$appointment || $appointment->getPatient() !== $user->getPatient()) {
            $this->addFlash('error', 'Appointment not found.');
            return $this->redirectToRoute('patient_my_appointments');
        }

        // Only allow deletion of completed or cancelled appointments
        if (!in_array($appointment->getStatus(), ['completed', 'cancelled', 'rejected'])) {
            $this->addFlash('error', 'Only completed, cancelled, or rejected appointments can be deleted.');
            return $this->redirectToRoute('patient_my_appointments');
        }

        $this->entityManager->remove($appointment);
        $this->entityManager->flush();
        $this->addFlash('success', 'Appointment deleted successfully.');

        return $this->redirectToRoute('patient_my_appointments');
    }
}
