# Duplicate Code Detection — Refactoring Example

## Problem detected

`assertSchool()` is duplicated 9× across services (5 lines each):

- `CommunicationService.php:354-358`
- `EventsService.php:298-302`
- `FrontOfficeService.php:480-484`
- `HealthService.php:316-320`
- `HostelService.php:415-419`
- `HrService.php:509-513`
- `InventoryService.php:522-526`
- `TransportAllocationService.php:111-115`
- `TransportMaintenanceService.php:54-58`

## Refactoring — extract into a trait

Create `app/Concerns/AssertsSchoolTenancy.php`:

```php
<?php

namespace App\Concerns;

use App\Models\School;

trait AssertsSchoolTenancy
{
    protected function assertSchool(School $school, object $model): void
    {
        abort_unless((int) $model->school_id === (int) $school->getKey(), 404);
    }
}
```

Update each service to use the trait and delete the local method:

```php
<?php

namespace App\Services;

use App\Concerns\AssertsSchoolTenancy;
use App\Models\School;

class CommunicationService
{
    use AssertsSchoolTenancy;

    // ... delete the old private assertSchool() method
}
```

## Verification

Run after refactoring:

```bash
composer duplicate:check
```

Expected: `assertSchool` group disappears; duplication % drops below 5%.

## CI gate

```bash
# .github/workflows/ci.yml
- name: Duplicate code detection
  run: composer duplicate:check
```
