# 🏥 CAREPOINT - COMPLETE PROJECT DOCUMENTATION
## PART 4: APPOINTMENT BOOKING WORKFLOW (Step-by-Step)

---

## TABLE OF CONTENTS
1. **Booking Overview**
2. **5-Step Booking Flow**
3. **Step 1: Select Speciality**
4. **Step 2: Select Doctor**
5. **Step 3: Select Time Slot**
6. **Step 4: Select Service**
7. **Step 5: Confirm Booking**
8. **Appointment Status Management**
9. **Services Layer (Business Logic)**

---

## 1. BOOKING OVERVIEW

### **What is an Appointment?**
An appointment is a **scheduled meeting** between:
- **Patient** (person needing medical care)
- **Doctor** (medical professional)
- **Specific Time** (30-minute slot)
- **Medical Service** (type of consultation/procedure)

### **Real-Life Example**
```
Patient: "I want to see a cardiologist for a consultation"
         ↓
Step 1: Choose speciality → Cardiology
         ↓
Step 2: Choose doctor → Dr. Smith (Cardiologist)
         ↓
Step 3: Choose time → Monday 2:00 PM
         ↓
Step 4: Choose service → General Consultation ($50)
         ↓
Step 5: Confirm booking
         ↓
Result: Appointment created, status = "pending" (waiting for doctor approval)
```

### **Key Players**

| Role | Responsibility |
|------|-----------------|
| **Patient** | Books appointments, selects doctor/time/service |
| **Doctor** | Approves/rejects appointments, sets availability |
| **System** | Manages time slots, prevents double-booking |

---

## 2. 5-STEP BOOKING FLOW DIAGRAM

```
START: Patient clicks "Book Appointment"
│
├─── STEP 1: Select Speciality ───────────────────────┐
│    GET /patient/book-appointment                    │
│    ├─ Show all specialities                         │
│    ├─ Patient clicks speciality (e.g., Cardiology)  │
│    └─ Submit form                                   │
│                                                      │
├─── STEP 2: Select Doctor ──────────────────────────┤
│    GET /patient/select-doctor/cardiology            │
│    ├─ Show doctors with selected speciality         │
│    ├─ Patient clicks doctor (e.g., Dr. Smith)       │
│    └─ Submit form                                   │
│                                                      │
├─── STEP 3: Select Time Slot ──────────────────────┤
│    GET /patient/select-slot/2 (doctor_id=2)         │
│    ├─ Show calendar of available slots              │
│    ├─ Patient clicks time (e.g., Monday 2:00 PM)    │
│    └─ Submit via JavaScript form (POST)             │
│                                                      │
├─── STEP 4: Select Service ───────────────────────┤
│    POST /patient/select-service                     │
│    ├─ Show all medical services                     │
│    ├─ Patient selects service (e.g., Consultation)  │
│    └─ Submit form                                   │
│                                                      │
├─── STEP 5: Confirm Booking ──────────────────────┤
│    POST /patient/confirm-appointment                │
│    ├─ Display summary (doctor, time, service)       │
│    ├─ Patient clicks "Book"                         │
│    ├─ System checks:                                │
│    │  ├─ Is slot still available? (not booked)      │
│    │  ├─ Does patient have another appt same day?   │
│    │  └─ All data valid?                            │
│    └─ Create Appointment record                     │
│                                                      │
└─── END: Appointment created ────────────────────────┘
     Redirect to /patient
     Status = "pending" (waiting for doctor approval)
```

---

## 3. STEP 1: SELECT SPECIALITY

### **What Happens**
Patient sees list of all medical specialities and chooses one.

### **Route**
```
GET /patient/book-appointment
```

### **Controller Code**

**File:** `src/Controller/Patient/AppointmentController.php`

```php
#[Route('/book-appointment', name: 'patient_book_appointment', methods: ['GET'])]
public function selectSpeciality(): Response
{
    // Get all specialities from database
    $specialities = $this->specialityRepository->findBy([], ['name' => 'ASC']);
    
    // Render template with specialities list
    return $this->render('patient/book_appointment/step1_speciality.html.twig', [
        'specialities' => $specialities,
    ]);
}
```

**What the code does:**
1. Query database: Get all specialities, sorted A-Z
2. Pass to template: `$specialities` variable
3. Render Twig template

### **Template Code**

**File:** `templates/patient/book_appointment/step1_speciality.html.twig`

```twig
{% extends "base.html.twig" %}

{% block content %}
<h1>Step 1: Select Medical Speciality</h1>

<div class="speciality-grid">
    {% for speciality in specialities %}
        <div class="speciality-card">
            <h3>{{ speciality.name }}</h3>
            <p>{{ speciality.description }}</p>
            
            <!-- Link to step 2 with speciality slug -->
            <a href="{{ path('patient_select_doctor', { specialitySlug: speciality.getSlug() }) }}" 
               class="btn btn-primary">
                View Doctors
            </a>
        </div>
    {% endfor %}
</div>
{% endblock %}
```

**Template breakdown:**
- Loop through each speciality
- Display: name, description
- Create link to Step 2 with speciality slug (clean URL)

### **Example Data**
```
Database Query Result:
┌─────────────────────────────────┐
│ Speciality ID | Name            │
├─────────────────────────────────┤
│ 1             | Cardiology      │
│ 2             | Dermatology     │
│ 3             | Neurology       │
│ 4             | Orthopedics     │
└─────────────────────────────────┘

HTML Output:
┌──────────────────────┐
│ Cardiology           │
│ [View Doctors] ───┐  │
└──────────────────────┘  → Clicks → Step 2
```

---

## 4. STEP 2: SELECT DOCTOR

### **What Happens**
Patient sees all doctors with the selected speciality and chooses one.

### **Route**
```
GET /patient/select-doctor/{specialitySlug}

Example:
GET /patient/select-doctor/cardiology
GET /patient/select-doctor/dermatology
```

### **Controller Code**

**File:** `src/Controller/Patient/AppointmentController.php`

```php
#[Route('/select-doctor/{specialitySlug}', 
    name: 'patient_select_doctor', 
    requirements: ['specialitySlug' => '[A-Za-z0-9\-]+'],
    methods: ['GET'])]
public function selectDoctor(string $specialitySlug): Response
{
    // Convert slug to speciality object
    $speciality = $this->findSpecialityBySlugOrId($specialitySlug);
    
    if (!$speciality) {
        $this->addFlash('error', 'Speciality not found');
        return $this->redirectToRoute('patient_book_appointment');
    }
    
    // Get doctors with this speciality
    $doctors = $speciality->getDoctors()->toArray();
    
    // Render template
    return $this->render('patient/book_appointment/step2_doctor.html.twig', [
        'speciality' => $speciality,
        'doctors' => $doctors,
    ]);
}

// Helper method: Convert slug to speciality
private function findSpecialityBySlugOrId(string $value)
{
    // Try slug match first
    $all = $this->specialityRepository->findAll();
    foreach ($all as $spec) {
        if ($this->slugify((string) $spec->getName()) === strtolower($value)) {
            return $spec;
        }
    }
    
    // Fallback: numeric ID for old URLs
    if (ctype_digit($value)) {
        return $this->specialityRepository->find((int) $value);
    }
    
    return null;
}
```

**What the code does:**
1. Take slug from URL (e.g., "cardiology")
2. Convert slug to Speciality object
3. Get all doctors linked to that speciality
4. Pass to template

### **Template Code**

**File:** `templates/patient/book_appointment/step2_doctor.html.twig`

```twig
{% extends "base.html.twig" %}

{% block content %}
<h1>Step 2: Select Doctor - {{ speciality.name }}</h1>

<p>Choose a {{ speciality.name }} doctor:</p>

<div class="doctors-grid">
    {% if doctors is empty %}
        <p>No doctors available for this speciality</p>
    {% else %}
        {% for doctor in doctors %}
            <div class="doctor-card">
                <!-- Doctor info -->
                <h3>
                    Dr. {{ doctor.user.firstName }} {{ doctor.user.lastName }}
                </h3>
                
                <!-- Description (truncated to 3 lines) -->
                <p class="description">
                    {{ doctor.description }}
                </p>
                
                <!-- Specialities pills -->
                <div class="specialities">
                    {% for spec in doctor.specialities %}
                        <span class="pill">{{ spec.name }}</span>
                    {% endfor %}
                </div>
                
                <!-- Button to select this doctor -->
                <a href="{{ path('patient_select_slot', { doctorId: doctor.id }) }}" 
                   class="btn btn-primary">
                    View Available Slots
                </a>
            </div>
        {% endfor %}
    {% endif %}
</div>
{% endblock %}
```

### **Example Data**
```
Selected Speciality: Cardiology (ID: 1)

Doctors with Cardiology:
┌─────────────────────────────────────┐
│ Doctor ID | Name         | User ID  │
├─────────────────────────────────────┤
│ 1         | Dr. Smith    | 5        │
│ 2         | Dr. Johnson  | 6        │
│ 3         | Dr. Williams | 7        │
└─────────────────────────────────────┘

HTML Output:
┌──────────────────┐
│ Dr. Smith        │
│ Cardiologist     │
│[View Slots]  ───┐│
└──────────────────┘  → Clicks → Step 3
```

---

## 5. STEP 3: SELECT TIME SLOT

### **What Happens**
Patient sees a calendar of available 30-minute time slots for selected doctor and chooses one.

### **Route**
```
GET /patient/select-slot/{doctorId}

Example:
GET /patient/select-slot/1 (for doctor with ID 1)
```

### **Controller Code**

**File:** `src/Controller/Patient/AppointmentController.php`

```php
#[Route('/select-slot/{doctorId}', 
    name: 'patient_select_slot', 
    requirements: ['doctorId' => '\\d+'],
    methods: ['GET'])]
public function selectSlot(int $doctorId): Response
{
    // Get doctor from database
    $doctor = $this->doctorRepository->find($doctorId);
    if (!$doctor) {
        $this->addFlash('error', 'Doctor not found');
        return $this->redirectToRoute('patient_book_appointment');
    }
    
    // Get available slots for this doctor (next 30 days)
    // Includes booked slots for display purposes
    $slots = $this->timeSlotService->getAvailableSlots($doctorId, 30, true);
    
    // Render template
    return $this->render('patient/book_appointment/step3_time_slot.html.twig', [
        'doctor' => $doctor,
        'slots' => $slots,
    ]);
}
```

**What the code does:**
1. Get doctor by ID
2. Call TimeSlotService to fetch slots (all slots for next 30 days)
3. Pass to template (includes both available and booked slots)

### **TimeSlotService Code**

**File:** `src/Service/TimeSlotService.php`

```php
public function getAvailableSlots(int $doctorId, int $days = 30, bool $includeBooked = false): array
{
    $now = new \DateTimeImmutable();
    $end = $now->modify("+{$days} days");
    
    // Build query
    $qb = $this->timeSlotRepository
        ->createQueryBuilder('t')
        ->innerJoin('t.availability', 'a')      // Join with availability
        ->innerJoin('a.doctor', 'd')             // Join with doctor
        ->andWhere('d.id = :doctorId')          // Filter by doctor
        ->andWhere('t.startTime >= :now')       // Only future slots
        ->andWhere('t.startTime < :end')        // Within next N days
        ->setParameter('doctorId', $doctorId)
        ->setParameter('now', $now)
        ->setParameter('end', $end)
        ->orderBy('t.startTime', 'ASC');
    
    // Optionally exclude booked slots
    if (!$includeBooked) {
        $qb->andWhere('t.isBooked = false');
    }
    
    // Clear unit of work and fetch
    $this->entityManager->clear();
    return $qb->getQuery()->getResult();
}
```

**What the code does:**
1. Query all time slots for doctor
2. Filter: only future slots (t.startTime >= now)
3. Filter: within next N days
4. Order by start time (earliest first)
5. Optionally exclude booked slots
6. Return array of TimeSlot objects

### **Template Code (IMPORTANT!)**

**File:** `templates/patient/book_appointment/step3_time_slot.html.twig`

```twig
{% extends "base.html.twig" %}

{% block content %}
<h1>Step 3: Select Time Slot - Dr. {{ doctor.user.firstName }}</h1>

<!-- Group slots by day -->
{% set slotsByDay = {} %}
{% for slot in slots %}
    {% set dayKey = slot.startTime.format('Y-m-d') %}
    {% if not slotsByDay[dayKey] %}
        {% set slotsByDay = slotsByDay|merge({ (dayKey): [] }) %}
    {% endif %}
    {% set slotsByDay = slotsByDay|merge({ (dayKey): slotsByDay[dayKey]|merge([slot]) }) %}
{% endfor %}

<!-- Display days -->
<div class="days-container">
    {% for dayKey, daySlots in slotsByDay %}
        <div class="day-section">
            <h3>{{ dayKey|date('l, M d') }}</h3>
            
            <div class="slots-grid">
                {% for slot in daySlots %}
                    <!-- Hidden form for each slot -->
                    <form 
                        class="slot-form" 
                        method="POST" 
                        action="{{ path('patient_select_service') }}"
                        style="display: none;"
                        id="slot-form-{{ slot.id }}"
                    >
                        <!-- Hidden fields (invisible in form) -->
                        <input type="hidden" name="doctor_id" value="{{ doctor.id }}">
                        <input type="hidden" name="slot_id" value="{{ slot.id }}">
                    </form>
                    
                    <!-- Visible button for slot -->
                    {% if slot.booked %}
                        <!-- Booked slot (disabled) -->
                        <button 
                            type="button" 
                            class="slot-btn slot-booked" 
                            disabled
                            title="This slot is already booked"
                        >
                            {{ slot.startTime.format('H:i') }}
                            <br>BOOKED
                        </button>
                    {% else %}
                        <!-- Available slot (clickable) -->
                        <button 
                            type="button" 
                            class="slot-btn slot-available" 
                            onclick="document.getElementById('slot-form-{{ slot.id }}').submit();"
                        >
                            {{ slot.startTime.format('H:i') }}
                            <br>AVAILABLE
                        </button>
                    {% endif %}
                {% endfor %}
            </div>
        </div>
    {% endfor %}
</div>

<!-- CSS Styling -->
<style>
.slot-btn {
    padding: 15px;
    margin: 5px;
    border: 2px solid #ccc;
    background: white;
    cursor: pointer;
    border-radius: 8px;
    transition: all 0.3s;
}

.slot-available {
    border-color: #4CAF50;
    color: #4CAF50;
}

.slot-available:hover {
    background: #4CAF50;
    color: white;
}

.slot-booked {
    background: #f0f0f0;
    color: #999;
    cursor: not-allowed;
}

.slot-booked:disabled {
    opacity: 0.5;
}
</style>
{% endblock %}
```

**Template breakdown:**
1. **Group slots by day**: Organize slots into calendar view
2. **For each day**: Show date (Monday, Jan 15)
3. **For each slot**: 
   - If booked → Show as gray/disabled button
   - If available → Show as green/clickable button
4. **Hidden form**: Each slot has a hidden form with:
   - `doctor_id` (which doctor)
   - `slot_id` (which 30-min slot)
5. **JavaScript**: `onclick="form.submit()"` submits POST to Step 4

### **Example Data**
```
Doctor: Dr. Smith (ID: 1)
Available Slots (Next 7 days):

2024-01-15 (Monday):
├─ 09:00-09:30 ✓ Available
├─ 09:30-10:00 ✓ Available
├─ 10:00-10:30 ✗ Booked (John's appointment)
└─ 10:30-11:00 ✓ Available

2024-01-16 (Tuesday):
├─ 09:00-09:30 ✓ Available
├─ 09:30-10:00 ✗ Booked (Sarah's appointment)
└─ 10:00-10:30 ✓ Available

HTML Display:
┌─────────────────────┐
│ Monday, Jan 15      │
├─────────────────────┤
│ [09:00] [09:30]     │ ← User clicks slot
│ [BOOKED] [10:30]    │
└─────────────────────┘
          ↓
    Submits hidden form with:
    doctor_id=1, slot_id=127
```

---

## 6. STEP 4: SELECT SERVICE

### **What Happens**
System receives slot selection and shows patient all medical services. Patient chooses which service they want.

### **Route**
```
POST /patient/select-service

(Form data in body, not URL)
```

### **Controller Code**

**File:** `src/Controller/Patient/AppointmentController.php`

```php
#[Route('/select-service', name: 'patient_select_service', methods: ['POST'])]
public function selectService(Request $request): Response
{
    // Get hidden form data from previous step
    $doctorId = $request->request->getInt('doctor_id');
    $slotId = $request->request->getInt('slot_id');
    
    // Validate data exists in database
    $doctor = $this->doctorRepository->find($doctorId);
    $slot = $this->timeSlotRepository->find($slotId);
    
    if (!$doctor || !$slot) {
        $this->addFlash('error', 'Doctor or slot not found');
        return $this->redirectToRoute('patient_book_appointment');
    }
    
    // Get all services
    $services = $this->serviceRepository->findAll();
    
    // Render template with slot and services
    return $this->render('patient/book_appointment/step4_confirm.html.twig', [
        'doctor' => $doctor,
        'slot' => $slot,
        'services' => $services,
    ]);
}
```

**What the code does:**
1. Extract `doctor_id` and `slot_id` from POST form
2. Validate both exist in database
3. Get all services
4. Pass all to template (display summary + service selection)

### **Template Code**

**File:** `templates/patient/book_appointment/step4_confirm.html.twig`

```twig
{% extends "base.html.twig" %}

{% block content %}
<h1>Step 4: Select Medical Service</h1>

<!-- Appointment Summary -->
<div class="summary-box">
    <h3>Your Appointment Summary:</h3>
    <ul>
        <li><strong>Doctor:</strong> Dr. {{ doctor.user.firstName }} {{ doctor.user.lastName }}</li>
        <li><strong>Date & Time:</strong> {{ slot.startTime.format('l, M d \\a\\t H:i') }}</li>
        <li><strong>Duration:</strong> 30 minutes</li>
    </ul>
</div>

<!-- Service Selection Form -->
<h3>Select Medical Service:</h3>

<form method="POST" action="{{ path('patient_confirm_appointment') }}">
    <!-- Hidden fields (slot and doctor data) -->
    <input type="hidden" name="time_slot_id" value="{{ slot.id }}">
    <input type="hidden" name="doctor_id" value="{{ doctor.id }}">
    
    <!-- Service selection -->
    <div class="services-list">
        {% for service in services %}
            <div class="service-option">
                <input 
                    type="radio" 
                    name="service_id" 
                    value="{{ service.id }}" 
                    id="service_{{ service.id }}"
                    required
                >
                <label for="service_{{ service.id }}">
                    <strong>{{ service.name }}</strong>
                    <span class="price">${{ service.price }}</span>
                    {% if service.description %}
                        <p>{{ service.description }}</p>
                    {% endif %}
                </label>
            </div>
        {% endfor %}
    </div>
    
    <!-- Submit button -->
    <button type="submit" class="btn btn-primary">
        Continue to Confirmation
    </button>
</form>
{% endblock %}
```

**Template breakdown:**
1. **Display summary**: Doctor name, time, date
2. **Service options**: Radio buttons for each service
3. **Hidden fields**: `time_slot_id`, `doctor_id` passed to next step
4. **User selects**: Which service they want

### **Example Data**
```
Doctor: Dr. Smith
Selected Slot: Monday 2:00 PM - 2:30 PM

Services Available:
┌──────────────────────────────┐
│ Service 1: General Consultation │
│ Price: $50                   │
│ Description: Initial visit   │
├──────────────────────────────┤
│ Service 2: Blood Test        │
│ Price: $25                   │
│ Description: Lab work        │
├──────────────────────────────┤
│ Service 3: Surgery           │
│ Price: $500                  │
│ Description: Surgical proc   │
└──────────────────────────────┘

User selects: General Consultation ($50)
              ↓
          Continue
```

---

## 7. STEP 5: CONFIRM BOOKING

### **What Happens**
System receives service selection and creates the appointment in database.

### **Route**
```
POST /patient/confirm-appointment
```

### **Controller Code**

**File:** `src/Controller/Patient/AppointmentController.php`

```php
#[Route('/confirm-appointment', name: 'patient_confirm_appointment', methods: ['POST'])]
#[IsGranted('ROLE_PATIENT')]  // Only patients can book
public function confirm(Request $request): Response
{
    // Get current user (from session)
    $user = $this->getUser();
    if (!$user instanceof User || !$user->getPatient()) {
        $this->addFlash('error', 'You need a patient account');
        return $this->redirectToRoute('patient_book_appointment');
    }
    
    // Extract form data (from step 4)
    $timeSlotId = $request->request->getInt('time_slot_id');
    $serviceId = $request->request->getInt('service_id');
    $doctorId = $request->request->getInt('doctor_id');
    
    // Validate all data
    $doctor = $this->doctorRepository->find($doctorId);
    $service = $this->serviceRepository->find($serviceId);
    $slot = $this->timeSlotRepository->find($timeSlotId);
    
    if (!$doctor || !$service || !$slot) {
        $this->addFlash('error', 'Missing booking information');
        return $this->redirectToRoute('patient_book_appointment');
    }
    
    // Use service to create appointment
    // (This handles all business logic and checks)
    $appointment = $this->appointmentService->bookAppointment(
        $user->getPatient(),
        $doctor,
        $service,
        $slot
    );
    
    if (!$appointment) {
        // Check if patient already has appointment same day
        $slotDate = $slot->getStartTime()->format('Y-m-d');
        $existingAppointment = $this->appointmentRepository
            ->createQueryBuilder('a')
            ->leftJoin('a.timeSlot', 't')
            ->andWhere('a.patient = :patient')
            ->andWhere('a.doctor = :doctor')
            ->andWhere('DATE(t.startTime) = :date')
            ->andWhere('a.status NOT IN (:statuses)')
            ->setParameter('patient', $user->getPatient())
            ->setParameter('doctor', $doctor)
            ->setParameter('date', $slotDate)
            ->setParameter('statuses', ['cancelled', 'rejected'])
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
        
        if ($existingAppointment) {
            $this->addFlash('error', 'You already have an appointment with this doctor that day');
        } else {
            $this->addFlash('error', 'Unable to book. Slot may no longer be available');
        }
        
        return $this->redirectToRoute('patient_book_appointment');
    }
    
    // Success!
    $this->addFlash('success', 'Appointment booked successfully! Waiting for doctor approval.');
    return $this->redirectToRoute('patient_dashboard');
}
```

**What the code does:**
1. **Get current patient** from session
2. **Extract form data** (doctor, slot, service IDs)
3. **Validate** all exist in database
4. **Call AppointmentService** to create appointment
5. **Error handling**:
   - Check if patient already has appointment same day
   - Check if slot is still available
6. **Success**: Redirect to patient dashboard

### **AppointmentService Code**

**File:** `src/Service/AppointmentService.php`

```php
public function bookAppointment(
    Patient $patient, 
    Doctor $doctor, 
    MedicalService $service, 
    TimeSlot $slot
): ?Appointment
{
    // VALIDATION 1: Is slot already booked?
    if ($slot->isBooked()) {
        return null;  // Slot no longer available
    }
    
    // VALIDATION 2: Does slot belong to this doctor?
    if ($slot->getAvailability()?->getDoctor()?->getId() !== $doctor->getId()) {
        return null;  // Slot is for different doctor
    }
    
    // VALIDATION 3: Patient already has appt with this doctor same day?
    $slotDate = $slot->getStartTime();
    $startOfDay = (clone $slotDate)->setTime(0, 0, 0);
    $endOfDay = (clone $slotDate)->setTime(23, 59, 59);
    
    $existingAppointment = $this->appointmentRepository
        ->createQueryBuilder('a')
        ->leftJoin('a.timeSlot', 't')
        ->andWhere('a.patient = :patient')
        ->andWhere('a.doctor = :doctor')
        ->andWhere('t.startTime BETWEEN :startOfDay AND :endOfDay')
        ->andWhere('a.status NOT IN (:statuses)')
        ->setParameter('patient', $patient)
        ->setParameter('doctor', $doctor)
        ->setParameter('startOfDay', $startOfDay)
        ->setParameter('endOfDay', $endOfDay)
        ->setParameter('statuses', ['cancelled', 'rejected'])
        ->setMaxResults(1)
        ->getQuery()
        ->getOneOrNullResult();
    
    if ($existingAppointment) {
        return null;  // Patient already booked with this doctor today
    }
    
    // All validations passed! Create appointment
    $appointment = new Appointment();
    $appointment->setPatient($patient);
    $appointment->setDoctor($doctor);
    $appointment->setService($service);
    $appointment->setTimeSlot($slot);
    $appointment->setStatus('pending');  // Waiting for doctor approval
    
    // Mark slot as booked
    $slot->setIsBooked(true);
    $slot->setAppointment($appointment);
    
    // Save to database
    $this->entityManager->persist($appointment);
    $this->entityManager->flush();
    
    return $appointment;  // Success!
}
```

**What the code does:**
1. **Validation checks** (4 critical checks)
2. **Create Appointment object**
3. **Mark TimeSlot as booked**
4. **Save to database**
5. **Return appointment** (success) or null (failure)

### **Final Summary Page**

Patient sees:
```
┌─────────────────────────────────────┐
│ Appointment Booked Successfully!    │
├─────────────────────────────────────┤
│                                     │
│ Doctor:    Dr. Smith                │
│ Speciality: Cardiology              │
│ Date:      Monday, January 15       │
│ Time:      2:00 PM - 2:30 PM        │
│ Service:   General Consultation     │
│ Price:     $50                      │
│ Status:    PENDING (awaiting        │
│            doctor approval)         │
│                                     │
│ [View My Appointments]              │
│ [Book Another]                      │
└─────────────────────────────────────┘
```

---

## 8. APPOINTMENT STATUS MANAGEMENT

### **Status Lifecycle**

```
PENDING
  (Patient booked, waiting for doctor)
  │
  ├─ Doctor clicks "Approve"
  │  └─→ CONFIRMED
  │     (Doctor agreed to appointment)
  │     │
  │     └─→ COMPLETED
  │        (Appointment happened)
  │
  └─ Doctor clicks "Reject"
     └─→ REJECTED
        (Doctor declined)

OR

PENDING
  └─ Patient cancels
     └─→ CANCELLED
        (Patient changed mind)

OR

PENDING/CONFIRMED
  └─ System auto-converts past pending
     └─→ NO-SHOW
        (Patient didn't show up)
```

### **Status Values**

| Status | Meaning | Who Can Change |
|--------|---------|----------------|
| `pending` | Waiting for doctor approval | Doctor (approve/reject) |
| `confirmed` | Doctor approved | System (→ completed) |
| `completed` | Appointment finished | System (auto) |
| `cancelled` | Patient cancelled | Patient, System |
| `rejected` | Doctor rejected | Doctor |
| `no-show` | Patient didn't show | System (auto) |

### **Doctor Approving Appointment**

```php
// File: src/Controller/Doctor/AppointmentController.php

#[Route('/appointment/{id}/approve', name: 'doctor_approve_appointment', methods: ['POST'])]
public function approve(Appointment $appointment): Response
{
    if ($appointment->getStatus() !== 'pending') {
        throw new BadRequestException('Can only approve pending appointments');
    }
    
    // Change status to confirmed
    $appointment->setStatus('confirmed');
    $this->entityManager->flush();
    
    $this->addFlash('success', 'Appointment approved');
    return $this->redirectToRoute('doctor_appointments');
}
```

---

## 9. COMPLETE BOOKING EXAMPLE (STEP-BY-STEP)

### **Real User Journey**

```
PATIENT: John (ID: 1)
DOCTOR: Dr. Smith (ID: 2) - Cardiologist
SLOT: Monday 2:00 PM (ID: 127)
SERVICE: General Consultation (ID: 3) - $50

────────────────────────────────

STEP 1: Patient visits /patient/book-appointment
   └─→ Controller loads specialities from database
   └─→ Page shows: [Cardiology] [Dermatology] [Neurology]
   └─→ Patient clicks: Cardiology

STEP 2: Patient visits /patient/select-doctor/cardiology
   └─→ Controller queries: "Find doctors with speciality Cardiology"
   └─→ Page shows: [Dr. Smith] [Dr. Johnson]
   └─→ Patient clicks: Dr. Smith

STEP 3: Patient visits /patient/select-slot/2 (doctorId=2)
   └─→ Controller queries: "Find available slots for Dr. Smith"
   └─→ TimeSlotService returns 50+ slots from next 30 days
   └─→ Page shows calendar with days and times
   └─→ Patient clicks: Monday 2:00 PM
   └─→ Browser submits hidden form (doctor_id=2, slot_id=127)

STEP 4: POST /patient/select-service (receives hidden form)
   └─→ Controller extracts: doctor_id=2, slot_id=127
   └─→ Controller validates both exist
   └─→ Controller loads all services
   └─→ Page shows: [Consultation $50] [Blood Test $25] [Surgery $500]
   └─→ Patient clicks: General Consultation
   └─→ Browser submits form (time_slot_id=127, service_id=3, doctor_id=2)

STEP 5: POST /patient/confirm-appointment (receives service selection)
   └─→ Controller extracts: time_slot_id=127, service_id=3, doctor_id=2
   └─→ Controller validates all exist
   └─→ AppointmentService.bookAppointment() called
       ├─ Check: Is slot booked? NO ✓
       ├─ Check: Does slot belong to Dr. Smith? YES ✓
       ├─ Check: Patient already appt with Dr. Smith today? NO ✓
       └─ CREATE appointment record:
           - appointment_id: 1
           - patient_id: 1
           - doctor_id: 2
           - slot_id: 127
           - service_id: 3
           - status: "pending"
   └─→ Save to database
   └─→ Mark slot as booked (time_slot.is_booked = true)
   └─→ Redirect to patient dashboard
   └─→ Display success message

RESULT:
   Database now contains Appointment #1:
   ├─ Patient: John (ID: 1)
   ├─ Doctor: Dr. Smith (ID: 2)
   ├─ Slot: Monday 2:00 PM (ID: 127)
   ├─ Service: General Consultation (ID: 3) - $50
   └─ Status: PENDING (waiting for Dr. Smith to approve)

NEXT:
   Dr. Smith logs in, sees pending appointment
   Dr. Smith clicks "Approve"
   Status changes to "CONFIRMED"
   John and Dr. Smith both see appointment as confirmed
```

---

## END OF PART 4
**Next Step:** Open `COMPLETE_PROJECT_GUIDE_5_CONTROLLERS_ROUTING.md`
