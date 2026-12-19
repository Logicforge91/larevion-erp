# Code Quality & Security Testing Strategy

Larevion ERP — Laravel 13 / PHP 8.3

This document defines the testing strategy for code quality and security across the application, plus a CI/CD integration framework.

## 1. Static Code Analysis

### Definition & Objective
Static code analysis inspects source code without executing it to detect syntax errors, security vulnerabilities (SQL injection, XSS, insecure deserialization), coding-standard violations, type mismatches, and potential bugs. The objective is to catch defects and security issues early, before code is merged or deployed.

### Recommended Tools

| Category | Open Source | Commercial |
|---|---|---|
| PHP static analysis | PHPStan, Psalm, Larastan | SonarQube (community/enterprise), PHPStorm Inspections |
| Security linting | gosec (Go), Semgrep (multi-lang), ESLint (JS) | Snyk Code, GitHub Advanced Security (CodeQL), Checkmarx, Fortify |
| Code formatting | Laravel Pint | — |

### Implementation Examples

**PHPStan baseline (`phpstan.neon.dist`):**
```neon
includes:
    - vendor/nunomaduro/larastan/extension.neon

parameters:
    level: 5
    paths:
        - app
        - database/factories
        - database/seeders
    ignoreErrors:
        -
            message: '#^Call to an undefined method#'
            path: app/Repositories
    checkMissingIterableValueType: false
```

**Pint configuration (`pint.json`):**
```json
{
    "preset": "laravel"
}
```

**Semgrep security rule (`.semgrep/rules/php-security.yaml`):**
```yaml
rules:
  - id: laravel-raw-sql
    patterns:
      - pattern: DB::raw($QUERY)
    message: Avoid DB::raw; use query builder bindings to prevent SQL injection.
    languages: [php]
    severity: ERROR
```

**Test case template (Pest):**
```php
<?php

use App\Models\User;

it('validates user input before persisting', function () {
    $user = User::factory()->make(['email' => 'invalid-email']);

    expect(fn () => $user->save())->toThrow(\Illuminate\Validation\ValidationException::class);
});
```

**CI commands:**
```bash
vendor/bin/pint --test --format agent
vendor/bin/phpstan analyse --no-progress
vendor/bin/semgrep --config .semgrep/rules/php-security.yaml app/
```

---

## 2. Code Coverage Testing

### Definition & Objective
Code coverage measures the percentage of source code executed by automated tests. The objective is to identify untested code paths, ensure critical business logic is exercised, and enforce a minimum coverage threshold in CI. Coverage is a quality signal, not a correctness guarantee.

### Recommended Tools

| Category | Open Source | Commercial |
|---|---|---|
| PHP coverage | PHPUnit (`--coverage-clover` / `--coverage-html`), Pest coverage plugin, Xdebug | SonarQube, Codecov, Coveralls |
| JS coverage | Vitest (`@vitest/coverage-v8`), Istanbul/nyc | Codecov, SonarQube |

### Implementation Examples

**PHPUnit coverage configuration (`phpunit.xml` additions):**
```xml
<logging>
    <coverage type="clover" output="coverage/clover.xml"/>
    <coverage type="html" output="coverage/html"/>
</logging>
<source>
    <include>
        <directory>app</directory>
    </include>
</source>
```

**Run coverage:**
```bash
php vendor/bin/phpunit --coverage-clover coverage/clover.xml
vendor/bin/pest --coverage --coverage-clover coverage/clover.xml
```

**Vitest coverage (`vitest.config.js`):**
```js
import { defineConfig } from 'vitest/config';

export default defineConfig({
    test: {
        coverage: {
            provider: 'v8',
            reporter: ['text', 'json', 'html'],
            include: ['resources/js/**/*.{js,ts,vue}'],
            thresholds: {
                lines: 80,
                functions: 80,
                branches: 70,
            },
        },
    },
});
```

**Test case template (Pest feature test with coverage assertion):**
```php
<?php

use App\Models\Order;
use App\Models\User;

it('covers order placement flow for authenticated buyer', function () {
    $buyer = User::factory()->create(['role' => 'buyer']);

    $response = $this->actingAs($buyer)
        ->postJson('/api/orders', [
            'items' => [['product_id' => 1, 'quantity' => 2]],
        ]);

    $response->assertCreated();
    expect(Order::where('user_id', $buyer->id)->exists())->toBeTrue();
});
```

**Coverage threshold enforcement (CI):**
```bash
# Fail build if project coverage drops below 80%
vendor/bin/phpunit --coverage-clover coverage/clover.xml --coverage-text
# Parse clover.xml and fail if < 80% (script in scripts/ci/coverage-gate.php)
```

---

## 3. Duplicate Code Detection

### Definition & Objective
Duplicate code detection identifies repeated code blocks (copy-pasted logic) across the codebase. The objective is to reduce maintenance burden, ensure bug fixes apply everywhere, and enforce DRY principles. Duplication often signals a missing abstraction.

### Recommended Tools

| Category | Open Source | Commercial |
|---|---|---|
| PHP duplication | PHPCPD (PHP Copy-Paste Detector), PHPMD | SonarQube, CodeClimate |
| Multi-language duplication | PMD CPD, jscpd | SonarQube |

### Implementation Examples

**PHPCPD run:**
```bash
vendor/bin/phpcpd app --exclude app/Exceptions --min-lines 5 --min-tokens 50
```

**PHPCPD XML report for CI:**
```bash
vendor/bin/phpcpd app --log-pmd build/duplication.xml
```

**Example refactor target (before → after):**

Before (duplicated in two controllers):
```php
$total = $order->items->sum(fn ($item) => $item->price * $item->quantity);
$tax = $total * config('erp.tax_rate');
$grandTotal = $total + $tax;
```

After (single service method):
```php
// app/Services/OrderPricingService.php
class OrderPricingService
{
    public function calculate(Order $order): array
    {
        $subtotal = $order->items->sum(fn ($item) => $item->price * $item->quantity);
        $tax = $subtotal * config('erp.tax_rate');

        return [
            'subtotal' => $subtotal,
            'tax' => $tax,
            'grand_total' => $subtotal + $tax,
        ];
    }
}
```

**Test case template:**
```php
<?php

use App\Services\OrderPricingService;
use App\Models\Order;

it('calculates order pricing consistently', function () {
    $order = Order::factory()->hasItems(3)->create();

    $pricing = (new OrderPricingService())->calculate($order);

    expect($pricing['grand_total'])
        ->toBe($pricing['subtotal'] + $pricing['tax']);
});
```

---

## 4. Unused and Dead Code Detection

### Definition & Objective
Unused/dead code detection finds classes, methods, properties, routes, and assets that are no longer referenced. The objective is to reduce attack surface, improve maintainability, shorten build/deploy times, and avoid carrying obsolete logic into production.

### Recommended Tools

| Category | Open Source | Commercial |
|---|---|---|
| PHP dead code | PHPStan (unused-code rules), Rector, Dead Code Detector (dg/bypass-finals) | SonarQube, PHPStorm |
| JS dead code | Vite build tree-shaking, esbuild, Terser | SonarQube |
| Routes/config | `php artisan route:list`, `php artisan config:cache` audit | — |

### Implementation Examples

**Detect unused classes with PHPStan:**
```bash
vendor/bin/phpstan analyse --level=max app --error-format=table
```

**Rector dead code rule set (`rector.php`):**
```php
use Rector\CodeQuality\Rector\ClassMethod\UnusedPrivateMethodRector;
use Rector\DeadCode\Rector\ClassMethod\RemoveUnusedMethodRector;

return static function ($config) {
    $config->rule(UnusedPrivateMethodRector::class);
    $config->rule(RemoveUnusedMethodRector::class);
};
```

**Audit unused routes:**
```bash
php artisan route:list --except-vendor --json > build/routes.json
# Cross-reference against controller/action references in app/Http/Controllers
```

**Audit unused Blade views:**
```bash
# Find views referenced in controllers vs. views present
grep -rho "view('[^']*')" app/Http/Controllers | sort -u > build/used-views.txt
ls resources/views | sort -u > build/all-views.txt
comm -23 build/all-views.txt build/used-views.txt  # candidates for removal
```

**Test case template (route existence guard):**
```php
<?php

it('exposes every registered API route in OpenAPI spec', function () {
    $routes = collect(app('router')->getRoutes())
        ->filter(fn ($r) => str_starts_with($r->uri, 'api/'))
        ->pluck('uri');

    $spec = json_decode(file_get_contents(base_path('docs/openapi.json')), true);

    foreach ($routes as $route) {
        expect(array_key_exists($route, $spec['paths'] ?? []))->toBeTrue();
    }
});
```

---

## 5. Dependency Vulnerability Testing

### Definition & Objective
Dependency vulnerability testing scans third-party packages (Composer, NPM) for known CVEs and vulnerable versions. The objective is to prevent supply-chain attacks, vulnerable transitive dependencies, and outdated packages from reaching production.

### Recommended Tools

| Category | Open Source | Commercial |
|---|---|---|
| PHP/Composer | composer audit, Roave/security-advisories, composer-unused | Snyk Open Source, GitHub Dependabot, Black Duck, WhiteSource |
| NPM | npm audit, audit-ci, npm-check-updates | Snyk, Sonatype Nexus, GitHub Advanced Security |

### Implementation Examples

**Composer audit:**
```bash
composer audit
# Exit non-zero if advisories found (CI gate)
```

**Roave/security-advisories (blocks installs of vulnerable packages):**
```bash
composer require --dev roave/security-advisories
```

**NPM audit with CI gate:**
```bash
npm audit --audit-level=moderate
# or
npx audit-ci --moderate --exit-code=1
```

**Dependabot config (`.github/dependabot.yml`):**
```yaml
version: 2
updates:
  - package-ecosystem: "composer"
    directory: "/"
    schedule:
      interval: "weekly"
    open-pull-requests-limit: 5
  - package-ecosystem: "npm"
    directory: "/"
    schedule:
      interval: "weekly"
```

**Test case template (locked dependency integrity):**
```php
<?php

it('fails when composer.lock is out of sync with composer.json', function () {
    exec('composer validate --no-check-publish --strict', $output, $code);
    expect($code)->toBe(0);
});
```

---

## 6. Input Validation Testing

### Definition & Objective
Input validation testing verifies that all user-supplied data (request bodies, query parameters, headers, file uploads, cookies) is validated, sanitized, and rejected when malformed or malicious. The objective is to prevent injection attacks (SQLi, XSS, command injection), mass assignment, and business-logic bypasses.

### Recommended Tools

| Category | Open Source | Commercial |
|---|---|---|
| Validation | Laravel Form Requests, Laravel Validation, HTMLPurifier | Burp Suite Professional, OWASP ZAP |
| Fuzzing | OWASP ZAP, ffuf, Burp Suite Community | Burp Suite Professional, AppScan |
| DAST | OWASP ZAP, Nuclei | Burp Suite, Netsparker, Acunetix |

### Implementation Examples

**Laravel Form Request (`app/Http/Requests/StoreOrderRequest.php`):**
```php
<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'uuid', 'exists:customers,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'uuid', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function failedValidation(\Illuminate\Contracts\Validation\Validator $validator): void
    {
        throw new \Illuminate\Http\Exceptions\HttpResponseException(
            response()->json(['errors' => $validator->errors()], 422)
        );
    }
}
```

**Sanitization middleware example:**
```php
// app/Http/Middleware/SanitizeInput.php
public function handle($request, \Closure $next)
{
    $input = $request->all();
    array_walk_recursive($input, function (&$value) {
        if (is_string($value)) {
            $value = strip_tags($value);
        }
    });
    $request->merge($input);

    return $next($request);
}
```

**Test case templates (Pest feature tests):**
```php
<?php

use App\Models\User;

it('rejects SQL injection in search input', function () {
    $user = User::factory()->create();
    $payload = ["q" => "' OR 1=1 --"];

    $response = $this->actingAs($user)
        ->getJson('/api/products', ['query' => $payload]);

    $response->assertStatus(422);
    $response->assertJsonValidationErrors('q');
});

it('rejects XSS payload in order notes', function () {
    $user = User::factory()->create();
    $payload = "<script>alert('xss')</script>";

    $response = $this->actingAs($user)
        ->postJson('/api/orders', [
            'customer_id' => 1,
            'items' => [['product_id' => 1, 'quantity' => 1]],
            'notes' => $payload,
        ]);

    $response->assertStatus(422);
});

it('rejects mass assignment of protected fields', function () {
    $user = User::factory()->create(['role' => 'buyer']);

    $response = $this->actingAs($user)
        ->postJson('/api/orders', [
            'customer_id' => 1,
            'items' => [['product_id' => 1, 'quantity' => 1]],
            'role' => 'admin',
            'is_admin' => true,
        ]);

    $response->assertStatus(422);
    $response->assertJsonMissing(['role', 'is_admin']);
});
```

---

## 7. Session Management Testing

### Definition & Objective
Session management testing verifies that authentication tokens, sessions, and cookies are created, rotated, invalidated, and protected throughout their lifecycle. The objective is to prevent session hijacking, fixation, replay attacks, and unauthorized access after logout or privilege change.

### Recommended Tools

| Category | Open Source | Commercial |
|---|---|---|
| Session testing | Laravel HTTP tests, OWASP ZAP, curl/HTTPie | Burp Suite Professional, OWASP ZAP (advanced) |
| Token analysis | jwt-py, PyJWT | Auth0, Okta security testing |

### Implementation Examples

**Session configuration (`config/session.php` hardening):**
```php
return [
    'driver' => env('SESSION_DRIVER', 'database'),
    'lifetime' => 120,
    'expire_on_close' => true,
    'secure' => env('SESSION_SECURE_COOKIE', true),
    'http_only' => true,
    'same_site' => 'lax',
    'domain' => env('SESSION_DOMAIN'),
];
```

**Test case templates:**
```php
<?php

use App\Models\User;

it('invalidates session on logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user);
    expect($this->app['auth']->guard()->check())->toBeTrue();

    $this->post('/logout');

    expect($this->app['auth']->guard()->check())->toBeFalse();
    // Session cookie should be cleared / expired
    expect($this->response->headers->getCookies())->toContain(fn ($c) => str_contains($c->getValue(), 'deleted'));
});

it('regenerates session on login (fixation protection)', function () {
    $user = User::factory()->create(['password' => 'password']);

    $sessionIdBefore = session()->getId();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);

    $sessionIdAfter = session()->getId();
    expect($sessionIdAfter)->not->toBe($sessionIdBefore);
});

it('enforces secure and httponly flags on session cookie', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get('/dashboard');

    $cookie = collect($this->response->headers->getCookies())
        ->first(fn ($c) => $c->getName() === config('session.cookie'));

    expect($cookie->isSecure())->toBeTrue();
    expect($cookie->isHttpOnly())->toBeTrue();
    expect($cookie->getSameSite())->toBeIn(['lax', 'strict']);
});

it('terminates session after password change', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post('/user/password', [
        'current_password' => 'old',
        'password' => 'new-secret',
    ]);

    // Existing session token should no longer be valid
    $response = $this->withCookie(config('session.cookie'), 'old-token')
        ->get('/dashboard');
    $response->assertRedirect('/login');
});
```

---

## 8. Rate Limiting Testing

### Definition & Objective
Rate limiting testing verifies that API endpoints, authentication routes, and sensitive actions enforce request throttling. The objective is to mitigate brute-force attacks, credential stuffing, API abuse, and denial-of-service via request flooding.

### Recommended Tools

| Category | Open Source | Commercial |
|---|---|---|
| Rate limiting | Laravel Rate Limiter, `php artisan throttle`, ffuf, k6 | Burp Suite Intruder, Akamai, Cloudflare WAF |
| Load testing | k6, locust, hey | BlazeMeter, LoadRunner |

### Implementation Examples

**Laravel rate limiter definition (`app/Providers/RouteServiceProvider.php` or `bootstrap/app.php`):**
```php
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

RateLimiter::for('api', function (Request $request) {
    return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
});

RateLimiter::for('auth.login', function (Request $request) {
    return Limit::perMinute(5)->by($request->input('email') ?: $request->ip());
});
```

**Route with rate limit:**
```php
Route::middleware('throttle:auth.login')->post('/login', [AuthController::class, 'login']);
Route::middleware('throttle:api')->apiResource('orders', OrderController::class);
```

**Test case templates (Pest):**
```php
<?php

use App\Models\User;

it('throttles login attempts after 5 failures', function () {
    $email = 'attacker@example.com';

    foreach (range(1, 6) as $i) {
        $response = $this->postJson('/api/auth/login', ['email' => $email, 'password' => 'wrong']);
    }

    $response->assertStatus(429);
    expect($response->headers->get('Retry-After'))->not->toBeNull();
});

it('throttles API requests per authenticated user', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    foreach (range(1, 61) as $i) {
        $this->getJson('/api/orders');
    }

    $last = $this->getJson('/api/orders');
    $last->assertStatus(429);
});

it('applies different limits by endpoint', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    // Login endpoint stricter than general API
    foreach (range(1, 6) as $i) {
        $this->postJson('/api/auth/login', ['email' => 'x@y.com', 'password' => 'bad']);
    }
    $this->postJson('/api/auth/login', ['email' => 'x@y.com', 'password' => 'bad'])
        ->assertStatus(429);

    // General API still allows more
    $this->getJson('/api/orders')->assertStatus(200);
});
```

---

## 9. Contract Testing

### Definition & Objective
Contract testing verifies the interaction contracts between services (consumer → provider) without requiring full integration environments. The objective is to catch breaking API changes early, decouple service teams, and ensure backward compatibility between ERP modules, microservices, and third-party integrations.

### Recommended Tools

| Category | Open Source | Commercial |
|---|---|---|
| Contract testing | Pact (PHP/PactPHP, Go, JS), Spring Cloud Contract | Pactflow, GoCD, Postman (mock/collection contracts) |
| API schema | OpenAPI/Swagger, Rspec API documentation | Stoplight, SwaggerHub |

### Implementation Examples

**PactPHP consumer test example:**
```php
<?php

use Pact\Consumer\Pact;
use Pact\Consumer\PactPHP;

it('honors product catalog contract with inventory service', function () {
    $pact = new Pact([
        'consumer' => 'order-service',
        'provider' => 'inventory-service',
        'host' => '127.0.0.1',
        'port' => 1234,
        'log' => storage_path('logs/pact.log'),
        'dir' => base_path('pacts'),
    ]);

    $pact->uponReceiving('a request to reserve stock')
        ->withRequest('post', '/reserve', [
            'body' => ['product_id' => 'uuid', 'quantity' => 1],
        ])
        ->willRespondWith([
            'status' => 200,
            'body' => ['reserved' => true],
        ]);

    $result = $pact->execute(function ($mock) {
        $client = new \GuzzleHttp\Client(['base_uri' => $mock->getUrl()]);
        $client->post('/reserve', ['json' => ['product_id' => 'uuid', 'quantity' => 1]]);
    });

    expect($result)->toBeTrue();
    $pact->verify();
});
```

**OpenAPI contract guard (Pest):**
```php
<?php

it('conforms to OpenAPI spec for orders endpoint', function () {
    $spec = json_decode(file_get_contents(base_path('docs/openapi.json')), true);

    $response = $this->getJson('/api/orders');
    $response->assertStatus(200);

    $schema = $spec['paths']['/api/orders']['get']['responses']['200']['content']['application/json']['schema'];
    // Validate response shape against $schema (e.g., with justinrainbow/json-schema)
    $validator = new \JsonSchema\Validator;
    $validator->validate($response->json(), (object) ['$ref' => '#/definitions/OrderCollection']);

    expect($validator->isValid())->toBeTrue();
});
```

---

## 10. Architecture Testing

### Definition & Objective
Architecture testing enforces structural rules (layering, dependency direction, naming conventions, forbidden dependencies) on the codebase. The objective is to prevent architectural drift, ensure clean separation of concerns, and keep the ERP maintainable as it grows.

### Recommended Tools

| Category | Open Source | Commercial |
|---|---|---|
| PHP architecture | PHPStan, ArchUnit (PHP port), DepDep, Laravel Pint custom rules | SonarQube, Structure101 |
| JS/TS architecture | ESLint import rules, Madge, Dependency Cruiser | SonarQube |

### Implementation Examples

**PHPStan custom architecture rules (`phpstan.neon.dist`):**
```neon
parameters:
    level: max
    paths: [app]
    checkMissingIterableValueType: false

    # Forbid controllers talking directly to DB (must use services/repositories)
    checkGenericClassInNonGenericObjectType: true
```

**ArchUnit-style layer test (Pest):**
```php
<?php

use Illuminate\Support\Facades\Route;
use ReflectionClass;

it('controllers depend only on services, not repositories directly', function () {
    $controllers = glob(app_path('Http/Controllers/**/*.php'));

    foreach ($controllers as $file) {
        $class = 'App\\Http\\Controllers\\' . str_replace(['app/Http/Controllers/', '.php'], ['', ''], $file);
        $reflection = new ReflectionClass($class);

        foreach ($reflection->getMethods() as $method) {
            $parameters = $method->getParameters();
            foreach ($parameters as $param) {
                $type = $param->getType();
                if ($type && ! $type->isBuiltin()) {
                    $name = $type->getName();
                    expect(str_contains($name, 'Repository'))->toBeFalse();
                }
            }
        }
    }
});

it('routes are registered in route files, not closures in controllers', function () {
    $routes = collect(app('router')->getRoutes());
    $closureRoutes = $routes->filter(fn ($r) => $r->getAction('uses') instanceof \Closure);
    expect($closureRoutes->isEmpty())->toBeTrue();
});
```

**Madge (JS dependency circular check):**
```bash
npx madge --circular resources/js
```

---

## CI/CD Pipeline Integration Framework

The following framework enforces that every category above runs automatically, gates merges on quality/security thresholds, and produces auditable reports.

### Pipeline Stages

| Stage | Job | Command | Gate Criteria |
|---|---|---|---|
| 1. Lint & Format | `lint` | `vendor/bin/pint --test --format agent` | Exit 0 |
| 2. Static Analysis | `static-analysis` | `vendor/bin/phpstan analyse --no-progress` | Exit 0, no level-5+ errors |
| 3. Security Scan | `security` | `composer audit && npm audit --audit-level=moderate` | Exit 0, no advisories |
| 4. Unit Tests + Coverage | `test` | `php artisan test --coverage-clover coverage/clover.xml` | Coverage ≥ 80% lines/branches |
| 5. JS Unit + Coverage | `test:js` | `npm run test:unit` | Coverage ≥ 80% |
| 6. Duplication | `duplication` | `vendor/bin/phpcpd app --log-pmd build/duplication.xml` | Duplication ≤ 5% |
| 7. Contract Tests | `contracts` | `vendor/bin/pest tests/Contracts` | All pact verifications pass |
| 8. Architecture | `architecture` | `vendor/bin/pest tests/Architecture` | Exit 0 |
| 9. E2E | `e2e` | `npm run test:e2e` | All Playwright specs pass |
| 10. Deploy | `deploy` | `php artisan optimize && php artisan migrate --force` | Only on main/release branch |

### Example GitHub Actions Workflow (`.github/workflows/ci.yml`)

```yaml
name: CI / Code Quality & Security

on:
  push:
    branches: [main, develop, release/*]
  pull_request:
    branches: [main, develop]

jobs:
  quality:
    runs-on: ubuntu-latest
    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_ROOT_PASSWORD: root
          MYSQL_DATABASE: larevion_erp_testing
        ports: [3306/3306]
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: dom, curl, libxml, mbstring, zip, pcntl, pdo, sqlite, pdo_mysql, gd
          coverage: xdebug
      - run: composer install --prefer-dist --no-interaction --no-progress
      - run: npm ci
      - run: cp .env.example .env && php artisan key:generate
      - run: php artisan migrate --force --env=testing

      - name: Pint format check
        run: vendor/bin/pint --test --format agent

      - name: PHPStan static analysis
        run: vendor/bin/phpstan analyse --no-progress

      - name: Composer dependency audit
        run: composer audit

      - name: NPM dependency audit
        run: npm audit --audit-level=moderate

      - name: Run tests with coverage
        run: php artisan test --coverage-clover coverage/clover.xml --coverage-text

      - name: Duplicate code detection
        run: vendor/bin/phpcpd app --log-pmd build/duplication.xml --min-lines 5

      - name: Upload coverage to Codecov
        uses: codecov/codecov-action@v4
        with:
          files: coverage/clover.xml

  e2e:
    needs: quality
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: actions/setup-node@v4
        with: { node-version: '20' }
      - run: npm ci && npm run build
      - run: npx playwright install --with-deps
      - run: npm run test:e2e
```

### Coverage Gate Script (`scripts/ci/coverage-gate.php`)

```php
<?php

$xml = simplexml_load_file('coverage/clover.xml');
$metrics = $xml->xpath('//metrics')[0];
$linesRate = (float) $metrics['lines'];
$branchesRate = (float) $metrics['branches'];

$threshold = 0.80;

if ($linesRate < $threshold || $branchesRate < $threshold) {
    fwrite(STDERR, "Coverage gate failed: lines={$linesRate}, branches={$branchesRate}, threshold={$threshold}\n");
    exit(1);
}

echo "Coverage gate passed: lines={$linesRate}, branches={$branchesRate}\n";
exit(0);
```

### Merge Requirements Checklist

- [ ] Pint passes (`--test`)
- [ ] PHPStan passes at configured level with zero new errors
- [ ] `composer audit` and `npm audit` report zero advisories at configured severity
- [ ] PHPUnit/Pest coverage ≥ 80% lines and branches (no regressions)
- [ ] Vitest coverage ≥ 80% for frontend
- [ ] PHPCPD duplication ≤ 5%
- [ ] All contract/Pact tests pass
- [ ] All architecture tests pass
- [ ] All Playwright E2E specs pass
- [ ] Security hotspots reviewed (SonarQube / CodeQL)
- [ ] Dependabot PRs for vulnerable dependencies merged within SLA

### Remediation SLAs

| Severity | Max Time to Fix |
|---|---|
| Critical (RCE, SQLi, auth bypass) | 24 hours |
| High (XSS, IDOR, broken access control) | 3 days |
| Medium (information disclosure, weak crypto) | 1 week |
| Low (missing headers, version disclosure) | 2 weeks |

### Maintenance

- Review this strategy quarterly and after any security incident.
- Pin tool versions in `composer.lock` and `package-lock.json` to avoid surprise rule changes.
- Keep `.gitignore` excluding `coverage/`, `build/`, `pacts/` from commits.
- Store reports as workflow artifacts for audit retention (90 days).
