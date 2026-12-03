# PulseCheck

Watches your URLs and emails you when one goes down. Small Laravel app, does one thing well.

What it does:
- Add endpoints with check frequency
- Logs status code + response time
- Sends email on failure

Stack: Laravel, MySQL, Scheduler

Run it:
```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
php artisan schedule:work
```


## Security and data ownership

- Endpoint records belong to the authenticated user. All list, detail, edit, toggle and delete operations are owner-scoped.
- Monitoring targets must resolve to public IP addresses and use HTTP/HTTPS standard ports. The worker re-resolves the hostname, pins the checked IP for the request, and does not follow redirects.
- The monitoring worker requires the PHP cURL extension for DNS pinning; it fails closed when cURL is unavailable.
- Existing endpoints created before the ownership migration retain a null owner and are intentionally hidden from user dashboards. Assign ownership through a reviewed migration before exposing those records; do not automatically assign them to the first registrant.
- Run `php artisan migrate` and `php artisan test` after deploying these changes.
