<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->getUser();

        // If logged in, redirect to appropriate dashboard
        if ($user) {
            if (in_array('ROLE_DOCTOR', $user->getRoles())) {
                return $this->redirectToRoute('doctor_dashboard');
            } elseif (in_array('ROLE_PATIENT', $user->getRoles())) {
                return $this->redirectToRoute('patient_dashboard');
            }
        }

        return $this->render('home/index.html.twig');
    }
}
