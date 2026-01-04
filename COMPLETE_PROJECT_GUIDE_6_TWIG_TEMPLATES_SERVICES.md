# 🏥 CAREPOINT - COMPLETE PROJECT DOCUMENTATION
## PART 6: TWIG TEMPLATES & SERVICES (Frontend & Business Logic)

---

## TABLE OF CONTENTS
1. **What is Twig?**
2. **Twig Syntax Basics**
3. **CarePoint Template Structure**
4. **Template Examples**
5. **Template Inheritance**
6. **Services Layer (Business Logic)**
7. **Repositories (Database Access)**
8. **Common Patterns**

---

## 1. WHAT IS TWIG?

### **Simple Definition**
Twig is a **Template Engine** that generates HTML from dynamic data.

### **Without Template Engine (PHP)**
```php
<?php
$name = "John";
$age = 28;
?>
<p>Hello <?php echo $name ?>, you are <?php echo $age ?> years old</p>
```

### **With Template Engine (Twig)**
```twig
<p>Hello {{ name }}, you are {{ age }} years old</p>
```

**Twig is cleaner, safer, and more powerful!**

### **What Twig Does**
```
Controller (PHP)          Template (Twig)           Browser (HTML)
                                  
$data = [                                           <p>Hello John,
  'name' => 'John',       <p>Hello {{ name }}       you are 28
  'age' => 28             you are {{ age }}         years old</p>
]                         years old</p>

render('template', $data) → Twig processes → HTML output
```

---

## 2. TWIG SYNTAX BASICS

### **3 Main Syntax Types**

#### **{{ }} - Output/Variables**
```twig
{{ variable }}
{{ user.name }}
{{ user.getEmail() }}
{{ array['key'] }}
{{ array.0 }}
{{ 'Hello World' }}
{{ 42 }}
{{ true }}
{{ null }}
```

#### **{% %} - Logic (If, Loop, etc.)**
```twig
{% if condition %}
    Show this
{% elseif other %}
    Show that
{% else %}
    Show default
{% endif %}

{% for item in items %}
    {{ item }}
{% endfor %}

{% set variable = 'value' %}

{% include 'partial.html.twig' %}
```

#### **{# #} - Comments (Hidden)**
```twig
{# This comment won't show in HTML #}
{{ variable }}  {# Inline comment #}
```

### **Common Filters (Modify Data)**

```twig
{# String filters #}
{{ text|upper }}              {# UPPERCASE #}
{{ text|lower }}              {# lowercase #}
{{ text|capitalize }}         {# Capitalize #}
{{ text|reverse }}            {# desrever #}
{{ text|length }}             {# 5 #}

{# Number filters #}
{{ 3.14159|round(2) }}        {# 3.14 #}
{{ number|abs }}              {# Absolute value #}

{# Array filters #}
{{ items|join(', ') }}        {# Join with comma #}
{{ items|length }}            {# Count items #}
{{ items|first }}             {# First item #}
{{ items|last }}              {# Last item #}
{{ items|sort }}              {# Sort array #}

{# Date filters #}
{{ date|date('Y-m-d') }}      {# Format date #}
{{ date|date('H:i') }}        {# Format time #}

{# HTML filters #}
{{ html|escape }}             {# Escape HTML #}
{{ html|raw }}                {# Don't escape (use carefully!) #}

{# Chaining filters #}
{{ text|lower|capitalize }}   {# Chain multiple filters #}
```

### **If/Else Logic**

```twig
{% if age >= 18 %}
    <p>You are an adult</p>
{% elseif age >= 13 %}
    <p>You are a teenager</p>
{% else %}
    <p>You are a child</p>
{% endif %}

{# Multiple conditions #}
{% if user and user.isActive %}
    <p>User is active</p>
{% endif %}

{# Ternary (shorthand if) #}
{{ user.isActive ? 'Active' : 'Inactive' }}

{# Null coalescing #}
{{ user.name ?? 'Unknown' }}
```

### **For Loops**

```twig
{# Simple loop #}
{% for user in users %}
    <p>{{ user.name }}</p>
{% endfor %}

{# With index #}
{% for user in users %}
    <p>#{{ loop.index }}: {{ user.name }}</p>
{% endfor %}

{# Loop object properties #}
{% for item in items %}
    {{ loop.index }}        {# 1, 2, 3... #}
    {{ loop.revindex }}     {# 3, 2, 1... #}
    {{ loop.first }}        {# true only first iteration #}
    {{ loop.last }}         {# true only last iteration #}
    {{ loop.length }}       {# Total count #}
{% endfor %}

{# Empty check #}
{% if users is empty %}
    <p>No users found</p>
{% endif %}

{# With else #}
{% for user in users %}
    <p>{{ user.name }}</p>
{% else %}
    <p>No users available</p>
{% endfor %}
```

### **Setting Variables**

```twig
{% set name = 'John' %}
{% set age = 28 %}
{% set items = [1, 2, 3] %}
{% set person = { name: 'John', age: 28 } %}

{{ name }}    {# John #}
{{ person.name }}  {# John #}
```

---

## 3. CAREPOINT TEMPLATE STRUCTURE

### **Directory Layout**

```
templates/
│
├── base.html.twig                      # Master layout
│
├── 📁 patient/                         # Patient pages
│   ├── dashboard.html.twig
│   ├── my_appointments.html.twig
│   ├── doctors.html.twig
│   └── 📁 book_appointment/
│       ├── step1_speciality.html.twig
│       ├── step2_doctor.html.twig
│       ├── step3_time_slot.html.twig
│       └── step4_confirm.html.twig
│
├── 📁 doctor/                          # Doctor pages
│   ├── dashboard.html.twig
│   ├── appointments.html.twig
│   ├── availability.html.twig
│   └── profile.html.twig
│
├── 📁 registration/                    # Registration pages
│   ├── register.html.twig
│   ├── select_role.html.twig
│   ├── complete_doctor.html.twig
│   └── complete_patient.html.twig
│
├── 📁 security/                        # Login pages
│   └── login.html.twig
│
└── 📁 home/                            # Public pages
    ├── index.html.twig
    └── about.html.twig
```

---

## 4. TEMPLATE EXAMPLES

### **Example 1: List Page (Loop)**

**File:** `templates/patient/list.html.twig`

```twig
{% extends "base.html.twig" %}

{% block title %}All Patients{% endblock %}

{% block content %}
<h1>Patients</h1>

{% if patients is empty %}
    <p>No patients found</p>
{% else %}
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Age</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            {% for patient in patients %}
                <tr>
                    <td>{{ patient.user.firstName }} {{ patient.user.lastName }}</td>
                    <td>{{ patient.user.email }}</td>
                    <td>{{ patient.age }}</td>
                    <td>
                        <a href="{{ path('patient_show', { id: patient.id }) }}">
                            View
                        </a>
                        <a href="{{ path('patient_edit', { id: patient.id }) }}">
                            Edit
                        </a>
                    </td>
                </tr>
            {% endfor %}
        </tbody>
    </table>
{% endif %}
{% endblock %}
```

**Breakdown:**
1. **Extends base**: Inherits layout
2. **Set title block**
3. **Check if empty**: Show message or table
4. **Loop through data**: Create table rows
5. **Generate URLs**: `path()` function creates links
6. **Display variables**: `{{ }}` syntax

### **Example 2: Dashboard (Multiple Data)**

**File:** `templates/patient/dashboard.html.twig`

```twig
{% extends "base.html.twig" %}

{% block title %}Dashboard{% endblock %}

{% block content %}
<h1>Patient Dashboard</h1>

<!-- Stats Cards -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-value">{{ total }}</div>
        <div class="stat-label">Total Appointments</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-value">{{ upcoming }}</div>
        <div class="stat-label">Upcoming</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-value">{{ completed }}</div>
        <div class="stat-label">Completed</div>
    </div>
    
    <div class="stat-card">
        <div class="stat-value">{{ cancelled }}</div>
        <div class="stat-label">Cancelled</div>
    </div>
</div>

<!-- Quick Actions -->
<div class="actions">
    <a href="{{ path('patient_book_appointment') }}" class="btn btn-primary">
        Book Appointment
    </a>
    <a href="{{ path('patient_appointments') }}" class="btn btn-secondary">
        View All Appointments
    </a>
</div>
{% endblock %}
```

**Breakdown:**
1. **Display stats**: Show numbers in cards
2. **Buttons**: Links to important actions
3. **CSS classes**: For styling

### **Example 3: Form (User Input)**

**File:** `templates/registration/complete_patient.html.twig`

```twig
{% extends "base.html.twig" %}

{% block title %}Complete Patient Profile{% endblock %}

{% block content %}
<h1>Complete Your Patient Profile</h1>

<form method="POST" action="{{ path('app_register_complete_patient') }}">
    <!-- Age Field -->
    <div class="form-group">
        <label for="age">Age:</label>
        <input 
            type="number" 
            id="age" 
            name="age" 
            required 
            min="1" 
            max="150"
            placeholder="Enter your age"
        >
    </div>
    
    <!-- Gender Field -->
    <div class="form-group">
        <label for="gender">Gender:</label>
        <select id="gender" name="gender" required>
            <option value="">Select Gender</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
        </select>
    </div>
    
    <!-- Submit Button -->
    <button type="submit" class="btn btn-primary">
        Complete Registration
    </button>
</form>

{# Display validation errors #}
{% if form_errors %}
    <div class="alert alert-error">
        {% for error in form_errors %}
            <p>{{ error.message }}</p>
        {% endfor %}
    </div>
{% endif %}
{% endblock %}
```

**Breakdown:**
1. **Form element**: POST to controller
2. **Input fields**: name attribute matches controller
3. **Validation**: required, min, max
4. **Submit button**: Form submission
5. **Error display**: Show validation errors

### **Example 4: Conditional Display**

**File:** `templates/patient/my_appointments.html.twig`

```twig
{% extends "base.html.twig" %}

{% block title %}My Appointments{% endblock %}

{% block content %}
<h1>My Appointments</h1>

{% if appointments is empty %}
    <p>You have no appointments</p>
    <a href="{{ path('patient_book_appointment') }}" class="btn">
        Book Your First Appointment
    </a>
{% else %}
    <div class="appointments-list">
        {% for appointment in appointments %}
            <div class="appointment-card">
                <h3>Dr. {{ appointment.doctor.user.firstName }}</h3>
                
                <p>
                    <strong>Date:</strong> 
                    {{ appointment.timeSlot.startTime|date('l, M d') }}
                </p>
                
                <p>
                    <strong>Time:</strong> 
                    {{ appointment.timeSlot.startTime|date('H:i') }}
                </p>
                
                <p>
                    <strong>Service:</strong> 
                    {{ appointment.service.name }} (${{ appointment.service.price }})
                </p>
                
                <!-- Status badge with conditional color -->
                <p>
                    {% if appointment.status == 'pending' %}
                        <span class="badge badge-warning">Pending Approval</span>
                    {% elseif appointment.status == 'confirmed' %}
                        <span class="badge badge-success">Confirmed</span>
                    {% elseif appointment.status == 'completed' %}
                        <span class="badge badge-primary">Completed</span>
                    {% elseif appointment.status == 'cancelled' %}
                        <span class="badge badge-danger">Cancelled</span>
                    {% endif %}
                </p>
                
                <!-- Action buttons -->
                {% if appointment.status == 'pending' or appointment.status == 'confirmed' %}
                    <form method="POST" action="{{ path('patient_cancel_appointment', { id: appointment.id }) }}">
                        <button type="submit" class="btn btn-danger">Cancel</button>
                    </form>
                {% endif %}
            </div>
        {% endfor %}
    </div>
{% endif %}
{% endblock %}
```

**Breakdown:**
1. **Check if empty**: No appointments message
2. **Loop appointments**: Create card for each
3. **Conditional colors**: Different badge colors for statuses
4. **Date/Time formatting**: `|date()` filter
5. **Conditional buttons**: Show cancel only if allowed

---

## 5. TEMPLATE INHERITANCE

### **Base Template (Master Layout)**

**File:** `templates/base.html.twig`

```twig
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{% block title %}CarePoint{% endblock %}</title>
    
    {# Import CSS #}
    {% block stylesheets %}
        <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    {% endblock %}
</head>
<body>
    {# Navigation #}
    <nav class="navbar">
        <div class="container">
            <a href="{{ path('home') }}" class="logo">CarePoint</a>
            
            <div class="nav-right">
                {% if is_granted('ROLE_USER') %}
                    {# User is logged in #}
                    <span>Welcome, {{ app.user.firstName }}</span>
                    
                    {% if is_granted('ROLE_PATIENT') %}
                        <a href="{{ path('patient_dashboard') }}">Dashboard</a>
                    {% elseif is_granted('ROLE_DOCTOR') %}
                        <a href="{{ path('doctor_dashboard') }}">Dashboard</a>
                    {% endif %}
                    
                    <a href="{{ path('app_logout') }}">Logout</a>
                {% else %}
                    {# User not logged in #}
                    <a href="{{ path('app_login') }}">Login</a>
                    <a href="{{ path('app_register') }}">Register</a>
                {% endif %}
            </div>
        </div>
    </nav>
    
    {# Flash messages #}
    {% for label, messages in app.flashes %}
        <div class="alert alert-{{ label }}">
            {% for message in messages %}
                <p>{{ message }}</p>
            {% endfor %}
        </div>
    {% endfor %}
    
    {# Main content (filled by child templates) #}
    <main class="container">
        {% block content %}
        {% endblock %}
    </main>
    
    {# Footer #}
    <footer>
        <p>&copy; 2024 CarePoint - Medical Appointment System</p>
    </footer>
    
    {# Import JavaScript #}
    {% block javascripts %}
        <script src="{{ asset('js/app.js') }}"></script>
    {% endblock %}
</body>
</html>
```

### **Child Template (Extends Base)**

**File:** `templates/patient/dashboard.html.twig`

```twig
{% extends "base.html.twig" %}

{# Override title block #}
{% block title %}Patient Dashboard - CarePoint{% endblock %}

{# Override content block #}
{% block content %}
<h1>Welcome, {{ app.user.firstName }}!</h1>
<p>Manage your appointments here.</p>
{% endblock %}

{# Optional: Add more JavaScript #}
{% block javascripts %}
    {{ parent() }}  {# Include parent's JavaScript #}
    <script src="{{ asset('js/dashboard.js') }}"></script>
{% endblock %}
```

### **How Inheritance Works**

```
Base Template (skeleton)
├── Head
├── Navigation
├── Main Content {% block content %}{% endblock %}
├── Footer
└── Scripts

Child Template (fills skeleton)
├── Extends base.html.twig
├── Title: "Patient Dashboard - CarePoint"
└── Content: Dashboard HTML

Result:
└── Complete HTML page with:
    ├── Navigation from base
    ├── Custom title from child
    ├── Custom content from child
    └── Footer from base
```

---

## 6. SERVICES LAYER (Business Logic)

### **What is a Service?**

A Service is a **PHP class with reusable business logic**.

**Services should NOT:**
- Be controllers (handle requests)
- Access HTTP requests directly
- Be repositories (access database)

**Services SHOULD:**
- Contain business logic
- Be reusable across controllers
- Be testable

### **Appointment Service**

**File:** `src/Service/AppointmentService.php`

```php
<?php

namespace App\Service;

use App\Entity\Appointment;
use App\Entity\Doctor;
use App\Entity\Patient;
use App\Entity\Service as MedicalService;
use App\Entity\TimeSlot;
use App\Repository\AppointmentRepository;
use Doctrine\ORM\EntityManagerInterface;

class AppointmentService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private AppointmentRepository $appointmentRepository
    ) {
    }

    /**
     * Book an appointment for a patient with a doctor
     * 
     * Validation:
     * 1. Is time slot available (not booked)?
     * 2. Does slot belong to the doctor?
     * 3. Does patient already have appointment same day?
     * 
     * @return Appointment|null (null if booking failed)
     */
    public function bookAppointment(
        Patient $patient,
        Doctor $doctor,
        MedicalService $service,
        TimeSlot $slot
    ): ?Appointment
    {
        // VALIDATION 1: Is slot booked?
        if ($slot->isBooked()) {
            return null;
        }
        
        // VALIDATION 2: Does slot belong to this doctor?
        if ($slot->getAvailability()?->getDoctor()?->getId() !== $doctor->getId()) {
            return null;
        }
        
        // VALIDATION 3: Patient already has appointment same day?
        $slotDate = $slot->getStartTime();
        $existingAppointment = $this->appointmentRepository
            ->createQueryBuilder('a')
            ->leftJoin('a.timeSlot', 't')
            ->andWhere('a.patient = :patient')
            ->andWhere('a.doctor = :doctor')
            ->andWhere('DATE(t.startTime) = DATE(:slotDate)')
            ->andWhere('a.status NOT IN (:statuses)')
            ->setParameter('patient', $patient)
            ->setParameter('doctor', $doctor)
            ->setParameter('slotDate', $slotDate)
            ->setParameter('statuses', ['cancelled', 'rejected'])
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
        
        if ($existingAppointment) {
            return null;
        }
        
        // All validations passed! Create appointment
        $appointment = new Appointment();
        $appointment->setPatient($patient);
        $appointment->setDoctor($doctor);
        $appointment->setService($service);
        $appointment->setTimeSlot($slot);
        $appointment->setStatus('pending');
        
        // Mark slot as booked
        $slot->setIsBooked(true);
        $slot->setAppointment($appointment);
        
        // Persist and flush
        $this->entityManager->persist($appointment);
        $this->entityManager->flush();
        
        return $appointment;
    }

    /**
     * Cancel an appointment
     */
    public function cancelAppointment(int $appointmentId): bool
    {
        $appointment = $this->appointmentRepository->find($appointmentId);
        if (!$appointment) {
            return false;
        }
        
        $appointment->setStatus('cancelled');
        $slot = $appointment->getTimeSlot();
        if ($slot) {
            $slot->setIsBooked(false);
        }
        
        $this->entityManager->flush();
        return true;
    }
}
```

### **Availability Service**

**File:** `src/Service/AvailabilityService.php`

```php
<?php

namespace App\Service;

use App\Entity\Availability;
use App\Entity\Doctor;
use App\Entity\TimeSlot;
use App\Repository\AvailabilityRepository;
use App\Repository\TimeSlotRepository;
use Doctrine\ORM\EntityManagerInterface;

class AvailabilityService
{
    public function __construct(
        private AvailabilityRepository $availabilityRepository,
        private TimeSlotRepository $timeSlotRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Create availability for a doctor
     * Example: Doctor works Monday 9:00 AM - 5:00 PM
     */
    public function createAvailability(
        Doctor $doctor,
        string $dayOfWeek,
        \DateTimeImmutable $start,
        \DateTimeImmutable $end
    ): Availability
    {
        $availability = new Availability();
        $availability->setDoctor($doctor);
        $availability->setDayOfWeek($dayOfWeek);
        $availability->setStartTime($start);
        $availability->setEndTime($end);
        
        $this->entityManager->persist($availability);
        $this->entityManager->flush();
        
        return $availability;
    }

    /**
     * Generate 30-minute time slots for next 7 days
     * 
     * Example:
     * Availability: Monday 9:00-17:00
     * Generated slots:
     * - 09:00-09:30
     * - 09:30-10:00
     * - 10:00-10:30
     * - ... (continues until 17:00)
     * 
     * (For all upcoming Mondays in next 7 days)
     */
    public function generateTimeSlots(int $availabilityId, int $days = 7, int $slotMinutes = 30): array
    {
        $availability = $this->availabilityRepository->find($availabilityId);
        if (!$availability) {
            return [];
        }
        
        $created = [];
        $today = new \DateTimeImmutable('today');
        $targetDayName = strtolower($availability->getDayOfWeek());
        
        // Remove existing future slots (prevent duplicates)
        $this->timeSlotRepository->createQueryBuilder('t')
            ->delete()
            ->andWhere('t.availability = :availability')
            ->andWhere('t.startTime >= :today')
            ->setParameter('availability', $availability)
            ->setParameter('today', $today)
            ->getQuery()
            ->execute();
        
        // Generate slots for each matching day in next N days
        for ($i = 0; $i < $days; $i++) {
            $currentDay = $today->modify("+{$i} day");
            
            // Does this day match the target day of week?
            if (strtolower($currentDay->format('l')) !== $targetDayName) {
                continue;
            }
            
            // Create slots for this day
            $dayDate = $currentDay->format('Y-m-d');
            $windowStart = new \DateTimeImmutable(
                $dayDate . ' ' . $availability->getStartTime()->format('H:i')
            );
            $windowEnd = new \DateTimeImmutable(
                $dayDate . ' ' . $availability->getEndTime()->format('H:i')
            );
            
            // Create 30-minute slots from start to end
            $cursor = $windowStart;
            while ($cursor < $windowEnd) {
                $endCursor = $cursor->modify("+{$slotMinutes} minutes");
                if ($endCursor > $windowEnd) {
                    break;
                }
                
                $slot = new TimeSlot();
                $slot->setAvailability($availability);
                $slot->setStartTime($cursor);
                $slot->setEndTime($endCursor);
                $slot->setIsBooked(false);
                
                $this->entityManager->persist($slot);
                $created[] = $slot;
                
                $cursor = $endCursor;
            }
        }
        
        $this->entityManager->flush();
        return $created;
    }
}
```

---

## 7. REPOSITORIES (Database Access)

### **What is a Repository?**

A Repository is a **Database Query Class**.

**Instead of writing SQL**, repositories provide PHP methods:

```php
// Instead of:
$sql = "SELECT * FROM doctor WHERE id = 1";
$result = mysqli_query($connection, $sql);

// You use:
$doctor = $doctorRepository->find(1);
```

### **Example: Appointment Repository**

**File:** `src/Repository/AppointmentRepository.php`

```php
<?php

namespace App\Repository;

use App\Entity\Appointment;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class AppointmentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Appointment::class);
    }

    /**
     * Find all appointments for a patient
     */
    public function findByPatientId(int $patientId): array
    {
        return $this->findBy(['patient' => $patientId]);
    }

    /**
     * Find pending appointments for a doctor
     */
    public function findPendingByDoctor($doctor): array
    {
        return $this->findBy([
            'doctor' => $doctor,
            'status' => 'pending'
        ]);
    }

    /**
     * Complex query: Find future appointments for doctor
     */
    public function findUpcomingByDoctor($doctor): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.timeSlot', 't')
            ->where('a.doctor = :doctor')
            ->andWhere('t.startTime >= :now')
            ->andWhere('a.status NOT IN (:statuses)')
            ->setParameter('doctor', $doctor)
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('statuses', ['completed', 'cancelled', 'rejected'])
            ->orderBy('t.startTime', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
```

### **Query Methods**

#### **Simple Methods**
```php
// Find by primary key
$doctor = $doctorRepository->find(1);

// Find one by field
$user = $userRepository->findOneBy(['email' => 'john@example.com']);

// Find all
$doctors = $doctorRepository->findAll();

// Find by field
$patients = $patientRepository->findBy(['gender' => 'Male']);

// Count
$count = $appointmentRepository->count(['status' => 'pending']);
```

#### **Query Builder (Complex Queries)**
```php
$query = $repository->createQueryBuilder('a')  // 'a' = alias
    ->where('a.status = :status')
    ->andWhere('a.doctor = :doctor')
    ->setParameter('status', 'pending')
    ->setParameter('doctor', $doctor)
    ->orderBy('a.id', 'DESC')
    ->getQuery()
    ->getResult();
```

---

## 8. COMMON PATTERNS

### **Pattern 1: List Page**

```php
// Controller
#[Route('/appointments', name: 'appointments_list')]
public function list(AppointmentRepository $repo): Response
{
    $appointments = $repo->findAll();
    return $this->render('appointments/list.html.twig', [
        'appointments' => $appointments,
    ]);
}

// Template
{% for appointment in appointments %}
    <div class="appointment-card">
        {{ appointment.doctor.user.firstName }}
        {{ appointment.timeSlot.startTime|date('M d') }}
    </div>
{% endfor %}
```

### **Pattern 2: Show Page (Single Item)**

```php
// Controller
#[Route('/appointment/{id}', name: 'appointment_show')]
public function show(Appointment $appointment): Response
{
    // Appointment auto-loaded by Symfony (ParamConverter)
    return $this->render('appointments/show.html.twig', [
        'appointment' => $appointment,
    ]);
}

// Template
<h1>Appointment Details</h1>
<p>Doctor: {{ appointment.doctor.user.firstName }}</p>
<p>Date: {{ appointment.timeSlot.startTime|date('Y-m-d H:i') }}</p>
<p>Status: {{ appointment.status }}</p>
```

### **Pattern 3: Create Page (Form)**

```php
// Controller
#[Route('/appointment/new', name: 'appointment_new', methods: ['GET', 'POST'])]
public function new(Request $request): Response
{
    if ($request->isMethod('POST')) {
        // Get form data
        $data = $request->request->all();
        
        // Create entity
        $appointment = new Appointment();
        // ... set properties ...
        
        // Save
        $this->entityManager->persist($appointment);
        $this->entityManager->flush();
        
        return $this->redirectToRoute('appointment_show', ['id' => $appointment->getId()]);
    }
    
    return $this->render('appointments/new.html.twig');
}

// Template
<form method="POST">
    <input type="text" name="title" required>
    <textarea name="description"></textarea>
    <button type="submit">Create</button>
</form>
```

### **Pattern 4: Update Page**

```php
// Controller
#[Route('/appointment/{id}/edit', name: 'appointment_edit', methods: ['GET', 'POST'])]
public function edit(Appointment $appointment, Request $request): Response
{
    if ($request->isMethod('POST')) {
        // Update properties
        $appointment->setStatus($request->request->get('status'));
        
        // Save
        $this->entityManager->flush();
        
        return $this->redirectToRoute('appointment_show', ['id' => $appointment->getId()]);
    }
    
    return $this->render('appointments/edit.html.twig', [
        'appointment' => $appointment,
    ]);
}
```

### **Pattern 5: Delete Action**

```php
// Controller
#[Route('/appointment/{id}', name: 'appointment_delete', methods: ['DELETE'])]
public function delete(Appointment $appointment): Response
{
    $this->entityManager->remove($appointment);
    $this->entityManager->flush();
    
    return $this->redirectToRoute('appointments_list');
}

// Template (button)
<form method="POST" action="{{ path('appointment_delete', { id: appointment.id }) }}">
    <input type="hidden" name="_method" value="DELETE">
    <button type="submit">Delete</button>
</form>
```

---

## 9. FLASHES & MESSAGES

### **Flash Messages**

Flash messages are **temporary notifications** shown to user.

```php
// Set flash message in controller
$this->addFlash('success', 'Appointment booked successfully!');
$this->addFlash('error', 'Something went wrong');
$this->addFlash('warning', 'Please review before submitting');

// Redirect (flash persists across redirect)
return $this->redirectToRoute('home');

// Display in template
{% for label, messages in app.flashes %}
    <div class="alert alert-{{ label }}">
        {% for message in messages %}
            {{ message }}
        {% endfor %}
    </div>
{% endfor %}
```

**Flash Types:**
- `success` - Green badge
- `error` - Red badge
- `warning` - Yellow badge
- `info` - Blue badge

---

## 10. ACCESSING CURRENT USER IN TWIG

```twig
{# Get current user #}
{{ app.user }}  {# User object #}

{# Get user properties #}
{{ app.user.email }}
{{ app.user.firstName }}
{{ app.user.lastName }}

{# Check if logged in #}
{% if app.user %}
    Hello {{ app.user.firstName }}!
{% else %}
    <a href="{{ path('app_login') }}">Login</a>
{% endif %}

{# Check role #}
{% if is_granted('ROLE_DOCTOR') %}
    <a href="{{ path('doctor_dashboard') }}">Doctor Dashboard</a>
{% endif %}

{# Check if granted #}
{{ is_granted('ROLE_PATIENT') ? 'Yes' : 'No' }}
```

---

## END OF PART 6 (FINAL)

## 📚 COMPLETE CAREPOINT DOCUMENTATION SUMMARY

You now have 6 comprehensive guides covering:

1. **PART 1: Introduction & Setup** - Project overview, installation, MVC architecture
2. **PART 2: Database & Entities** - All 8 database entities, relationships, schema
3. **PART 3: Authentication & Registration** - User login, 2-step registration, roles, security
4. **PART 4: Appointment Booking** - 5-step booking flow, appointment lifecycle, status management
5. **PART 5: Controllers & Routing** - How controllers work, all routes, HTTP methods, requests/responses
6. **PART 6: Twig Templates & Services** - Template syntax, template inheritance, business logic services

---

## 🎯 QUICK START COMMANDS

```bash
# Installation
composer install
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate

# Development
symfony server:start

# Database
php bin/console debug:router          # View all routes
php bin/console doctrine:database:drop --force

# Cache
php bin/console cache:clear

# Testing
php bin/phpunit
```

---

## 📍 KEY FILES TO REMEMBER

| Purpose | File |
|---------|------|
| **Database Setup** | `.env.local` |
| **Security Rules** | `config/packages/security.yaml` |
| **Routes** | `src/Controller/*.php` |
| **Database Models** | `src/Entity/*.php` |
| **Business Logic** | `src/Service/*.php` |
| **Queries** | `src/Repository/*.php` |
| **HTML Pages** | `templates/*.html.twig` |
| **Styling** | `assets/styles/app.css` |

---

## 🎓 PRESENTATION TALKING POINTS

When presenting to your teacher:

1. **Architecture**: "We use Symfony MVC pattern with separate concerns"
2. **Database**: "8 entities with proper relationships (1-1, 1-M, M-M)"
3. **Authentication**: "Custom authenticator with bcrypt password hashing"
4. **Booking Flow**: "5-step wizard with validation at each step"
5. **Services**: "Business logic separated from controllers for reusability"
6. **Security**: "Role-based access control, CSRF protection, SQL injection prevention"
7. **UI**: "Responsive Twig templates with Bootstrap styling"

---

## 🔗 RELATIONSHIPS SUMMARY

```
User (1) ←→ (1) Patient/Doctor
    ↓
Patient/Doctor (1) ←→ (M) Appointment
    ↓
Appointment (1) ←→ (1) TimeSlot
    ↓
TimeSlot (M) ←→ (1) Availability
    ↓
Availability (M) ←→ (1) Doctor
    ↓
Doctor (M) ←→ (M) Speciality
    ↓
Appointment (M) ←→ (1) Service
```

---

**You now have EVERYTHING needed to understand, present, and defend the CarePoint project!**

**Good luck with your presentation! 🎉**

