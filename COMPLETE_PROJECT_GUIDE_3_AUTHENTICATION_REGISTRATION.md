# 🏥 CAREPOINT - COMPLETE PROJECT DOCUMENTATION
## PART 3: AUTHENTICATION & REGISTRATION (User Login System)

---

## TABLE OF CONTENTS
1. **What is Authentication?**
2. **Security Configuration**
3. **Password Hashing**
4. **Login/Logout Flow**
5. **Registration Flow (2-Step Process)**
6. **Session Management**
7. **Role-Based Access Control**
8. **Security Best Practices**

---

## 1. WHAT IS AUTHENTICATION?

### **Simple Definition**
Authentication = **Verifying who you are**

```
Real World Example:
├─ You go to the bank
├─ Bank asks: "Who are you?"
├─ You show ID
├─ Bank verifies ID
└─ Bank says: "OK, you're John. I trust you."

CarePoint Example:
├─ User clicks Login
├─ System asks: "What's your email?"
├─ User enters: "john@example.com"
├─ System asks: "What's your password?"
├─ User enters: "MyPassword123"
├─ System checks database
├─ System says: "Password matches! You're authenticated."
└─ Creates session for user
```

### **Key Concepts**

**Session**
- Server-side storage for logged-in user
- Like a "badge" user wears
- Contains: user_id, roles, last_activity
- Secured with session ID (stored in cookie)

**Credentials**
- Email + Password
- User provides credentials
- System verifies them

**Authorization**
- Different from authentication
- Checks: "What can this user do?"
- Example: Only doctors can see doctor dashboard

---

## 2. SECURITY CONFIGURATION (security.yaml)

### **File Location**
```
config/packages/security.yaml
```

### **What It Does**
Defines:
- How users authenticate
- What URLs need protection
- What roles are required
- Password hashing algorithm

### **Configuration Explained**

```yaml
security:
    # Password hashing settings
    password_hashers:
        Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: 'auto'
        # 'auto' = Use best available algorithm (bcrypt)
```

### **User Provider**
```yaml
    providers:
        app_user_provider:
            entity:
                class: App\Entity\User      # User class
                property: email             # Look up by email field
```

**What it does:**
- Loads users from database
- Uses email as login identifier
- Loads their password and roles

### **Firewall (Authentication)**
```yaml
    firewalls:
        dev:
            pattern: ^/(_(profiler|wdt)|css|images|js)/
            security: false                 # Ignore dev tools

        main:
            lazy: true                      # Load user only when needed
            provider: app_user_provider     # Use app_user_provider (above)
            custom_authenticator: App\Security\AppCustomAuthenticator
            # ↑ Our custom login logic
            
            logout:
                path: app_logout            # Logout URL
                target: app_login           # Redirect after logout
            
            remember_me:
                secret: '%kernel.secret%'
                lifetime: 604800            # 7 days
                # "Remember me" checkbox - keeps user logged in
```

### **Access Control (Authorization)**
```yaml
    access_control:
        - { path: ^/patient, roles: ROLE_PATIENT }
        # ↑ Only patients can access /patient/*
        
        - { path: ^/doctor, roles: ROLE_DOCTOR }
        # ↑ Only doctors can access /doctor/*
        
        - { path: ^/register, roles: PUBLIC_ACCESS }
        # ↑ Anyone can access /register (not logged in)
        
        - { path: ^/login, roles: PUBLIC_ACCESS }
        # ↑ Anyone can access /login
        
        - { path: ^/admin, roles: ROLE_ADMIN }
        # ↑ Only admins (future feature)
```

### **How It Works**
```
User visits /patient/dashboard
         ↓
Is user authenticated? (Check session)
         ↓
      NO → Redirect to /login
         ↓
      YES → Does user have ROLE_PATIENT?
         ↓
      NO → Show error (403 Forbidden)
         ↓
      YES → Show page
```

---

## 3. PASSWORD HASHING (Secure Storage)

### **Why NOT Store Plain Passwords?**
```
WRONG (DANGEROUS):
┌─────────────────┐
│ Database        │
│ id  email  pass │
│ 1   john   123  │  ← EXPOSED IF HACKED!
└─────────────────┘

RIGHT (SECURE):
┌─────────────────────────────────────────────────┐
│ Database                                        │
│ id  email  password_hash                        │
│ 1   john   $2y$13$abcdefg...                    │  ← CANNOT be reversed!
└─────────────────────────────────────────────────┘
```

### **How Hashing Works**

**Bcrypt Algorithm** (Used in CarePoint)
```
1. User password: "MyPassword123"
               ↓ (bcrypt algorithm)
2. Hashed: $2y$13$abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ
   (40+ characters, unique each time)
               ↓
3. Store in database
               ↓
4. User logs in with: "MyPassword123"
               ↓
5. Hash it again: $2y$13$zyxwvutsrqponmlkjihgfedcbaZYXWVUTSRQPONMLKJIHGFEDCBA
               ↓
6. Compare hashes
   - If match → Login successful!
   - If don't match → Login failed!
```

### **Key Properties**
- **One-way**: Cannot reverse hash to get password
- **Deterministic**: Same input always produces same output (after login attempt)
- **Slow**: Takes time to hash (prevents brute force attacks)
- **Salted**: Each hash is unique even for same password

### **Code Example**

**Hashing on Registration:**
```php
// File: src/Controller/RegistrationController.php

$user = new User();
$user->setEmail($email);
$user->setFirstName($firstName);
$user->setLastName($lastName);

// Hash the password before saving
$hashedPassword = $this->passwordHasher->hashPassword(
    $user,
    $passwordFromForm  // "MyPassword123"
);
$user->setPassword($hashedPassword);

$this->entityManager->persist($user);
$this->entityManager->flush();
// Database now contains: $2y$13$...
```

**Verification on Login:**
```php
// File: src/Security/AppCustomAuthenticator.php

$user = $this->userRepository->findOneBy(['email' => $email]);

if ($user && $this->passwordHasher->isPasswordValid($user, $password)) {
    // Password matches!
    // Create session and log in user
    return new SelfValidatingPassport(new UserBadge($email));
} else {
    // Password wrong
    throw new InvalidCredentialsException('Invalid credentials');
}
```

---

## 4. LOGIN/LOGOUT FLOW

### **Complete Login Process**

```
┌─ START: User visits http://localhost:8000/login
│
├─ GET /login (User sees login form)
│   ├─ Controller: AuthController::login()
│   ├─ Returns: login.html.twig
│   └─ Renders: Email field, Password field, Submit button
│
├─ User enters credentials and clicks Login
│
├─ POST /login (Form submitted)
│   ├─ URL: http://localhost:8000/login_check
│   ├─ Custom Authenticator: AppCustomAuthenticator::authenticate()
│   │
│   ├─ STEP 1: Get email from form
│   │   └─ Email: "john@example.com"
│   │
│   ├─ STEP 2: Query database for user
│   │   $user = $userRepository->findOneBy(['email' => 'john@example.com']);
│   │
│   ├─ STEP 3: Verify password
│   │   $this->passwordHasher->isPasswordValid($user, $password);
│   │   └─ Hash password from form
│   │   └─ Compare with stored hash
│   │
│   ├─ STEP 4a: Password CORRECT
│   │   ├─ Create session with user ID and roles
│   │   ├─ Store in $_SESSION and cookie
│   │   └─ Redirect to dashboard
│   │
│   └─ STEP 4b: Password WRONG
│       ├─ Show error: "Invalid email or password"
│       └─ Reload login form
│
└─ END: User redirected to dashboard (authenticated)
```

### **Code Example: Login View**

```html
<!-- templates/security/login.html.twig -->
<form action="{{ path('app_login') }}" method="post">
    <div>
        <label for="email">Email:</label>
        <input 
            type="email" 
            id="email" 
            name="email" 
            required
            placeholder="your@email.com"
        >
    </div>

    <div>
        <label for="password">Password:</label>
        <input 
            type="password" 
            id="password" 
            name="password" 
            required
            placeholder="Your password"
        >
    </div>

    <button type="submit">Login</button>
</form>
```

### **Complete Logout Process**

```
┌─ START: User clicks "Logout" button
│
├─ GET /logout (System handles logout)
│   ├─ URL: http://localhost:8000/logout
│   ├─ Security system:
│   │   ├─ Destroys session
│   │   ├─ Removes session cookie
│   │   └─ Clears user data
│   │
│   └─ Redirect to homepage or login
│
└─ END: User is logged out
```

### **Code Example: Logout View**

```html
<!-- Any template -->
{% if is_granted('ROLE_USER') %}
    <!-- User is logged in -->
    <a href="{{ path('app_logout') }}">Logout {{ app.user.email }}</a>
{% else %}
    <!-- User is not logged in -->
    <a href="{{ path('app_login') }}">Login</a>
    <a href="{{ path('app_register') }}">Register</a>
{% endif %}
```

---

## 5. REGISTRATION FLOW (2-Step Process)

CarePoint has **2-step registration** because patients and doctors need different profiles.

### **Registration Flow Chart**

```
┌─ STEP 1: Create User Account
│  ├─ GET /register (Show form)
│  ├─ POST /register (Submit form)
│  │  ├─ Validate email is unique
│  │  ├─ Validate password strength
│  │  ├─ Hash password
│  │  ├─ Create User record
│  │  ├─ Save to session: pending_registration_user_id
│  │  └─ Save to session: pending_registration_role
│  │
│  └─ Redirect to STEP 2
│
├─ STEP 2a: Complete Doctor Profile (if doctor role selected)
│  ├─ GET /register/complete/doctor (Show form)
│  ├─ Form asks for:
│  │  ├─ Description (bio)
│  │  └─ Specialities (checkboxes: Cardiology, Dermatology, etc.)
│  │
│  ├─ POST /register/complete/doctor (Submit form)
│  │  ├─ Create Doctor profile
│  │  ├─ Assign selected specialities
│  │  ├─ Login user (create session)
│  │  └─ Redirect to /doctor (doctor dashboard)
│  │
│  └─ Doctor can now set availability
│
├─ STEP 2b: Complete Patient Profile (if patient role selected)
│  ├─ GET /register/complete/patient (Show form)
│  ├─ Form asks for:
│  │  ├─ Age (number)
│  │  └─ Gender (Male/Female)
│  │
│  ├─ POST /register/complete/patient (Submit form)
│  │  ├─ Create Patient profile
│  │  ├─ Login user (create session)
│  │  └─ Redirect to /patient (patient dashboard)
│  │
│  └─ Patient can now book appointments
│
└─ END: User is registered and logged in
```

### **STEP 1: Registration Form**

**File:** `templates/registration/register.html.twig`

```html
<form method="POST">
    <input type="email" name="email" required placeholder="Email">
    <input type="password" name="password" required placeholder="Password">
    <input type="text" name="firstName" required placeholder="First Name">
    <input type="text" name="lastName" required placeholder="Last Name">
    
    <!-- Role selection -->
    <select name="role" required>
        <option value="">Select Role</option>
        <option value="patient">Patient</option>
        <option value="doctor">Doctor</option>
    </select>
    
    <button type="submit">Register</button>
</form>
```

### **STEP 1: Controller Logic**

**File:** `src/Controller/RegistrationController.php`

```php
#[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
public function register(Request $request): Response
{
    if ($request->isMethod('POST')) {
        // Get form data
        $email = $request->request->get('email');
        $password = $request->request->get('password');
        $firstName = $request->request->get('firstName');
        $lastName = $request->request->get('lastName');
        $role = $request->request->get('role');  // 'patient' or 'doctor'
        
        // Validate
        if (!$email || !$password || !in_array($role, ['patient', 'doctor'])) {
            $this->addFlash('error', 'All fields required');
            return $this->redirectToRoute('app_register');
        }
        
        // Check if email already exists
        if ($this->userRepository->findOneBy(['email' => $email])) {
            $this->addFlash('error', 'Email already registered');
            return $this->redirectToRoute('app_register');
        }
        
        // Create user
        $user = new User();
        $user->setEmail($email);
        $user->setFirstName($firstName);
        $user->setLastName($lastName);
        $user->setCreatedAt(new \DateTimeImmutable());
        $user->setRoles([$role === 'doctor' ? 'ROLE_DOCTOR' : 'ROLE_PATIENT']);
        
        // Hash password
        $hashedPassword = $this->passwordHasher->hashPassword($user, $password);
        $user->setPassword($hashedPassword);
        
        // Save to database
        $this->entityManager->persist($user);
        $this->entityManager->flush();
        
        // Store pending user in session
        $session = $request->getSession();
        $session->set('pending_registration_user_id', $user->getId());
        $session->set('pending_registration_role', $role);
        
        // Redirect to role-specific completion
        if ($role === 'doctor') {
            return $this->redirectToRoute('app_register_complete_doctor');
        }
        return $this->redirectToRoute('app_register_complete_patient');
    }
    
    return $this->render('registration/register.html.twig');
}
```

### **STEP 2a: Complete Doctor Profile**

**File:** `src/Controller/RegistrationController.php`

```php
#[Route('/register/complete/doctor', name: 'app_register_complete_doctor', methods: ['GET', 'POST'])]
public function completeDoctor(Request $request): Response
{
    // Get pending user from session
    $session = $request->getSession();
    $userId = $session->get('pending_registration_user_id');
    $pendingRole = $session->get('pending_registration_role');
    
    // Verify pending registration
    if (!$userId || $pendingRole !== 'doctor') {
        $this->addFlash('error', 'Start from registration');
        return $this->redirectToRoute('app_register');
    }
    
    $user = $this->userRepository->find($userId);
    if (!$user) {
        throw $this->createNotFoundException('User not found');
    }
    
    if ($request->isMethod('POST')) {
        // Get form data
        $description = $request->request->get('description');
        $selectedSpecialityIds = $request->request->all()['specialities'] ?? [];
        
        // Create doctor profile
        $doctor = new Doctor();
        $doctor->setUser($user);
        $doctor->setDescription($description);
        
        // Assign specialities
        foreach ($selectedSpecialityIds as $specialityId) {
            $speciality = $this->specialityRepository->find($specialityId);
            if ($speciality) {
                $doctor->addSpeciality($speciality);
            }
        }
        
        // Save doctor
        $this->entityManager->persist($doctor);
        $this->entityManager->flush();
        
        // Login user
        $this->security->login($user, 'main');
        
        // Clear session
        $session->remove('pending_registration_user_id');
        $session->remove('pending_registration_role');
        
        $this->addFlash('success', 'Welcome, Doctor!');
        return $this->redirectToRoute('doctor_dashboard');
    }
    
    // Get all specialities for checkboxes
    $specialities = $this->specialityRepository->findAll();
    
    return $this->render('registration/complete_doctor.html.twig', [
        'specialities' => $specialities,
    ]);
}
```

### **STEP 2a: Doctor Completion Form**

**File:** `templates/registration/complete_doctor.html.twig`

```html
<form method="POST">
    <h2>Complete Doctor Profile</h2>
    
    <!-- Bio/Description -->
    <div>
        <label for="description">Professional Bio:</label>
        <textarea name="description" id="description">
            Enter your qualifications and experience
        </textarea>
    </div>
    
    <!-- Specialities (Checkboxes) -->
    <div>
        <label>Select Your Specialities:</label>
        {% for speciality in specialities %}
            <div>
                <input 
                    type="checkbox" 
                    name="specialities[]" 
                    value="{{ speciality.id }}"
                    id="spec_{{ speciality.id }}"
                >
                <label for="spec_{{ speciality.id }}">
                    {{ speciality.name }}
                </label>
            </div>
        {% endfor %}
    </div>
    
    <button type="submit">Complete Registration</button>
</form>
```

### **STEP 2b: Complete Patient Profile**

**File:** `src/Controller/RegistrationController.php`

```php
#[Route('/register/complete/patient', name: 'app_register_complete_patient', methods: ['GET', 'POST'])]
public function completePatient(Request $request): Response
{
    // Get pending user from session
    $session = $request->getSession();
    $userId = $session->get('pending_registration_user_id');
    $pendingRole = $session->get('pending_registration_role');
    
    if (!$userId || $pendingRole !== 'patient') {
        $this->addFlash('error', 'Start from registration');
        return $this->redirectToRoute('app_register');
    }
    
    $user = $this->userRepository->find($userId);
    if (!$user) {
        throw $this->createNotFoundException('User not found');
    }
    
    if ($request->isMethod('POST')) {
        // Get form data
        $age = (int)$request->request->get('age');
        $gender = $request->request->get('gender');
        
        // Validate
        if (!$age || !in_array($gender, ['Male', 'Female'])) {
            $this->addFlash('error', 'Valid age and gender required');
            return $this->redirectToRoute('app_register_complete_patient');
        }
        
        // Create patient profile
        $patient = new Patient();
        $patient->setUser($user);
        $patient->setAge($age);
        $patient->setGender($gender);
        
        // Save patient
        $this->entityManager->persist($patient);
        $this->entityManager->flush();
        
        // Login user
        $this->security->login($user, 'main');
        
        // Clear session
        $session->remove('pending_registration_user_id');
        $session->remove('pending_registration_role');
        
        $this->addFlash('success', 'Welcome! Ready to book an appointment?');
        return $this->redirectToRoute('patient_dashboard');
    }
    
    return $this->render('registration/complete_patient.html.twig');
}
```

### **STEP 2b: Patient Completion Form**

**File:** `templates/registration/complete_patient.html.twig`

```html
<form method="POST">
    <h2>Complete Patient Profile</h2>
    
    <!-- Age -->
    <div>
        <label for="age">Age:</label>
        <input type="number" name="age" id="age" required min="1" max="150">
    </div>
    
    <!-- Gender -->
    <div>
        <label for="gender">Gender:</label>
        <select name="gender" id="gender" required>
            <option value="">Select Gender</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>
        </select>
    </div>
    
    <button type="submit">Complete Registration</button>
</form>
```

---

## 6. SESSION MANAGEMENT

### **What is a Session?**

Session = **Server-side storage** for logged-in user

```
Browser:                          Server:
┌─────────────────┐              ┌──────────────────┐
│ User's Computer │              │ CarePoint Server │
│                 │              │                  │
│ Cookie:         │◄────────────►│ Session Storage: │
│ SESSION_ID=abc  │              │ abc: {           │
│                 │              │   user_id: 1,    │
│                 │              │   roles: [...]   │
│                 │              │   last_ip: xxx   │
│                 │              │ }                │
└─────────────────┘              └──────────────────┘
```

### **Session Lifecycle**

```
1. User logs in
   ├─ Server creates session
   ├─ Session ID: abc123...
   ├─ Server stores: { user_id: 1, roles: ['ROLE_PATIENT'] }
   └─ Browser receives cookie: SESSION_ID=abc123...

2. User makes requests
   ├─ Browser sends cookie with each request
   ├─ Server finds matching session
   ├─ Server loads user data from session
   └─ Request handler knows who user is

3. User logs out or session expires
   ├─ Server destroys session data
   ├─ Session ID removed from browser
   └─ User is no longer authenticated
```

### **Accessing Session Data in Controllers**

```php
// Get current user from session
$user = $this->getUser();
echo $user->getEmail();         // "john@example.com"
echo $user->getId();            // 1
echo $user->getRoles();         // ['ROLE_PATIENT', 'ROLE_USER']

// Check if user has role
if ($this->isGranted('ROLE_DOCTOR')) {
    echo "User is a doctor";
}

// Check if user is authenticated
if ($user !== null) {
    echo "User is logged in";
}
```

### **Session Timeout**

```yaml
# config/packages/framework.yaml
framework:
    session:
        gc_maxlifetime: 2592000  # 30 days in seconds
        gc_probability: null
        handler_id: null
        storage_factory_id: session.storage.factory.native
```

---

## 7. ROLE-BASED ACCESS CONTROL (Authorization)

### **Roles Explained**

CarePoint has three roles:

```
┌─────────────────────────────────────────────┐
│ ROLE_USER                                   │
│ └─ Everyone (patient, doctor, admin)        │
└─────────────────────────────────────────────┘
         ↓
    ┌────┴────┬──────────────┐
    ▼         ▼              ▼
┌────────┐ ┌────────┐ ┌──────────┐
│PATIENT │ │DOCTOR  │ │ADMIN     │
│        │ │        │ │(future)  │
└────────┘ └────────┘ └──────────┘
```

### **Access Control Rules**

```yaml
# config/packages/security.yaml
access_control:
    # Patients only
    - { path: ^/patient, roles: ROLE_PATIENT }
    
    # Doctors only
    - { path: ^/doctor, roles: ROLE_DOCTOR }
    
    # Anyone (not authenticated)
    - { path: ^/register, roles: PUBLIC_ACCESS }
    - { path: ^/login, roles: PUBLIC_ACCESS }
    
    # Admins only
    - { path: ^/admin, roles: ROLE_ADMIN }
```

### **Checking Authorization in Controllers**

```php
// Method 1: Using @IsGranted attribute (recommended)
#[IsGranted('ROLE_DOCTOR')]
public function dashboard(): Response
{
    // Only doctors can access this method
    // System automatically denies non-doctors
}

// Method 2: Using isGranted() method
public function editAppointment(): Response
{
    if (!$this->isGranted('ROLE_DOCTOR')) {
        throw $this->createAccessDeniedException('Only doctors can edit appointments');
    }
    
    // Continue with logic
}

// Method 3: Using Symfony matcher
public function someAction(): Response
{
    $user = $this->getUser();
    
    if (!in_array('ROLE_PATIENT', $user->getRoles())) {
        throw $this->createAccessDeniedException();
    }
}
```

### **Checking Authorization in Templates**

```twig
{# Show different content based on role #}

{% if is_granted('ROLE_PATIENT') %}
    <a href="{{ path('patient_dashboard') }}">My Appointments</a>
{% elseif is_granted('ROLE_DOCTOR') %}
    <a href="{{ path('doctor_dashboard') }}">My Schedule</a>
{% else %}
    <p>Please log in</p>
{% endif %}

{# Conditional button visibility #}
{% if is_granted('ROLE_DOCTOR') %}
    <button>Approve Appointment</button>
{% endif %}
```

### **What Happens When Authorization Fails**

```
User (Patient) tries to visit /doctor/dashboard
         ↓
Security checks: Does user have ROLE_DOCTOR?
         ↓
Answer: NO, user only has ROLE_PATIENT
         ↓
Show 403 Forbidden error
```

---

## 8. SECURITY BEST PRACTICES

### **Password Security**

✅ **DO:**
```php
// Use Symfony's built-in password hasher
$hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword);

// Require strong passwords
// e.g., min 8 chars, 1 uppercase, 1 number
```

❌ **DON'T:**
```php
// DON'T store plain passwords
$user->setPassword($plainPassword);  // WRONG!

// DON'T use weak algorithms
$password = md5($plainPassword);    // WEAK!

// DON'T use basic encryption
$password = base64_encode($plainPassword);  // NOT SAFE!
```

### **Session Security**

✅ **DO:**
```php
// Use HTTPS in production
// Enable secure cookie flag
// Set session timeout
// Regenerate session ID after login
```

❌ **DON'T:**
```php
// DON'T use HTTP (unencrypted)
// DON'T expose session ID
// DON'T disable CSRF protection
```

### **CSRF Protection**

**What is CSRF?**
- Cross-Site Request Forgery
- Attacker tricks you to make unwanted requests
- Example: Click link that changes your password without permission

**Prevention:**
```twig
{# Symfony forms auto-include CSRF tokens #}
{{ form_start(form) }}
    {# CSRF token automatically added #}
    {{ form_rest(form) }}
{{ form_end(form) }}

{# OR manually for non-form posts #}
<input type="hidden" name="_token" value="{{ csrf_token('form_id') }}">
```

### **SQL Injection Prevention**

✅ **DO:**
```php
// Use parameterized queries
$users = $this->createQueryBuilder('u')
    ->where('u.email = :email')
    ->setParameter('email', $email)  // Sanitized automatically
    ->getQuery()
    ->getResult();
```

❌ **DON'T:**
```php
// DON'T concatenate user input
$sql = "SELECT * FROM user WHERE email = '" . $email . "'";
// If $email = "' OR '1'='1", can bypass authentication!
```

### **XSS Prevention**

✅ **DO:**
```twig
{# Twig auto-escapes by default #}
{{ user.name }}  {# Safe: &lt;script&gt; becomes &lt;script&gt; #}
```

❌ **DON'T:**
```twig
{# DON'T disable escaping carelessly #}
{{ user.name|raw }}  {# If user.name contains <script>, it will execute! #}
```

### **Sensitive Data**

✅ **DO:**
```php
// Hash sensitive data
// Encrypt API keys
// Don't log passwords
// Don't expose user IDs
```

❌ **DON'T:**
```php
// DON'T store passwords in code
$password = "admin123";  // NEVER!

// DON'T hardcode API keys
$apiKey = "sk-12345...";  // NEVER!

// DON'T log sensitive data
error_log("User password: " . $password);  // NEVER!
```

---

## 9. TROUBLESHOOTING

### **Error: "Invalid credentials"**
- Cause: Wrong email or password
- Fix: Check email and password are correct

### **Error: "Access Denied: User is not authenticated"**
- Cause: Trying to access protected page without logging in
- Fix: Log in first with correct role

### **Error: "CSRF token invalid"**
- Cause: Session expired or token mismatch
- Fix: Clear cookies, log out, log in again

### **Error: "User not found"**
- Cause: Session corrupted
- Fix: Restart browser, log in again

### **Session not persisting across requests**
- Cause: Cookies disabled
- Fix: Enable cookies in browser

---

## 10. SUMMARY

| Concept | Purpose | File |
|---------|---------|------|
| **User Entity** | Store email/password/roles | src/Entity/User.php |
| **Password Hashing** | Secure password storage | Bcrypt algorithm |
| **Sessions** | Track logged-in users | PHP Session Manager |
| **Login** | Authenticate user | AppCustomAuthenticator.php |
| **Logout** | Destroy session | security.yaml |
| **Registration** | Create account (2 steps) | RegistrationController.php |
| **CSRF Token** | Prevent attacks | Symfony Forms |
| **Roles** | Authorize access | security.yaml, Controllers |

---

## END OF PART 3
**Next Step:** Open `COMPLETE_PROJECT_GUIDE_4_APPOINTMENT_BOOKING.md`
