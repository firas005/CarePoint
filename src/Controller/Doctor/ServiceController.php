<?php

namespace App\Controller\Doctor;

use App\Entity\Service;
use App\Repository\ServiceRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Doctor-facing service management.
 * Doctors can add/remove services they offer (name, price, description).
 */
#[Route('/doctor/services')]
#[IsGranted('ROLE_DOCTOR')]
class ServiceController extends AbstractController
{
    public function __construct(private ServiceRepository $serviceRepository)
    {
    }

    #[Route('', name: 'doctor_services', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User) {
            throw $this->createAccessDeniedException();
        }

        if ($request->isMethod('POST')) {
            $name = $request->request->get('name');
            $price = $request->request->get('price');
            $description = $request->request->get('description');

            if (!$name || !$price) {
                $this->addFlash('error', 'Name and price are required.');
                return $this->redirectToRoute('doctor_services');
            }

            $service = new Service();
            $service->setName($name);
            $service->setPrice((float)$price);
            $service->setDescription($description);

            $this->serviceRepository->save($service, true);
            $this->addFlash('success', "Service '{$name}' added successfully.");

            return $this->redirectToRoute('doctor_services');
        }

        // Get all services
        $services = $this->serviceRepository->findBy([], ['name' => 'ASC']);

        return $this->render('doctor/services.html.twig', [
            'services' => $services,
        ]);
    }

    #[Route('/{id}/delete', name: 'doctor_service_delete', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function delete(int $id): Response
    {
        $service = $this->serviceRepository->find($id);

        if (!$service) {
            throw $this->createNotFoundException('Service not found.');
        }

        $user = $this->getUser();
        if (!$user instanceof \App\Entity\User || $service->getDoctor() !== $user->getDoctor()) {
            throw $this->createAccessDeniedException('Cannot delete another doctor\'s service.');
        }

        $this->serviceRepository->remove($service, true);
        $this->addFlash('success', "Service '{$service->getName()}' deleted successfully.");

        return $this->redirectToRoute('doctor_services');
    }
}

