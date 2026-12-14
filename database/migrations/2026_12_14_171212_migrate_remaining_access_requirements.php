<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const REQUIREMENTS = [
        'ACTION App\\Http\\Controllers\\Api\\SchoolAdmin\\StudentController::index / students view' => ['students.view'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\DocumentManagementController::authorizeDocument / medical record' => ['students.medical.view'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\DocumentManagementController::download / documents view' => ['documents.view'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\DocumentManagementController::index / documents view' => ['documents.view'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\DocumentManagementController::versions / documents view' => ['documents.view'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\Platform\\SchoolManagementController::branding / schools branding update' => ['schools.branding.update'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\Platform\\SchoolManagementController::show / schools view' => ['schools.view'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\Platform\\SchoolManagementController::update / schools update' => ['schools.update'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\StudentManagementController::export / students export' => ['students.export'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\StudentManagementController::index / students view' => ['students.view'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\StudentManagementController::previewPromotion / students update' => ['students.update'],
        'ACTION App\\Http\\Controllers\\OperationsController::destroyBranch / settings update' => ['settings.update'],
        'ACTION App\\Http\\Controllers\\OperationsController::destroyDepartment / settings update' => ['settings.update'],
        'ACTION App\\Http\\Controllers\\OperationsController::storeBranch / settings update' => ['settings.update'],
        'ACTION App\\Http\\Controllers\\OperationsController::storeDepartment / settings update' => ['settings.update'],
        'ACTION App\\Http\\Controllers\\OperationsController::storeUser / users invite' => ['users.invite'],
        'ACTION App\\Http\\Controllers\\OperationsController::updateBranch / settings update' => ['settings.update'],
        'ACTION App\\Http\\Controllers\\OperationsController::updateBranding / settings update' => ['settings.update'],
        'ACTION App\\Http\\Controllers\\OperationsController::updateDepartment / settings update' => ['settings.update'],
        'ACTION App\\Http\\Controllers\\OperationsController::updateSchoolProfile / settings update' => ['settings.update'],
        'ACTION App\\Http\\Controllers\\OperationsController::updateSchoolSettings / settings update' => ['settings.update'],
        'ACTION App\\Http\\Controllers\\OperationsController::updateUserStatus / settings update' => ['settings.update'],

        'ACTION App\\Http\\Controllers\\Api\\SchoolAdmin\\AttendanceController::store / attendance create' => ['attendance.create'],
        'ACTION App\\Http\\Controllers\\Api\\SchoolAdmin\\FeeManagementController::authorizeStudentScope / fees collect' => ['fees.collect'],
        'ACTION App\\Http\\Controllers\\Api\\SchoolAdmin\\FinanceController::store / fees collect' => ['fees.collect'],
        'ACTION App\\Http\\Controllers\\Api\\SchoolAdmin\\PaymentController::authorizeOnlinePayment / fees collect' => ['fees.collect'],
        'ACTION App\\Http\\Controllers\\Api\\SchoolAdmin\\StudentController::destroy / students archive' => ['students.archive'],
        'ACTION App\\Http\\Controllers\\Api\\SchoolAdmin\\StudentController::show / students view' => ['students.view'],
        'ACTION App\\Http\\Controllers\\Api\\SchoolAdmin\\StudentController::store / students create' => ['students.create'],
        'ACTION App\\Http\\Controllers\\Api\\SchoolAdmin\\StudentController::update / students update' => ['students.update'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\AttendanceManagementController::applyLeave / attendance create' => ['attendance.create'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\AttendanceManagementController::bulkStudents / attendance create' => ['attendance.create'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\AttendanceManagementController::requestCorrection / attendance correct' => ['attendance.correct'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\AttendanceManagementController::studentSummary / attendance view' => ['attendance.view'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\AuthController::invite / users invite' => ['users.invite'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\DocumentManagementController::addVersion / documents upload' => ['documents.upload'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\DocumentManagementController::authorizeDocument / hr view' => ['hr.view'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\DocumentManagementController::downloadCertificate / certificates view' => ['certificates.view'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\DocumentManagementController::generate / certificates generate' => ['certificates.generate'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\DocumentManagementController::review / documents verify' => ['documents.verify'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\DocumentManagementController::store / documents upload' => ['documents.upload'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\DocumentManagementController::store / hr view' => ['hr.view'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\DocumentManagementController::store / students medical manage' => ['students.medical.manage'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\StudentManagementController::approveTransfer / students update' => ['students.update'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\StudentManagementController::attachGuardian / students update' => ['students.update'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\StudentManagementController::createEnrollment / students update' => ['students.update'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\StudentManagementController::executePromotion / students update' => ['students.update'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\StudentManagementController::import / students create' => ['students.create'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\StudentManagementController::transfer / students update' => ['students.update'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\StudentManagementController::transferCertificate / certificates generate' => ['certificates.generate'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\StudentManagementController::uploadDocuments / students update' => ['students.update'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\StudentManagementController::withdraw / students archive' => ['students.archive'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\TenantSettingsController::index / tenant settings view' => ['tenant.settings.view'],
        'ACTION App\\Http\\Controllers\\Api\\V1\\TenantSettingsController::update / tenant settings update' => ['tenant.settings.update'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::download / documents view' => ['documents.view'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::download / students medical view' => ['students.medical.view'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::downloadCertificate / certificates view' => ['certificates.view'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::downloadReceipt / fees view' => ['fees.view'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::downloadVersion / documents view' => ['documents.view'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::generateCertificate / certificates generate' => ['certificates.generate'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::generateIdCards / certificates generate' => ['certificates.generate'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::index / certificates view' => ['certificates.view'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::index / documents manage templates' => ['documents.manage_templates'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::index / documents view' => ['documents.view'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::index / fees view' => ['fees.view'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::review / documents verify' => ['documents.verify'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::showIdCards / certificates generate' => ['certificates.generate'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::store / documents upload' => ['documents.upload'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::store / hr view' => ['hr.view'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::store / students medical manage' => ['students.medical.manage'],
        'ACTION App\\Http\\Controllers\\DocumentLibraryController::storeTemplate / documents manage templates' => ['documents.manage_templates'],
        'ACTION App\\Http\\Controllers\\MarketplaceController::authorizeMarketplaceUser' => ['marketplace.buyer'],
        'ACTION App\\Http\\Controllers\\OperationsController::assignUserRoles / users assign roles' => ['users.assign_roles'],
        'ACTION App\\Http\\Controllers\\OperationsController::createRole / roles manage' => ['roles.manage'],
        'ACTION App\\Http\\Controllers\\OperationsController::render / permissions view' => ['permissions.view'],
        'ACTION App\\Http\\Controllers\\OperationsController::render / roles manage' => ['roles.manage'],
        'ACTION App\\Http\\Controllers\\OperationsController::render / roles view' => ['roles.view'],
        'ACTION App\\Http\\Controllers\\OperationsController::render / users assign roles' => ['users.assign_roles'],
        'ACTION App\\Http\\Controllers\\OperationsController::rows / settings update' => ['settings.update'],
        'ACTION App\\Http\\Controllers\\OperationsController::show / roles view' => ['roles.view'],
        'ACTION App\\Http\\Controllers\\OperationsController::updateRolePermissions / roles manage' => ['roles.manage'],
        'ACTION App\\Http\\Requests\\GenerateCertificateRequest::authorize / certificates generate' => ['certificates.generate'],
        'ACTION App\\Http\\Requests\\StoreDocumentRequest::authorize / documents upload' => ['documents.upload'],
        'ACTION App\\Http\\Requests\\StoreDocumentTemplateRequest::authorize / documents manage templates' => ['documents.manage_templates'],
        'ACTION App\\Policies\\StudentPolicy::archive / students archive' => ['students.archive'],
        'ACTION App\\Policies\\StudentPolicy::create / students create' => ['students.create'],
        'ACTION App\\Policies\\StudentPolicy::manageMedical / students medical manage' => ['students.medical.manage'],
        'ACTION App\\Policies\\StudentPolicy::update / students update' => ['students.update'],
        'ACTION App\\Policies\\StudentPolicy::view / students view' => ['students.view'],
        'ACTION App\\Policies\\StudentPolicy::viewAny / students view' => ['students.view'],
        'ACTION App\\Policies\\StudentPolicy::viewMedical / students medical view' => ['students.medical.view'],
        'DELETE api/v1/health/emergency-contacts/{id}' => ['health.delete'],
        'DELETE api/v1/help-desk/tickets/{id}' => ['help-desk.delete'],
        'DELETE workspace/modules/health/emergency-contacts/{contact}' => ['health.delete'],
        'DELETE workspace/modules/help-desk/tickets/{ticket}' => ['help-desk.delete'],
        'GET api/v1/health/clinic-visits' => ['health.view'],
        'GET api/v1/health/dashboard' => ['health.view'],
        'GET api/v1/health/emergency-contacts' => ['health.view'],
        'GET api/v1/health/incidents' => ['health.view'],
        'GET api/v1/health/medical-records' => ['health.view'],
        'GET api/v1/help-desk/dashboard' => ['help-desk.view'],
        'GET api/v1/help-desk/tickets' => ['help-desk.view'],
        'GET api/v1/help-desk/tickets/{id}' => ['help-desk.view'],
        'GET api/v1/help-desk/tickets/{id}/attachments' => ['help-desk.view'],
        'GET api/v1/help-desk/tickets/{id}/replies' => ['help-desk.view'],
        'MODULE admission' => ['admissions.view'],
        'MODULE core' => ['dashboard.view'],
        'MODULE settings / permissions' => ['permissions.view'],
        'MODULE settings / roles' => ['roles.view'],
        'MODULE settings / roles-permissions' => ['roles.view'],
        'PATCH api/v1/health/clinic-visits/{id}' => ['health.update'],
        'PATCH api/v1/health/emergency-contacts/{id}' => ['health.update'],
        'PATCH api/v1/health/incidents/{id}' => ['health.update'],
        'PATCH api/v1/help-desk/tickets/{id}' => ['help-desk.update'],
        'PATCH workspace/modules/health/clinic-visits/{visit}' => ['health.update'],
        'PATCH workspace/modules/health/emergency-contacts/{contact}' => ['health.update'],
        'PATCH workspace/modules/health/incidents/{incident}' => ['health.update'],
        'PATCH workspace/modules/help-desk/tickets/{ticket}' => ['help-desk.update'],
        'POST api/v1/health/clinic-visits' => ['health.create'],
        'POST api/v1/health/clinic-visits/{id}/discharge' => ['health.update'],
        'POST api/v1/health/clinic-visits/{id}/refer' => ['health.update'],
        'POST api/v1/health/emergency-contacts' => ['health.create'],
        'POST api/v1/health/incidents' => ['health.create'],
        'POST api/v1/health/incidents/{id}/status' => ['health.update'],
        'POST api/v1/health/students/{id}/medical-records' => ['health.create'],
        'POST api/v1/help-desk/tickets' => ['help-desk.create'],
        'POST api/v1/help-desk/tickets/{id}/assign' => ['help-desk.update'],
        'POST api/v1/help-desk/tickets/{id}/attachments' => ['help-desk.update'],
        'POST api/v1/help-desk/tickets/{id}/replies' => ['help-desk.update'],
        'POST api/v1/help-desk/tickets/{id}/status' => ['help-desk.update'],
        'POST workspace/modules/health/clinic-visits' => ['health.create'],
        'POST workspace/modules/health/clinic-visits/{visit}/discharge' => ['health.update'],
        'POST workspace/modules/health/clinic-visits/{visit}/refer' => ['health.update'],
        'POST workspace/modules/health/emergency-contacts' => ['health.create'],
        'POST workspace/modules/health/incidents' => ['health.create'],
        'POST workspace/modules/health/incidents/{incident}/status' => ['health.update'],
        'POST workspace/modules/health/medical-records' => ['health.create'],
        'POST workspace/modules/help-desk/tickets' => ['help-desk.create'],
        'POST workspace/modules/help-desk/tickets/{ticket}/assign' => ['help-desk.update'],
        'POST workspace/modules/help-desk/tickets/{ticket}/attachments' => ['help-desk.update'],
        'POST workspace/modules/help-desk/tickets/{ticket}/replies' => ['help-desk.update'],
        'POST workspace/modules/help-desk/tickets/{ticket}/status' => ['help-desk.update'],
    ];

    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table): void {
            $table->boolean('full_platform_access')->default(false);
        });
        DB::table('roles')->whereNull('tenant_id')->where('slug', 'super_admin')->update(['full_platform_access' => true]);
        $requirements = self::REQUIREMENTS;
        foreach (DB::table('permissions')->get() as $permission) {
            if (str_ends_with($permission->name, '.view')) {
                $requirements['MODULE '.substr($permission->name, 0, -5)] ??= [$permission->name];
            }
            if (in_array($permission->action, ['create', 'update', 'delete'], true)) {
                $requirements['ACTION Record '.$permission->module.' / '.$permission->action] = [$permission->name];
            }
        }
        foreach (['create', 'update', 'delete'] as $action) {
            $requirements['ACTION Record settings / '.$action] = ['settings.update'];
        }
        foreach ($requirements as $key => $permissions) {
            foreach ($permissions as $name) {
                [$module, $action] = explode('.', $name, 2);
                DB::table('permissions')->insertOrIgnore(['name' => $name, 'module' => $module, 'action' => $action, 'created_at' => now(), 'updated_at' => now()]);
                $id = DB::table('permissions')->where('name', $name)->value('id');
                DB::table('route_permission_requirements')->insertOrIgnore(['endpoint' => $key, 'permission_id' => $id]);
            }
        }
        $buyer = DB::table('permissions')->where('name', 'marketplace.buyer')->value('id');
        foreach (DB::table('roles')->whereNull('tenant_id')->whereIn('slug', ['super_admin', 'school_admin', 'principal', 'accountant', 'parent'])->pluck('id') as $roleId) {
            DB::table('role_permissions')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $buyer, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        DB::table('route_permission_requirements')->whereIn('endpoint', array_keys(self::REQUIREMENTS))->orWhere('endpoint', 'like', 'MODULE %')->orWhere('endpoint', 'like', 'ACTION Record %')->delete();
        DB::table('permissions')->where('name', 'marketplace.buyer')->delete();
        Schema::table('roles', function (Blueprint $table): void {
            $table->dropColumn('full_platform_access');
        });
    }
};
