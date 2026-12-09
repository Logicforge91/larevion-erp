<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_finance_workflow_screens_are_route_backed(): void
    {
        $this->signInAs('school_admin');

        $screens = [
            'dashboard' => 'Fee Management',
            'categories' => 'Fee categories',
            'structure' => 'Fee structure',
            'collection' => 'Fee collection',
            'invoice' => 'Fee invoices',
            'receipt' => 'Payment receipt',
            'outstanding' => 'Outstanding fees',
            'refunds' => 'Refund requests',
            'scholarships' => 'Scholarships',
            'income' => 'Income',
            'expenses' => 'Expenses',
            'accounts' => 'Accounts',
            'reconciliation' => 'Bank reconciliation',
            'reports' => 'Financial reports',
        ];

        $this->get('/school-admin/finance')->assertSuccessful()->assertSee('Fee Management', false);

        foreach ($screens as $screen => $heading) {
            $this->get('/school-admin/finance/'.$screen)
                ->assertSuccessful()
                ->assertSee($heading, false)
                ->assertSee('school-admin-submenu-finance', false);
        }
    }

    public function test_finance_screens_expose_the_requested_components(): void
    {
        $this->signInAs('school_admin');

        $this->get('/school-admin/finance/dashboard')
            ->assertSee('Collection progress', false)
            ->assertSee('Billed from invoices', false)
            ->assertSee('No fee transactions', false);

        $this->get('/school-admin/finance/categories')
            ->assertSee('Fee name', false)
            ->assertSee('Description', false)
            ->assertSee('0 categories', false);

        $this->get('/school-admin/finance/structure')
            ->assertSee('Academic fee structures', false)
            ->assertSee('0 configured structures', false);

        $this->get('/school-admin/finance/collection')
            ->assertSee('Student fee balances', false)
            ->assertSee('Payment method', false);

        $this->get('/school-admin/finance/invoice')
            ->assertSee('Fee invoices', false)
            ->assertSee('Itemized charges', false);

        $this->get('/school-admin/finance/receipt')
            ->assertSee('Official payment receipt', false)
            ->assertSee('Download PDF', false);

        $this->get('/school-admin/finance/outstanding')
            ->assertSee('Outstanding by class', false)
            ->assertSee('Send reminders', false);

        $this->get('/school-admin/finance/refunds')
            ->assertSee('Refund requests', false)
            ->assertSee('Documents', false);

        $this->get('/school-admin/finance/scholarships')
            ->assertSee('Scholarship awards', false)
            ->assertSee('Eligibility', false);

        $this->get('/school-admin/finance/income')
            ->assertSee('Income entries', false)
            ->assertSee('Category', false);

        $this->get('/school-admin/finance/expenses')
            ->assertSee('Expense entries', false)
            ->assertSee('Vendor', false);

        $this->get('/school-admin/finance/accounts')
            ->assertSee('Chart of accounts', false)
            ->assertSee('Recent ledger', false);

        $this->get('/school-admin/finance/reconciliation')
            ->assertSee('Bank and ERP transactions', false)
            ->assertSee('Auto-match', false);

        $this->get('/school-admin/finance/reports')
            ->assertSee('Available reports', false)
            ->assertSee('Date from', false)
            ->assertSee('Branch', false);
    }
}
