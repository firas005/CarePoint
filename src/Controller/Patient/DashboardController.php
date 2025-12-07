<?php

namespace App\Controller\Patient;

use App\Entity\User;
use App\Repository\AppointmentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Patient Dashboard Controller
 * 
 * Displays the patient's homepage after login, showing appointment statistics
 * and quick action buttons (book appointment, view appointments, manage profile).
 * 
 * Route prefix: /patient
 * Access: Requires ROLE_PATIENT (configured in security.yaml)
 */
#[Route('/patient')]
class DashboardController extends AbstractController
{
    /**
     * Constructor injection for database repository.
     * 
     * @param AppointmentRepository $appointmentRepository Used to query appointment statistics
     */
    public function __construct(private AppointmentRepository $appointmentRepository)
    {
    }

    /**
     * Display patient dashboard with appointment statistics.
     * 
     * This method calculates and displays 4 key metrics:
     * 1. Total appointments (all time, any status)
     * 2. Upcoming appointments (future + confirmed, excludes pending/cancelled/completed)
     * 3. Completed appointments (status = 'completed')
     * 4. Cancelled appointments (status = 'cancelled')
     * 
     * The template (patient/dashboard.html.twig) displays these stats in cards
     * and provides quick action buttons for common tasks.
     * 
     * @return Response Rendered dashboard with statistics
     */
    #[Route('/dashboard', name: 'patient_dashboard', methods: ['GET'])]
    public function index(): Response
    {
        // Get currently logged-in user
        $user = $this->getUser();
        
        // Initialize statistics with default values (0)
        $stats = [
            'upcoming' => 0,
            'completed' => 0,
            'cancelled' => 0,
            'total' => 0,
        ];

        // Only calculate stats if user is authenticated and has a patient profile
        if ($user instanceof User && $user->getPatient()) {
            $patient = $user->getPatient();
            
            // Query 1: Count total active appointments (exclude cancelled/rejected)
            $stats['total'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->select('COUNT(a.id)')
                ->andWhere('a.patient = :patient')
                ->andWhere('a.status NOT IN (:excluded)')
                ->setParameter('patient', $patient)
                ->setParameter('excluded', ['cancelled', 'rejected'])
                ->getQuery()
                ->getSingleScalarResult();
            
            // Query 2: Count upcoming appointments
            // Criteria: time in future AND confirmed status (not pending/cancelled/completed)
            $stats['upcoming'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->select('COUNT(a.id)')
                ->leftJoin('a.timeSlot', 't')  // Join to access timeSlot.startTime
                ->andWhere('a.patient = :patient')
                ->andWhere('t.startTime > :now')  // Future appointments only
                ->andWhere('a.status NOT IN (:statuses)')  // Exclude these statuses
                ->setParameter('patient', $patient)
                ->setParameter('now', new \DateTime())  // Current date/time
                ->setParameter('statuses', ['completed', 'cancelled', 'pending', 'rejected', 'delayed'])
                ->getQuery()
                ->getSingleScalarResult();
            
            // Query 3: Count completed appointments
            $stats['completed'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->select('COUNT(a.id)')
                ->andWhere('a.patient = :patient')
                ->andWhere('a.status = :completed')
                ->setParameter('patient', $patient)
                ->setParameter('completed', 'completed')
                ->getQuery()
                ->getSingleScalarResult();
            
            // Query 4: Count cancelled appointments
            $stats['cancelled'] = $this->appointmentRepository
                ->createQueryBuilder('a')
                ->select('COUNT(a.id)')
                ->andWhere('a.patient = :patient')
                ->andWhere('a.status = :cancelled')
                ->setParameter('patient', $patient)
                ->setParameter('cancelled', 'cancelled')
                ->getQuery()
                ->getSingleScalarResult();
        }

        // Render dashboard template with calculated statistics
        // Template displays stat cards and action buttons
        return $this->render('patient/dashboard.html.twig', [
            'stats' => $stats,
        ]);
    }
}
