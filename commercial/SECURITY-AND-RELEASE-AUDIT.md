# PulseCheck — Security and Commercial Release Audit

Reviewed: 2026-12-03. Scope: README, Composer manifest, web routes, authentication controller, and endpoint controller. No tests or runtime deployment were executed.

## Confirmed release blockers

### Critical: endpoint ownership is not enforced in inspected controller
The web routes require authentication, but `EndpointController` uses unscoped `Endpoint::...` queries and route-bound `Endpoint $endpoint` parameters for index/show/edit/update/delete/toggle. The inspected code does not scope endpoint access to the authenticated user. If endpoints belong to individual users, this creates a potential cross-account data access and modification vulnerability.

**Required:** enforce ownership in every query and route binding, add policy authorization, and test that user A cannot view, update, toggle, or delete user B's endpoints. Review the database schema and ping-log relations before choosing the exact ownership key.

### High: SSRF risk in user-configurable monitoring URLs
Users can submit arbitrary URLs and HTTP methods. A monitoring service that fetches customer-supplied URLs can be abused to access localhost, private network ranges, cloud metadata endpoints, or internal services unless outbound destinations are restricted.

**Required:** validate DNS and resolved IP addresses, block loopback/private/link-local/multicast/reserved ranges, re-check redirects, restrict schemes and ports, and apply network-level egress controls. Add tests for DNS rebinding and redirect-to-private-IP scenarios.

### High: legacy dependency baseline
The project declares Laravel 9 and PHP ^8.0. This is an older framework/runtime baseline and should be upgraded to a currently supported Laravel/PHP combination before commercial distribution. Review the lockfile and dependency advisories as part of the upgrade.

## Product and packaging gaps

- README documents manual scheduler startup using `php artisan schedule:work`; production deployment needs a persistent scheduler/worker strategy and operational monitoring.
- README documents email on failure, but mail provider configuration and delivery/retry behavior must be verified in a staging environment.
- Current product scope is a small endpoint monitor: URL, check frequency, status code, response time and email alert. Do not claim advanced alert channels, multi-region checks, SLA reporting, or high availability unless implemented and tested.
- Confirm whether users can register freely and whether the intended commercial model is single-tenant self-hosted or multi-tenant hosted.

## Release checklist

- [ ] Implement and test endpoint ownership/policies.
- [ ] Harden outbound URL validation and redirect/DNS resolution against SSRF.
- [ ] Upgrade Laravel/PHP and run Composer security audit.
- [ ] Add automated tests for auth, endpoint CRUD authorization, monitor scheduling, failures, alert delivery, and retry behavior.
- [ ] Verify scheduler and queue process behavior after restart.
- [ ] Test mail delivery with a sandbox provider.
- [ ] Add deployment guide, backup/restore, environment reference, and operational troubleshooting.
- [ ] Run a clean installation and record test evidence.

## Status

**NOT READY FOR COMMERCIAL RELEASE** until ownership enforcement and SSRF defenses are verified and the legacy dependency baseline is addressed. No application code was modified; this is an audit-only commit.
