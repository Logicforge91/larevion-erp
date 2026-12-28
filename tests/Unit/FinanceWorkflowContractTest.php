<?php

namespace Tests\Unit;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use Tests\TestCase;

class FinanceWorkflowContractTest extends TestCase
{
    public function test_finance_mutation_routes_expose_the_real_workflows(): void
    {
        foreach ([
            ['api.finance.accounts.update', 'PUT'],
            ['api.finance.income-categories.update', 'PUT'],
            ['api.finance.expense-categories.update', 'PUT'],
            ['api.fee-categories.update', 'PUT'],
            ['api.fee-structures.update', 'PUT'],
            ['api.fee-structures.publish', 'POST'],
            ['api.scholarships.review', 'POST'],
            ['api.refund-requests.approve', 'POST'],
        ] as [$name, $method]) {
            $this->assertTrue(RouteFacade::has($name), "Missing route: {$name}");

            $route = collect(RouteFacade::getRoutes()->getRoutes())->first(fn (Route $candidate): bool => $candidate->getName() === $name);
            $this->assertNotNull($route);
            $this->assertContains($method, $route->methods());
            $this->assertContains('auth.token', $route->middleware());
            $this->assertContains('permission', $route->middleware());
            $this->assertContains('subscription.feature:finance', $route->middleware());
        }
    }

    public function test_finance_workflow_routes_are_tenant_scoped(): void
    {
        $routeNames = [
            'api.finance.accounts.update',
            'api.fee-categories.update',
            'api.fee-structures.update',
            'api.fee-structures.publish',
            'api.scholarships.review',
        ];

        foreach ($routeNames as $name) {
            $route = collect(RouteFacade::getRoutes()->getRoutes())->first(fn (Route $candidate): bool => $candidate->getName() === $name);

            $this->assertNotNull($route);
            $this->assertContains('school', $route->parameterNames());
        }
    }
}
