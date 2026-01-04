# 🏥 CAREPOINT - COMPLETE PROJECT DOCUMENTATION
## PART 5: CONTROLLERS & ROUTING (Request Handlers)

---

## TABLE OF CONTENTS
1. **What is a Controller?**
2. **What is Routing?**
3. **Route Definition**
4. **Controller Directory Structure**
5. **All Routes in CarePoint**
6. **Patient Controllers**
7. **Doctor Controllers**
8. **Admin Controllers**
9. **HTTP Methods (GET, POST, PUT, DELETE)**
10. **Request & Response Objects**

---

## 1. WHAT IS A CONTROLLER?

### **Simple Definition**
A Controller is a **PHP class that handles HTTP requests**.

### **Real-Life Analogy**
```
Restaurant Analogy:
├─ URL/Request = Customer walks in
├─ Router = Host asks: "Table for 1?"
├─ Controller = Chef processes the order
│  ├─ Get ingredients (database)
│  ├─ Cook the meal (business logic)
│  └─ Plate the food (template)
└─ Response = Customer receives food

CarePoint Analogy:
├─ URL = Patient visits /patient/dashboard
├─ Router = Matches URL to controller method
├─ Controller = Handler class
│  ├─ Get data from database
│  ├─ Process business logic
│  └─ Render template
└─ Response = Patient sees dashboard
```

### **Controller Structure**
```php
<?php

namespace App\Controller;  // Namespace (folder location)

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PatientController extends AbstractController  // Inherits from AbstractController
{
    // Dependency injection (services passed in)
    public function __construct(
        private PatientRepository $patientRepository,
        private EntityManagerInterface $entityManager
    ) {
    }
    
    // HTTP Request Handler (Route method)
    #[Route('/patient', name: 'app_patient_dashboard', methods: ['GET'])]
    public function dashboard(): Response
    {
        // Get data
        $patients = $this->patientRepository->findAll();
        
        // Render template
        return $this->render('patient/dashboard.html.twig', [
            'patients' => $patients,
        ]);
    }
}
```

---

## 2. WHAT IS ROUTING?

### **Simple Definition**
Routing = **Matching URLs to controller methods**

### **How Routing Works**

```
User visits: http://localhost:8000/patient

         ↓

Router examines URL: "/patient"

         ↓

Router looks for matching route:
#[Route('/patient', name: 'app_patient_dashboard')]
               ↑
          MATCHES!

         ↓

Router calls: PatientController::dashboard()

         ↓

Controller executes and returns Response

         ↓

Browser displays page
```

### **Route Matching Rules**

```
URL:      /patient/dashboard
Route:    /patient
Match?    NO ✗ (exact match required unless wildcard)

URL:      /patient
Route:    /patient
Match?    YES ✓

URL:      /patient/5
Route:    /patient/{id}
Match?    YES ✓ (id = "5")

URL:      /patient/abc
Route:    /patient/{id}
Match?    NO ✗ (id must be numeric)

URL:      /patient/5
Route:    /patient/{id} where id = \d+
Match?    YES ✓ (regex matches)
```

---

## 3. ROUTE DEFINITION

### **Anatomy of a Route**

```php
#[Route(
    path: '/patient/dashboard',          // URL path
    name: 'patient_dashboard',           // Route name (internal reference)
    methods: ['GET'],                    // HTTP method(s)
    requirements: ['id' => '\\d+'],      // Regex constraints
)]
public function dashboard(int $id): Response  // Method name
{
    // Handler logic
}
```

### **Attributes Explained**

| Attribute | Purpose | Example |
|-----------|---------|---------|
| `path` | URL path | `/patient`, `/doctor/{id}` |
| `name` | Route identifier | `patient_dashboard` |
| `methods` | HTTP method(s) | `['GET']`, `['POST']`, `['GET', 'POST']` |
| `requirements` | Regex for params | `['id' => '\\d+']` (numeric only) |

### **Common Route Patterns**

```php
// Simple GET request
#[Route('/patient', name: 'patient_list', methods: ['GET'])]
public function list(): Response { }

// GET with ID parameter
#[Route('/patient/{id}', name: 'patient_show', requirements: ['id' => '\\d+'], methods: ['GET'])]
public function show(int $id): Response { }

// POST (form submission)
#[Route('/patient', name: 'patient_create', methods: ['POST'])]
public function create(Request $request): Response { }

// GET and POST (show form, then submit)
#[Route('/patient/{id}/edit', name: 'patient_edit', requirements: ['id' => '\\d+'], methods: ['GET', 'POST'])]
public function edit(int $id, Request $request): Response { }

// DELETE
#[Route('/patient/{id}', name: 'patient_delete', requirements: ['id' => '\\d+'], methods: ['DELETE'])]
public function delete(int $id): Response { }

// With slug (string parameter)
#[Route('/speciality/{slug}', name: 'speciality_show', requirements: ['slug' => '[a-z0-9\-]+'])]
public function show(string $slug): Response { }

// Multiple parameters
#[Route('/patient/{patientId}/appointment/{appointmentId}', 
    name: 'patient_appointment_show',
    requirements: ['patientId' => '\\d+', 'appointmentId' => '\\d+'],
    methods: ['GET']
)]
public function show(int $patientId, int $appointmentId): Response { }
```

### **Route Names (Why They Matter)**

Route names are used to **generate URLs** in templates:

```twig
{# In Twig template #}

{# Generate URL from route name #}
<a href="{{ path('patient_dashboard') }}">Dashboard</a>
{# Output: /patient (or whatever path is defined) #}

{# With parameters #}
<a href="{{ path('patient_show', { id: patient.id }) }}">View Patient</a>
{# Output: /patient/5 #}

{# This is better than hardcoding URLs! #}
{# If you change the route path, template still works #}
```

---

## 4. CONTROLLER DIRECTORY STRUCTURE

### **File Organization**

```
src/Controller/
│
├── AuthController.php                      # Login/Logout
├── HomeController.php                      # Homepage
├── RegistrationController.php              # User registration
├── PatientController.php                   # Patient CRUD (admin view)
├── DoctorController.php                    # Doctor CRUD (admin view)
├── ServiceController.php                   # Service CRUD
├── SpecialityController.php                # Speciality CRUD
│
├── 📁 Patient/                             # Patient-facing routes
│   ├── AppointmentController.php           # Booking flow
│   └── DashboardController.php             # Patient dashboard
│
└── 📁 Doctor/                              # Doctor-facing routes
    ├── AppointmentController.php           # Doctor's appointments
    ├── AvailabilityController.php          # Working hours
    ├── DashboardController.php             # Doctor dashboard
    └── ServiceController.php               # Doctor's services

Route Prefixes:
┌──────────────────────────────────┐
│ Admin (CRUD):                    │
│ /admin/patients                  │
│ /admin/doctors                   │
│ /admin/services                  │
│ /admin/specialities              │
│                                  │
│ Patient (Booking):               │
│ /patient/book-appointment        │
│ /patient/select-doctor/*         │
│ /patient/select-slot/*           │
│ /patient (dashboard)             │
│                                  │
│ Doctor (Management):             │
│ /doctor (dashboard)              │
│ /doctor/appointments             │
│ /doctor/availability             │
│ /doctor/services                 │
└──────────────────────────────────┘
```

---

## 5. COMPLETE ROUTE REFERENCE

### **Public Routes (No Login Required)**

```
GET     /                          HomeController::index()
GET     /register                  RegistrationController::register()
POST    /register                  RegistrationController::register()
GET     /register/select-role      RegistrationController::selectRole()
GET     /login                     AuthController::login()
POST    /login_check               AppCustomAuthenticator (automatic)
GET     /logout                    AuthController::logout()
```

### **Patient Routes (ROLE_PATIENT Required)**

#### **Patient Booking Flow**
```
GET     /patient/book-appointment
        → AppointmentController::selectSpeciality()
        → Show all specialities

GET     /patient/select-doctor/{slug}
        → AppointmentController::selectDoctor($slug)
        → Show doctors by speciality

GET     /patient/select-slot/{doctorId}
        → AppointmentController::selectSlot($doctorId)
        → Show available time slots

POST    /patient/select-service
        → AppointmentController::selectService()
        → Show medical services

POST    /patient/confirm-appointment
        → AppointmentController::confirm()
        → Create appointment in database

GET     /patient/select-service/{doctorId}/{slotId}
        → AppointmentController::selectServiceLegacy()
        → Redirect to selectService() (backward compatibility)
```

#### **Patient Dashboard**
```
GET     /patient
        → DashboardController::index()
        → Show patient dashboard with stats

GET     /patient/appointments
        → AppointmentController::list()
        → Show all patient's appointments

POST    /patient/appointments/{id}/cancel
        → AppointmentController::cancel()
        → Cancel appointment
```

### **Doctor Routes (ROLE_DOCTOR Required)**

#### **Doctor Dashboard**
```
GET     /doctor
        → DashboardController::index()
        → Show doctor dashboard with stats

GET     /doctor/appointments
        → AppointmentController::list()
        → Show all doctor's appointments

POST    /doctor/appointments/{id}/approve
        → AppointmentController::approve()
        → Doctor approves pending appointment

POST    /doctor/appointments/{id}/reject
        → AppointmentController::reject()
        → Doctor rejects appointment
```

#### **Doctor Availability**
```
GET     /doctor/availability
        → AvailabilityController::index()
        → List all availabilities

GET     /doctor/availability/new
        → AvailabilityController::new()
        → Show create availability form

POST    /doctor/availability/new
        → AvailabilityController::new()
        → Create availability

GET     /doctor/availability/{id}/edit
        → AvailabilityController::edit()
        → Show edit availability form

POST    /doctor/availability/{id}/edit
        → AvailabilityController::edit()
        → Update availability

POST    /doctor/availability/{id}/delete
        → AvailabilityController::delete()
        → Delete availability
```

#### **Doctor Services**
```
GET     /doctor/services
        → ServiceController::index()
        → List doctor's services

POST    /doctor/services
        → ServiceController::index()
        → Create new service

POST    /doctor/services/{id}/delete
        → ServiceController::delete()
        → Delete service

GET     /doctor/profile
        → ProfileController::edit()
        → Edit doctor profile
```

### **Admin Routes (For Future ROLE_ADMIN)**

```
GET     /admin/patients
        → PatientController::index()
        → List all patients

POST    /admin/patients
        → PatientController::new()
        → Create patient

GET     /admin/patients/{id}
        → PatientController::show()
        → View patient details

GET     /admin/patients/{id}/edit
        → PatientController::edit()
        → Edit patient

POST    /admin/patients/{id}
        → PatientController::delete()
        → Delete patient

(Similar for /admin/doctors, /admin/services, /admin/specialities)
```

---

## 6. PATIENT CONTROLLERS

### **Patient\AppointmentController.php**

**File:** `src/Controller/Patient/AppointmentController.php`

```php
#[Route('/patient')]
class AppointmentController extends AbstractController
{
    public function __construct(
        private SpecialityRepository $specialityRepository,
        private DoctorRepository $doctorRepository,
        private ServiceRepository $serviceRepository,
        private TimeSlotRepository $timeSlotRepository,
        private AppointmentRepository $appointmentRepository,
        private TimeSlotService $timeSlotService,
        private AppointmentService $appointmentService,
        private EntityManagerInterface $entityManager
    ) { }
    
    // STEP 1: Select speciality
    #[Route('/book-appointment', name: 'patient_book_appointment', methods: ['GET'])]
    public function selectSpeciality(): Response
    {
        $specialities = $this->specialityRepository->findBy([], ['name' => 'ASC']);
        return $this->render('patient/book_appointment/step1_speciality.html.twig', [
            'specialities' => $specialities,
        ]);
    }
    
    // STEP 2: Select doctor
    #[Route('/select-doctor/{specialitySlug}', name: 'patient_select_doctor', 
        requirements: ['specialitySlug' => '[A-Za-z0-9\-]+'], methods: ['GET'])]
    public function selectDoctor(string $specialitySlug): Response
    {
        $speciality = $this->findSpecialityBySlugOrId($specialitySlug);
        if (!$speciality) {
            $this->addFlash('error', 'Speciality not found');
            return $this->redirectToRoute('patient_book_appointment');
        }
        
        $doctors = $speciality->getDoctors()->toArray();
        return $this->render('patient/book_appointment/step2_doctor.html.twig', [
            'speciality' => $speciality,
            'doctors' => $doctors,
        ]);
    }
    
    // STEP 3: Select time slot
    #[Route('/select-slot/{doctorId}', name: 'patient_select_slot', 
        requirements: ['doctorId' => '\\d+'], methods: ['GET'])]
    public function selectSlot(int $doctorId): Response
    {
        $doctor = $this->doctorRepository->find($doctorId);
        if (!$doctor) {
            $this->addFlash('error', 'Doctor not found');
            return $this->redirectToRoute('patient_book_appointment');
        }
        
        $slots = $this->timeSlotService->getAvailableSlots($doctorId, 30, true);
        return $this->render('patient/book_appointment/step3_time_slot.html.twig', [
            'doctor' => $doctor,
            'slots' => $slots,
        ]);
    }
    
    // STEP 4: Select service
    #[Route('/select-service', name: 'patient_select_service', methods: ['POST'])]
    public function selectService(Request $request): Response
    {
        $doctorId = $request->request->getInt('doctor_id');
        $slotId = $request->request->getInt('slot_id');
        
        $doctor = $this->doctorRepository->find($doctorId);
        $slot = $this->timeSlotRepository->find($slotId);
        
        if (!$doctor || !$slot) {
            $this->addFlash('error', 'Doctor or slot not found');
            return $this->redirectToRoute('patient_book_appointment');
        }
        
        $services = $this->serviceRepository->findAll();
        return $this->render('patient/book_appointment/step4_confirm.html.twig', [
            'doctor' => $doctor,
            'slot' => $slot,
            'services' => $services,
        ]);
    }
    
    // STEP 5: Confirm booking
    #[Route('/confirm-appointment', name: 'patient_confirm_appointment', methods: ['POST'])]
    #[IsGranted('ROLE_PATIENT')]
    public function confirm(Request $request): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$user->getPatient()) {
            $this->addFlash('error', 'You need a patient account');
            return $this->redirectToRoute('patient_book_appointment');
        }
        
        $timeSlotId = $request->request->getInt('time_slot_id');
        $serviceId = $request->request->getInt('service_id');
        $doctorId = $request->request->getInt('doctor_id');
        
        // Validate
        $doctor = $this->doctorRepository->find($doctorId);
        $service = $this->serviceRepository->find($serviceId);
        $slot = $this->timeSlotRepository->find($timeSlotId);
        
        if (!$doctor || !$service || !$slot) {
            $this->addFlash('error', 'Missing booking information');
            return $this->redirectToRoute('patient_book_appointment');
        }
        
        // Create appointment
        $appointment = $this->appointmentService->bookAppointment(
            $user->getPatient(),
            $doctor,
            $service,
            $slot
        );
        
        if (!$appointment) {
            $this->addFlash('error', 'Unable to book appointment');
            return $this->redirectToRoute('patient_book_appointment');
        }
        
        $this->addFlash('success', 'Appointment booked successfully!');
        return $this->redirectToRoute('patient_dashboard');
    }
    
    // View appointments list
    #[Route('/appointments', name: 'patient_appointments', methods: ['GET'])]
    #[IsGranted('ROLE_PATIENT')]
    public function list(): Response
    {
        $user = $this->getUser();
        $appointments = $this->appointmentRepository->findByPatientId($user->getPatient()->getId());
        
        // Auto-convert past pending appointments to no-show
        foreach ($appointments as $appointment) {
            if ($appointment->getStatus() === 'pending') {
                $slot = $appointment->getTimeSlot();
                if ($slot && $slot->getStartTime() < new \DateTimeImmutable()) {
                    $appointment->setStatus('no-show');
                }
            }
        }
        $this->entityManager->flush();
        
        return $this->render('patient/my_appointments.html.twig', [
            'appointments' => $appointments,
        ]);
    }
}
```

### **Patient\DashboardController.php**

```php
#[Route('/patient')]
#[IsGranted('ROLE_PATIENT')]
class DashboardController extends AbstractController
{
    public function __construct(
        private AppointmentRepository $appointmentRepository
    ) { }
    
    #[Route('', name: 'patient_dashboard', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->getUser();
        $patient = $user->getPatient();
        
        // Get all appointments
        $allAppointments = $this->appointmentRepository->findByPatientId($patient->getId());
        
        // Calculate stats
        $total = count($allAppointments);
        $completed = count(array_filter($allAppointments, fn($a) => $a->getStatus() === 'completed'));
        $cancelled = count(array_filter($allAppointments, fn($a) => $a->getStatus() === 'cancelled'));
        
        // Upcoming: future appointments that are not completed/cancelled/pending/rejected
        $upcoming = count(array_filter($allAppointments, function($a) {
            $slot = $a->getTimeSlot();
            if (!$slot || $slot->getStartTime() < new \DateTimeImmutable()) {
                return false;
            }
            $status = $a->getStatus();
            return !in_array($status, ['completed', 'cancelled', 'pending', 'rejected']);
        }));
        
        return $this->render('patient/dashboard.html.twig', [
            'total' => $total,
            'upcoming' => $upcoming,
            'completed' => $completed,
            'cancelled' => $cancelled,
        ]);
    }
}
```

---

## 7. DOCTOR CONTROLLERS

### **Doctor\AppointmentController.php**

**File:** `src/Controller/Doctor/AppointmentController.php`

```php
#[Route('/doctor')]
#[IsGranted('ROLE_DOCTOR')]
class AppointmentController extends AbstractController
{
    public function __construct(
        private AppointmentRepository $appointmentRepository,
        private EntityManagerInterface $entityManager
    ) { }
    
    // View all doctor's appointments
    #[Route('/appointments', name: 'doctor_appointments', methods: ['GET'])]
    public function list(): Response
    {
        $user = $this->getUser();
        $doctor = $user->getDoctor();
        
        $appointments = $this->appointmentRepository
            ->createQueryBuilder('a')
            ->where('a.doctor = :doctor')
            ->setParameter('doctor', $doctor)
            ->orderBy('a.id', 'DESC')
            ->getQuery()
            ->getResult();
        
        return $this->render('doctor/appointments.html.twig', [
            'appointments' => $appointments,
        ]);
    }
    
    // Doctor approves appointment
    #[Route('/appointment/{id}/approve', name: 'doctor_approve_appointment', 
        requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function approve(Appointment $appointment): Response
    {
        $user = $this->getUser();
        $doctor = $user->getDoctor();
        
        // Verify it's this doctor's appointment
        if ($appointment->getDoctor()->getId() !== $doctor->getId()) {
            throw $this->createAccessDeniedException();
        }
        
        if ($appointment->getStatus() !== 'pending') {
            $this->addFlash('error', 'Only pending appointments can be approved');
            return $this->redirectToRoute('doctor_appointments');
        }
        
        $appointment->setStatus('confirmed');
        $this->entityManager->flush();
        
        $this->addFlash('success', 'Appointment approved');
        return $this->redirectToRoute('doctor_appointments');
    }
    
    // Doctor rejects appointment
    #[Route('/appointment/{id}/reject', name: 'doctor_reject_appointment', 
        requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function reject(Appointment $appointment): Response
    {
        $user = $this->getUser();
        $doctor = $user->getDoctor();
        
        if ($appointment->getDoctor()->getId() !== $doctor->getId()) {
            throw $this->createAccessDeniedException();
        }
        
        if ($appointment->getStatus() !== 'pending') {
            $this->addFlash('error', 'Only pending appointments can be rejected');
            return $this->redirectToRoute('doctor_appointments');
        }
        
        // Free up the time slot
        $appointment->setStatus('rejected');
        $slot = $appointment->getTimeSlot();
        if ($slot) {
            $slot->setIsBooked(false);
            $slot->setAppointment(null);
        }
        
        $this->entityManager->flush();
        
        $this->addFlash('success', 'Appointment rejected');
        return $this->redirectToRoute('doctor_appointments');
    }
}
```

### **Doctor\AvailabilityController.php**

**File:** `src/Controller/Doctor/AvailabilityController.php`

```php
#[Route('/doctor/availability')]
#[IsGranted('ROLE_DOCTOR')]
class AvailabilityController extends AbstractController
{
    public function __construct(
        private AvailabilityRepository $availabilityRepository,
        private EntityManagerInterface $entityManager,
        private AvailabilityService $availabilityService
    ) { }
    
    // List availabilities
    #[Route('', name: 'doctor_availability', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->getUser();
        $doctor = $user->getDoctor();
        
        $availabilities = $this->availabilityRepository->findBy(
            ['doctor' => $doctor],
            ['dayOfWeek' => 'ASC', 'startTime' => 'ASC']
        );
        
        return $this->render('doctor/availability.html.twig', [
            'availabilities' => $availabilities,
        ]);
    }
    
    // Create availability
    #[Route('/new', name: 'doctor_availability_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $user = $this->getUser();
        $doctor = $user->getDoctor();
        
        if ($request->isMethod('POST')) {
            $dayOfWeek = $request->request->get('dayOfWeek');
            $startTime = \DateTimeImmutable::createFromFormat('H:i', $request->request->get('startTime'));
            $endTime = \DateTimeImmutable::createFromFormat('H:i', $request->request->get('endTime'));
            
            if (!$dayOfWeek || !$startTime || !$endTime) {
                $this->addFlash('error', 'All fields required');
                return $this->redirectToRoute('doctor_availability_new');
            }
            
            // Create availability
            $availability = $this->availabilityService->createAvailability(
                $doctor,
                $dayOfWeek,
                $startTime,
                $endTime
            );
            
            // Generate time slots
            $this->availabilityService->generateTimeSlots($availability->getId());
            
            $this->addFlash('success', 'Availability created and slots generated');
            return $this->redirectToRoute('doctor_availability');
        }
        
        return $this->render('doctor/availability_new.html.twig');
    }
    
    // Delete availability
    #[Route('/{id}/delete', name: 'doctor_availability_delete', 
        requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function delete(Availability $availability): Response
    {
        $user = $this->getUser();
        $doctor = $user->getDoctor();
        
        if ($availability->getDoctor()->getId() !== $doctor->getId()) {
            throw $this->createAccessDeniedException();
        }
        
        $this->entityManager->remove($availability);
        $this->entityManager->flush();
        
        $this->addFlash('success', 'Availability deleted');
        return $this->redirectToRoute('doctor_availability');
    }
}
```

---

## 8. HTTP METHODS EXPLAINED

### **GET Request**
- **Purpose**: Retrieve data (no side effects)
- **URL Parameters**: In URL (visible)
- **Body**: Empty
- **Usage**: View pages, retrieve data

```php
// Example
#[Route('/patient/{id}', methods: ['GET'])]
public function show(int $id): Response
{
    // Get patient data from database
    // Display in template
    // Safe to bookmark/share URL
}
```

```html
<!-- Link generates GET request -->
<a href="/patient/5">View Patient</a>
```

### **POST Request**
- **Purpose**: Submit data (creates/modifies data)
- **URL Parameters**: In request body (hidden)
- **Body**: Form data
- **Usage**: Submit forms, create records

```php
// Example
#[Route('/patient', methods: ['POST'])]
public function create(Request $request): Response
{
    $name = $request->request->get('name');  // Get from form
    $email = $request->request->get('email');
    
    // Create new patient in database
    // Redirect to success page
    // NOT safe to bookmark
}
```

```html
<!-- Form generates POST request -->
<form method="POST" action="/patient">
    <input type="text" name="name">
    <input type="email" name="email">
    <button type="submit">Create</button>
</form>
```

### **GET vs POST**

| Aspect | GET | POST |
|--------|-----|------|
| **Purpose** | Retrieve data | Submit data |
| **Data Location** | URL | Request body |
| **Visibility** | Visible in URL | Hidden |
| **Bookmarkable** | Yes | No |
| **Caching** | Yes | No |
| **Safety** | Safe (no side effects) | Unsafe (modifies data) |

### **PUT Request**
- **Purpose**: Update entire resource
- **Usage**: Replace complete object

```php
#[Route('/patient/{id}', methods: ['PUT'])]
public function update(int $id, Request $request): Response
{
    // Replace entire patient record
}
```

### **DELETE Request**
- **Purpose**: Delete resource
- **Usage**: Remove from database

```php
#[Route('/patient/{id}', methods: ['DELETE'])]
public function delete(int $id): Response
{
    // Remove patient from database
}
```

---

## 9. REQUEST & RESPONSE OBJECTS

### **Request Object**

The `Request` object contains all HTTP request data:

```php
public function handle(Request $request): Response
{
    // URL parameters
    $id = $request->get('id');                        // GET or POST
    $id = $request->query->get('id');                 // GET only
    $id = $request->request->getInt('id');            // POST only
    
    // Headers
    $userAgent = $request->headers->get('User-Agent');
    $contentType = $request->headers->get('Content-Type');
    
    // Method
    $method = $request->getMethod();                  // GET, POST, etc.
    
    // Check method
    if ($request->isMethod('POST')) { }
    if ($request->isMethodSafe()) { }                 // GET, HEAD, OPTIONS
    
    // Body (raw)
    $content = $request->getContent();
    
    // Files
    $file = $request->files->get('upload');
    
    // Session
    $session = $request->getSession();
    $sessionValue = $session->get('key');
}
```

### **Response Object**

The `Response` object is what's sent back to browser:

```php
public function example(): Response
{
    // Render template
    return $this->render('template.html.twig', ['var' => $value]);
    
    // Return JSON
    return $this->json(['status' => 'success']);
    
    // Return plain text
    return new Response('Hello World');
    
    // Redirect
    return $this->redirectToRoute('route_name');
    
    // File download
    return $this->file('path/to/file');
    
    // With custom headers
    $response = new Response('Content');
    $response->headers->set('X-Custom-Header', 'value');
    return $response;
    
    // With status code
    return new Response('Not Found', Response::HTTP_NOT_FOUND);  // 404
    
    // Redirect with status
    return $this->redirectToRoute('home', [], Response::HTTP_MOVED_PERMANENTLY);  // 301
}
```

### **Common Status Codes**

```
200 OK                  - Request successful
201 Created             - Resource created
204 No Content          - Success but no content
301 Moved Permanently   - Permanent redirect
302 Found               - Temporary redirect
304 Not Modified        - Cached content valid
400 Bad Request         - Invalid request
401 Unauthorized        - Authentication required
403 Forbidden           - Access denied
404 Not Found           - Resource not found
500 Internal Error      - Server error
```

---

## 10. DEPENDENCY INJECTION

### **What is Dependency Injection?**

Dependency Injection = **Passing required services into controller constructor**

### **Without Dependency Injection (Bad)**
```php
class PatientController extends AbstractController
{
    public function list(): Response
    {
        // Create dependency inside method (tightly coupled)
        $patientRepository = new PatientRepository();  // WRONG!
        $patients = $patientRepository->findAll();
        
        return $this->render('patient/list.html.twig', [
            'patients' => $patients,
        ]);
    }
}
```

**Problems:**
- Hard to test (can't mock repository)
- Tightly coupled
- Doesn't follow Symfony conventions

### **With Dependency Injection (Good)**
```php
class PatientController extends AbstractController
{
    // Declare dependencies in constructor
    public function __construct(
        private PatientRepository $patientRepository,        // Injected!
        private EntityManagerInterface $entityManager,       // Injected!
        private AppointmentService $appointmentService       // Injected!
    ) {
    }
    
    public function list(): Response
    {
        // Use injected repository
        $patients = $this->patientRepository->findAll();
        
        return $this->render('patient/list.html.twig', [
            'patients' => $patients,
        ]);
    }
}
```

**Benefits:**
- Easy to test (inject mock objects)
- Loose coupling
- Symfony automatically provides services
- Clean code

### **How Symfony Injects Dependencies**

```
1. You type-hint constructor parameter:
   private PatientRepository $patientRepository

2. Symfony reads type-hint

3. Symfony finds service in container:
   Services = All available classes/services

4. Symfony creates instance and passes to constructor

5. You can use injected service in methods:
   $this->patientRepository->findAll()
```

---

## END OF PART 5
**Next Step:** Open `COMPLETE_PROJECT_GUIDE_6_TWIG_TEMPLATES.md`
