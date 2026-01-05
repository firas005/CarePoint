<?php

namespace App\Controller\Admin;

use App\Repository\AppointmentRepository;
use App\Repository\DoctorRepository;
use App\Repository\PatientRepository;
use App\Repository\ServiceRepository;
use App\Repository\UserRepository;
use DateInterval;
use DateTimeImmutable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin', name: 'admin_')]
class DashboardController extends AbstractController
{
    #[Route('/', name: 'dashboard', methods: ['GET'])]
    public function index(
        UserRepository $userRepository,
        PatientRepository $patientRepository,
        DoctorRepository $doctorRepository,
        AppointmentRepository $appointmentRepository,
        ServiceRepository $serviceRepository
    ): Response {
        $counts = [
            'users' => $userRepository->count([]),
            'patients' => $patientRepository->count([]),
            'doctors' => $doctorRepository->count([]),
            'services' => $serviceRepository->count([]),
            'appointments' => $appointmentRepository->count([]),
            'pendingAppointments' => $appointmentRepository->count(['status' => 'pending']),
            'confirmedAppointments' => $appointmentRepository->count(['status' => 'confirmed']),
            'cancelledAppointments' => $appointmentRepository->count(['status' => 'cancelled']),
        ];

        $latestUsers = $userRepository->findBy([], ['id' => 'DESC'], 4);
        $latestAppointments = $appointmentRepository->findBy([], ['id' => 'DESC'], 8);

        // Status breakdown for chart/progress bars
        $statusBreakdown = $appointmentRepository->getStatusBreakdown();
        $statusTotals = array_sum(array_map(static fn ($row) => (int) $row['count'], $statusBreakdown)) ?: 0;

        // Last 7 days daily counts (inclusive today) for appointments and users
        $end = new DateTimeImmutable('tomorrow');
        $start = (new DateTimeImmutable('today'))->sub(new DateInterval('P6D'));

        $apptDailyRaw = $appointmentRepository->getCountsByDay($start, $end);
        $apptDailyMap = [];
        foreach ($apptDailyRaw as $row) {
            $dayKey = $row['day_key'] ?? ($row['date'] ?? null);
            if ($dayKey) {
                $apptDailyMap[$dayKey] = (int) $row['count'];
            }
        }

        $userDailyRaw = $userRepository->getCountsByDay($start, $end);
        $userDailyMap = [];
        foreach ($userDailyRaw as $row) {
            $dayKey = $row['day_key'] ?? ($row['date'] ?? null);
            if ($dayKey) {
                $userDailyMap[$dayKey] = (int) $row['count'];
            }
        }

        $dailyLabels = [];
        $apptDailySeries = [];
        $userDailySeries = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $start->add(new DateInterval('P' . $i . 'D'));
            $dateKey = $day->format('Y-m-d');
            $dailyLabels[] = $day->format('D');
            $apptDailySeries[] = $apptDailyMap[$dateKey] ?? 0;
            $userDailySeries[] = $userDailyMap[$dateKey] ?? 0;
        }

        $apptDailyMax = max($apptDailySeries) ?: 1;
        $userDailyMax = max($userDailySeries) ?: 1;
        $userDailyTotal = array_sum($userDailySeries) ?: 1;

        $charts = [
            'status' => $statusBreakdown,
            'statusTotal' => $statusTotals,
            'daily' => [
                'labels' => $dailyLabels,
                'series' => $apptDailySeries,
                'max' => $apptDailyMax,
            ],
            'usersDaily' => [
                'labels' => $dailyLabels,
                'series' => $userDailySeries,
                'max' => $userDailyMax,
                'total' => $userDailyTotal,
            ],
        ];

        return $this->render('admin/dashboard.html.twig', [
            'counts' => $counts,
            'latestUsers' => $latestUsers,
            'latestAppointments' => $latestAppointments,
            'charts' => $charts,
        ]);
    }
}
