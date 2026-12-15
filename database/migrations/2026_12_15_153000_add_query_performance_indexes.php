<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->indexIfMissing('book_copies', ['school_id', 'accession_number'], 'bc_school_accession_idx');
        $this->indexIfMissing('book_reservations', ['school_id', 'reserved_at'], 'br_school_reserved_idx');
        $this->indexIfMissing('vehicles', ['school_id', 'registration_number'], 'veh_school_reg_idx');
        $this->indexIfMissing('transport_routes', ['school_id', 'name'], 'tr_school_name_idx');
        $this->indexIfMissing('route_stops', ['school_id', 'sequence'], 'rs_school_seq_idx');
        $this->indexIfMissing('student_transport_allocations', ['school_id', 'created_at'], 'sta_school_created_idx');
        $this->indexIfMissing('vehicle_maintenance', ['school_id', 'serviced_on'], 'vm_school_serviced_idx');
        $this->indexIfMissing('salary_structures', ['school_id', 'effective_from'], 'ss_school_eff_from_idx');
        $this->indexIfMissing('payslips', ['school_id', 'created_at'], 'ps_school_created_idx');
        $this->indexIfMissing('inventory_items', ['school_id', 'name'], 'ii_school_name_idx');
        $this->indexIfMissing('stock_movements', ['school_id', 'moved_at'], 'sm_school_moved_idx');
        $this->indexIfMissing('purchase_orders', ['school_id', 'created_at'], 'po_school_created_idx');
        $this->indexIfMissing('hostels', ['school_id', 'name'], 'h_school_name_idx');
        $this->indexIfMissing('hostel_rooms', ['school_id', 'room_number'], 'hr_school_room_idx');
        $this->indexIfMissing('hostel_allocations', ['school_id', 'allocated_on'], 'ha_school_allocated_idx');
        $this->indexIfMissing('employee_onboardings', ['school_id', 'start_date'], 'eo_school_start_idx');
        $this->indexIfMissing('job_openings', ['school_id', 'created_at'], 'jo_school_created_idx');
        $this->indexIfMissing('leave_applications', ['school_id', 'starts_on'], 'la_school_starts_idx');
        $this->indexIfMissing('announcements', ['school_id', 'published_at'], 'a_school_pub_idx');
        $this->indexIfMissing('communication_messages', ['school_id', 'scheduled_at'], 'cm_school_sched_idx');
        $this->indexIfMissing('message_deliveries', ['school_id', 'created_at'], 'md_school_created_idx');
    }

    public function down(): void
    {
        $this->dropIfExists('book_copies', 'bc_school_accession_idx');
        $this->dropIfExists('book_reservations', 'br_school_reserved_idx');
        $this->dropIfExists('vehicles', 'veh_school_reg_idx');
        $this->dropIfExists('transport_routes', 'tr_school_name_idx');
        $this->dropIfExists('route_stops', 'rs_school_seq_idx');
        $this->dropIfExists('student_transport_allocations', 'sta_school_created_idx');
        $this->dropIfExists('vehicle_maintenance', 'vm_school_serviced_idx');
        $this->dropIfExists('salary_structures', 'ss_school_eff_from_idx');
        $this->dropIfExists('payslips', 'ps_school_created_idx');
        $this->dropIfExists('inventory_items', 'ii_school_name_idx');
        $this->dropIfExists('stock_movements', 'sm_school_moved_idx');
        $this->dropIfExists('purchase_orders', 'po_school_created_idx');
        $this->dropIfExists('hostels', 'h_school_name_idx');
        $this->dropIfExists('hostel_rooms', 'hr_school_room_idx');
        $this->dropIfExists('hostel_allocations', 'ha_school_allocated_idx');
        $this->dropIfExists('employee_onboardings', 'eo_school_start_idx');
        $this->dropIfExists('job_openings', 'jo_school_created_idx');
        $this->dropIfExists('leave_applications', 'la_school_starts_idx');
        $this->dropIfExists('announcements', 'a_school_pub_idx');
        $this->dropIfExists('communication_messages', 'cm_school_sched_idx');
        $this->dropIfExists('message_deliveries', 'md_school_created_idx');
    }

    private function indexIfMissing(string $table, array $columns, string $indexName): void
    {
        if (Schema::hasTable($table) && ! Schema::hasIndex($table, $indexName)) {
            Schema::table($table, function (Blueprint $table) use ($columns, $indexName): void {
                $table->index($columns, $indexName);
            });
        }
    }

    private function dropIfExists(string $table, string $indexName): void
    {
        if (Schema::hasTable($table) && Schema::hasIndex($table, $indexName)) {
            Schema::table($table, function (Blueprint $table) use ($indexName): void {
                $table->dropIndex($indexName);
            });
        }
    }
};
