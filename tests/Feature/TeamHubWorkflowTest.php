<?php

namespace Tests\Feature;

use App\Models\Celebration;
use App\Models\Company;
use App\Models\DataSubjectRequest;
use App\Models\Department;
use App\Models\DirectMessage;
use App\Models\Document;
use App\Models\Employment;
use App\Models\LeaveRequest;
use App\Models\Message;
use App\Models\MessageRecipient;
use App\Models\Person;
use App\Models\Recognition;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRoleAssignment;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TeamHubWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['teamhub.setup_secret' => 'TEST-OWNER-SECRET-2026']);
        $this->seed(DatabaseSeeder::class);
    }

    private function createOwnerAdmin(): User
    {
        $user = User::create([
            'name' => 'Portal Owner',
            'email' => 'owner@soltaylor.com',
            'password' => Hash::make('OwnerStrongPass#2026'),
            'status' => 'active',
            'email_verified_at' => now(),
            'session_timeout_minutes' => 60,
        ]);

        $superRole = Role::where('slug', 'group_super_admin')->firstOrFail();
        UserRoleAssignment::create([
            'user_id' => $user->id,
            'role_id' => $superRole->id,
            'company_id' => null,
        ]);

        return $user;
    }

    private function createGenuineStaff(Company $company, array $overrides = []): Person
    {
        $person = Person::create(array_merge([
            'staff_reference' => 'TH-2026-'.str_pad((string) (Person::count() + 1), 4, '0', STR_PAD_LEFT),
            'first_name' => 'Chinedu',
            'last_name' => 'Okafor',
            'date_of_birth' => '1991-05-18',
            'work_email' => 'chinedu.okafor'.Person::count().'@soltaylor.com',
            'phone_primary' => '+2348031234567',
            'whatsapp_number' => '+2348031234567',
            'sms_number' => '+2348031234567',
            'whatsapp_opt_in' => true,
            'sms_opt_in' => true,
            'email_opt_in' => true,
            'is_demo' => false,
        ], $overrides));

        $dept = Department::where('company_id', $company->id)->first();
        Employment::create([
            'person_id' => $person->id,
            'company_id' => $company->id,
            'department_id' => $dept?->id,
            'staff_id' => $company->code.'-'.str_pad((string) (Employment::count() + 1), 3, '0', STR_PAD_LEFT),
            'job_title' => 'Operations Coordinator',
            'employment_type' => 'full_time',
            'employment_status' => 'active',
            'start_date' => '2025-02-01',
            'is_primary' => true,
        ]);

        return $person;
    }

    public function test_clean_seed_has_zero_demo_data_and_protected_first_time_setup_locks_after_owner_creation(): void
    {
        // Zero fictional staff and zero pre-created accounts
        $this->assertSame(0, Person::count());
        $this->assertSame(0, User::count());
        $this->assertSame(3, Company::count());
        $this->assertSame(0, Company::where('is_demo', true)->count());

        // Visiting /login redirects to /setup when 0 users exist
        $this->get('/login')->assertRedirect(route('setup.show'));
        $this->get('/setup')
            ->assertOk()
            ->assertSee('Initial Owner Account Setup')
            ->assertSee('SOL-TAYLOR INVESTMENTS LIMITED')
            ->assertSee('MEAT CONNOISSEUR NIGERIA')
            ->assertSee('WARE LOG CO LTD');

        // Wrong setup secret must be rejected
        $this->post('/setup', [
            'setup_secret' => 'WRONG-KEY',
            'name' => 'Portal Owner',
            'email' => 'owner@soltaylor.com',
            'password' => 'OwnerStrongPass#2026',
            'password_confirmation' => 'OwnerStrongPass#2026',
        ])->assertSessionHasErrors('setup_secret');
        $this->assertSame(0, User::count());

        // Correct setup secret creates sole Group Super Administrator
        $this->post('/setup', [
            'setup_secret' => 'TEST-OWNER-SECRET-2026',
            'name' => 'Portal Owner',
            'email' => 'owner@soltaylor.com',
            'password' => 'OwnerStrongPass#2026',
            'password_confirmation' => 'OwnerStrongPass#2026',
        ])->assertRedirect(route('dashboard'));

        $this->assertSame(1, User::count());
        $owner = User::firstOrFail();
        $this->assertTrue($owner->hasRole('group_super_admin'));

        // Setup page is permanently closed after first administrator exists
        $this->get('/setup')->assertRedirect(route('login'));
        $this->post('/setup', [
            'setup_secret' => 'TEST-OWNER-SECRET-2026',
            'name' => 'Intruder',
            'email' => 'intruder@example.com',
            'password' => 'IntruderPass#2026',
            'password_confirmation' => 'IntruderPass#2026',
        ])->assertForbidden();

        // Clean empty states on Overview and Staff Directory
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('SOL-TAYLOR INVESTMENTS LIMITED')
            ->assertSee('MEAT CONNOISSEUR NIGERIA')
            ->assertSee('WARE LOG CO LTD');

        $this->get(route('employees.index'))
            ->assertOk()
            ->assertSee('No staff records yet. Add your first employee to get started.');
    }

    public function test_add_staff_supports_multi_company_auto_staff_id_no_auto_login_and_deactivate(): void
    {
        $owner = $this->createOwnerAdmin();
        $session = ['mfa_verified' => true, 'last_activity_ts' => time()];
        $sti = Company::where('code', 'STI')->firstOrFail();
        $wlg = Company::where('code', 'WLG')->firstOrFail();
        $stiDept = Department::where('company_id', $sti->id)->firstOrFail();
        $wlgDept = Department::where('company_id', $wlg->id)->firstOrFail();

        $response = $this->actingAs($owner)->withSession($session)
            ->post(route('employees.store'), [
                'full_name' => 'Adebayo Kolawole',
                'date_of_birth' => '1992-07-14',
                'work_email' => 'adebayo.kolawole@soltaylor.com',
                'phone_primary' => '+2348099991122',
                'whatsapp_number' => '+2348099991122',
                'sms_number' => '+2348099991122',
                'whatsapp_opt_in' => 1,
                'sms_opt_in' => 1,
                'email_opt_in' => 1,
                'assignments' => [
                    [
                        'company_id' => $sti->id,
                        'department_id' => $stiDept->id,
                        'staff_id' => '', // Must auto-generate!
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
        $this->assertSame(1, Person::where('work_email', 'adebayo.kolawole@soltaylor.com')->count());
        // Adding staff must NEVER automatically create a portal login account
        $this->assertSame(1, User::count());

        $person = Person::where('work_email', 'adebayo.kolawole@soltaylor.com')->firstOrFail();
        $this->assertSame(2, $person->employments()->count());
        $this->assertNotEmpty($person->employments()->where('company_id', $sti->id)->firstOrFail()->staff_id);

        // Staff directory immediately lists employee without exposing full DOB
        $this->actingAs($owner)->withSession($session)
            ->get(route('employees.index'))
            ->assertOk()
            ->assertSee('Adebayo Kolawole')
            ->assertDontSee('1992-07-14');

        // Deactivate employee cleanly marks employments inactive
        $this->actingAs($owner)->withSession($session)
            ->post(route('employees.deactivate', $person->id))
            ->assertRedirect();

        $this->assertSame(0, $person->employments()->where('employment_status', 'active')->count());
    }

    public function test_whatsapp_and_sms_direct_tests_honest_states_webhooks_and_idempotency(): void
    {
        $owner = $this->createOwnerAdmin();
        $session = ['mfa_verified' => true, 'last_activity_ts' => time()];
        $sti = Company::where('code', 'STI')->firstOrFail();
        $person = $this->createGenuineStaff($sti);

        // 1. Default Direct WhatsApp App mode works out of the box (opens wa.me on phone/laptop & logs honestly)
        $this->actingAs($owner)->withSession($session)
            ->post(route('employees.send-whatsapp', $person->id), [
                'body' => 'Hello Chinedu Okafor, this is a test message from TEAMHUB.',
                'is_test' => 1,
                'idempotency_key' => 'wa-direct-1',
            ])
            ->assertRedirect()
            ->assertSessionHas('whatsapp_direct_url', fn ($url) => str_starts_with($url, 'https://wa.me/2348031234567?text='));

        $waDirect = DirectMessage::where('idempotency_key', 'wa-direct-1')->firstOrFail();
        $this->assertSame('opened', $waDirect->status);
        $this->assertSame('whatsapp_direct_app', $waDirect->provider);

        // Unconfigured SMS still fails honestly (never simulated!)
        $this->actingAs($owner)->withSession($session)
            ->post(route('employees.send-sms', $person->id), [
                'body' => 'Hello Chinedu Okafor, this is a test SMS from TEAMHUB.',
                'is_test' => 1,
                'idempotency_key' => 'sms-unconf-1',
            ])->assertRedirect();

        $smsFail = DirectMessage::where('idempotency_key', 'sms-unconf-1')->firstOrFail();
        $this->assertSame('failed', $smsFail->status);
        $this->assertNotEmpty($smsFail->failure_reason);

        // 2. Switching to Meta Cloud API without credentials fails honestly; configuring Meta & Termii works
        $this->actingAs($owner)->withSession($session)
            ->post(route('settings.whatsapp'), [
                'whatsapp_mode' => 'cloud_api',
                'whatsapp_business_account_id' => '100200300400',
                'whatsapp_phone_number_id' => '555666777888',
                'whatsapp_access_token' => 'EAAG-test-token-value',
                'whatsapp_verify_token' => 'teamhub-verify-123',
                'whatsapp_api_version' => 'v21.0',
                'whatsapp_daily_limit' => 250,
            ])->assertRedirect();

        $this->actingAs($owner)->withSession($session)
            ->post(route('settings.sms'), [
                'sms_provider' => 'termii',
                'sms_api_key' => 'TL-test-api-key-value',
                'sms_sender_id' => 'TEAMHUB',
            ])->assertRedirect();

        // 3. Mock live gateway responses — acceptance must record `submitted` (NEVER `delivered`)
        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.TEST_MSG_001']],
            ], 200),
            '*termii.com/*' => Http::response([
                'code' => 'ok',
                'message_id' => 'termii-msg-999',
                'message' => 'Successfully Sent',
            ], 200),
        ]);

        $this->actingAs($owner)->withSession($session)
            ->post(route('employees.send-whatsapp', $person->id), [
                'body' => 'Hello Chinedu Okafor, this is a test message from TEAMHUB. Your staff profile has been added successfully.',
                'is_test' => 1,
                'idempotency_key' => 'wa-live-1',
            ])->assertRedirect();

        $waSub = DirectMessage::where('idempotency_key', 'wa-live-1')->firstOrFail();
        $this->assertSame('submitted', $waSub->status);
        $this->assertSame('wamid.TEST_MSG_001', $waSub->provider_message_id);

        // Duplicate idempotency key must not send again
        $this->actingAs($owner)->withSession($session)
            ->post(route('employees.send-whatsapp', $person->id), [
                'body' => 'Duplicate send',
                'is_test' => 1,
                'idempotency_key' => 'wa-live-1',
            ])->assertRedirect();
        $this->assertSame(1, DirectMessage::where('idempotency_key', 'wa-live-1')->count());

        $this->actingAs($owner)->withSession($session)
            ->post(route('employees.send-sms', $person->id), [
                'body' => 'Hello Chinedu Okafor, this is a test SMS from TEAMHUB. Your staff profile has been added successfully.',
                'is_test' => 1,
                'idempotency_key' => 'sms-live-1',
            ])->assertRedirect();

        $smsSub = DirectMessage::where('idempotency_key', 'sms-live-1')->firstOrFail();
        $this->assertSame('submitted', $smsSub->status);
        $this->assertSame('termii-msg-999', $smsSub->provider_message_id);

        // 4. Meta webhook updates delivery status to `delivered` and processes `STOP` opt-out
        $this->postJson('/webhooks/whatsapp', [
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'statuses' => [[
                            'id' => 'wamid.TEST_MSG_001',
                            'status' => 'delivered',
                        ]],
                        'messages' => [[
                            'from' => '2348031234567',
                            'text' => ['body' => 'STOP'],
                        ]],
                    ],
                ]],
            ]],
        ])->assertOk();

        $this->assertSame('delivered', $waSub->fresh()->status);
        $this->assertNotNull($waSub->fresh()->delivered_at);
        $this->assertFalse($person->fresh()->whatsapp_opt_in);

        // 5. SMS DLR webhook updates SMS status to `delivered`
        $this->postJson('/webhooks/sms', [
            'message_id' => 'termii-msg-999',
            'status' => 'Delivered',
        ])->assertOk();

        $this->assertSame('delivered', $smsSub->fresh()->status);
        $this->assertNotNull($smsSub->fresh()->delivered_at);
    }

    public function test_company_admin_cannot_access_another_company_records(): void
    {
        $sti = Company::where('code', 'STI')->firstOrFail();
        $mcn = Company::where('code', 'MCN')->firstOrFail();
        $mcnPerson = $this->createGenuineStaff($mcn, ['first_name' => 'Musa', 'last_name' => 'Ibrahim']);

        $stiAdmin = User::create([
            'name' => 'Sol-Taylor Admin',
            'email' => 'admin@soltaylor.com',
            'password' => Hash::make('AdminPass#2026'),
            'status' => 'active',
        ]);
        $companyAdminRole = Role::where('slug', 'company_admin')->firstOrFail();
        UserRoleAssignment::create([
            'user_id' => $stiAdmin->id,
            'role_id' => $companyAdminRole->id,
            'company_id' => $sti->id,
        ]);

        $session = ['mfa_verified' => true, 'last_activity_ts' => time()];

        $this->actingAs($stiAdmin)->withSession($session)
            ->get(route('companies.show', $mcn->id))
            ->assertForbidden();

        $this->actingAs($stiAdmin)->withSession($session)
            ->get(route('employees.show', $mcnPerson->id))
            ->assertForbidden();
    }

    public function test_unapproved_birthday_cannot_be_dispatched_and_approved_can_be_processed(): void
    {
        $owner = $this->createOwnerAdmin();
        $session = ['mfa_verified' => true, 'last_activity_ts' => time()];
        $sti = Company::where('code', 'STI')->firstOrFail();
        $person = $this->createGenuineStaff($sti);

        $pending = Celebration::create([
            'person_id' => $person->id,
            'company_id' => $sti->id,
            'type' => 'birthday',
            'celebration_date' => now()->addDays(2)->toDateString(),
            'year' => (int) now()->year,
            'title' => 'Happy Birthday Chinedu Okafor',
            'message_body' => 'Wishing you a wonderful birthday from SOL-TAYLOR INVESTMENTS LIMITED.',
            'approval_status' => 'pending_approval',
            'whatsapp_status' => 'pending',
            'email_status' => 'pending',
        ]);

        // Unapproved dispatch must be blocked
        $this->actingAs($owner)->withSession($session)
            ->post(route('celebrations.dispatch', $pending->id))
            ->assertSessionHasErrors('celebration');

        // Approve then dispatch — stays honestly not_configured (never faked)
        $this->actingAs($owner)->withSession($session)
            ->post(route('celebrations.approve', $pending->id))
            ->assertRedirect();

        $this->assertSame('approved', $pending->fresh()->approval_status);

        $this->actingAs($owner)->withSession($session)
            ->post(route('celebrations.dispatch', $pending->id))
            ->assertRedirect()
            ->assertSessionHas('whatsapp_direct_url');

        $pending->refresh();
        $this->assertSame('ready', $pending->whatsapp_status);
        $this->assertSame('failed', $pending->email_status);
    }

    public function test_group_communication_composer_and_acknowledgement(): void
    {
        $owner = $this->createOwnerAdmin();
        $session = ['mfa_verified' => true, 'last_activity_ts' => time()];
        $sti = Company::where('code', 'STI')->firstOrFail();
        $this->createGenuineStaff($sti);

        $this->actingAs($owner)->withSession($session)
            ->post(route('communications.store'), [
                'audience_type' => 'company',
                'company_id' => $sti->id,
                'channels' => ['whatsapp', 'sms', 'email'],
                'subject' => 'Q4 Governance Circular',
                'body_html' => '<p>Please review and acknowledge.</p>',
                'require_acknowledgement' => 1,
                'submit_action' => 'submit_approval',
                'idempotency_key' => 'broadcast-001',
            ])->assertRedirect(route('communications.index'));

        $msg = Message::where('subject', 'Q4 Governance Circular')->firstOrFail();
        $this->assertSame(1, $msg->recipients()->count());

        $this->actingAs($owner)->withSession($session)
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
        $owner = $this->createOwnerAdmin();
        $session = ['mfa_verified' => true, 'last_activity_ts' => time()];
        $sti = Company::where('code', 'STI')->firstOrFail();
        $person = $this->createGenuineStaff($sti);
        $employment = $person->employments()->firstOrFail();

        $this->actingAs($owner)->withSession($session)
            ->post(route('hr.documents.store'), [
                'title' => 'Confidential Policy Test',
                'category' => 'policy',
                'company_id' => $sti->id,
                'file' => UploadedFile::fake()->create('policy.pdf', 120, 'application/pdf'),
            ])->assertRedirect();

        $doc = Document::where('title', 'Confidential Policy Test')->firstOrFail();
        $this->actingAs($owner)->withSession($session)
            ->get(route('hr.documents.download', $doc->id))
            ->assertOk();

        $leave = LeaveRequest::create([
            'person_id' => $person->id,
            'employment_id' => $employment->id,
            'company_id' => $sti->id,
            'leave_type' => 'annual',
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(7)->toDateString(),
            'days_count' => 3,
            'reason' => 'Scheduled annual leave',
            'status' => 'pending',
        ]);

        $this->actingAs($owner)->withSession($session)
            ->post(route('hr.leave.review', $leave->id), ['decision' => 'approved'])
            ->assertRedirect();

        $this->assertSame('approved', $leave->fresh()->status);
    }

    public function test_reports_export_and_record_category_retention_and_safe_demo_purge(): void
    {
        $owner = $this->createOwnerAdmin();
        $session = ['mfa_verified' => true, 'last_activity_ts' => time()];
        $sti = Company::where('code', 'STI')->firstOrFail();
        $activePerson = $this->createGenuineStaff($sti, ['photo_path' => 'private/sample.jpg']);

        $exitedPerson = $this->createGenuineStaff($sti, ['first_name' => 'Tunde', 'last_name' => 'Bakare']);
        $exitedPerson->employments()->update([
            'employment_status' => 'exited',
            'end_date' => now()->subMonths(4)->toDateString(),
        ]);

        $this->actingAs($owner)->withSession($session)
            ->get(route('reports.export', ['type' => 'workforce', 'format' => 'csv']))
            ->assertOk();

        $this->actingAs($owner)->withSession($session)
            ->get(route('reports.export', ['type' => 'company', 'format' => 'excel']))
            ->assertOk();

        $this->actingAs($owner)->withSession($session)
            ->get(route('reports.export', ['type' => 'workforce', 'format' => 'pdf']))
            ->assertOk();

        $rec = Recognition::create([
            'person_id' => $activePerson->id,
            'company_id' => $sti->id,
            'title' => 'Excellence in Operations',
            'category' => 'performance',
            'description' => 'Consistent operational delivery.',
            'award_date' => now()->toDateString(),
            'certificate_code' => 'TH-CERT-2026-001',
            'nominated_by' => $owner->id,
            'approved_by' => $owner->id,
            'approval_status' => 'approved',
        ]);
        $this->actingAs($owner)->withSession($session)
            ->get(route('hr.recognition.certificate', $rec->id))
            ->assertOk();

        // Statutory Labour Act s. 75 erasure must be blocked during 3-year window
        $this->actingAs($owner)->withSession($session)
            ->post(route('settings.dsr.store'), [
                'person_id' => $exitedPerson->id,
                'request_type' => 'erasure',
                'record_category' => 'employment_wage_records',
                'description' => 'Request erasure of statutory employment register before 3 years.',
            ])->assertRedirect();

        $this->assertDatabaseHas('data_subject_requests', [
            'person_id' => $exitedPerson->id,
            'record_category' => 'employment_wage_records',
            'status' => 'blocked_retention',
        ]);

        // Consent-based NDPA erasure must NOT be blocked by blanket 3-year lock
        $this->actingAs($owner)->withSession($session)
            ->post(route('settings.dsr.store'), [
                'person_id' => $activePerson->id,
                'request_type' => 'erasure',
                'record_category' => 'personal_marketing_prefs',
                'description' => 'Withdraw consent for photo and WhatsApp celebrations.',
            ])->assertRedirect();

        $dsr = DataSubjectRequest::where('person_id', $activePerson->id)
            ->where('record_category', 'personal_marketing_prefs')
            ->firstOrFail();
        $this->assertSame('pending', $dsr->status);

        $this->actingAs($owner)->withSession($session)
            ->put(route('settings.dsr.resolve', $dsr->id), ['status' => 'completed'])
            ->assertRedirect();

        $activePerson->refresh();
        $this->assertNull($activePerson->photo_path);
        $this->assertFalse($activePerson->whatsapp_opt_in);

        // Safe demo purge must remove ONLY demo records and preserve genuine staff + owner
        $this->createGenuineStaff($sti, ['first_name' => 'Demo', 'last_name' => 'Sample', 'is_demo' => true]);
        $this->artisan('teamhub:purge-demo', ['--force' => true])->assertSuccessful();
        $this->assertSame(0, Person::where('is_demo', true)->count());
        $this->assertSame(2, Person::where('is_demo', false)->count());
        $this->assertSame(1, User::count());
        $this->assertSame(3, Company::count());
    }

    public function test_all_application_modules_render_cleanly_without_errors(): void
    {
        $owner = $this->createOwnerAdmin();
        $company = Company::firstOrFail();
        $person = $this->createGenuineStaff($company);
        $session = ['mfa_verified' => true, 'last_activity_ts' => time()];

        $routes = [
            '/',
            '/more',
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
            '/communications?tab=history',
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
            '/settings',
            '/settings?tab=integrations',
            '/settings?tab=whatsapp',
            '/settings?tab=sms',
            '/settings?tab=email',
            '/settings?tab=general',
            '/settings?tab=compliance',
            '/settings?tab=audit',
            '/settings?tab=backups',
            '/mfa/setup',
        ];

        foreach ($routes as $uri) {
            $this->actingAs($owner)
                ->withSession($session)
                ->get($uri)
                ->assertOk();
        }
    }
}
