<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            // Users
            'manage_users','view_users','create_users','edit_users','delete_users',
            // Departments
            'manage_departments','view_departments','view_all_departments',
            // Roles & permissions
            'manage_roles','manage_permissions','assign_roles',
            // Global
            'access_global_dashboard',
            // Security & system
            'manage_security','view_audit_logs','export_audit_logs',
            'manage_backups','manage_system_settings',
            'force_logout_users','disable_accounts','freeze_departments','reset_otp',
            // OCR documents
            'manage_ocr_documents','upload_ocr_documents','view_ocr_documents',
            'delete_ocr_documents','export_ocr_documents','alert_ocr_documents',
            'toggle_document_privacy','toggle_document_print',
            // Meter readings
            'manage_meters','view_meters','create_meter_readings','approve_meter_readings','export_meter_reports',
            // Police
            'manage_police','view_police','create_police_incidents','approve_police_reports',
            'view_confidential_incidents','assign_officers',
            // Workflows
            'manage_workflows','approve_global_actions','approve_department_actions',
            // Reports & analytics
            'export_any_report','export_department_report',
            'view_analytics','view_global_analytics','view_department_analytics',
            // Meetings
            'manage_meetings','create_meetings','view_meetings','join_meetings',
            // Notifications
            'receive_system_alerts',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // Super User — all permissions
        $superUser = Role::firstOrCreate(['name' => 'super_user']);
        $superUser->syncPermissions(Permission::all());

        // Executive Boss
        $execBoss = Role::firstOrCreate(['name' => 'executive_boss']);
        $execBoss->syncPermissions([
            'view_users','view_departments','view_all_departments','access_global_dashboard',
            'view_audit_logs','view_ocr_documents','manage_ocr_documents','alert_ocr_documents',
            'toggle_document_privacy',
            'view_meters','approve_meter_readings','export_meter_reports',
            'view_police','approve_police_reports','view_confidential_incidents',
            'approve_global_actions','approve_department_actions','manage_workflows',
            'export_any_report','view_global_analytics','view_analytics',
            'create_meetings','view_meetings','join_meetings','manage_meetings',
            'receive_system_alerts',
        ]);

        // Personal Assistant
        $pa = Role::firstOrCreate(['name' => 'personal_assistant']);
        $pa->syncPermissions([
            'view_users','view_departments',
            'upload_ocr_documents','view_ocr_documents',
            'view_meters','view_police',
            'manage_workflows','approve_department_actions',
            'export_department_report','view_department_analytics',
            'create_meetings','view_meetings','join_meetings',
            'receive_system_alerts',
        ]);

        // Head of Department
        $hod = Role::firstOrCreate(['name' => 'hod']);
        $hod->syncPermissions([
            'view_users','create_users','edit_users','view_departments',
            'upload_ocr_documents','view_ocr_documents','manage_ocr_documents',
            'alert_ocr_documents','toggle_document_privacy','delete_ocr_documents',
            'manage_meters','view_meters','create_meter_readings','approve_meter_readings','export_meter_reports',
            'manage_police','view_police','create_police_incidents','approve_police_reports',
            'view_confidential_incidents',
            'approve_department_actions','manage_workflows',
            'export_department_report','view_department_analytics','view_analytics',
            'create_meetings','view_meetings','join_meetings',
            'receive_system_alerts',
        ]);

        // Auditor — read-only
        $auditor = Role::firstOrCreate(['name' => 'auditor']);
        $auditor->syncPermissions([
            'view_users','view_departments','view_all_departments',
            'view_audit_logs','export_audit_logs',
            'view_ocr_documents',
            'view_meters','export_meter_reports',
            'view_police',
            'export_any_report','view_global_analytics','view_analytics',
            'view_meetings','join_meetings',
        ]);

        // Department Staff — basic operational
        $staff = Role::firstOrCreate(['name' => 'department_staff']);
        $staff->syncPermissions([
            'view_meters','create_meter_readings',
            'view_police','create_police_incidents',
            'upload_ocr_documents','view_ocr_documents',
            'view_department_analytics',
            'view_meetings','join_meetings',
            'receive_system_alerts',
        ]);

        $this->command->info('✅ Roles and permissions seeded.');
    }
}
