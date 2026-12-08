<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\BreachIncident;
use App\Models\CalendarEvent;
use App\Models\Celebration;
use App\Models\Company;
use App\Models\DataSubjectRequest;
use App\Models\Department;
use App\Models\Document;
use App\Models\Employment;
use App\Models\EmploymentMovement;
use App\Models\FeedbackSubmission;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\OffboardingCase;
use App\Models\OnboardingTask;
use App\Models\PerformanceCycle;
use App\Models\PerformanceReview;
use App\Models\Person;
use App\Models\ProfileChangeRequest;
use App\Models\Recognition;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Models\UserRoleAssignment;
use App\Models\WhatsappTemplate;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now('Africa/Lagos');
        $today = Carbon::today('Africa/Lagos');
        $year = (int) $today->format('Y');

        // 1. Seed Roles (All 9 required enterprise roles)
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
                'description' => 'Manages system configuration, users, integrations (WhatsApp/SMTP), backups, and security logs.',
                'requires_mfa' => true,
                'permissions' => [
                    'dashboard.view', 'companies.view', 'users.manage', 'settings.manage',
                    'integrations.manage', 'backups.manage', 'audit.view', 'compliance.view',
                ],
            ],
        ];

        $roles = [];
        foreach ($rolesData as $r) {
            $roles[$r['slug']] = Role::updateOrCreate(['slug' => $r['slug']], $r);
        }

        // 2. Seed Three Official Participating Companies (DEMO sample configuration)
        $solTaylor = Company::updateOrCreate(['code' => 'STI'], [
            'name' => 'Sol-Taylor Investments Limited',
            'short_name' => 'SOL-TAYLOR INVESTMENTS',
            'legal_name' => 'Sol-Taylor Investments Limited',
            'registration_number' => 'RC-1048291 (DEMO)',
            'address' => '14 Adeola Odeku Street, Victoria Island, Lagos, Nigeria',
            'email' => 'hr@soltaylor-demo.ng',
            'phone' => '+234 809 200 1001',
            'logo_path' => '/images/companies/sol-taylor.svg',
            'primary_color' => '#1B365D',
            'secondary_color' => '#B48A3E',
            'admin_name' => 'Babajide Balogun',
            'communication_sender_name' => 'Sol-Taylor Investments HR',
            'communication_sender_email' => 'hr@soltaylor-demo.ng',
            'status' => 'active',
            'is_demo' => true,
            'settings' => [
                'birthday_auto_draft' => true,
                'require_birthday_approval' => true,
                'default_annual_leave_days' => 20,
                'email_footer' => 'Sol-Taylor Investments Limited | Member of TEAMHUB Group',
            ],
        ]);

        $meatConn = Company::updateOrCreate(['code' => 'MCN'], [
            'name' => 'Meat Connoisseur Nigeria',
            'short_name' => 'MEAT CONNOISSEUR',
            'legal_name' => 'Meat Connoisseur Nigeria Limited',
            'registration_number' => 'RC-1589320 (DEMO)',
            'address' => '28 Admiralty Way, Lekki Phase 1, Lagos, Nigeria',
            'email' => 'people@meatconnoisseur-demo.ng',
            'phone' => '+234 809 200 2002',
            'logo_path' => '/images/companies/meat-connoisseur.svg',
            'primary_color' => '#7A1E2C',
            'secondary_color' => '#B86B5A',
            'admin_name' => 'Ngozi Nwosu',
            'communication_sender_name' => 'Meat Connoisseur Nigeria People Team',
            'communication_sender_email' => 'people@meatconnoisseur-demo.ng',
            'status' => 'active',
            'is_demo' => true,
            'settings' => [
                'birthday_auto_draft' => true,
                'require_birthday_approval' => true,
                'default_annual_leave_days' => 20,
                'email_footer' => 'Meat Connoisseur Nigeria | Member of TEAMHUB Group',
            ],
        ]);

        $wareLog = Company::updateOrCreate(['code' => 'WLG'], [
            'name' => 'WARE LOG CO LTD',
            'short_name' => 'WARE LOG',
            'legal_name' => 'WARE LOG CO LTD',
            'registration_number' => 'RC-1724415 (DEMO)',
            'address' => 'Plot 9 Logistics Crescent, Apapa / Lekki Corridor, Lagos, Nigeria',
            'email' => 'hr@warelog-demo.ng',
            'phone' => '+234 809 200 3003',
            'logo_path' => '/images/companies/ware-log.svg',
            'primary_color' => '#144E63',
            'secondary_color' => '#1E7B8A',
            'admin_name' => 'Ibrahim Danjuma',
            'communication_sender_name' => 'WARE LOG CO LTD Operations & HR',
            'communication_sender_email' => 'hr@warelog-demo.ng',
            'status' => 'active',
            'is_demo' => true,
            'settings' => [
                'birthday_auto_draft' => true,
                'require_birthday_approval' => true,
                'default_annual_leave_days' => 20,
                'email_footer' => 'WARE LOG CO LTD | Member of TEAMHUB Group',
            ],
        ]);

        // 3. Seed Departments per Company
        $depts = [];
        $deptDefinitions = [
            'STI' => [
                ['Executive & Investments', 'STI-INV', 'Oluwaseun Adeyemi', 'Victoria Island HQ'],
                ['Finance & Treasury', 'STI-FIN', 'Babajide Balogun', 'Victoria Island HQ'],
                ['Human Resources & Admin', 'STI-HR', 'Chidinma Okafor', 'Victoria Island HQ'],
                ['Legal & Compliance', 'STI-LGL', 'Funke Akintola', 'Victoria Island HQ'],
                ['Corporate Communications', 'STI-COM', 'Amina Bello', 'Victoria Island HQ'],
            ],
            'MCN' => [
                ['Operations & Processing', 'MCN-OPS', 'Emeka Eze', 'Ikeja Cold Hub'],
                ['Quality Assurance & Cold Chain', 'MCN-QA', 'Tunde Bakare', 'Ikeja Cold Hub'],
                ['Retail & Culinary Experience', 'MCN-RET', 'Ngozi Nwosu', 'Lekki Flagship'],
                ['Sales & Distribution', 'MCN-SLS', 'Kemi Adebayo', 'Lekki Flagship'],
            ],
            'WLG' => [
                ['Warehouse Operations', 'WLG-WHO', 'Ibrahim Danjuma', 'Apapa Terminal'],
                ['Fleet & Transport', 'WLG-FLT', 'Sadiq Musa', 'Apapa Terminal'],
                ['Supply Chain Planning', 'WLG-SCP', 'Bisi Adebayo', 'Lekki Free Zone'],
                ['Health, Safety & Environment', 'WLG-HSE', 'Uchechukwu Obi', 'Apapa Terminal'],
            ],
        ];

        $companyMap = ['STI' => $solTaylor, 'MCN' => $meatConn, 'WLG' => $wareLog];
        foreach ($deptDefinitions as $code => $list) {
            foreach ($list as [$name, $dCode, $head, $loc]) {
                $depts[$dCode] = Department::updateOrCreate(
                    ['company_id' => $companyMap[$code]->id, 'name' => $name],
                    ['code' => $dCode, 'head_name' => $head, 'location' => $loc, 'status' => 'active']
                );
            }
        }

        // 4. Seed Central People & Multi-Company Employments (18 people, 21 employment assignments!)
        $staffDefinitions = [
            // 1. Group Super Admin — Dual assignment (STI + WLG Advisory)
            [
                'ref' => 'TH-2026-0001', 'first' => 'Oluwaseun', 'last' => 'Adeyemi', 'pref' => 'Seun',
                'gender' => 'Male', 'dob' => $today->copy()->subYears(39)->addDays(11)->format('Y-m-d'),
                'email' => 'superadmin@teamhub.ng', 'phone' => '+2348031001001', 'photo' => 'images/demo-staff/staff-1.jpg',
                'state' => 'Ogun', 'nitf' => 'NITF-NG-901245', 'nin' => '49201847291',
                'wa_opt_in' => true, 'quals' => ['MBA Finance — Lagos Business School', 'FCA — ICAN'],
                'employments' => [
                    ['co' => 'STI', 'dept' => 'STI-INV', 'sid' => 'STI-001', 'title' => 'Group Managing Director', 'type' => 'full_time', 'status' => 'active', 'start' => '2019-03-01', 'primary' => true, 'onboard' => 'completed'],
                    ['co' => 'WLG', 'dept' => 'WLG-SCP', 'sid' => 'WLG-001', 'title' => 'Executive Director (Oversight)', 'type' => 'full_time', 'status' => 'active', 'start' => '2022-01-15', 'primary' => false, 'onboard' => 'completed'],
                ],
            ],
            // 2. Group HR Admin — Birthday in 2 days!
            [
                'ref' => 'TH-2026-0002', 'first' => 'Chidinma', 'last' => 'Okafor', 'pref' => 'Chidinma',
                'gender' => 'Female', 'dob' => $today->copy()->subYears(35)->addDays(2)->format('Y-m-d'),
                'email' => 'hr.group@teamhub.ng', 'phone' => '+2348031001002', 'photo' => 'images/demo-staff/staff-2.jpg',
                'state' => 'Anambra', 'nitf' => 'NITF-NG-901246', 'nin' => '51209481203',
                'wa_opt_in' => true, 'quals' => ['MSc Human Resource Management', 'ACIPM — CIPM Nigeria'],
                'employments' => [
                    ['co' => 'STI', 'dept' => 'STI-HR', 'sid' => 'STI-002', 'title' => 'Head of Group Human Resources', 'type' => 'full_time', 'status' => 'active', 'start' => '2020-06-01', 'primary' => true, 'onboard' => 'completed'],
                    ['co' => 'MCN', 'dept' => 'MCN-RET', 'sid' => 'MCN-001', 'title' => 'Group HR Advisory Lead', 'type' => 'part_time', 'status' => 'active', 'start' => '2023-02-01', 'primary' => false, 'onboard' => 'completed'],
                ],
            ],
            // 3. Company Admin (Sol-Taylor) — Birthday TODAY!
            [
                'ref' => 'TH-2026-0003', 'first' => 'Babajide', 'last' => 'Balogun', 'pref' => 'Jide',
                'gender' => 'Male', 'dob' => $today->copy()->subYears(41)->format('Y-m-d'),
                'email' => 'admin.soltaylor@teamhub.ng', 'phone' => '+2348031001003', 'photo' => 'images/demo-staff/staff-3.jpg',
                'state' => 'Lagos', 'nitf' => 'NITF-NG-901247', 'nin' => '38492019482',
                'wa_opt_in' => true, 'quals' => ['BSc Accounting — UNILAG', 'ACCA Certified'],
                'employments' => [
                    ['co' => 'STI', 'dept' => 'STI-FIN', 'sid' => 'STI-003', 'title' => 'Finance & Operations Controller', 'type' => 'full_time', 'status' => 'active', 'start' => '2020-01-10', 'primary' => true, 'onboard' => 'completed'],
                ],
            ],
            // 4. WARE LOG Supply Chain Lead — Birthday in 5 days!
            [
                'ref' => 'TH-2026-0004', 'first' => 'Olabisi', 'last' => 'Adebayo', 'pref' => 'Bisi',
                'gender' => 'Female', 'dob' => $today->copy()->subYears(32)->addDays(5)->format('Y-m-d'),
                'email' => 'bisi.adebayo@warelog-demo.ng', 'phone' => '+2348031001004', 'photo' => 'images/demo-staff/staff-4.jpg',
                'state' => 'Oyo', 'nitf' => 'NITF-NG-901248', 'nin' => '67291048291',
                'wa_opt_in' => true, 'quals' => ['BEng Industrial Engineering', 'CILT Nigeria Member'],
                'employments' => [
                    ['co' => 'WLG', 'dept' => 'WLG-SCP', 'sid' => 'WLG-002', 'title' => 'Supply Chain & Logistics Supervisor', 'type' => 'full_time', 'status' => 'active', 'start' => '2021-08-15', 'primary' => true, 'onboard' => 'completed'],
                    ['co' => 'MCN', 'dept' => 'MCN-QA', 'sid' => 'MCN-002', 'title' => 'Cold-Chain Distribution Coordinator', 'type' => 'part_time', 'status' => 'active', 'start' => '2024-04-01', 'primary' => false, 'onboard' => 'completed'],
                ],
            ],
            // 5. Meat Connoisseur QA Specialist — Birthday in 9 days!
            [
                'ref' => 'TH-2026-0005', 'first' => 'Tunde', 'last' => 'Bakare', 'pref' => 'Tunde',
                'gender' => 'Male', 'dob' => $today->copy()->subYears(29)->addDays(9)->format('Y-m-d'),
                'email' => 'tunde.bakare@meatconnoisseur-demo.ng', 'phone' => '+2348031001005', 'photo' => 'images/demo-staff/staff-5.jpg',
                'state' => 'Osun', 'nitf' => 'NITF-NG-901249', 'nin' => '74829104822',
                'wa_opt_in' => true, 'quals' => ['BSc Food Science & Technology', 'ISO 22000 Lead Auditor'],
                'employments' => [
                    ['co' => 'MCN', 'dept' => 'MCN-QA', 'sid' => 'MCN-003', 'title' => 'Quality Assurance & Cold Chain Lead', 'type' => 'full_time', 'status' => 'active', 'start' => '2022-03-14', 'primary' => true, 'onboard' => 'completed'],
                ],
            ],
            // 6. Group Communications Admin — Birthday in 15 days!
            [
                'ref' => 'TH-2026-0006', 'first' => 'Amina', 'last' => 'Bello', 'pref' => 'Amina',
                'gender' => 'Female', 'dob' => $today->copy()->subYears(33)->addDays(15)->format('Y-m-d'),
                'email' => 'comms@teamhub.ng', 'phone' => '+2348031001006', 'photo' => 'images/demo-staff/staff-6.jpg',
                'state' => 'Kaduna', 'nitf' => 'NITF-NG-901250', 'nin' => '81920471928',
                'wa_opt_in' => true, 'quals' => ['MA Corporate Communications', 'NIPR Associate'],
                'employments' => [
                    ['co' => 'STI', 'dept' => 'STI-COM', 'sid' => 'STI-004', 'title' => 'Group Corporate Communications Lead', 'type' => 'full_time', 'status' => 'active', 'start' => '2021-11-01', 'primary' => true, 'onboard' => 'completed'],
                ],
            ],
            // 7. Meat Connoisseur HR Officer
            [
                'ref' => 'TH-2026-0007', 'first' => 'Ngozi', 'last' => 'Nwosu', 'pref' => 'Ngozi',
                'gender' => 'Female', 'dob' => '1991-04-18',
                'email' => 'hr.meatconnoisseur@teamhub.ng', 'phone' => '+2348031001007', 'photo' => null,
                'state' => 'Enugu', 'nitf' => 'NITF-NG-901251', 'nin' => '29481029481',
                'wa_opt_in' => true, 'quals' => ['BSc Business Administration', 'CIPM Associate'],
                'employments' => [
                    ['co' => 'MCN', 'dept' => 'MCN-RET', 'sid' => 'MCN-004', 'title' => 'Company HR & Retail Coordinator', 'type' => 'full_time', 'status' => 'active', 'start' => '2021-05-03', 'primary' => true, 'onboard' => 'completed'],
                ],
            ],
            // 8. WARE LOG Department Manager
            [
                'ref' => 'TH-2026-0008', 'first' => 'Ibrahim', 'last' => 'Danjuma', 'pref' => 'Ibrahim',
                'gender' => 'Male', 'dob' => '1986-07-22',
                'email' => 'manager.warelog@teamhub.ng', 'phone' => '+2348031001008', 'photo' => null,
                'state' => 'Kano', 'nitf' => 'NITF-NG-901252', 'nin' => '91028475612',
                'wa_opt_in' => true, 'quals' => ['HND Logistics & Supply Chain', 'NEBOSH IGC'],
                'employments' => [
                    ['co' => 'WLG', 'dept' => 'WLG-WHO', 'sid' => 'WLG-003', 'title' => 'Warehouse Operations Manager', 'type' => 'full_time', 'status' => 'active', 'start' => '2020-09-01', 'primary' => true, 'onboard' => 'completed'],
                ],
            ],
            // 9. Standard Employee (has portal login for testing Employee self-service)
            [
                'ref' => 'TH-2026-0009', 'first' => 'Chukwuemeka', 'last' => 'Eze', 'pref' => 'Emeka',
                'gender' => 'Male', 'dob' => $today->copy()->subYears(31)->addDays(21)->format('Y-m-d'),
                'email' => 'employee@teamhub.ng', 'phone' => '+2348031001009', 'photo' => null,
                'state' => 'Imo', 'nitf' => 'NITF-NG-901253', 'nin' => '55482910482',
                'wa_opt_in' => true, 'quals' => ['BSc Production Management'],
                'employments' => [
                    ['co' => 'MCN', 'dept' => 'MCN-OPS', 'sid' => 'MCN-005', 'title' => 'Processing Operations Supervisor', 'type' => 'full_time', 'status' => 'active', 'start' => '2022-07-11', 'primary' => true, 'onboard' => 'completed'],
                ],
            ],
            // 10. Auditor (Sol-Taylor Legal & Compliance)
            [
                'ref' => 'TH-2026-0010', 'first' => 'Funke', 'last' => 'Akintola', 'pref' => 'Funke',
                'gender' => 'Female', 'dob' => '1988-02-14',
                'email' => 'auditor@teamhub.ng', 'phone' => '+2348031001010', 'photo' => null,
                'state' => 'Ondo', 'nitf' => 'NITF-NG-901254', 'nin' => '12398475610',
                'wa_opt_in' => false, 'quals' => ['LLB — Obafemi Awolowo University', 'BL — Nigerian Law School', 'CIPP/E'],
                'employments' => [
                    ['co' => 'STI', 'dept' => 'STI-LGL', 'sid' => 'STI-005', 'title' => 'Group Legal & Data Protection Auditor', 'type' => 'full_time', 'status' => 'active', 'start' => '2021-01-18', 'primary' => true, 'onboard' => 'completed'],
                ],
            ],
            // 11. Sol-Taylor Investment Analyst (On Leave!)
            [
                'ref' => 'TH-2026-0011', 'first' => 'Damilola', 'last' => 'Fashola', 'pref' => 'Dami',
                'gender' => 'Female', 'dob' => '1994-09-05',
                'email' => 'damilola.fashola@soltaylor-demo.ng', 'phone' => '+2348031001011', 'photo' => null,
                'state' => 'Lagos', 'nitf' => 'NITF-NG-901255', 'nin' => '45829104721',
                'wa_opt_in' => true, 'quals' => ['BSc Economics', 'CFA Level II Candidate'],
                'employments' => [
                    ['co' => 'STI', 'dept' => 'STI-INV', 'sid' => 'STI-006', 'title' => 'Senior Investment Analyst', 'type' => 'full_time', 'status' => 'on_leave', 'start' => '2022-04-04', 'primary' => true, 'onboard' => 'completed'],
                ],
            ],
            // 12. Sol-Taylor New Hire (In Onboarding!)
            [
                'ref' => 'TH-2026-0012', 'first' => 'Yusuf', 'last' => 'Abdullahi', 'pref' => 'Yusuf',
                'gender' => 'Male', 'dob' => '1996-05-27',
                'email' => 'yusuf.abdullahi@soltaylor-demo.ng', 'phone' => '+2348031001012', 'photo' => null,
                'state' => 'Abuja FCT', 'nitf' => 'NITF-NG-901256', 'nin' => '76482910293',
                'wa_opt_in' => true, 'quals' => ['BSc Finance'],
                'employments' => [
                    ['co' => 'STI', 'dept' => 'STI-FIN', 'sid' => 'STI-007', 'title' => 'Treasury Associate', 'type' => 'full_time', 'status' => 'probation', 'start' => $today->copy()->subDays(18)->format('Y-m-d'), 'primary' => true, 'onboard' => 'in_progress'],
                ],
            ],
            // 13. Meat Connoisseur Sales Lead (No portal account — external comms only!)
            [
                'ref' => 'TH-2026-0013', 'first' => 'Oluwakemi', 'last' => 'Adebayo', 'pref' => 'Kemi',
                'gender' => 'Female', 'dob' => '1990-08-19',
                'email' => 'kemi.adebayo@meatconnoisseur-demo.ng', 'phone' => '+2348031001013', 'photo' => null,
                'state' => 'Ekiti', 'nitf' => 'NITF-NG-901257', 'nin' => '34819204751',
                'wa_opt_in' => true, 'quals' => ['BSc Marketing'],
                'employments' => [
                    ['co' => 'MCN', 'dept' => 'MCN-SLS', 'sid' => 'MCN-006', 'title' => 'Key Accounts & Distribution Lead', 'type' => 'full_time', 'status' => 'active', 'start' => '2021-10-12', 'primary' => true, 'onboard' => 'completed'],
                ],
            ],
            // 14. Meat Connoisseur Cold Chain Technician (New hire in onboarding)
            [
                'ref' => 'TH-2026-0014', 'first' => 'Samuel', 'last' => 'Ogunleye', 'pref' => 'Sam',
                'gender' => 'Male', 'dob' => '1995-03-11',
                'email' => 'samuel.ogunleye@meatconnoisseur-demo.ng', 'phone' => '+2348031001014', 'photo' => null,
                'state' => 'Ogun', 'nitf' => 'NITF-NG-901258', 'nin' => '89201948201',
                'wa_opt_in' => true, 'quals' => ['ND Mechanical Engineering', 'HVAC Cold Storage Cert'],
                'employments' => [
                    ['co' => 'MCN', 'dept' => 'MCN-OPS', 'sid' => 'MCN-007', 'title' => 'Cold Storage Technician', 'type' => 'full_time', 'status' => 'probation', 'start' => $today->copy()->subDays(12)->format('Y-m-d'), 'primary' => true, 'onboard' => 'in_progress'],
                ],
            ],
            // 15. WARE LOG Fleet Supervisor (On Leave!)
            [
                'ref' => 'TH-2026-0015', 'first' => 'Sadiq', 'last' => 'Musa', 'pref' => 'Sadiq',
                'gender' => 'Male', 'dob' => '1987-10-03',
                'email' => 'sadiq.musa@warelog-demo.ng', 'phone' => '+2348031001015', 'photo' => null,
                'state' => 'Sokoto', 'nitf' => 'NITF-NG-901259', 'nin' => '41209481726',
                'wa_opt_in' => true, 'quals' => ['BSc Transport Management'],
                'employments' => [
                    ['co' => 'WLG', 'dept' => 'WLG-FLT', 'sid' => 'WLG-004', 'title' => 'Fleet & Dispatch Supervisor', 'type' => 'full_time', 'status' => 'on_leave', 'start' => '2021-02-08', 'primary' => true, 'onboard' => 'completed'],
                ],
            ],
            // 16. WARE LOG HSE Officer (Active)
            [
                'ref' => 'TH-2026-0016', 'first' => 'Uchechukwu', 'last' => 'Obi', 'pref' => 'Uche',
                'gender' => 'Male', 'dob' => $today->copy()->subYears(34)->addDays(26)->format('Y-m-d'),
                'email' => 'uche.obi@warelog-demo.ng', 'phone' => '+2348031001016', 'photo' => null,
                'state' => 'Delta', 'nitf' => 'NITF-NG-901260', 'nin' => '61920481725',
                'wa_opt_in' => true, 'quals' => ['BSc Environmental Science', 'ISPON HSE Level 3'],
                'employments' => [
                    ['co' => 'WLG', 'dept' => 'WLG-HSE', 'sid' => 'WLG-005', 'title' => 'HSE Compliance Officer', 'type' => 'full_time', 'status' => 'active', 'start' => '2022-09-01', 'primary' => true, 'onboard' => 'completed'],
                ],
            ],
            // 17. WARE LOG Inventory Clerk (In Warehouse Operations — visible to Department Manager!)
            [
                'ref' => 'TH-2026-0017', 'first' => 'Grace', 'last' => 'Oladipo', 'pref' => 'Grace',
                'gender' => 'Female', 'dob' => '1997-06-30',
                'email' => 'grace.oladipo@warelog-demo.ng', 'phone' => '+2348031001017', 'photo' => null,
                'state' => 'Kwara', 'nitf' => 'NITF-NG-901261', 'nin' => '72819204712',
                'wa_opt_in' => true, 'quals' => ['HND Purchasing & Supply'],
                'employments' => [
                    ['co' => 'WLG', 'dept' => 'WLG-WHO', 'sid' => 'WLG-006', 'title' => 'Senior Inventory Coordinator', 'type' => 'full_time', 'status' => 'active', 'start' => '2023-05-15', 'primary' => true, 'onboard' => 'completed'],
                ],
            ],
            // 18. Exited Employee (demonstrates Nigeria Labour Act 3-year post-termination retention lock!)
            [
                'ref' => 'TH-2026-0018', 'first' => 'Kelechi', 'last' => 'Nnamdi', 'pref' => 'Kelechi',
                'gender' => 'Male', 'dob' => '1989-11-12',
                'email' => 'kelechi.nnamdi@warelog-demo.ng', 'phone' => '+2348031001018', 'photo' => null,
                'state' => 'Abia', 'nitf' => 'NITF-NG-901262', 'nin' => '31920481625',
                'wa_opt_in' => false, 'quals' => ['BSc Logistics'],
                'employments' => [
                    ['co' => 'WLG', 'dept' => 'WLG-WHO', 'sid' => 'WLG-007', 'title' => 'Dispatch Coordinator', 'type' => 'full_time', 'status' => 'exited', 'start' => '2021-04-01', 'end' => $today->copy()->subMonths(4)->format('Y-m-d'), 'primary' => true, 'onboard' => 'completed', 'offboard' => 'completed'],
                ],
            ],
        ];

        $peopleByRef = [];
        $employmentsBySid = [];

        foreach ($staffDefinitions as $s) {
            $isExited = collect($s['employments'])->every(fn ($e) => $e['status'] === 'exited');
            $retentionUntil = $isExited
                ? Carbon::parse($s['employments'][0]['end'])->addYears(3)->toDateString()
                : null;

            $person = Person::updateOrCreate(
                ['staff_reference' => $s['ref']],
                [
                    'first_name' => $s['first'],
                    'last_name' => $s['last'],
                    'preferred_name' => $s['pref'],
                    'gender' => $s['gender'],
                    'date_of_birth' => $s['dob'],
                    'marital_status' => 'Married',
                    'nationality' => 'Nigerian',
                    'state_of_origin' => $s['state'],
                    'national_id_number' => $s['nin'],
                    'nitf_number' => $s['nitf'],
                    'photo_path' => $s['photo'],
                    'work_email' => $s['email'],
                    'personal_email' => Str::slug($s['first'].'.'.$s['last']).'@gmail-demo.ng',
                    'phone_primary' => $s['phone'],
                    'whatsapp_number' => $s['phone'],
                    'address' => 'Lagos Metropolitan Area, Nigeria (DEMO)',
                    'city' => 'Lagos',
                    'state' => 'Lagos',
                    'emergency_contact_name' => 'Next of Kin — '.$s['last'].' Family',
                    'emergency_contact_relationship' => 'Spouse / Family',
                    'emergency_contact_phone' => '+234805000'.substr($s['phone'], -4),
                    'qualifications' => $s['quals'],
                    'whatsapp_opt_in' => $s['wa_opt_in'],
                    'whatsapp_opt_in_at' => $s['wa_opt_in'] ? $now->copy()->subMonths(6) : null,
                    'email_opt_in' => true,
                    'email_opt_in_at' => $now->copy()->subMonths(6),
                    'privacy_notice_accepted_at' => $now->copy()->subMonths(6),
                    'retention_until' => $retentionUntil,
                    'is_demo' => true,
                ]
            );

            $peopleByRef[$s['ref']] = $person;

            foreach ($s['employments'] as $empData) {
                $company = $companyMap[$empData['co']];
                $dept = $depts[$empData['dept']];

                $emp = Employment::updateOrCreate(
                    ['company_id' => $company->id, 'staff_id' => $empData['sid']],
                    [
                        'person_id' => $person->id,
                        'department_id' => $dept->id,
                        'job_title' => $empData['title'],
                        'employment_type' => $empData['type'],
                        'employment_status' => $empData['status'],
                        'work_location' => $dept->location,
                        'start_date' => $empData['start'],
                        'confirmation_date' => $empData['status'] === 'probation' ? null : Carbon::parse($empData['start'])->addMonths(6)->toDateString(),
                        'end_date' => $empData['end'] ?? null,
                        'exit_reason' => ($empData['status'] === 'exited') ? 'Voluntary Resignation' : null,
                        'is_primary' => $empData['primary'],
                        'onboarding_status' => $empData['onboard'],
                        'offboarding_status' => $empData['offboard'] ?? 'none',
                    ]
                );

                $employmentsBySid[$empData['sid']] = $emp;

                // Seed hire movement
                EmploymentMovement::firstOrCreate(
                    ['person_id' => $person->id, 'employment_id' => $emp->id, 'movement_type' => $empData['primary'] ? 'hire' : 'company_assignment'],
                    [
                        'to_company_id' => $company->id,
                        'to_department_id' => $dept->id,
                        'new_job_title' => $empData['title'],
                        'effective_date' => $empData['start'],
                        'notes' => $empData['primary'] ? 'Initial appointment' : 'Additional multi-company assignment',
                    ]
                );

                // Seed leave balances for active staff
                if ($empData['primary'] && $empData['status'] !== 'exited') {
                    LeaveBalance::updateOrCreate(
                        ['person_id' => $person->id, 'company_id' => $company->id, 'year' => $year, 'leave_type' => 'annual'],
                        ['entitled_days' => 20, 'used_days' => rand(2, 10)]
                    );
                    LeaveBalance::updateOrCreate(
                        ['person_id' => $person->id, 'company_id' => $company->id, 'year' => $year, 'leave_type' => 'sick'],
                        ['entitled_days' => 10, 'used_days' => rand(0, 3)]
                    );
                }
            }
        }

        // 5. Seed Selected Portal Users (only selected staff get login accounts!)
        $usersSpec = [
            ['ref' => 'TH-2026-0001', 'email' => 'superadmin@teamhub.ng', 'role' => 'group_super_admin', 'company_id' => null, 'dept_id' => null],
            ['ref' => 'TH-2026-0002', 'email' => 'hr.group@teamhub.ng', 'role' => 'group_hr_admin', 'company_id' => null, 'dept_id' => null],
            ['ref' => 'TH-2026-0006', 'email' => 'comms@teamhub.ng', 'role' => 'group_comms_admin', 'company_id' => null, 'dept_id' => null],
            ['ref' => 'TH-2026-0003', 'email' => 'admin.soltaylor@teamhub.ng', 'role' => 'company_admin', 'company_id' => $solTaylor->id, 'dept_id' => null],
            ['ref' => 'TH-2026-0007', 'email' => 'hr.meatconnoisseur@teamhub.ng', 'role' => 'company_hr_officer', 'company_id' => $meatConn->id, 'dept_id' => null],
            ['ref' => 'TH-2026-0008', 'email' => 'manager.warelog@teamhub.ng', 'role' => 'department_manager', 'company_id' => $wareLog->id, 'dept_id' => $depts['WLG-WHO']->id],
            ['ref' => 'TH-2026-0009', 'email' => 'employee@teamhub.ng', 'role' => 'employee', 'company_id' => $meatConn->id, 'dept_id' => $depts['MCN-OPS']->id],
            ['ref' => 'TH-2026-0010', 'email' => 'auditor@teamhub.ng', 'role' => 'auditor', 'company_id' => null, 'dept_id' => null],
        ];

        $users = [];
        foreach ($usersSpec as $u) {
            $person = $peopleByRef[$u['ref']];
            $user = User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'person_id' => $person->id,
                    'name' => $person->full_name,
                    'password' => Hash::make('TeamHub@2026'),
                    'status' => 'active',
                    'email_verified_at' => $now,
                    'mfa_enabled' => false, // Can be enabled via Security Settings / TOTP Setup
                    'session_timeout_minutes' => 60,
                ]
            );

            UserRoleAssignment::updateOrCreate(
                ['user_id' => $user->id, 'role_id' => $roles[$u['role']]->id],
                ['company_id' => $u['company_id'], 'department_id' => $u['dept_id']]
            );

            $users[$u['role']] = $user;
        }

        // 6. Seed Birthdays & Celebrations (Today, upcoming, approved, pending approval, anniversaries, promotions)
        $superAdmin = $users['group_super_admin'];
        $hrAdmin = $users['group_hr_admin'];

        $celebrationSeed = [
            [
                'person' => $peopleByRef['TH-2026-0003'], 'company' => $solTaylor, 'type' => 'birthday',
                'date' => $today->toDateString(), 'status' => 'pending_approval',
                'title' => 'Happy Birthday, Jide!',
                'body' => "Dear Babajide,\n\nWarmest birthday wishes from Management and all your colleagues at Sol-Taylor Investments Limited. Thank you for your steadfast financial stewardship and dedication to excellence.\n\nWarm regards,\nManagement, Sol-Taylor Investments Limited",
                'template' => 'executive_classic',
            ],
            [
                'person' => $peopleByRef['TH-2026-0002'], 'company' => $solTaylor, 'type' => 'birthday',
                'date' => $today->copy()->addDays(2)->toDateString(), 'status' => 'approved',
                'title' => 'Happy Birthday, Chidinma!',
                'body' => "Dear Chidinma,\n\nWishing you a joyful birthday and a year filled with continued health, fulfilment, and success. We deeply appreciate your leadership across our people and culture initiatives.\n\nBest regards,\nGroup Management, TEAMHUB",
                'template' => 'navy_crest',
            ],
            [
                'person' => $peopleByRef['TH-2026-0004'], 'company' => $wareLog, 'type' => 'birthday',
                'date' => $today->copy()->addDays(5)->toDateString(), 'status' => 'pending_approval',
                'title' => 'Happy Birthday, Bisi!',
                'body' => "Dear Olabisi,\n\nHappy Birthday from everyone at WARE LOG CO LTD! We celebrate your excellence in supply chain coordination and wish you a remarkable year ahead.\n\nWarm regards,\nManagement, WARE LOG CO LTD",
                'template' => 'modern_editorial',
            ],
            [
                'person' => $peopleByRef['TH-2026-0005'], 'company' => $meatConn, 'type' => 'birthday',
                'date' => $today->copy()->addDays(9)->toDateString(), 'status' => 'pending_approval',
                'title' => 'Happy Birthday, Tunde!',
                'body' => "Dear Tunde,\n\nHappy Birthday from the Meat Connoisseur Nigeria family! Thank you for upholding the highest standards in quality assurance and cold-chain excellence.\n\nBest wishes,\nManagement, Meat Connoisseur Nigeria",
                'template' => 'executive_classic',
            ],
            [
                'person' => $peopleByRef['TH-2026-0006'], 'company' => $solTaylor, 'type' => 'birthday',
                'date' => $today->copy()->addDays(15)->toDateString(), 'status' => 'draft',
                'title' => 'Happy Birthday, Amina!',
                'body' => "Dear Amina,\n\nHappy Birthday! May the year ahead bring new milestones, joy, and continued impact across all three companies.\n\nWarm regards,\nManagement, Sol-Taylor Investments Limited",
                'template' => 'minimal_gold',
            ],
            [
                'person' => $peopleByRef['TH-2026-0009'], 'company' => $meatConn, 'type' => 'birthday',
                'date' => $today->copy()->addDays(21)->toDateString(), 'status' => 'pending_approval',
                'title' => 'Happy Birthday, Emeka!',
                'body' => "Dear Emeka,\n\nHappy Birthday! We appreciate your commitment and operational excellence at Meat Connoisseur Nigeria.\n\nWarm regards,\nManagement, Meat Connoisseur Nigeria",
                'template' => 'executive_classic',
            ],
            [
                'person' => $peopleByRef['TH-2026-0008'], 'company' => $wareLog, 'type' => 'work_anniversary',
                'date' => $today->copy()->addDays(6)->toDateString(), 'status' => 'approved',
                'title' => '6-Year Work Anniversary — Ibrahim Danjuma',
                'body' => "Congratulations Ibrahim on 6 dedicated years of warehouse leadership at WARE LOG CO LTD. Thank you for setting the benchmark for operational discipline.",
                'template' => 'navy_crest',
            ],
            [
                'person' => $peopleByRef['TH-2026-0012'], 'company' => $solTaylor, 'type' => 'new_hire',
                'date' => $today->copy()->subDays(18)->toDateString(), 'status' => 'approved',
                'title' => 'Welcome to Sol-Taylor Investments — Yusuf Abdullahi',
                'body' => "Please join us in welcoming Yusuf Abdullahi as Treasury Associate in our Finance & Treasury department.",
                'template' => 'modern_editorial',
            ],
            [
                'person' => $peopleByRef['TH-2026-0004'], 'company' => $wareLog, 'type' => 'promotion',
                'date' => $today->copy()->subDays(10)->toDateString(), 'status' => 'approved',
                'title' => 'Promotion Announcement — Olabisi Adebayo',
                'body' => "Management is pleased to celebrate Olabisi Adebayo on her expanded leadership across WARE LOG Supply Chain Planning and Cold-Chain Coordination.",
                'template' => 'minimal_gold',
            ],
        ];

        foreach ($celebrationSeed as $c) {
            Celebration::updateOrCreate(
                ['person_id' => $c['person']->id, 'type' => $c['type'], 'year' => $year],
                [
                    'company_id' => $c['company']->id,
                    'celebration_date' => $c['date'],
                    'title' => $c['title'],
                    'message_body' => $c['body'],
                    'template_key' => $c['template'],
                    'card_config' => [
                        'sign_off' => 'Management, '.$c['company']->name,
                        'show_logo' => true,
                        'show_photo' => true,
                    ],
                    'approval_status' => $c['status'],
                    'approved_by' => $c['status'] === 'approved' ? $superAdmin->id : null,
                    'approved_at' => $c['status'] === 'approved' ? $now->copy()->subDay() : null,
                    'scheduled_for' => Carbon::parse($c['date'])->setTime(8, 0),
                    'whatsapp_status' => 'not_queued',
                    'email_status' => 'not_queued',
                    'created_by' => $hrAdmin->id,
                ]
            );
        }

        // 7. Seed Announcements & Policy Acknowledgements
        $policyMsg = Message::updateOrCreate(
            ['subject' => '2026 Group NDPA Data Protection & Information Security Policy'],
            [
                'company_id' => null,
                'sender_id' => $hrAdmin->id,
                'audience_type' => 'group',
                'audience_filter' => ['scope' => 'all_active'],
                'channels' => ['email', 'whatsapp'],
                'body_html' => '<p>Dear Team,</p><p>In line with the <strong>Nigeria Data Protection Act (NDPA)</strong> and GAID safeguards, please review the updated Group Information Security and Employee Privacy Notice applicable across Sol-Taylor Investments Limited, Meat Connoisseur Nigeria, and WARE LOG CO LTD.</p><p>All staff are required to click <strong>Acknowledge</strong> below to confirm receipt and compliance.</p>',
                'body_text' => 'Please review and acknowledge the 2026 Group NDPA Data Protection & Information Security Policy.',
                'require_acknowledgement' => true,
                'status' => 'sent',
                'approved_by' => $superAdmin->id,
                'approved_at' => $now->copy()->subDays(5),
                'sent_at' => $now->copy()->subDays(5),
                'total_recipients' => 17,
            ]
        );

        $activePeople = Person::whereHas('employments', fn ($q) => $q->whereIn('employment_status', ['active', 'probation', 'on_leave']))->with('primaryEmployment')->get();
        $ackIndex = 0;
        foreach ($activePeople as $p) {
            $ackIndex++;
            $acked = $ackIndex <= 10; // 10 acknowledged, 7 outstanding!
            MessageRecipient::updateOrCreate(
                ['message_id' => $policyMsg->id, 'person_id' => $p->id],
                [
                    'company_id' => $p->primaryEmployment?->company_id,
                    'email' => $p->work_email,
                    'whatsapp_number' => $p->whatsapp_number,
                    'email_status' => 'not_configured',
                    'whatsapp_status' => $p->whatsapp_opt_in ? 'not_configured' : 'opted_out',
                    'delivered_at' => $now->copy()->subDays(5),
                    'read_at' => $acked ? $now->copy()->subDays(4) : null,
                    'acknowledged_at' => $acked ? $now->copy()->subDays(4) : null,
                    'acknowledgement_token' => hash('sha256', 'policy-2026-'.$p->id),
                ]
            );
        }

        // Second announcement awaiting approval
        Message::updateOrCreate(
            ['subject' => 'Q4 Town Hall & Year-End Safety Briefing — WARE LOG CO LTD'],
            [
                'company_id' => $wareLog->id,
                'sender_id' => $users['group_comms_admin']->id,
                'audience_type' => 'company',
                'audience_filter' => ['company_id' => $wareLog->id],
                'channels' => ['email', 'whatsapp'],
                'body_html' => '<p>All WARE LOG CO LTD warehouse, fleet, and HSE personnel are invited to the Q4 Operational Safety & Efficiency Town Hall scheduled for next Friday at 10:00 AM WAT.</p>',
                'body_text' => 'WARE LOG CO LTD Q4 Operational Safety & Efficiency Town Hall next Friday at 10:00 AM WAT.',
                'require_acknowledgement' => true,
                'status' => 'pending_approval',
                'scheduled_at' => $now->copy()->addDays(2),
                'total_recipients' => 6,
            ]
        );

        // 8. Seed Onboarding Tasks for New Hires (Yusuf & Samuel)
        $onboardingTemplates = [
            ['Collect signed employment contract & NDA', 'HR', 'Group HR'],
            ['Verify NIN, NITF & academic certificates', 'Compliance', 'Compliance Team'],
            ['Complete Employee Privacy Notice & WhatsApp opt-in', 'Compliance', 'HR Officer'],
            ['Provision corporate email & ID badge', 'IT', 'IT Support'],
            ['Department orientation & HSE safety induction', 'Orientation', 'Line Manager'],
        ];
        foreach (['STI-007', 'MCN-007'] as $sid) {
            $emp = $employmentsBySid[$sid];
            foreach ($onboardingTemplates as $idx => [$title, $cat, $assignee]) {
                OnboardingTask::updateOrCreate(
                    ['employment_id' => $emp->id, 'title' => $title],
                    [
                        'company_id' => $emp->company_id,
                        'category' => $cat,
                        'assigned_to' => $assignee,
                        'due_date' => $today->copy()->addDays($idx * 3 + 2)->toDateString(),
                        'status' => $idx < 2 ? 'completed' : 'pending',
                        'completed_at' => $idx < 2 ? $now->copy()->subDays(5) : null,
                        'completed_by' => $idx < 2 ? $hrAdmin->id : null,
                    ]
                );
            }
        }

        // 9. Seed Offboarding Case (Kelechi Nnamdi — 3-Year Nigeria Labour Act Retention)
        $exitedEmp = $employmentsBySid['WLG-007'];
        OffboardingCase::updateOrCreate(
            ['employment_id' => $exitedEmp->id],
            [
                'company_id' => $wareLog->id,
                'person_id' => $exitedEmp->person_id,
                'exit_date' => $exitedEmp->end_date,
                'exit_type' => 'resignation',
                'handover_tasks' => [
                    ['item' => 'Dispatch manifest handover to Warehouse Manager', 'done' => true],
                    ['item' => 'Client delivery logs archived', 'done' => true],
                ],
                'document_checklist' => [
                    ['item' => 'Resignation acceptance letter signed', 'done' => true],
                    ['item' => 'Final terminal benefit statement issued', 'done' => true],
                ],
                'property_checklist' => [
                    ['item' => 'Staff ID card & terminal access badge returned', 'done' => true],
                    ['item' => 'Company handheld scanner returned', 'done' => true],
                ],
                'account_deactivated' => true,
                'retention_until' => Carbon::parse($exitedEmp->end_date)->addYears(3)->toDateString(),
                'approval_status' => 'approved',
                'approved_by' => $hrAdmin->id,
                'approved_at' => Carbon::parse($exitedEmp->end_date),
                'notes' => 'Completed exit clearance. Records locked under 3-year Nigeria Labour Act statutory retention.',
            ]
        );

        // 10. Seed Private HR Documents (stored in storage/app/private/documents/ — never publicly accessible!)
        Storage::disk('local')->makeDirectory('documents');
        $docSpecs = [
            [$peopleByRef['TH-2026-0001'], $solTaylor, 'policy', 'TEAMHUB Employee Privacy Notice (NDPA 2026)', 'teamhub_privacy_notice_2026.txt', $today->copy()->addMonths(10)->toDateString(), false],
            [$peopleByRef['TH-2026-0005'], $meatConn, 'certificate', 'ISO 22000 Food Safety & Cold Chain Certificate', 'iso22000_tunde_bakare.txt', $today->copy()->addDays(22)->toDateString(), true],
            [$peopleByRef['TH-2026-0016'], $wareLog, 'certificate', 'ISPON HSE Level 3 Safety Certification', 'hse_level3_uche_obi.txt', $today->copy()->addDays(18)->toDateString(), true],
            [$peopleByRef['TH-2026-0003'], $solTaylor, 'contract', 'Executive Employment Contract — Babajide Balogun', 'contract_sti_003.txt', null, true],
            [$peopleByRef['TH-2026-0009'], $meatConn, 'tax_nitf', 'NITF & Tax Compliance Registration Slip', 'nitf_mcn_005.txt', $today->copy()->addMonths(8)->toDateString(), true],
        ];
        foreach ($docSpecs as [$person, $co, $cat, $title, $fname, $exp, $conf]) {
            $relPath = 'documents/'.$fname;
            $content = "TEAMHUB CONFIDENTIAL HR DOCUMENT (DEMO SAMPLE)\nDocument: {$title}\nCompany: {$co->name}\nEmployee: {$person->full_name}\nStored securely in private storage.\n";
            Storage::disk('local')->put($relPath, $content);

            Document::updateOrCreate(
                ['title' => $title, 'person_id' => $person->id],
                [
                    'company_id' => $co->id,
                    'category' => $cat,
                    'file_path' => $relPath,
                    'original_filename' => $fname,
                    'mime_type' => 'text/plain',
                    'file_size' => strlen($content),
                    'version' => 1,
                    'expiry_date' => $exp,
                    'renewal_reminder_days' => 30,
                    'is_confidential' => $conf,
                    'uploaded_by' => $hrAdmin->id,
                ]
            );
        }

        // 11. Seed Leave Requests (Approved active leaves + Pending approval queue)
        LeaveRequest::updateOrCreate(
            ['person_id' => $peopleByRef['TH-2026-0011']->id, 'start_date' => $today->copy()->subDays(2)->toDateString()],
            [
                'employment_id' => $employmentsBySid['STI-006']->id,
                'company_id' => $solTaylor->id,
                'leave_type' => 'annual',
                'end_date' => $today->copy()->addDays(5)->toDateString(),
                'days_count' => 6,
                'reason' => 'Scheduled annual family vacation.',
                'status' => 'approved',
                'reviewed_by' => $superAdmin->id,
                'reviewed_at' => $now->copy()->subDays(7),
            ]
        );
        LeaveRequest::updateOrCreate(
            ['person_id' => $peopleByRef['TH-2026-0015']->id, 'start_date' => $today->copy()->subDay()->toDateString()],
            [
                'employment_id' => $employmentsBySid['WLG-004']->id,
                'company_id' => $wareLog->id,
                'leave_type' => 'annual',
                'end_date' => $today->copy()->addDays(4)->toDateString(),
                'days_count' => 5,
                'reason' => 'Annual rest leave.',
                'status' => 'approved',
                'reviewed_by' => $users['department_manager']->id,
                'reviewed_at' => $now->copy()->subDays(4),
            ]
        );
        LeaveRequest::updateOrCreate(
            ['person_id' => $peopleByRef['TH-2026-0009']->id, 'start_date' => $today->copy()->addDays(10)->toDateString()],
            [
                'employment_id' => $employmentsBySid['MCN-005']->id,
                'company_id' => $meatConn->id,
                'leave_type' => 'annual',
                'end_date' => $today->copy()->addDays(14)->toDateString(),
                'days_count' => 5,
                'reason' => 'End-of-year family travel to Owerri.',
                'status' => 'pending',
            ]
        );
        LeaveRequest::updateOrCreate(
            ['person_id' => $peopleByRef['TH-2026-0017']->id, 'start_date' => $today->copy()->addDays(8)->toDateString()],
            [
                'employment_id' => $employmentsBySid['WLG-006']->id,
                'company_id' => $wareLog->id,
                'leave_type' => 'study',
                'end_date' => $today->copy()->addDays(10)->toDateString(),
                'days_count' => 3,
                'reason' => 'CILT professional certification exams.',
                'status' => 'pending',
            ]
        );

        // 12. Seed Training Records (Assigned, Pending Review, Completed, Expiring Certificate, Overdue)
        $trainings = [
            [$peopleByRef['TH-2026-0005'], $meatConn, 'HACCP Cold-Chain Hygiene Refresher', 'NAFDAC / SGS Academy', 'Food Safety', $today->copy()->subDays(45), $today->copy()->subDays(5), $today->copy()->subDays(10), $today->copy()->addDays(25), 'pending_review', '94%'],
            [$peopleByRef['TH-2026-0016'], $wareLog, 'Forklift & Warehouse Fire Safety', 'ISPON Lagos', 'HSE', $today->copy()->subDays(90), $today->copy()->subDays(60), $today->copy()->subDays(65), $today->copy()->addDays(19), 'completed', '98%'],
            [$peopleByRef['TH-2026-0012'], $solTaylor, 'NDPA Data Protection Essentials', 'TEAMHUB Academy', 'Compliance', $today->copy()->subDays(15), $today->copy()->subDays(2), null, null, 'overdue', null],
            [$peopleByRef['TH-2026-0009'], $meatConn, 'Lean Cold-Room Operations', 'Meat Connoisseur Academy', 'Operations', $today->copy()->subDays(7), $today->copy()->addDays(14), null, null, 'in_progress', null],
            [$peopleByRef['TH-2026-0017'], $wareLog, 'WMS Barcode & Inventory Accuracy', 'WARE LOG Training Centre', 'Logistics', $today->copy()->subDays(20), $today->copy()->addDays(5), null, null, 'pending_review', '89%'],
        ];
        foreach ($trainings as [$p, $co, $title, $prov, $cat, $ass, $due, $comp, $exp, $st, $score]) {
            TrainingRecord::updateOrCreate(
                ['person_id' => $p->id, 'title' => $title],
                [
                    'company_id' => $co->id,
                    'provider' => $prov,
                    'category' => $cat,
                    'assigned_date' => $ass->toDateString(),
                    'due_date' => $due->toDateString(),
                    'completion_date' => $comp?->toDateString(),
                    'certificate_expiry_date' => $exp?->toDateString(),
                    'status' => $st,
                    'score' => $score,
                ]
            );
        }

        // 13. Seed Performance Cycle & Reviews
        $cycle = PerformanceCycle::updateOrCreate(
            ['name' => '2026 Annual Group Performance Appraisal'],
            [
                'company_id' => null,
                'start_date' => "{$year}-10-01",
                'end_date' => "{$year}-12-31",
                'status' => 'active',
            ]
        );

        PerformanceReview::updateOrCreate(
            ['cycle_id' => $cycle->id, 'person_id' => $peopleByRef['TH-2026-0004']->id],
            [
                'employment_id' => $employmentsBySid['WLG-002']->id,
                'company_id' => $wareLog->id,
                'reviewer_id' => $users['department_manager']->id,
                'objectives' => [
                    ['goal' => 'Maintain 99.2% on-time dispatch SLA across Lagos corridor', 'progress' => 'Exceeded (99.6%)'],
                    ['goal' => 'Coordinate Meat Connoisseur cold-chain cross-company deliveries', 'progress' => 'Completed ahead of schedule'],
                ],
                'manager_assessment' => 'Exceptional cross-company coordination and zero cold-chain spoilage incidents across Q1-Q3.',
                'rating' => 4.8,
                'development_plan' => 'Sponsor Executive Supply Chain Leadership programme in Q2 2027.',
                'status' => 'completed',
                'reviewed_at' => $now->copy()->subDays(6),
            ]
        );

        PerformanceReview::updateOrCreate(
            ['cycle_id' => $cycle->id, 'person_id' => $peopleByRef['TH-2026-0009']->id],
            [
                'employment_id' => $employmentsBySid['MCN-005']->id,
                'company_id' => $meatConn->id,
                'reviewer_id' => $users['company_hr_officer']->id,
                'objectives' => [
                    ['goal' => 'Reduce processing line turnaround time by 12%', 'progress' => '10% achieved'],
                    ['goal' => 'Zero NAFDAC hygiene non-conformances', 'progress' => 'On track'],
                ],
                'manager_assessment' => 'Consistent operational discipline and strong mentoring of junior technicians.',
                'rating' => 4.3,
                'development_plan' => 'Complete ISO 22000 Internal Auditor training.',
                'status' => 'submitted',
                'reviewed_at' => $now->copy()->subDays(2),
            ]
        );

        // 14. Seed Recognitions
        Recognition::updateOrCreate(
            ['certificate_code' => 'TH-REC-2026-001'],
            [
                'person_id' => $peopleByRef['TH-2026-0004']->id,
                'company_id' => $wareLog->id,
                'nominated_by' => $users['department_manager']->id,
                'category' => 'excellence',
                'title' => 'Cross-Company Operational Excellence Award',
                'description' => 'Recognised for seamlessly integrating cold-chain logistics between WARE LOG CO LTD and Meat Connoisseur Nigeria with zero delivery delays.',
                'award_date' => $today->copy()->subDays(14)->toDateString(),
                'approval_status' => 'approved',
                'approved_by' => $superAdmin->id,
                'approved_at' => $now->copy()->subDays(14),
            ]
        );
        Recognition::updateOrCreate(
            ['certificate_code' => 'TH-REC-2026-002'],
            [
                'person_id' => $peopleByRef['TH-2026-0005']->id,
                'company_id' => $meatConn->id,
                'nominated_by' => $users['company_hr_officer']->id,
                'category' => 'safety',
                'title' => 'Cold-Chain Quality Champion Q4',
                'description' => 'Maintained 100% temperature compliance audit scores across all Lekki and Ikeja cold facilities.',
                'award_date' => $today->toDateString(),
                'approval_status' => 'pending',
            ]
        );

        // 15. Seed Employee Feedback
        FeedbackSubmission::updateOrCreate(
            ['subject' => 'Shuttle Departure Schedule Alignment for Apapa Terminal'],
            [
                'person_id' => $peopleByRef['TH-2026-0017']->id,
                'company_id' => $wareLog->id,
                'category' => 'welfare',
                'message' => 'Requesting an additional 5:30 PM staff bus departure on Fridays to ease peak Apapa corridor traffic for inventory shift staff.',
                'is_confidential' => false,
                'is_anonymous' => false,
                'status' => 'under_review',
                'assigned_reviewer_id' => $hrAdmin->id,
            ]
        );
        FeedbackSubmission::updateOrCreate(
            ['subject' => 'Confidential WorkplaceErgonomics & Cold-Room Jacket Replacement'],
            [
                'person_id' => null,
                'company_id' => $meatConn->id,
                'category' => 'concern',
                'message' => 'Three thermal insulated jackets in Cold Room B require zipper replacement ahead of peak festive volume.',
                'is_confidential' => true,
                'is_anonymous' => true,
                'status' => 'new',
                'assigned_reviewer_id' => $hrAdmin->id,
            ]
        );

        // 16. Seed Profile Change Request (Pending Approval)
        ProfileChangeRequest::updateOrCreate(
            ['person_id' => $peopleByRef['TH-2026-0009']->id, 'status' => 'pending'],
            [
                'company_id' => $meatConn->id,
                'requested_by' => $users['employee']->id,
                'requested_changes' => [
                    'phone_primary' => '+2348031009988',
                    'emergency_contact_phone' => '+2348059988776',
                ],
                'reason' => 'Updated personal mobile line and emergency contact number.',
            ]
        );

        // 17. Seed Calendar Events
        $events = [
            [null, null, 'Group Executive & HR Strategy Review', 'management', $today->copy()->addDays(4)->setTime(10, 0), $today->copy()->addDays(4)->setTime(12, 0), false, 'Sol-Taylor Boardroom (VI)'],
            [$wareLog->id, $depts['WLG-HSE']->id, 'WARE LOG Quarterly HSE & Fire Drill', 'training', $today->copy()->addDays(7)->setTime(9, 30), $today->copy()->addDays(7)->setTime(11, 30), false, 'Apapa Warehouse Yard'],
            [$meatConn->id, null, 'Meat Connoisseur Festive Retail Readiness Briefing', 'meeting', $today->copy()->addDays(10)->setTime(14, 0), $today->copy()->addDays(10)->setTime(15, 30), false, 'Lekki Flagship Conference Room'],
            [null, null, 'Christmas Day Public Holiday (Nigeria)', 'holiday', Carbon::create($year, 12, 25, 0, 0), Carbon::create($year, 12, 25, 23, 59), true, 'Nationwide'],
            [null, null, 'Boxing Day Public Holiday (Nigeria)', 'holiday', Carbon::create($year, 12, 26, 0, 0), Carbon::create($year, 12, 26, 23, 59), true, 'Nationwide'],
        ];
        foreach ($events as [$coId, $dId, $title, $cat, $start, $end, $allDay, $loc]) {
            CalendarEvent::updateOrCreate(
                ['title' => $title, 'start_at' => $start],
                [
                    'company_id' => $coId,
                    'department_id' => $dId,
                    'category' => $cat,
                    'end_at' => $end,
                    'all_day' => $allDay,
                    'location' => $loc,
                    'created_by' => $hrAdmin->id,
                ]
            );
        }

        // 18. Seed Granular Record-Category Retention Policies (Labour Act s. 75 + NDPA Storage Limitation)
        \App\Services\RetentionService::seedDefaults();

        // Seed NDPA Data Subject Request & Breach Incident Register Sample
        DataSubjectRequest::updateOrCreate(
            ['person_id' => $peopleByRef['TH-2026-0018']->id, 'request_type' => 'erasure'],
            [
                'company_id' => $wareLog->id,
                'record_category' => 'employment_wage_records',
                'description' => 'Former employee requested deletion of employment & wage register following resignation.',
                'status' => 'blocked_retention',
                'retention_check_notes' => 'Nigeria Labour Act Section 75 requires keeping statutory employment & wage particulars for 3 years post-termination (locked until '.$peopleByRef['TH-2026-0018']->retention_until?->format('d M Y').'). Non-statutory categories (photos, celebration/comms prefs, feedback) remain immediately erasable.',
                'handled_by' => $hrAdmin->id,
                'handled_at' => $now->copy()->subDays(8),
            ]
        );

        BreachIncident::updateOrCreate(
            ['title' => 'DEMO Drill: Misdirected Roster Attachment Containment'],
            [
                'company_id' => $solTaylor->id,
                'severity' => 'low',
                'discovered_at' => $now->copy()->subDays(20),
                'ndpc_deadline_at' => $now->copy()->subDays(17),
                'ndpc_notified_at' => null,
                'affected_staff_count' => 0,
                'description' => 'Tabletop NDPA readiness exercise verifying 72-hour NDPC reporting workflow and containment checklist.',
                'mitigation_measures' => 'Verified private document storage and role-based download restrictions.',
                'status' => 'closed',
                'reported_by' => $users['auditor']->id,
            ]
        );

        // 19. Seed WhatsApp Templates (honest Meta status: not_submitted until Meta API configured)
        $waTemplates = [
            ['teamhub_birthday_greeting', 'UTILITY', 'Happy Birthday {{1}}! Warm wishes from Management and your colleagues at {{2}}. Reply STOP to opt out.'],
            ['teamhub_company_announcement', 'UTILITY', 'Important update from {{1}}: {{2}}. Please review and acknowledge via TEAMHUB.'],
            ['teamhub_work_anniversary', 'UTILITY', 'Congratulations {{1}} on your {{2}} work anniversary with {{3}}! Thank you for your dedication.'],
        ];
        foreach ($waTemplates as [$name, $cat, $preview]) {
            WhatsappTemplate::updateOrCreate(
                ['name' => $name],
                [
                    'category' => $cat,
                    'language' => 'en',
                    'body_preview' => $preview,
                    'meta_status' => 'not_submitted',
                ]
            );
        }

        // 20. Seed System Settings Defaults
        SystemSetting::setValue('branding', 'portal_name', 'TEAMHUB', false, $superAdmin->id);
        SystemSetting::setValue('branding', 'portal_tagline', 'ONE TEAM. THREE COMPANIES. ONE HUB.', false, $superAdmin->id);
        SystemSetting::setValue('compliance', 'retention_years', '3', false, $superAdmin->id);
        SystemSetting::setValue('compliance', 'dpo_name', 'Funke Akintola (Group DPO)', false, $superAdmin->id);
        SystemSetting::setValue('compliance', 'dpo_email', 'dpo@teamhub.ng', false, $superAdmin->id);
        SystemSetting::setValue('compliance', 'dpo_phone', '+234 809 200 1099', false, $superAdmin->id);
        SystemSetting::setValue('automation', 'birthday_require_approval', '1', false, $superAdmin->id);
        SystemSetting::setValue('automation', 'birthday_draft_days_ahead', '30', false, $superAdmin->id);
        SystemSetting::setValue('automation', 'birthday_send_time', '08:00', false, $superAdmin->id);

        // 21. Initial Audit Log Entries
        if (AuditLog::count() === 0) {
            AuditLog::create([
                'user_id' => $superAdmin->id,
                'company_id' => null,
                'action' => 'system.seed_demo',
                'entity_type' => 'System',
                'description' => 'Initialized TEAMHUB demo environment for Sol-Taylor Investments Limited, Meat Connoisseur Nigeria, and WARE LOG CO LTD.',
                'ip_address' => '127.0.0.1',
                'created_at' => $now->copy()->subDays(5),
            ]);
            AuditLog::create([
                'user_id' => $hrAdmin->id,
                'company_id' => $solTaylor->id,
                'action' => 'message.dispatched',
                'entity_type' => 'Message',
                'entity_id' => $policyMsg->id,
                'description' => 'Published 2026 Group NDPA Data Protection & Information Security Policy requiring staff acknowledgement.',
                'ip_address' => '127.0.0.1',
                'created_at' => $now->copy()->subDays(5),
            ]);
        }
    }
}
