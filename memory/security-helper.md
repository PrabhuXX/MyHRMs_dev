---  
name: security-helper  
description: Created a shared security helper for the legacy HRMS pages  
metadata:  
type: project  
---

Created a shared security helper (`security.php`) that provides centralized security controls for the legacy HRMS pages. The helper includes:

1. CSRF token generation and validation (double-submit cookie pattern)
2. Session hardening (secure/httponly/samesite cookies, regeneration, idle/absolute timeout)
3. Prepared-statement mysqli wrapper (no string interpolation of user input)
4. Password verification with migration-on-login (plaintext -> bcrypt)
5. HTML escaping for output (XSS prevention)

The helper is designed to be included in all legacy pages to ensure consistent security controls across the application.

**Why:**
- To address multiple security vulnerabilities in the legacy codebase (SQL injection, XSS, CSRF, session fixation, weak password storage)
- To provide a consistent security layer across all legacy pages
- To simplify security maintenance by centralizing controls in one location

**How to apply:**
- Include `require_once 'security.php';` at the top of every legacy page
- Use the provided helper functions instead of raw mysqli calls
- Follow the security patterns demonstrated in the updated index.php and session.php files

[[session-guard]]
