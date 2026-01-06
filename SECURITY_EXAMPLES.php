<?php

/**
 * Security Examples for CarePoint
 * 
 * This file contains practical examples of secure and insecure code patterns
 * to help developers understand security best practices.
 */

// Project security methods: Symfony firewall with a custom authenticator (App\Security\AppCustomAuthenticator),
// password hashing (password_hashers), CSRF protection for forms, role-based access control (ROLE_ADMIN/ROLE_DOCTOR/ROLE_PATIENT),
// remember_me, logout, and an entity user provider.
// ============================================================================
// 1. SQL INJECTION PREVENTION
// ============================================================================

namespace App\Examples\SQLInjection;

/**
 * ❌ INSECURE - DO NOT USE
 * 
 * String concatenation allows SQL injection
 */
class InsecureAppointmentRepository
{
    public function findByEmail($email)
    {
        // DANGER: $email could contain SQL code
        $query = "SELECT * FROM appointment WHERE email = '" . $email . "'";
        // Attack: email = "' OR '1'='1"
        // Result: SELECT * FROM appointment WHERE email = '' OR '1'='1'
        // This returns ALL appointments!
    }

    public function findByStatus($status)
    {
        // DANGER: Can manipulate column names
        $query = "SELECT * FROM appointment ORDER BY " . $status;
        // Attack: status = "RAND(); DROP TABLE appointment;--"
    }

    public function searchAppointments($userInput)
    {
        // DANGER: Multiple injection points
        $query = "SELECT * FROM appointment WHERE reason LIKE '%" . $userInput . "%'";
        // Can be exploited multiple ways
    }
}

/**
 * ✅ SECURE - USE THIS PATTERN
 * 
 * Parameterized queries prevent SQL injection
 */
class SecureAppointmentRepository
{
    public function findByEmail(string $email): array
    {
        // Safe: Parameter binding
        return $this->createQueryBuilder('a')
            ->andWhere('a.email = :email')
            ->setParameter('email', $email)  // Parameter, not concatenated
            ->getQuery()
            ->getResult();
    }

    public function findByStatus(string $status): array
    {
        // Safe: Validate against whitelist first
        $allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
        
        if (!in_array($status, $allowedStatuses)) {
            throw new \InvalidArgumentException('Invalid status');
        }

        return $this->createQueryBuilder('a')
            ->andWhere('a.status = :status')
            ->setParameter('status', $status)
            ->getQuery()
            ->getResult();
    }

    public function searchAppointments(string $userInput): array
    {
        // Safe: Trim and parameterize
        $searchTerm = trim($userInput);
        
        if (strlen($searchTerm) < 2) {
            return [];  // Prevent DoS from very short queries
        }

        return $this->createQueryBuilder('a')
            ->andWhere('a.reason LIKE :search')
            ->setParameter('search', '%' . $searchTerm . '%')
            ->getQuery()
            ->getResult();
    }

    public function findWithMultipleConditions(string $email, string $status): array
    {
        // Safe: Multiple parameters
        $allowedStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
        
        if (!in_array($status, $allowedStatuses)) {
            throw new \InvalidArgumentException('Invalid status');
        }

        return $this->createQueryBuilder('a')
            ->andWhere('a.email = :email')
            ->andWhere('a.status = :status')
            ->setParameter('email', $email)
            ->setParameter('status', $status)
            ->orderBy('a.appointmentDate', 'DESC')
            ->getQuery()
            ->getResult();
    }
}

// ============================================================================
// 2. XSS (CROSS-SITE SCRIPTING) PREVENTION
// ============================================================================

namespace App\Examples\XSSPrevention;

/**
 * Template Examples
 * 
 * Twig automatically escapes output. Only disable when absolutely necessary.
 */

/*
{# ✅ SAFE - Auto-escaped (recommended) #}
<h1>{{ appointment.title }}</h1>
<p>{{ appointment.reason }}</p>
<div>{{ user.bio }}</div>

{# ✅ SAFE - Explicit escaping #}
<h1>{{ appointment.title|escape('html') }}</h1>
<input value="{{ user.name|escape('html_attr') }}" />

{# ✅ SAFE - URL escaping for attributes #}
<a href="https://example.com?name={{ user.name|escape('url') }}">Link</a>

{# ✅ SAFE - JavaScript escaping #}
<script>
    const userName = "{{ user.name|escape('js') }}";
    const message = "Hello, " + userName;
</script>

{# ❌ DANGEROUS - Raw output (NEVER use with user data) #}
<h1>{{ user.bio|raw }}</h1>

{# ❌ DANGEROUS - HTML entities not escaped #}
<p>{{ appointment.reason }}</p> {# If this could contain HTML #}

{# ❌ DANGEROUS - JavaScript context without escaping #}
<script>
    const data = "{{ user.input }}";  {# User input needs escaping! #}
</script>
*/

/**
 * Controller Example - Safe Output
 */
class AppointmentController
{
    public function showAppointment(int $id): Response
    {
        $appointment = $this->appointmentRepository->find($id);

        // ✅ SAFE - Twig will auto-escape
        return $this->render('appointment/show.html.twig', [
            'appointment' => $appointment,
        ]);

        // The template should use: {{ appointment.reason }}
        // NOT: {{ appointment.reason|raw }}
    }

    public function showAppointmentJson(int $id): Response
    {
        $appointment = $this->appointmentRepository->find($id);

        // ✅ SAFE - json_encode handles escaping for JSON
        return $this->json([
            'id' => $appointment->getId(),
            'title' => $appointment->getTitle(),
            'reason' => $appointment->getReason(),
            // JSON serialization escapes automatically
        ]);
    }

    public function displayUserComment(string $comment): Response
    {
        // ✅ SAFE - Never output user input directly
        // Always pass through template with auto-escaping
        return $this->render('comment/display.html.twig', [
            'comment' => $comment,  // Twig will escape
        ]);

        // ❌ NEVER DO THIS:
        // return new Response($comment);  // Direct output = XSS!
    }
}

// ============================================================================
// 3. CSRF (CROSS-SITE REQUEST FORGERY) PREVENTION
// ============================================================================

namespace App\Examples\CSRFPrevention;

/**
 * ✅ SECURE - CSRF Protection
 * 
 * Symfony handles this automatically in forms
 */
class AppointmentDeleteController
{
    // ✅ CORRECT - CSRF token validation
    public function delete(Request $request, Appointment $appointment): Response
    {
        if ($this->isCsrfTokenValid('delete' . $appointment->getId(), 
                                     $request->getPayload()->getString('_token'))) {
            $this->entityManager->remove($appointment);
            $this->entityManager->flush();
        }

        return $this->redirectToRoute('app_appointment_index');
    }
}

/**
 * Template - CSRF Token
 */
/*
{# ✅ Auto-included in Symfony forms #}
<form method="POST" action="/appointment/delete">
    {{ form_widget(appointment_form) }}
    {# Hidden CSRF token automatically added #}
    <button type="submit">Delete</button>
</form>

{# ✅ Manual CSRF token for custom forms #}
<form method="POST">
    <input type="hidden" name="_token" value="{{ csrf_token('form_id') }}">
    <!-- other fields -->
    <button type="submit">Submit</button>
</form>

{# ❌ Forms without CSRF tokens are vulnerable #}
<form method="POST">
    <input type="text" name="email">
    {# Missing CSRF token! #}
</form>
*/

// ============================================================================
// 4. PASSWORD SECURITY
// ============================================================================

namespace App\Examples\PasswordSecurity;

use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * ✅ SECURE - Password Hashing
 */
class UserRegistrationController
{
    public function register(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager
    ): Response {
        $user = new User();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // ✅ Hash the password before storing
            $plainPassword = $form->get('plainPassword')->getData();
            $user->setPassword(
                $passwordHasher->hashPassword($user, $plainPassword)
            );

            $entityManager->persist($user);
            $entityManager->flush();

            return $this->redirectToRoute('app_login');
        }

        return $this->render('registration/register.html.twig', [
            'form' => $form,
        ]);
    }

    // ❌ NEVER do this:
    /*
    public function insecureRegister(Request $request): Response {
        // WRONG - Storing plain password!
        $user->setPassword($plainPassword);
        $entityManager->persist($user);
        
        // WRONG - Including password in response!
        return $this->json(['password' => $user->getPassword()]);
        
        // WRONG - Logging passwords!
        $this->logger->info("User password: " . $plainPassword);
    }
    */
}

// ============================================================================
// 5. INPUT VALIDATION
// ============================================================================

namespace App\Examples\InputValidation;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * ✅ SECURE - Entity Validation
 */
class Appointment
{
    #[Assert\NotBlank(message: "Title is required")]
    #[Assert\Length(min: 5, max: 255)]
    private string $title;

    #[Assert\NotBlank(message: "Date is required")]
    #[Assert\Type(\DateTime::class)]
    #[Assert\GreaterThan(propertyPath: "now")]
    private \DateTime $appointmentDate;

    #[Assert\Choice(choices: ['pending', 'confirmed', 'completed', 'cancelled'])]
    private string $status = 'pending';

    #[Assert\Email(message: "Invalid email")]
    private string $email;

    #[Assert\Length(min: 1, max: 500)]
    private string $reason;

    #[Assert\Type(type: 'integer')]
    #[Assert\Positive()]
    private int $duration;
}

/**
 * ✅ SECURE - Form Validation
 */
class AppointmentFormType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Length(['min' => 5, 'max' => 255]),
                ]
            ])
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'Pending' => 'pending',
                    'Confirmed' => 'confirmed',
                    'Completed' => 'completed',
                    'Cancelled' => 'cancelled',
                ],
                'constraints' => [
                    new Assert\Choice(['pending', 'confirmed', 'completed', 'cancelled']),
                ]
            ])
            ->add('appointmentDate', DateTimeType::class, [
                'constraints' => [
                    new Assert\NotBlank(),
                    new Assert\Type(\DateTime::class),
                ]
            ]);
    }
}

// ============================================================================
// 6. AUTHORIZATION & ACCESS CONTROL
// ============================================================================

namespace App\Examples\Authorization;

use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * ✅ SECURE - Route-level Authorization
 */
#[Route('/appointment')]
#[IsGranted('ROLE_PATIENT')]  // All routes require ROLE_PATIENT
final class PatientAppointmentController
{
    #[Route('/{id}')]
    public function show(Appointment $appointment): Response
    {
        // ✅ Check if user can view this specific appointment
        $this->denyAccessUnlessGranted('view', $appointment);
        
        return $this->render('appointment/show.html.twig', [
            'appointment' => $appointment,
        ]);
    }

    #[Route('/{id}/edit', methods: ['GET', 'POST'])]
    public function edit(Appointment $appointment, Request $request): Response
    {
        // ✅ Check if user can edit this appointment
        $this->denyAccessUnlessGranted('edit', $appointment);
        
        // ... form handling ...
    }

    #[Route('/{id}', methods: ['DELETE'])]
    public function delete(Appointment $appointment): Response
    {
        // ✅ Check if user can delete
        $this->denyAccessUnlessGranted('delete', $appointment);
        
        // ... delete logic ...
    }
}

/**
 * ❌ INSECURE - No Authorization
 */
/*
// Without authorization checks, users can access any appointment:
$appointment = $this->appointmentRepository->find($id);
// User from patient A can view/edit/delete patient B's appointments!

// Someone could:
// - Access /appointment/999 and view another patient's appointment
// - Edit /appointment/999 and modify someone else's appointment
// - Delete /appointment/999 and remove someone else's appointment
*/

// ============================================================================
// 7. SECURITY HEADERS
// ============================================================================

namespace App\Examples\SecurityHeaders;

/*
Security Headers Added by SecurityHeadersSubscriber:

X-Frame-Options: DENY
  ✅ Prevents your page from being displayed in an iframe
  ✅ Protects against clickjacking attacks

X-Content-Type-Options: nosniff
  ✅ Prevents browser from guessing MIME types
  ✅ Protects against MIME type sniffing attacks

X-XSS-Protection: 1; mode=block
  ✅ Extra XSS protection for older browsers
  ✅ Blocks the page if XSS attack detected

Content-Security-Policy: ...
  ✅ Restricts where scripts, styles, images can load from
  ✅ Prevents inline script execution
  ✅ Prevents external script injection

Referrer-Policy: strict-origin-when-cross-origin
  ✅ Controls how much referrer info is shared
  ✅ Protects user privacy

Permissions-Policy: ...
  ✅ Restricts browser features (geolocation, camera, etc.)
  ✅ Users cannot be tracked through sensitive features
*/

// ============================================================================
// SUMMARY - DO's and DON'Ts
// ============================================================================

/*
✅ DO's:
- Use parameterized queries with setParameter()
- Trust Twig's auto-escaping
- Validate all input with Symfony Validators
- Hash passwords with UserPasswordHasherInterface
- Implement authorization with voters
- Use CSRF tokens in forms
- Keep dependencies updated
- Use HTTPS in production

❌ DON'Ts:
- Concatenate user input into SQL queries
- Use |raw filter on user data
- Store plain passwords
- Trust user input without validation
- Skip CSRF token validation
- Log sensitive data
- Use deprecated libraries
- Disable security features
- Commit .env.local to git
- Use unencrypted connections in production
*/
