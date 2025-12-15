# Security Configuration for CarePoint

## CSRF Protection
In framework configuration, ensure CSRF protection is enabled (it is by default):

```yaml
framework:
    csrf_protection:
        enabled: true
        field_name: _token
```

## Content Security Policy
Security headers are automatically applied via the SecurityHeadersSubscriber:
- X-Frame-Options: DENY (prevents clickjacking)
- X-Content-Type-Options: nosniff (prevents MIME sniffing)
- X-XSS-Protection: 1; mode=block (XSS protection)
- Content-Security-Policy: strict policy (prevents inline scripts)
- Referrer-Policy: strict-origin-when-cross-origin (controls referrer)
- Permissions-Policy: restricts sensitive browser features

## Password Security
Passwords are hashed using bcrypt/argon2id (auto):
- Never log passwords
- Never display passwords in responses
- Use Symfony's UserPasswordHasherInterface for hashing

## Input Validation
All forms should validate input:
- Use Symfony Validators
- Implement custom validation logic in entities
- Escape output in templates (Twig auto-escapes)

## SQL Injection Prevention
- Always use QueryBuilder with named parameters
- Never concatenate user input into queries
- Use `setParameter()` for all user-supplied values

## Authorization
- Use #[IsGranted] attribute for route protection
- Implement Voter classes for fine-grained access control
- Check user permissions before modifying resources
- AppointmentVoter controls access to appointments

## Security Testing
Run these commands regularly:

```bash
# Check for known vulnerabilities
composer audit

# Run tests
php bin/phpunit

# Validate YAML files
php bin/console lint:yaml config/

# Validate Twig templates
php bin/console lint:twig templates/
```

## Environment Variables
Never commit sensitive data. Use .env.local (gitignored):
- APP_SECRET - Keep this private
- DATABASE_URL - Database credentials
- MAILER_DSN - Email credentials
- Any API keys or tokens

Example .env.local:
```env
APP_SECRET=your-secret-key-here
DATABASE_URL="mysql://user:password@127.0.0.1:3306/carepoint"
MAILER_DSN=null://null
```

## HTTPS in Production
- Set FORCE_HTTPS=true in production
- Always use HTTPS for login and sensitive operations
- Configure security headers for HTTPS

## Additional Recommendations

### 1. Implement Rate Limiting
Prevent brute force attacks on login:
```bash
composer require symfony/rate-limiter
```

### 2. Add Logging
Monitor security events:
- Failed login attempts
- Authorization failures
- Suspicious activities

### 3. Regular Updates
Keep dependencies secure:
```bash
composer update
composer audit
```

### 4. Security Monitoring
- Monitor error logs
- Track failed login attempts
- Alert on suspicious activities

### 5. User Education
- Advise users on password security
- Explain security features
- Provide security guidelines

## Deployment Checklist

- [ ] Set APP_ENV=prod
- [ ] Set APP_DEBUG=false
- [ ] Use HTTPS for all traffic
- [ ] Configure security headers
- [ ] Set up log monitoring
- [ ] Configure rate limiting
- [ ] Enable CSRF protection
- [ ] Configure password hashing
- [ ] Implement access control
- [ ] Test authorization thoroughly
- [ ] Run `composer audit` before deployment
- [ ] Backup database regularly
- [ ] Keep dependencies updated
