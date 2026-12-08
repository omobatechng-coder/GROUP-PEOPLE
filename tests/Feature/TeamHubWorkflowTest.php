<?php

namespace Tests\Feature;

use App\Models\Celebration;
use App\Models\Company;
use App\Models\Department;
use App\Models\Document;
use App\Models\Employment;
use App\Models\LeaveRequest;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\Person;
use App\Models\Recognition;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeamHubWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_and_dashboard_render_real_database_metrics(): void
    {
        $this->get('/login')->assertOk()->assertSee('TEAMHUB')->assertSee('SOL-TAYLOR INVESTMENTS');

        $response = $this->post('/login', [
            'email' => 'superadmin@teamhub.ng',
            'password' => 'TeamHub@2026',
        ]);

        $response->assertRedirect('/');
        $this->get('/')
            ->assertOk()
            ->assertSee('Sol-Taylor Investments Limited')
            ->assertSee('Meat Connoisseur Nigeria')
            ->assertSee('WARE LOG CO LTD');
    }

    public function test_company_admin_cannot_access_another_company_records(): void
    {
        $stiAdmin = User::where('email', 'admin.soltaylor@teamhub.ng')->firstOrFail();
        $meatConn = Company::where('code', 'MCN')->firstOrFail();
        $mcnOnlyPerson = Person::where('staff_reference', 'TH-2026-0005')->firstOrFail();

        $this->actingAs($stiAdmin)->withSession(['mfa_verified' => true, 'last_activity_ts' => time()])
            ->get(route('companies.show', $meatConn->id))
            ->assertForbidden();

        $this->actingAs($stiAdmin)->withSession(['mfa_verified' => true, 'last_activity_ts' => time()])
            ->get(route('employees.show', $mcnOnlyPerson->id))
            ->assertForbidden();
    }

    public function test_employee_registration_creates_single_person_with_multi_company_assignments(): void
    {
        $superAdmin = User::where('email', 'superadmin@teamhub.ng')->firstOrFail();
        $sti = Company::where('code', 'STI')->firstOrFail();
        $wlg = Company::where('code', 'WLG')->firstOrFail();
        $stiDept = Department::where('company_id', $sti->id)->firstOrFail();
        $wlgDept = Department::where('company_id', $wlg->id)->firstOrFail();

        $response = $this->actingAs($superAdmin)->withSession(['mfa_verified' => true, 'last_activity_ts' => time()])
            ->post(route('employees.store'), [
                'first_name' => 'Adebayo',
                'last_name' => 'Kolawole',
                'date_of_birth' => '1992-07-14',
                'work_email' => 'adebayo.kolawole@teamhub-demo.ng',
                'phone_primary' => '+2348099991122',
                'whatsapp_opt_in' => 1,
                'email_opt_in' => 1,
                'assignments' => [
                    [
                        'company_id' => $sti->id,
                        'department_id' => $stiDept->id,
                        'staff_id' => 'STI-099',
                        'job_title' => 'Group Risk Analyst',
                        'employment_type' => 'full_time',
                        'employment_status' => 'active',
                        'start_date' => '2026-01-10',
                    ],
                    [
                        'company_id' => $wlg->id,
                        'department_id' => $wlgDept->id,
                        'staff_id' => 'WLG-099',
                        'job_title' => 'Logistics Risk Advisor',
                        'employment_type' => 'part_time',
                        'employment_status' => 'active',
                        'start_date' => '2026-01-10',
                    ],
                ],
            ]);

        $response->assertRedirect();
        $this->assertSame(1, Person::where('work_email', 'adebayo.kolawole@teamhub-demo.ng')->count());
        $person = Person::where('work_email', 'adebayo.kolawole@teamhub-demo.ng')->firstOrFail();
        $this->assertSame(2, $person->employments()->count());
    }

    public function test_unapproved_birthday_cannot_be_dispatched_and_approved_can_be_processed(): void
    {
        $superAdmin = User::where('email', 'superadmin@teamhub.ng')->firstOrFail();
        $pending = Celebration::where('approval_status', 'pending_approval')->firstOrFail();

        // Dispatch before approval must be blocked
        $this->actingAs($superAdmin)->withSession(['mfa_verified' => true, 'last_activity_ts' => time()])
            ->post(route('celebrations.dispatch', $pending->id))
            ->assertSessionHasErrors('celebration');

        // Approve then dispatch — external provider stays honestly not_configured (never faked!)
        $this->actingAs($superAdmin)->withSession(['mfa_verified' => true, 'last_activity_ts' => time()])
            ->post(route('celebrations.approve', $pending->id))
            ->assertRedirect();

        $pending->refresh();
        $this->assertSame('approved', $pending->approval_status);

        $this->actingAs($superAdmin)->withSession(['mfa_verified' => true, 'last_activity_ts' => time()])
            ->post(route('celebrations.dispatch', $pending->id))
            ->assertRedirect();

        $pending->refresh();
        $this->assertSame('not_configured', $pending->whatsapp_status);
        $this->assertSame('not_configured', $pending->email_status);
    }

    public function test_communication_composer_approval_and_acknowledgement(): void
    {
        $superAdmin = User::where('email', 'superadmin@teamhub.ng')->firstOrFail();
        $sti = Company::where('code', 'STI')->firstOrFail();

        $this->actingAs($superAdmin)->withSession(['mfa_verified' => true, 'last_activity_ts' => time()])
            ->post(route('communications.store'), [
                'audience_type' => 'company',
                'company_id' => $sti->id,
                'channels' => ['email', 'whatsapp'],
                'subject' => 'Q4 Governance Circular Test',
                'body_html' => '<p>Please review and acknowledge.</p>',
                'require_acknowledgement' => 1,
                'submit_action' => 'submit_approval',
            ])->assertRedirect(route('communications.index'));

        $msg = Message::where('subject', 'Q4 Governance Circular Test')->firstOrFail();
        $this->assertGreaterThan(0, $msg->recipients()->count());

        $this->actingAs($superAdmin)->withSession(['mfa_verified' => true, 'last_activity_ts' => time()])
            ->post(route('communications.approve', $msg->id))
            ->assertRedirect();

        $rec = MessageRecipient::where('message_id', $msg->id)->firstOrFail();
        $this->get(route('communications.acknowledge', $rec->acknowledgement_token))
            ->assertOk()
            ->assertSee('Compliance Acknowledgement Recorded');

        $this->assertNotNull($rec->fresh()->acknowledged_at);
    }

    public function test_private_document_upload_download_and_leave_approval(): void
    {
        Storage::fake('local');
        $hrAdmin = User::where('email', 'hr.group@teamhub.ng')->firstOrFail();
        $sti = Company::where('code', 'STI')->firstOrFail();

        $this->actingAs($hrAdmin)->withSession(['mfa_verified' => true, 'last_activity_ts' => time()])
            ->post(route('hr.documents.store'), [
                'title' => 'Confidential Policy Test',
                'category' => 'policy',
                'company_id' => $sti->id,
                'file' => UploadedFile::fake()->create('policy.pdf', 120, 'application/pdf'),
            ])->assertRedirect();

        $doc = Document::where('title', 'Confidential Policy Test')->firstOrFail();
        $this->actingAs($hrAdmin)->withSession(['mfa_verified' => true, 'last_activity_ts' => time()])
            ->get(route('hr.documents.download', $doc->id))
            ->assertOk();

        // Leave approval updates status
        $pendingLeave = LeaveRequest::where('status', 'pending')->firstOrFail();
        $this->actingAs($hrAdmin)->withSession(['mfa_verified' => true, 'last_activity_ts' => time()])
            ->post(route('hr.leave.review', $pendingLeave->id), ['decision' => 'approved'])
            ->assertRedirect();

        $this->assertSame('approved', $pendingLeave->fresh()->status);
    }

    public function test_reports_export_pdf_excel_csv_and_ndpa_retention_blocks_premature_erasure(): void
    {
        $superAdmin = User::where('email', 'superadmin@teamhub.ng')->firstOrFail();
        $session = ['mfa_verified' => true, 'last_activity_ts' => time()];

        $this->actingAs($superAdmin)->withSession($session)
            ->get(route('reports.export', ['type' => 'workforce', 'format' => 'csv']))
            ->assertOk();

        $this->actingAs($superAdmin)->withSession($session)
            ->get(route('reports.export', ['type' => 'company', 'format' => 'excel']))
            ->assertOk();

        $this->actingAs($superAdmin)->withSession($session)
            ->get(route('reports.export', ['type' => 'workforce', 'format' => 'pdf']))
            ->assertOk();

        // Recognition certificate PDF
        $rec = Recognition::where('approval_status', 'approved')->firstOrFail();
        $this->actingAs($superAdmin)->withSession($session)
            ->get(route('hr.recognition.certificate', $rec->id))
            ->assertOk();

        // NDPA Erasure Request for statutory employment_wage_records under Labour Act s. 75 must be blocked during 3-year window
        $exited = Person::where('staff_reference', 'TH-2026-0018')->firstOrFail();
        $this->actingAs($superAdmin)->withSession($session)
            ->post(route('settings.dsr.store'), [
                'person_id' => $exited->id,
                'request_type' => 'erasure',
                'record_category' => 'employment_wage_records',
                'description' => 'Request erasure of statutory employment register before 3 years.',
            ])->assertRedirect();

        $this->assertDatabaseHas('data_subject_requests', [
            'person_id' => $exited->id,
            'request_type' => 'erasure',
            'record_category' => 'employment_wage_records',
            'status' => 'blocked_retention',
        ]);

        // Non-statutory consent-based personal_marketing_prefs MUST NOT be blocked by a blanket 3-year lock
        $activePerson = Person::where('staff_reference', 'TH-2026-0005')->firstOrFail();
        $this->actingAs($superAdmin)->withSession($session)
            ->post(route('settings.dsr.store'), [
                'person_id' => $activePerson->id,
                'request_type' => 'erasure',
                'record_category' => 'personal_marketing_prefs',
                'description' => 'Withdraw consent for optional photo and WhatsApp celebrations.',
            ])->assertRedirect();

        $dsr = \App\Models\DataSubjectRequest::where('person_id', $activePerson->id)
            ->where('record_category', 'personal_marketing_prefs')
            ->firstOrFail();
        $this->assertSame('pending', $dsr->status);

        $this->actingAs($superAdmin)->withSession($session)
            ->put(route('settings.dsr.resolve', $dsr->id), ['status' => 'completed'])
            ->assertRedirect();

        $activePerson->refresh();
        $this->assertNull($activePerson->photo_path);
        $this->assertFalse($activePerson->whatsapp_opt_in);
    }

    public function test_all_application_modules_render_cleanly_without_errors(): void
    {
        $superAdmin = User::where('email', 'superadmin@teamhub.ng')->firstOrFail();
        $person = Person::firstOrFail();
        $company = Company::firstOrFail();
        $session = ['mfa_verified' => true, 'last_activity_ts' => time()];

        $routes = [
            '/',
            '/companies',
            '/companies/create',
            "/companies/{$company->id}",
            "/companies/{$company->id}/edit",
            '/employees',
            '/employees/create',
            "/employees/{$person->id}",
            "/employees/{$person->id}?tab=personal",
            "/employees/{$person->id}?tab=employment",
            "/employees/{$person->id}?tab=documents",
            "/employees/{$person->id}?tab=training",
            "/employees/{$person->id}?tab=leave",
            "/employees/{$person->id}?tab=performance",
            "/employees/{$person->id}?tab=communications",
            "/employees/{$person->id}?tab=activity",
            "/employees/{$person->id}/edit",
            '/celebrations',
            '/celebrations/approvals',
            '/celebrations/card-studio',
            '/communications',
            '/communications/compose',
            '/communications/acknowledgements',
            '/hr/onboarding',
            '/hr/documents',
            '/hr/leave',
            '/hr/training',
            '/hr/performance',
            '/hr/recognition',
            '/hr/feedback',
            '/hr/offboarding',
            '/calendar',
            '/calendar?view=week',
            '/calendar?view=list',
            '/reports',
            '/reports?type=company',
            '/reports?type=engagement',
            '/users',
            '/settings?tab=general',
            '/settings?tab=whatsapp',
            '/settings?tab=email',
            '/settings?tab=compliance',
            '/settings?tab=audit',
            '/settings?tab=backups',
            '/mfa/setup',
        ];

        foreach ($routes as $uri) {
            $this->actingAs($superAdmin)
                ->withSession($session)
                ->get($uri)
                ->assertOk();
        }
    }
}
