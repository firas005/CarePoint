<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Simple auth placeholder controller.
 * Real authentication is handled by Symfony Security (see SecurityController & security.yaml).
 */
#[Route('/auth')]
class AuthController extends AbstractController
{
    /** Placeholder login route (not used in production) */
    #[Route('/login', name: 'auth_login', methods: ['GET'])]
    public function login(): Response
    {
        return new Response('Auth placeholder: implement login flow.');
    }

    /** Placeholder logout route (Symfony firewall intercepts real logout) */
    #[Route('/logout', name: 'auth_logout', methods: ['POST'])]
    public function logout(): Response
    {
        // Symfony handles logout via firewall; this is a placeholder to satisfy routing.
        return new Response('Auth placeholder: implement logout in security.yaml.');
    }
}
