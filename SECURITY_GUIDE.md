# CarePoint Security Implementation Guide

## Overview

This guide covers the security measures implemented in the CarePoint project to protect against common web vulnerabilities including SQL Injection, Cross-Site Scripting (XSS), Cross-Site Request Forgery (CSRF), and more.

---

## 1. SQL Injection Prevention ✅

### Current Status: **PROTECTED**

CarePoint uses Doctrine ORM with parameterized queries, which automatically prevents SQL injection attacks.

### How It Works:
```php
// ✅ SAFE - Using Doctrine QueryBuilder
$queryBuilder = $this->createQueryBuilder('a')
    ->andWhere('a.email = :email')
    ->setParameter('email', $userInput)  // Parameterized!
    ->getQuery()
    ->getResult();

// ❌ UNSAFE - String concatenation (NEVER DO THIS)
$query = "SELECT * FROM users WHERE email = '" . $userInput . "'";
```

### Best Practices to Follow:

1. **Always use QueryBuilder with Parameters**
   ```php
   // Good
   $qb = $this->createQueryBuilder('u')
       ->where('u.email = :email')
       ->setParameter('email', $email);
   
   // Bad
   $query = "SELECT * FROM user WHERE email = '$email'";
   ```

2. **Use Named Parameters**
   ```php
   ->setParameter('email', $email)
   ->setParameter('status', $status)
   ```

3. **Use Native Queries Safely (When Necessary)**
   ```php
   // If you must use native queries:
   $em = $this->getEntityManager();
   $connection = $em->getConnection();
   $stmt = $connection->prepare(
       'SELECT * FROM user WHERE email = :email'
   );
   $result = $stmt->executeQuery([':email' => $email]);
   ```

### Repository Examples:

**File:** [src/Repository/AppointmentRepository.php](src/Repository/AppointmentRepository.php)

Add these safe query methods:
```php
public function findByPatientEmail(string $email): array
{
    return $this->createQueryBuilder('a')
        ->join('a.patient', 'p')
        ->andWhere('p.email = :email')
        ->setParameter('email', $email)
        ->orderBy('a.appointmentDate', 'DESC')
        ->getQuery()
        ->getResult();
}

public function findUpcomingByDoctor(int $doctorId): array
{
    return $this->createQueryBuilder('a')
        ->andWhere('a.doctor = :doctor')
        ->andWhere('a.appointmentDate >= :now')
        ->andWhere('a.status = :status')
        ->setParameter('doctor', $doctorId)
        ->setParameter('now', new \DateTime())
        ->setParameter('status', 'confirmed')
        ->orderBy('a.appointmentDate', 'ASC')
        ->getQuery()
        ->getResult();
}
```

---

## 2. Cross-Site Scripting (XSS) Prevention ✅

### Current Status: **PROTECTED**

Twig template engine auto-escapes all output by default. However, explicit care is needed when rendering user content.

### How It Works:

**File:** [templates/base.html.twig](templates/base.html.twig)

```twig
{# ✅ AUTO-ESCAPED - Safe from XSS #}
<h1>{{ appointment.title }}</h1>

{# ❌ DANGEROUS - Output without escaping #}
<h1>{{ appointment.title|raw }}</h1>

{# ✅ SAFE - Explicitly escaped #}
<h1>{{ appointment.title|escape('html') }}</h1>
```

### Best Practices:

1. **Never Use the `|raw` Filter**
   ```twig
   {# Bad - User input could contain JavaScript #}
   <p>{{ user.bio|raw }}</p>
   
   {# Good - Auto-escaped by default #}
   <p>{{ user.bio }}</p>
   ```

2. **Escape When Outputting User Data**
   ```twig
   {# User comment in HTML context #}
   <div class="comment">{{ comment.text }}</div>
   
   {# User data in JavaScript context - must escape as JS #}
   <script>
       const userName = "{{ user.name|escape('js') }}";
   </script>
   
   {# User data in HTML attribute context #}
   <input value="{{ user.name|escape('html_attr') }}" />
   
   {# User data in URL context #}
   <a href="{{ path('app_user_profile', {'slug': user.slug|escape('url')}) }}">Profile</a>
   ```

3. **Content Security Policy (CSP) Headers**

**File:** Create `src/EventSubscriber/SecurityHeadersSubscriber.php`

```php
<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class SecurityHeadersSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => 'onKernelResponse',
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        $response = $event->getResponse();

        // Prevent clickjacking
        $response->headers->set('X-Frame-Options', 'DENY');

        // Prevent MIME type sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // XSS Protection
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // Content Security Policy - strict policy
        $response->headers->set(
            'Content-Security-Policy',
            "default-src 'self'; " .
            "script-src 'self' 'unsafe-inline'; " .  // Only if needed
            "style-src 'self' 'unsafe-inline'; " .    // Only if needed
            "img-src 'self' data: https:; " .
            "font-src 'self'; " .
            "connect-src 'self'; " .
            "frame-ancestors 'none'; " .
            "base-uri 'self'; " .
            "form-action 'self'"
        );

        // Referrer Policy
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
```

### Twig Configuration for Enhanced Security

**File:** [config/packages/twig.yaml](config/packages/twig.yaml)

Ensure auto-escaping is enabled (it should be by default):
```yaml
twig:
    default_path: '%kernel.project_dir%/templates'
    auto_escape: true  # Enable automatic escaping
    autoescape_service: null
    autoescape_service_method: null
```

---

## 3. Cross-Site Request Forgery (CSRF) Prevention ✅

### Current Status: **PROTECTED**

Symfony includes built-in CSRF protection. All forms automatically include CSRF tokens.

### How It Works:

**In Controllers:**
```php
// ✅ Already protected in PatientController.php
if ($this->isCsrfTokenValid('delete'.$patient->getId(), $request->getPayload()->getString('_token'))) {
    $entityManager->remove($patient);
    $entityManager->flush();
}
```

**In Forms (Automatic):**
```php
// File: src/Form/AppointmentType.php
public function buildForm(FormBuilderInterface $builder, array $options): void
{
    $builder
        ->add('appointmentDate')
        ->add('status')
        // CSRF token field added automatically
        ;
}
```

**In Templates:**
```twig
{# The {{ csrf_token() }} is auto-included in forms #}
<form method="POST">
    {{ form_widget(form) }}
    {# Form automatically includes: #}
    {# <input type="hidden" name="_token" value="..."> #}
    <button type="submit">Submit</button>
</form>

{# For custom forms without Symfony Form component: #}
<form method="POST">
    <input type="hidden" name="_token" value="{{ csrf_token('form_id') }}">
    <!-- other fields -->
</form>
```

### Configure CSRF in Framework

**File:** [config/packages/framework.yaml](config/packages/framework.yaml)

Add CSRF configuration:
```yaml
framework:
    secret: '%env(APP_SECRET)%'
    session: true
    csrf_protection:
        enabled: true
        field_name: _token  # Standard field name
```

---

## 4. Authentication & Password Security ✅

### Current Status: **PROTECTED**

Your project uses Symfony Security with password hashing.

### Password Hashing Configuration

**File:** [config/packages/security.yaml](config/packages/security.yaml)

Current configuration is secure:
```yaml
security:
    password_hashers:
        Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: 'auto'
```

The `auto` setting uses the strongest available algorithm (bcrypt/argon2id).

### Best Practice Implementation:

**File:** [src/Controller/RegistrationController.php](src/Controller/RegistrationController.php)

Example for secure password handling:
```php
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

public function register(
    Request $request,
    EntityManagerInterface $entityManager,
    UserPasswordHasherInterface $passwordHasher
): Response {
    $user = new User();
    // ... populate user data ...
    
    // Hash password - NEVER store plain passwords
    if ($plainPassword = $form->get('plainPassword')->getData()) {
        $user->setPassword(
            $passwordHasher->hashPassword($user, $plainPassword)
        );
    }
    
    $entityManager->persist($user);
    $entityManager->flush();
}
```

---

## 5. Input Validation ✅

### Implement Strict Validation

**File:** [src/Entity/Appointment.php](src/Entity/Appointment.php)

Example with validation constraints:
```php
use Symfony\Component\Validator\Constraints as Assert;

class Appointment
{
    #[Assert\NotBlank(message: "Date is required")]
    #[Assert\Type(\DateTime::class)]
    private \DateTime $appointmentDate;

    #[Assert\Choice(choices: ['pending', 'confirmed', 'completed', 'cancelled'])]
    private string $status = 'pending';

    #[Assert\Length(min: 5, max: 255)]
    private string $reason;
}
```

**File:** [src/Form/AppointmentType.php](src/Form/AppointmentType.php)

Add validation in forms:
```php
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextType;

public function buildForm(FormBuilderInterface $builder, array $options): void
{
    $builder
        ->add('appointmentDate', null, [
            'constraints' => [
                new Assert\NotBlank(),
                new Assert\Type(\DateTime::class),
            ]
        ])
        ->add('status', ChoiceType::class, [
            'choices' => [
                'Pending' => 'pending',
                'Confirmed' => 'confirmed',
                'Completed' => 'completed',
                'Cancelled' => 'cancelled',
            ],
            'constraints' => [new Assert\Choice(['pending', 'confirmed', 'completed', 'cancelled'])],
        ])
        ->add('reason', TextType::class, [
            'constraints' => [
                new Assert\Length(['min' => 5, 'max' => 255]),
            ]
        ]);
}
```

---

## 6. Authorization & Access Control ✅

### Current Status: **PROTECTED**

Role-based access control configured in security.yaml:

```yaml
access_control:
    - { path: ^/patient, roles: ROLE_PATIENT }
    - { path: ^/doctor, roles: ROLE_DOCTOR }
    - { path: ^/register, roles: PUBLIC_ACCESS }
    - { path: ^/login, roles: PUBLIC_ACCESS }
    - { path: ^/admin, roles: ROLE_ADMIN }
```

### Enhanced Authorization Example

**File:** [src/Controller/AppointmentController.php](src/Controller/AppointmentController.php)

```php
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/appointment')]
#[IsGranted('ROLE_PATIENT')]  // Require ROLE_PATIENT for all actions
final class AppointmentController extends AbstractController
{
    #[Route('/{id}', name: 'app_appointment_show')]
    #[IsGranted('ROLE_PATIENT')]
    public function show(Appointment $appointment): Response
    {
        // Verify patient owns this appointment
        $this->denyAccessUnlessGranted('view', $appointment);
        
        return $this->render('appointment/show.html.twig', [
            'appointment' => $appointment,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_appointment_edit', methods: ['GET', 'POST'])]
    public function edit(
        Appointment $appointment,
        Request $request,
        EntityManagerInterface $entityManager
    ): Response {
        // Verify patient owns this appointment
        $this->denyAccessUnlessGranted('edit', $appointment);
        
        // ... rest of method ...
    }
}
```

Create a Voter for appointment access:

**File:** Create [src/Security/AppointmentVoter.php](src/Security/AppointmentVoter.php)

```php
<?php

namespace App\Security;

use App\Entity\Appointment;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class AppointmentVoter extends Voter
{
    public const VIEW = 'view';
    public const EDIT = 'edit';
    public const DELETE = 'delete';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::EDIT, self::DELETE])
            && $subject instanceof Appointment;
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token
    ): bool {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        /** @var Appointment $appointment */
        $appointment = $subject;

        return match($attribute) {
            self::VIEW => $this->canView($appointment, $user),
            self::EDIT => $this->canEdit($appointment, $user),
            self::DELETE => $this->canDelete($appointment, $user),
            default => false,
        };
    }

    private function canView(Appointment $appointment, User $user): bool
    {
        // Patient can view their own appointments
        if ($user->getPatient() && $appointment->getPatient() === $user->getPatient()) {
            return true;
        }
        // Doctor can view appointments assigned to them
        if ($user->getDoctor() && $appointment->getDoctor() === $user->getDoctor()) {
            return true;
        }
        return false;
    }

    private function canEdit(Appointment $appointment, User $user): bool
    {
        return $this->canView($appointment, $user);
    }

    private function canDelete(Appointment $appointment, User $user): bool
    {
        return $this->canView($appointment, $user);
    }
}
```

---

## 7. Secure HTTP Headers Configuration

### Add to Framework Configuration

**File:** [config/packages/framework.yaml](config/packages/framework.yaml)

```yaml
framework:
    secret: '%env(APP_SECRET)%'
    session: true
    csrf_protection:
        enabled: true
    http_client:
        max_redirects: 5  # Prevent redirect loops
```

### Create Event Subscriber (mentioned above)

Create: [src/EventSubscriber/SecurityHeadersSubscriber.php](src/EventSubscriber/SecurityHeadersSubscriber.php)

This adds security headers like:
- `X-Frame-Options: DENY` - Prevent clickjacking
- `X-Content-Type-Options: nosniff` - Prevent MIME sniffing
- `Content-Security-Policy` - Restrict resource loading
- `Referrer-Policy` - Control referrer information

---

## 8. Data Protection & Privacy

### Sensitive Data Handling

**Best Practices:**

1. **Never Log Passwords or Tokens**
   ```php
   // Bad
   $this->logger->info("User password: " . $password);
   
   // Good
   $this->logger->info("User authenticated");
   ```

2. **Encrypt Sensitive Data at Rest**
   ```php
   use Symfony\Component\Security\Core\Encoder\EncoderFactoryInterface;
   
   // For PII data, consider encryption
   ```

3. **Use HTTPS in Production**
   - Configure in `.env` for production
   - Set `FORCE_HTTPS=true`

4. **Limit Data Exposure in API Responses**
   ```php
   // Only return necessary fields
   return $this->json([
       'id' => $user->getId(),
       'name' => $user->getName(),
       // Don't include:
       // 'password' => $user->getPassword(),
       // 'email' => $user->getEmail(),
   ]);
   ```

---

## 9. Rate Limiting (Recommended)

Install RateLimiter bundle:
```bash
composer require symfony/rate-limiter
```

**Configure:** [config/packages/rate_limiter.yaml](config/packages/rate_limiter.yaml)

```yaml
framework:
    rate_limiter:
        login:
            policy: 'sliding_window'
            limit: 5
            interval: '15 minutes'
```

**Use in Controller:**
```php
use Symfony\Component\RateLimiter\RateLimiterFactory;

#[Route('/login', methods: ['POST'])]
public function login(RateLimiterFactory $loginLimiter): Response
{
    $limiter = $loginLimiter->create($this->getUser()?->getId() ?? $request->getClientIp());
    
    if (false === $limiter->consume(1)->isAccepted()) {
        throw $this->createAccessDeniedException('Too many login attempts');
    }
    
    // ... rest of login logic ...
}
```

---

## 10. Security Testing

### Add Security Tests

**File:** Create [tests/Security/XSSTest.php](tests/Security/XSSTest.php)

```php
<?php

namespace App\Tests\Security;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class XSSTest extends WebTestCase
{
    public function testXSSProtectionInAppointmentTitle(): void
    {
        $client = static::createClient();
        
        // Try to create appointment with XSS payload
        $xssPayload = '<script>alert("XSS")</script>';
        
        $response = $client->request('POST', '/appointment/new', [
            'appointment' => [
                'title' => $xssPayload,
                // ... other fields ...
            ]
        ]);
        
        // Response should have escaped content
        $this->assertStringNotContainsString('<script>', $response->getContent());
        $this->assertStringContainsString('&lt;script&gt;', $response->getContent());
    }
}
```

---

## Security Checklist

- [x] **SQL Injection** - Using Doctrine ORM with parameterized queries
- [x] **XSS** - Twig auto-escaping enabled
- [x] **CSRF** - Symfony CSRF protection enabled
- [x] **Password Hashing** - bcrypt/argon2id with auto algorithm
- [x] **Authentication** - Custom authenticator configured
- [x] **Authorization** - Role-based access control (RBAC)
- [x] **Input Validation** - Form validation enabled
- [ ] **HTTPS** - Configure in production
- [ ] **Rate Limiting** - Optional, can be added
- [ ] **Secrets Management** - Use environment variables (`.env` not in git)
- [ ] **Dependency Auditing** - Run `composer audit` regularly
- [ ] **Security Headers** - Add SecurityHeadersSubscriber

---

## Running Security Checks

```bash
# Check for known vulnerabilities in dependencies
composer audit

# Run tests
php bin/phpunit

# Check code quality
php bin/console lint:yaml
php bin/console lint:twig
```

---

## Security Best Practices Summary

1. ✅ **Always parameterize queries** - Never concatenate user input into SQL
2. ✅ **Escape output** - Default Twig escaping is good, but be explicit
3. ✅ **Validate input** - Use Symfony Validators on entities and forms
4. ✅ **Hash passwords** - Use Symfony's password hasher
5. ✅ **Use CSRF tokens** - Enabled by default in forms
6. ✅ **Implement authorization** - Use voters and `#[IsGranted]` attributes
7. ✅ **Add security headers** - Prevent clickjacking, XSS, MIME sniffing
8. ✅ **Keep dependencies updated** - Run `composer update` and `composer audit`
9. ✅ **Never log sensitive data** - Passwords, tokens, PII
10. ✅ **Use HTTPS in production** - Always, especially for authentication

---

## References

- [Symfony Security Documentation](https://symfony.com/doc/current/security.html)
- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [Twig Template Security](https://twig.symfony.com/doc/2.x/api.html#escaper-extension)
- [Doctrine ORM Query Builder](https://www.doctrine-project.org/projects/doctrine-orm/en/2.14/reference/query-builder.html)
