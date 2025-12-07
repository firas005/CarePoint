<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/auth')]
class AuthController extends AbstractController
{
    #[Route('/login', name: 'auth_login', methods: ['GET'])]
    public function login(): Response
    {
        return new Response('Auth placeholder: implement login flow.');
    }

    #[Route('/logout', name: 'auth_logout', methods: ['POST'])]
    public function logout(): Response
    {
        // Symfony handles logout via firewall; this is a placeholder to satisfy routing.
        return new Response('Auth placeholder: implement logout in security.yaml.');
    }
}
