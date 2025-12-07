<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * HomeController handles the application's landing page and role-based redirects.
 * 
 * This controller manages the root URL ('/') and directs users to their appropriate
 * dashboard based on their role (Doctor or Patient). If the user is not logged in,
 * they see the public homepage with login/register options.
 */
class HomeController extends AbstractController
{
    /**
     * Display homepage or redirect authenticated users to their dashboard.
     * 
     * This method checks if a user is currently logged in:
     * - If logged in as DOCTOR → Redirect to doctor dashboard
     * - If logged in as PATIENT → Redirect to patient dashboard
     * - If not logged in → Show public homepage (login/register links)
     * 
     * @return Response Rendered homepage or redirect to role-specific dashboard
     */
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(): Response
    {
        // Get currently authenticated user (null if not logged in)
        $user = $this->getUser();

        // If user is logged in, redirect to role-appropriate dashboard
        if ($user) {
            // Check if user has DOCTOR role
            if (in_array('ROLE_DOCTOR', $user->getRoles())) {
                return $this->redirectToRoute('doctor_dashboard');
            } 
            // Check if user has PATIENT role
            elseif (in_array('ROLE_PATIENT', $user->getRoles())) {
                return $this->redirectToRoute('patient_dashboard');
            }
        }

        // User not logged in, show public homepage
        return $this->render('home/index.html.twig');
    }

    #[Route('/about', name: 'home_about', methods: ['GET'])]
    public function about(): Response
    {
        return $this->render('home/about.html.twig');
    }
}
