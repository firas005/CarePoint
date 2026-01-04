<?php

namespace App\Controller\Doctor;

use App\Entity\User;
use App\Repository\AppointmentRepository;
use App\Repository\PatientRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Doctor Dashboard Controller
 * 
 * Displays the doctor's homepage after login, showing practice statistics
 * and quick action buttons (manage availability, view appointments, approve requests).
 * 
 * Route prefix: /doctor
 * Access: Requires ROLE_DOCTOR (configured in security.yaml)
 */
#[Route('/doctor')]
class DashboardController extends AbstractController
{
    /**
     * Constructor injection for database repositories.
     * 
     * @param AppointmentRepository $appointmentRepository Used to query appointment statistics
     * @param PatientRepository $patientRepository Used to count unique patients
     */
    public function __construct(
        private AppointmentRepository $appointmentRepository,
        private PatientRepository $patientRepository
    ) {
    }

    /**
     * Display doctor dashboard with practice statistics.
     * 
     * This method calculates and displays 6 key metrics:
     * 1. Total appointments (all time, any status)
     * 2. Total unique patients (distinct patient count)
     * 3. This month's appointments (current calendar month)
     * 4. Upcoming appointments (future + confirmed)
     * 5. Completed appointments (status = 'completed')
     * 6. Cancelled appointments (status = 'cancelled')
     * 
     * The template (doctor/dashboard.html.twig) displays these stats in cards
     * and provides quick action buttons for common tasks.
     * 
     * @return Response Rendered dashboard with statistics
     */
    #[Route('', name: 'doctor_dashboard', methods: ['GET'])]
    #[Route('/dashboard', name: 'doctor_dashboard_legacy', methods: ['GET'])]
    public function index(): Response
    {
        // Get currently logged-in user
        $user = $this->getUser();
        
        // Initialize statistics with default values (0)
        $stats = [
            'total_appointments' => 0,
            'total_patients' => 0,
            'this_month' => 0,
            'upcoming' => 0,
            'completed' => 0,
            'cancelled' => 0,
        ];

        // Only calculate stats if user is authenticated and has a doctor profile
        if ($user instanceof User && $user->getDoctor()) {
            $doctor = $user->getDoctor();

            // Query 1: Count total active appointments (exclude cancelled/rejected)
            $stats['total_appointments'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->andWhere('a.doctor = :doctor')
                ->andWhere('a.status NOT IN (:excluded)')
                ->setParameter('doctor', $doctor)
                ->setParameter('excluded', ['cancelled', 'rejected'])
                ->getQuery()
                ->getScalarResult();  // Returns array of scalar values
            $stats['total_appointments'] = count($stats['total_appointments']);  // Convert to count

            // Query 2: Count appointments in current calendar month
            // Calculate first and last day of current month
            $now = new \DateTimeImmutable();
            $monthStart = $now->modify('first day of this month');  // e.g., 2025-01-01 00:00:00
            $monthEnd = $now->modify('last day of this month');     // e.g., 2025-01-31 23:59:59

            $stats['this_month'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->leftJoin('a.timeSlot', 't')  // Join to access timeSlot.startTime
                ->andWhere('a.doctor = :doctor')
                ->andWhere('t.startTime >= :start')  // After month start
                ->andWhere('t.startTime <= :end')    // Before month end
                ->setParameter('doctor', $doctor)
                ->setParameter('start', $monthStart)
                ->setParameter('end', $monthEnd)
                ->getQuery()
                ->getScalarResult();
            $stats['this_month'] = count($stats['this_month']);

            // Query 3: Count unique patients this doctor has seen
            // Uses DISTINCT to count each patient only once, even with multiple appointments
            $stats['total_patients'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->select('COUNT(DISTINCT a.patient)')
                ->andWhere('a.doctor = :doctor')
                ->setParameter('doctor', $doctor)
                ->getQuery()
                ->getSingleScalarResult();

            // Query 4: Count upcoming appointments
            // Criteria: time in future AND confirmed status (not pending/cancelled/completed)
            $stats['upcoming'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->leftJoin('a.timeSlot', 't')
                ->andWhere('a.doctor = :doctor')
                ->andWhere('t.startTime > :now')  // Future appointments only
                ->andWhere('a.status NOT IN (:statuses)')  // Exclude these statuses
                ->setParameter('doctor', $doctor)
                ->setParameter('now', new \DateTime())
                ->setParameter('statuses', ['completed', 'cancelled', 'pending', 'rejected', 'delayed'])
                ->getQuery()
                ->getScalarResult();
            $stats['upcoming'] = count($stats['upcoming']);

            // Query 5: Count completed appointments
            $stats['completed'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->andWhere('a.doctor = :doctor')
                ->andWhere('a.status = :status')
                ->setParameter('doctor', $doctor)
                ->setParameter('status', 'completed')
                ->getQuery()
                ->getScalarResult();
            $stats['completed'] = count($stats['completed']);

            // Query 6: Count cancelled appointments
            $stats['cancelled'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->andWhere('a.doctor = :doctor')
                ->andWhere('a.status = :status')
                ->setParameter('doctor', $doctor)
                ->setParameter('status', 'cancelled')
                ->getQuery()
                ->getScalarResult();
            $stats['cancelled'] = count($stats['cancelled']);
        }

        // Render dashboard template with calculated statistics
        // Template displays stat cards and action buttons
        return $this->render('doctor/dashboard.html.twig', [
            'stats' => $stats,
        ]);
    }
}
