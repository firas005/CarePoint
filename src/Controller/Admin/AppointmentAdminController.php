<?php

namespace App\Controller\Admin;

use App\Repository\AppointmentRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/admin/appointments', name: 'admin_appointments_')]
class AppointmentAdminController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(AppointmentRepository $appointmentRepository): Response
    {
        $appointments = $appointmentRepository->findBy([], ['id' => 'DESC'], 50);

        return $this->render('admin/appointments.html.twig', [
            'appointments' => $appointments,
        ]);
    }

}
