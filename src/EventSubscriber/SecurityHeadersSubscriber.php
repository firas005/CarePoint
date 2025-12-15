<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Security Headers Event Subscriber
 * 
 * Adds important HTTP security headers to all responses to protect against:
 * - Clickjacking attacks (X-Frame-Options)
 * - MIME type sniffing (X-Content-Type-Options)
 * - XSS attacks (X-XSS-Protection, Content-Security-Policy)
 * - Other security issues
 */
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
        // Skip if not the main request
        if (!$event->isMainRequest()) {
            return;
        }

        $response = $event->getResponse();

        // Prevent clickjacking attacks
        // DENY - Page cannot be displayed in a frame at all
        // SAMEORIGIN - Page can only be displayed in a frame on the same origin
        $response->headers->set('X-Frame-Options', 'DENY');

        // Prevent MIME type sniffing (Content-Sniffing)
        // Tells browser to not guess the MIME type; use what is declared
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // XSS Protection header (for older browsers)
        // 1; mode=block - if XSS attack is detected, block the page
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // Content Security Policy - prevents inline scripts and external script loading
        // This is a strict policy; adjust 'unsafe-inline' if necessary for your app
        $csp = "default-src 'self'; " .                    // Default: only same origin
                "script-src 'self' 'unsafe-inline'; " .   // Scripts: same origin + inline
                "style-src 'self' 'unsafe-inline'; " .    // Styles: same origin + inline
                "img-src 'self' data: https:; " .         // Images: same origin + data URLs + https
                "font-src 'self'; " .                     // Fonts: same origin only
                "connect-src 'self'; " .                  // AJAX/WebSocket: same origin only
                "frame-ancestors 'none'; " .              // Prevent framing
                "base-uri 'self'; " .                     // Restrict <base> tag
                "form-action 'self'";                     // Form submissions: same origin only

        $response->headers->set('Content-Security-Policy', $csp);

        // Referrer Policy - controls how much referrer info is shared
        // strict-origin-when-cross-origin - full URL for same-origin, origin for cross-origin
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Feature Policy / Permissions Policy - restrict browser features
        // Disable access to sensitive features
        $response->headers->set(
            'Permissions-Policy',
            'geolocation=(), microphone=(), camera=(), payment=(), usb=(), magnetometer=(), gyroscope=(), accelerometer=()'
        );
    }
}
