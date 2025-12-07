<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

/**
 * SecurityController manages authentication (login/logout) for the application.
 * 
 * This controller handles:
 * - User login with email/password
 * - Redirecting already logged-in users to their dashboard
 * - Logout functionality (configured in security.yaml)
 * - Displaying login errors
 */
class SecurityController extends AbstractController
{
    /**
     * Display login form and handle authentication.
     * 
     * Flow:
     * 1. Check if user is already logged in → Redirect to their dashboard
     * 2. If not logged in → Show login form
     * 3. On form submit → Symfony Security handles authentication (via security.yaml)
     * 4. On success → Redirect to dashboard (configured in security.yaml)
     * 5. On error → Re-display form with error message
     * 
     * @param AuthenticationUtils $authenticationUtils Service that provides last username and login errors
     * @return Response Rendered login page or redirect to dashboard
     */
    #[Route(path: '/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        // Check if user is already authenticated
        $user = $this->getUser();
        if ($user) {
            // User already logged in, redirect to role-appropriate dashboard
            if (in_array('ROLE_DOCTOR', $user->getRoles(), true)) {
                return $this->redirectToRoute('doctor_dashboard');
            }
            if (in_array('ROLE_PATIENT', $user->getRoles(), true)) {
                return $this->redirectToRoute('patient_dashboard');
            }
        }

        // Get the login error if there is one (wrong password, invalid email, etc.)
        $error = $authenticationUtils->getLastAuthenticationError();
        
        // Get last username entered by the user (to pre-fill the form)
        $lastUsername = $authenticationUtils->getLastUsername();

        // Render login form with any error messages
        return $this->render('security/login.html.twig', [
            'last_username' => $lastUsername, 
            'error' => $error
        ]);
    }

    /**
     * Logout the current user.
     * 
     * This method is intercepted by Symfony's security system (configured in security.yaml).
     * The actual logout logic is handled automatically:
     * - Session is destroyed
     * - User is redirected to login page (or route specified in security.yaml)
     * 
     * You never need to implement logic here - just define the route.
     * 
     * @return void
     * @throws \LogicException This exception is never actually thrown - it's just a placeholder
     */
    #[Route(path: '/logout', name: 'app_logout')]
    public function logout(): void
    {
        // This code is never executed - Symfony intercepts the request
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}
