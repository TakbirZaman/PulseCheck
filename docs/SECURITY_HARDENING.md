# Endpoint ownership and outbound request security

## Ownership
- Each newly created endpoint is associated with the authenticated user.
- Dashboard, list, detail, update, delete, toggle, and ping-history reads are scoped to that owner.
- Scheduled monitoring skips legacy records without an owner.
- The ownership migration intentionally leaves existing endpoints unassigned. Review and assign them to verified users before enabling them again.

## SSRF protections
- Only HTTP and HTTPS destinations on standard ports are accepted.
- URL credentials, local hostnames, literal private/reserved IPs, and DNS names resolving to private/reserved IPs are rejected.
- The hostname is checked again immediately before each ping.
- Redirect following is disabled so a public URL cannot redirect the worker to a private address.
- TLS certificate verification remains enabled; connection timeout is capped at five seconds and total timeout at 30 seconds.

DNS validation alone cannot completely eliminate DNS rebinding between validation and connection. Production deployments must also enforce outbound network policy at the worker/container/host level: deny loopback, private, link-local, multicast, metadata-service and other non-public ranges for both IPv4 and IPv6. Prefer a dedicated egress proxy that resolves and pins the destination address.

## Deployment
1. Run `php artisan migrate`.
2. Review legacy endpoints with `user_id IS NULL`; assign each to its verified owner or delete it.
3. Keep the queue worker and Laravel scheduler running.
4. Configure mail delivery and queue retries in production.
5. Run `php artisan test`.
