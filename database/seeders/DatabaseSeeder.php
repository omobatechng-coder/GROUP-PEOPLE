<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Department;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\WhatsappTemplate;
use App\Services\RetentionService;
use Illuminate\Database\Seeder;

/**
 * Clean Production-Ready Bootstrap Seeder.
 *
 * Seeds ONLY genuine organisational structure and governance defaults:
 * - The 3 participating companies (Sol-Taylor Investments Limited, Meat Connoisseur Nigeria, WARE LOG CO LTD)
 * - Clean baseline departments
 * - The 9 enterprise RBAC roles
 * - Nigeria Labour Act s. 75 + NDPA record-category retention policies
 * - Default WhatsApp template placeholders and system settings
 *
 * NEVER seeds fictional employees, sample photographs, fake messages, or pre-created login accounts.
 * The first owner account is created securely through the protected one-time /setup flow.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed the 9 Enterprise RBAC Roles
        $rolesData = [
            [
                'slug' => 'group_super_admin',
                'name' => 'Group Super Administrator',
                'scope_level' => 'group',
                'description' => 'Full administrative authority across TEAMHUB and all participating companies.',
                'requires_mfa' => true,
                'permissions' => ['*'],
            ],
            [
                'slug' => 'group_hr_admin',
                'name' => 'Group HR Administrator',
                'scope_level' => 'group',
                'description' => 'Central HR governance across all companies, including sensitive PII, approvals, compliance, and reporting.',
                'requires_mfa' => true,
                'permissions' => [
                    'dashboard.view', 'companies.view', 'companies.manage',
                    'employees.view', 'employees.manage', 'employees.view_sensitive',
                    'celebrations.view', 'celebrations.manage', 'celebrations.approve',
                    'communications.view', 'communications.manage', 'communications.approve',
                    'hr.onboarding', 'hr.offboarding', 'hr.documents', 'hr.leave', 'hr.leave.approve',
                    'hr.training', 'hr.performance', 'hr.recognition', 'hr.feedback', 'hr.feedback.confidential',
                    'calendar.view', 'calendar.manage', 'reports.view', 'reports.export',
                    'compliance.view', 'compliance.manage', 'audit.view',
                ],
            ],
            [
                'slug' => 'group_comms_admin',
                'name' => 'Group Communications Administrator',
                'scope_level' => 'group',
                'description' => 'Manages group-wide and company communications, celebrations, templates, and calendar events.',
                'requires_mfa' => false,
                'permissions' => [
                    'dashboard.view', 'companies.view', 'employees.view',
                    'celebrations.view', 'celebrations.manage', 'celebrations.approve',
                    'communications.view', 'communications.manage', 'communications.approve',
                    'calendar.view', 'calendar.manage', 'reports.view', 'reports.export',
                    'hr.recognition',
                ],
            ],
            [
                'slug' => 'company_admin',
                'name' => 'Company Administrator',
                'scope_level' => 'company',
                'description' => 'Full operational management scoped strictly to assigned company.',
                'requires_mfa' => true,
                'permissions' => [
                    'dashboard.view', 'companies.view', 'companies.manage',
                    'employees.view', 'employees.manage', 'employees.view_sensitive',
                    'celebrations.view', 'celebrations.manage', 'celebrations.approve',
                    'communications.view', 'communications.manage', 'communications.approve',
                    'hr.onboarding', 'hr.offboarding', 'hr.documents', 'hr.leave', 'hr.leave.approve',
                    'hr.training', 'hr.performance', 'hr.recognition', 'hr.feedback', 'hr.feedback.confidential',
                    'calendar.view', 'calendar.manage', 'reports.view', 'reports.export',
                    'compliance.view',
                ],
            ],
            [
                'slug' => 'company_hr_officer',
                'name' => 'Company HR Officer',
                'scope_level' => 'company',
                'description' => 'Handles day-to-day HR workflows, staff records, onboarding, leave, and documents within assigned company.',
                'requires_mfa' => false,
                'permissions' => [
                    'dashboard.view', 'companies.view',
                    'employees.view', 'employees.manage', 'employees.view_sensitive',
                    'celebrations.view', 'celebrations.manage',
                    'communications.view', 'communications.manage',
                    'hr.onboarding', 'hr.offboarding', 'hr.documents', 'hr.leave', 'hr.leave.approve',
                    'hr.training', 'hr.performance', 'hr.recognition', 'hr.feedback',
                    'calendar.view', 'calendar.manage', 'reports.view',
                ],
            ],
            [
                'slug' => 'department_manager',
                'name' => 'Department Manager',
                'scope_level' => 'department',
                'description' => 'Manages team members, leave approvals, training, performance reviews, and nominations within assigned department.',
                'requires_mfa' => false,
                'permissions' => [
                    'dashboard.view', 'employees.view',
                    'celebrations.view', 'communications.view',
                    'hr.leave', 'hr.leave.approve', 'hr.training', 'hr.performance', 'hr.recognition', 'hr.feedback',
                    'calendar.view', 'reports.view',
                ],
            ],
            [
                'slug' => 'employee',
                'name' => 'Employee',
                'scope_level' => 'self',
                'description' => 'Self-service access to personal profile, leave requests, announcements, acknowledgements, and feedback.',
                'requires_mfa' => false,
                'permissions' => [
                    'dashboard.view', 'self.profile', 'hr.leave', 'hr.training', 'hr.feedback', 'calendar.view', 'communications.view',
                ],
            ],
            [
                'slug' => 'auditor',
                'name' => 'Auditor',
                'scope_level' => 'group',
                'description' => 'Read-only oversight of reports, compliance logs, retention status, and audit trails across all companies.',
                'requires_mfa' => true,
                'permissions' => [
                    'dashboard.view', 'companies.view', 'employees.view', 'reports.view', 'reports.export',
                    'compliance.view', 'audit.view', 'calendar.view', 'communications.view', 'celebrations.view',
                ],
            ],
            [
                'slug' => 'tech_sys_admin',
                'name' => 'Technical System Administrator',
                'scope_level' => 'group',
                'description' => 'Manages system configuration, users, integrations (WhatsApp/SMS/SMTP), backups, and security logs.',
                'requires_mfa' => true,
                'permissions' => [
                    'dashboard.view', 'companies.view', 'users.manage', 'settings.manage',
                    'integrations.manage', 'backups.manage', 'audit.view', 'compliance.view',
                ],
            ],
        ];

        foreach ($rolesData as $r) {
            Role::updateOrCreate(['slug' => $r['slug']], $r);
        }

        // 2. Preserve / Seed the Three Genuine Participating Companies (NO demo placeholders)
        $solTaylor = Company::updateOrCreate(['code' => 'STI'], [
            'name' => 'Sol-Taylor Investments Limited',
            'short_name' => 'SOL-TAYLOR INVESTMENTS LIMITED',
            'legal_name' => 'Sol-Taylor Investments Limited',
            'logo_path' => '/images/companies/sol-taylor.svg',
            'primary_color' => '#1B365D',
            'secondary_color' => '#B48A3E',
            'communication_sender_name' => 'Sol-Taylor Investments Limited',
            'status' => 'active',
            'is_demo' => false,
            'settings' => [
                'birthday_auto_draft' => true,
                'require_birthday_approval' => true,
                'default_annual_leave_days' => 20,
            ],
        ]);

        $meatConn = Company::updateOrCreate(['code' => 'MCN'], [
            'name' => 'Meat Connoisseur Nigeria',
            'short_name' => 'MEAT CONNOISSEUR NIGERIA',
            'legal_name' => 'Meat Connoisseur Nigeria',
            'logo_path' => '/images/companies/meat-connoisseur.svg',
            'primary_color' => '#7A1E2C',
            'secondary_color' => '#B86B5A',
            'communication_sender_name' => 'Meat Connoisseur Nigeria',
            'status' => 'active',
            'is_demo' => false,
            'settings' => [
                'birthday_auto_draft' => true,
                'require_birthday_approval' => true,
                'default_annual_leave_days' => 20,
            ],
        ]);

        $wareLog = Company::updateOrCreate(['code' => 'WLG'], [
            'name' => 'WARE LOG CO LTD',
            'short_name' => 'WARE LOG CO LTD',
            'legal_name' => 'WARE LOG CO LTD',
            'logo_path' => '/images/companies/ware-log.svg',
            'primary_color' => '#144E63',
            'secondary_color' => '#1E7B8A',
            'communication_sender_name' => 'WARE LOG CO LTD',
            'status' => 'active',
            'is_demo' => false,
            'settings' => [
                'birthday_auto_draft' => true,
                'require_birthday_approval' => true,
                'default_annual_leave_days' => 20,
            ],
        ]);

        // 3. Clean Standard Organisational Departments (without fictional department heads)
        $deptDefinitions = [
            [$solTaylor, 'Executive & Management', 'STI-EXC'],
            [$solTaylor, 'Finance & Accounts', 'STI-FIN'],
            [$solTaylor, 'Human Resources & Administration', 'STI-HR'],
            [$solTaylor, 'Legal & Compliance', 'STI-LGL'],
            [$solTaylor, 'Operations', 'STI-OPS'],

            [$meatConn, 'Operations & Processing', 'MCN-OPS'],
            [$meatConn, 'Quality Assurance & Cold Chain', 'MCN-QA'],
            [$meatConn, 'Retail & Customer Service', 'MCN-RET'],
            [$meatConn, 'Sales & Distribution', 'MCN-SLS'],
            [$meatConn, 'Administration & Accounts', 'MCN-ADM'],

            [$wareLog, 'Warehouse Operations', 'WLG-WHO'],
            [$wareLog, 'Fleet & Transport', 'WLG-FLT'],
            [$wareLog, 'Supply Chain & Dispatch', 'WLG-SCP'],
            [$wareLog, 'Health, Safety & Environment', 'WLG-HSE'],
            [$wareLog, 'Administration & Accounts', 'WLG-ADM'],
        ];

        foreach ($deptDefinitions as [$co, $name, $code]) {
            Department::updateOrCreate(
                ['company_id' => $co->id, 'name' => $name],
                ['code' => $code, 'status' => 'active']
            );
        }

        // 4. Granular Record-Category Retention Policies (Labour Act s. 75 + NDPA Storage Limitation)
        RetentionService::seedDefaults();

        // 5. WhatsApp Template Definitions (Not submitted until configured with Meta)
        $waTemplates = [
            ['teamhub_birthday_greeting', 'UTILITY', 'Happy Birthday {{1}}! Warm wishes from Management and your colleagues at {{2}}. Reply STOP to opt out.'],
            ['teamhub_company_announcement', 'UTILITY', 'Important update from {{1}}: {{2}}.'],
            ['teamhub_staff_welcome', 'UTILITY', 'Hello {{1}}, welcome to {{2}} on TEAMHUB.'],
        ];
        foreach ($waTemplates as [$name, $cat, $preview]) {
            WhatsappTemplate::firstOrCreate(
                ['name' => $name],
                [
                    'category' => $cat,
                    'language' => 'en',
                    'body_preview' => $preview,
                    'meta_status' => 'not_submitted',
                ]
            );
        }

        // 6. Core System Settings (only if not already set)
        $defaults = [
            ['branding', 'portal_name', 'TEAMHUB'],
            ['branding', 'portal_tagline', 'ONE TEAM. THREE COMPANIES. ONE HUB.'],
            ['compliance', 'retention_years', '3'],
            ['automation', 'birthday_require_approval', '1'],
            ['automation', 'birthday_draft_days_ahead', '30'],
            ['automation', 'birthday_send_time', '08:00'],
        ];
        foreach ($defaults as [$grp, $key, $val]) {
            if (SystemSetting::where('key', $key)->doesntExist()) {
                SystemSetting::setValue($grp, $key, $val, false, null);
            }
        }
    }
}
