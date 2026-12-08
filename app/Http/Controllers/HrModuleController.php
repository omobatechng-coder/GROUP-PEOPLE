<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Employment;
use App\Models\FeedbackSubmission;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\OffboardingCase;
use App\Models\OnboardingTask;
use App\Models\PerformanceCycle;
use App\Models\PerformanceReview;
use App\Models\Person;
use App\Models\Recognition;
use App\Models\TrainingRecord;
use App\Services\AuditService;
use App\Services\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HrModuleController extends Controller
{
    // ---------------------------------------------------------
    // 9.1 ONBOARDING
    // ---------------------------------------------------------
    public function onboarding(TenantContext $tenant): View
    {
        $tenant->authorizePermission('hr.onboarding');

        $empQuery = Employment::with(['person', 'company', 'department', 'onboardingTasks'])
            ->where('employment_status', '!=', 'exited')
            ->latest('start_date');
        $tenant->scopeQuery($empQuery);
        $employments = $empQuery->get();

        $stats = [
            'new_hires' => $employments->filter(fn ($e) => $e->start_date && $e->start_date->gte(now()->subDays(90)))->count(),
            'incomplete' => $employments->where('onboarding_status', '!=', 'completed')->count(),
            'completed' => $employments->where('onboarding_status', 'completed')->count(),
            'outstanding_tasks' => $tenant->scopeQuery(OnboardingTask::where('status', '!=', 'completed'))->count(),
        ];

        $tasksQuery = OnboardingTask::with(['employment.person', 'company'])
            ->orderByRaw("CASE WHEN status = 'completed' THEN 1 ELSE 0 END")
            ->orderBy('due_date');
        $tenant->scopeQuery($tasksQuery);
        $tasks = $tasksQuery->get();

        return view('hr.onboarding', compact('employments', 'tasks', 'stats'));
    }

    public function storeOnboardingTask(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.onboarding');

        $data = $request->validate([
            'employment_id' => ['required', 'exists:employments,id'],
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:40'],
            'assigned_to' => ['nullable', 'string', 'max:120'],
            'due_date' => ['nullable', 'date'],
        ]);

        $emp = Employment::findOrFail($data['employment_id']);
        $tenant->authorizeCompany($emp->company_id);

        OnboardingTask::create([
            'employment_id' => $emp->id,
            'company_id' => $emp->company_id,
            'title' => $data['title'],
            'category' => $data['category'],
            'assigned_to' => $data['assigned_to'] ?? 'HR Team',
            'due_date' => $data['due_date'] ?? now()->addDays(7)->toDateString(),
            'status' => 'pending',
        ]);

        $emp->update(['onboarding_status' => 'in_progress']);
        AuditService::log('onboarding.task_added', "Added onboarding task \"{$data['title']}\" for {$emp->person->full_name}", $emp, $emp->company_id);

        return back()->with('success', 'Onboarding checklist task added.');
    }

    public function toggleOnboardingTask(OnboardingTask $task, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.onboarding', $task->company_id);
        $tenant->authorizeCompany($task->company_id);

        $isDone = $task->status === 'completed';
        $task->update([
            'status' => $isDone ? 'pending' : 'completed',
            'completed_at' => $isDone ? null : now(),
            'completed_by' => $isDone ? null : auth()->id(),
        ]);

        // Recalculate employment onboarding status
        $emp = $task->employment;
        if ($emp) {
            $remaining = $emp->onboardingTasks()->where('status', '!=', 'completed')->count();
            $emp->update(['onboarding_status' => $remaining === 0 ? 'completed' : 'in_progress']);
        }

        return back()->with('success', 'Onboarding task status updated.');
    }

    // ---------------------------------------------------------
    // 9.2 STAFF DOCUMENTS (PRIVATE STORAGE ONLY)
    // ---------------------------------------------------------
    public function documents(Request $request, TenantContext $tenant): View
    {
        $tenant->authorizePermission('hr.documents');

        $query = Document::with(['person', 'company', 'uploader'])->latest();
        $tenant->scopeQuery($query, 'company_id', true);

        if ($cat = $request->input('category')) {
            $query->where('category', $cat);
        }
        if ($request->boolean('expiring')) {
            $query->whereNotNull('expiry_date')->where('expiry_date', '<=', now()->addDays(45)->toDateString());
        }
        if ($search = trim((string) $request->input('search'))) {
            $query->where('title', 'like', "%{$search}%");
        }

        $documents = $query->paginate(15)->withQueryString();
        $companies = $tenant->accessibleCompanies();
        $people = Person::whereHas('employments', function ($q) use ($companies) {
            $q->whereIn('company_id', $companies->pluck('id'));
        })->orderBy('first_name')->get();

        return view('hr.documents', compact('documents', 'companies', 'people'));
    }

    public function storeDocument(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.documents');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'in:contract,id_card,certificate,policy,medical,tax_nitf,onboarding,other'],
            'company_id' => ['required', 'exists:companies,id'],
            'person_id' => ['nullable', 'exists:people,id'],
            'expiry_date' => ['nullable', 'date'],
            'renewal_reminder_days' => ['nullable', 'integer', 'min:7', 'max:180'],
            'parent_document_id' => ['nullable', 'exists:documents,id'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,txt', 'max:10240'],
        ]);

        $tenant->authorizeCompany((int) $data['company_id']);

        $file = $request->file('file');
        // Always stored on private 'local' disk (storage/app/private/documents) — NEVER publicly accessible!
        $path = $file->store('documents', 'local');

        $version = 1;
        if (! empty($data['parent_document_id'])) {
            $parent = Document::find($data['parent_document_id']);
            $version = ($parent?->version ?? 1) + 1;
        }

        $doc = Document::create([
            'person_id' => ! empty($data['person_id']) ? (int) $data['person_id'] : null,
            'company_id' => (int) $data['company_id'],
            'category' => $data['category'],
            'title' => $data['title'],
            'file_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'file_size' => $file->getSize() ?: 0,
            'version' => $version,
            'parent_document_id' => ! empty($data['parent_document_id']) ? (int) $data['parent_document_id'] : null,
            'expiry_date' => $data['expiry_date'] ?? null,
            'renewal_reminder_days' => (int) ($data['renewal_reminder_days'] ?? 30),
            'is_confidential' => $request->boolean('is_confidential', true),
            'uploaded_by' => auth()->id(),
        ]);

        AuditService::log('document.uploaded', "Uploaded secure document \"{$doc->title}\" (v{$doc->version})", $doc, $doc->company_id);

        return back()->with('success', "Document \"{$doc->title}\" uploaded securely to private storage.");
    }

    public function downloadDocument(Document $document, TenantContext $tenant): StreamedResponse
    {
        $user = auth()->user();
        $isOwner = $user->person_id && (int) $user->person_id === (int) $document->person_id;

        if (! $isOwner) {
            $tenant->authorizePermission('hr.documents', $document->company_id);
            $tenant->authorizeCompany($document->company_id);
        }

        if (! Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'Document file not found in private storage.');
        }

        AuditService::log('document.downloaded', "Downloaded private document \"{$document->title}\" ({$document->original_filename})", $document, $document->company_id);

        return Storage::disk('local')->download($document->file_path, $document->original_filename);
    }

    // ---------------------------------------------------------
    // 9.3 LEAVE MANAGEMENT
    // ---------------------------------------------------------
    public function leave(Request $request, TenantContext $tenant): View
    {
        $tenant->authorizePermission('hr.leave');
        $user = auth()->user();

        $reqQuery = LeaveRequest::with(['person', 'company', 'employment.department', 'reviewer'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest();

        if ($user->isEmployeeOnly() && $user->person_id) {
            $reqQuery->where('person_id', $user->person_id);
        } else {
            $tenant->scopeQuery($reqQuery);
        }

        if ($status = $request->input('status')) {
            $reqQuery->where('status', $status);
        }

        $requests = $reqQuery->paginate(15)->withQueryString();

        $balQuery = LeaveBalance::with(['person', 'company'])->where('year', (int) now()->format('Y'));
        if ($user->isEmployeeOnly() && $user->person_id) {
            $balQuery->where('person_id', $user->person_id);
        } else {
            $tenant->scopeQuery($balQuery);
        }
        $balances = $balQuery->get();

        $employments = Employment::with(['person', 'company'])
            ->whereIn('employment_status', ['active', 'probation', 'on_leave'])
            ->when($user->isEmployeeOnly() && $user->person_id, fn ($q) => $q->where('person_id', $user->person_id))
            ->when(! $user->isEmployeeOnly() && $tenant->effectiveCompanyIds(), fn ($q) => $q->whereIn('company_id', $tenant->effectiveCompanyIds()))
            ->get();

        $stats = [
            'pending' => $tenant->scopeQuery(LeaveRequest::where('status', 'pending'))->count(),
            'approved_active' => $tenant->scopeQuery(
                LeaveRequest::where('status', 'approved')
                    ->whereDate('start_date', '<=', now()->toDateString())
                    ->whereDate('end_date', '>=', now()->toDateString())
            )->count(),
            'approved_total' => $tenant->scopeQuery(LeaveRequest::where('status', 'approved'))->count(),
        ];

        return view('hr.leave', compact('requests', 'balances', 'employments', 'stats'));
    }

    public function storeLeave(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.leave');

        $data = $request->validate([
            'employment_id' => ['required', 'exists:employments,id'],
            'leave_type' => ['required', 'in:annual,sick,maternity,paternity,compassionate,unpaid,study'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:600'],
        ]);

        $emp = Employment::findOrFail($data['employment_id']);
        $user = auth()->user();
        if ($user->isEmployeeOnly() && (int) $emp->person_id !== (int) $user->person_id) {
            abort(403);
        }
        $tenant->authorizeCompany($emp->company_id);

        $days = max(1, Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) + 1);

        $leave = LeaveRequest::create([
            'person_id' => $emp->person_id,
            'employment_id' => $emp->id,
            'company_id' => $emp->company_id,
            'leave_type' => $data['leave_type'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'days_count' => $days,
            'reason' => $data['reason'],
            'status' => 'pending',
        ]);

        AuditService::log('leave.requested', "Submitted {$days}-day {$leave->leave_type} leave request for {$emp->person->full_name}", $leave, $emp->company_id);

        return back()->with('success', "Leave request ({$days} days) submitted for approval.");
    }

    public function reviewLeave(Request $request, LeaveRequest $leaveRequest, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.leave.approve', $leaveRequest->company_id);
        $tenant->authorizeCompany($leaveRequest->company_id);

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_notes' => ['nullable', 'string', 'max:400'],
        ]);

        $leaveRequest->update([
            'status' => $data['decision'],
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_notes' => $data['review_notes'] ?? null,
        ]);

        if ($data['decision'] === 'approved') {
            $bal = LeaveBalance::firstOrCreate(
                [
                    'person_id' => $leaveRequest->person_id,
                    'company_id' => $leaveRequest->company_id,
                    'year' => (int) $leaveRequest->start_date->format('Y'),
                    'leave_type' => $leaveRequest->leave_type,
                ],
                ['entitled_days' => $leaveRequest->leave_type === 'annual' ? 20 : 10, 'used_days' => 0]
            );
            $bal->increment('used_days', $leaveRequest->days_count);
        }

        AuditService::log('leave.'.$data['decision'], "Leave request #{$leaveRequest->id} {$data['decision']} for {$leaveRequest->person->full_name}", $leaveRequest, $leaveRequest->company_id);

        return back()->with('success', "Leave request marked as {$data['decision']}.");
    }

    // ---------------------------------------------------------
    // 9.4 TRAINING MANAGEMENT
    // ---------------------------------------------------------
    public function training(Request $request, TenantContext $tenant): View
    {
        $tenant->authorizePermission('hr.training');
        $user = auth()->user();

        $query = TrainingRecord::with(['person', 'company', 'reviewer'])->latest('assigned_date');
        if ($user->isEmployeeOnly() && $user->person_id) {
            $query->where('person_id', $user->person_id);
        } else {
            $tenant->scopeQuery($query);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $records = $query->paginate(15)->withQueryString();
        $base = TrainingRecord::query();
        $tenant->scopeQuery($base);

        $stats = [
            'assigned' => (clone $base)->whereIn('status', ['assigned', 'in_progress'])->count(),
            'completed' => (clone $base)->where('status', 'completed')->count(),
            'overdue' => (clone $base)->where('status', 'overdue')->count(),
            'pending_review' => (clone $base)->where('status', 'pending_review')->count(),
            'expiring_certs' => (clone $base)->whereNotNull('certificate_expiry_date')->where('certificate_expiry_date', '<=', now()->addDays(45)->toDateString())->count(),
        ];

        $companies = $tenant->accessibleCompanies();
        $people = Person::whereHas('employments', fn ($q) => $q->whereIn('company_id', $companies->pluck('id')))->orderBy('first_name')->get();

        return view('hr.training', compact('records', 'stats', 'companies', 'people'));
    }

    public function storeTraining(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.training');

        $data = $request->validate([
            'person_id' => ['required', 'exists:people,id'],
            'company_id' => ['required', 'exists:companies,id'],
            'title' => ['required', 'string', 'max:180'],
            'provider' => ['nullable', 'string', 'max:140'],
            'category' => ['required', 'string', 'max:48'],
            'due_date' => ['nullable', 'date'],
            'certificate_expiry_date' => ['nullable', 'date'],
            'status' => ['required', 'in:assigned,in_progress,pending_review,completed,overdue'],
            'score' => ['nullable', 'string', 'max:32'],
            'certificate' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:5120'],
        ]);

        $tenant->authorizeCompany((int) $data['company_id']);

        $certPath = null;
        if ($request->hasFile('certificate')) {
            $certPath = $request->file('certificate')->store('certificates', 'local');
        }

        $rec = TrainingRecord::create([
            'person_id' => $data['person_id'],
            'company_id' => (int) $data['company_id'],
            'title' => $data['title'],
            'provider' => $data['provider'] ?? null,
            'category' => $data['category'],
            'assigned_date' => now()->toDateString(),
            'due_date' => $data['due_date'] ?? null,
            'completion_date' => $data['status'] === 'completed' ? now()->toDateString() : null,
            'certificate_expiry_date' => $data['certificate_expiry_date'] ?? null,
            'certificate_path' => $certPath,
            'status' => $data['status'],
            'score' => $data['score'] ?? null,
        ]);

        AuditService::log('training.created', "Assigned training \"{$rec->title}\" to {$rec->person->full_name}", $rec, $rec->company_id);

        return back()->with('success', 'Training record saved.');
    }

    public function completeTraining(TrainingRecord $training, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.training', $training->company_id);
        $tenant->authorizeCompany($training->company_id);

        $training->update([
            'status' => 'completed',
            'completion_date' => now()->toDateString(),
            'reviewed_by' => auth()->id(),
        ]);

        AuditService::log('training.approved', "Verified & completed training \"{$training->title}\" for {$training->person->full_name}", $training, $training->company_id);

        return back()->with('success', 'Training record verified and marked completed.');
    }

    // ---------------------------------------------------------
    // 9.5 PERFORMANCE MANAGEMENT
    // ---------------------------------------------------------
    public function performance(TenantContext $tenant): View
    {
        $tenant->authorizePermission('hr.performance');

        $cycles = PerformanceCycle::with('company')
            ->when($tenant->effectiveCompanyIds(), fn ($q) => $q->where(fn ($w) => $w->whereIn('company_id', $tenant->effectiveCompanyIds())->orWhereNull('company_id')))
            ->latest('start_date')
            ->get();

        $reviewsQuery = PerformanceReview::with(['cycle', 'person', 'company', 'reviewer'])->latest();
        $tenant->scopeQuery($reviewsQuery);
        $reviews = $reviewsQuery->paginate(15);

        $companies = $tenant->accessibleCompanies();
        $employments = Employment::with(['person', 'company'])
            ->whereIn('company_id', $companies->pluck('id'))
            ->whereIn('employment_status', ['active', 'probation'])
            ->get();

        return view('hr.performance', compact('cycles', 'reviews', 'companies', 'employments'));
    }

    public function storePerformanceCycle(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.performance');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ]);
        if (! empty($data['company_id'])) {
            $tenant->authorizeCompany((int) $data['company_id']);
        }

        $cycle = PerformanceCycle::create($data + ['status' => 'active']);
        AuditService::log('performance.cycle_created', "Created performance cycle \"{$cycle->name}\"", $cycle, $cycle->company_id);

        return back()->with('success', "Performance cycle \"{$cycle->name}\" created.");
    }

    public function storePerformanceReview(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.performance');
        $data = $request->validate([
            'cycle_id' => ['required', 'exists:performance_cycles,id'],
            'employment_id' => ['required', 'exists:employments,id'],
            'objectives_text' => ['nullable', 'string', 'max:2000'],
            'manager_assessment' => ['required', 'string', 'max:2500'],
            'rating' => ['required', 'numeric', 'min:1', 'max:5'],
            'development_plan' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:draft,submitted,completed'],
        ]);

        $emp = Employment::findOrFail($data['employment_id']);
        $tenant->authorizeCompany($emp->company_id);

        $objectives = collect(explode("\n", (string) ($data['objectives_text'] ?? '')))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->map(fn ($line) => ['goal' => $line, 'progress' => 'Reviewed'])
            ->values()
            ->all();

        $review = PerformanceReview::create([
            'cycle_id' => $data['cycle_id'],
            'person_id' => $emp->person_id,
            'employment_id' => $emp->id,
            'company_id' => $emp->company_id,
            'reviewer_id' => auth()->id(),
            'objectives' => $objectives,
            'manager_assessment' => $data['manager_assessment'],
            'rating' => $data['rating'],
            'development_plan' => $data['development_plan'] ?? null,
            'status' => $data['status'],
            'reviewed_at' => now(),
        ]);

        AuditService::log('performance.review_saved', "Recorded performance appraisal (Rating {$review->rating}/5) for {$emp->person->full_name}", $review, $emp->company_id);

        return back()->with('success', 'Performance review recorded.');
    }

    // ---------------------------------------------------------
    // 9.6 EMPLOYEE RECOGNITION + PDF CERTIFICATE
    // ---------------------------------------------------------
    public function recognition(TenantContext $tenant): View
    {
        $tenant->authorizePermission('hr.recognition');

        $query = Recognition::with(['person', 'company', 'nominator', 'approver'])->latest();
        $tenant->scopeQuery($query);
        $recognitions = $query->paginate(12);

        $companies = $tenant->accessibleCompanies();
        $people = Person::whereHas('employments', fn ($q) => $q->whereIn('company_id', $companies->pluck('id')))->orderBy('first_name')->get();

        return view('hr.recognition', compact('recognitions', 'companies', 'people'));
    }

    public function storeRecognition(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.recognition');
        $data = $request->validate([
            'person_id' => ['required', 'exists:people,id'],
            'company_id' => ['required', 'exists:companies,id'],
            'category' => ['required', 'in:excellence,teamwork,innovation,leadership,customer_service,safety,long_service'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:1500'],
            'award_date' => ['nullable', 'date'],
        ]);

        $tenant->authorizeCompany((int) $data['company_id']);

        $code = 'TH-REC-'.now()->format('Y').'-'.str_pad((string) (Recognition::count() + 1), 3, '0', STR_PAD_LEFT);
        $rec = Recognition::create($data + [
            'nominated_by' => auth()->id(),
            'approval_status' => 'pending',
            'certificate_code' => $code,
        ]);

        AuditService::log('recognition.nominated', "Nominated {$rec->person->full_name} for \"{$rec->title}\"", $rec, $rec->company_id);

        return back()->with('success', 'Employee recognition nomination submitted for approval.');
    }

    public function approveRecognition(Recognition $recognition, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.recognition', $recognition->company_id);
        $tenant->authorizeCompany($recognition->company_id);

        $recognition->update([
            'approval_status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'award_date' => $recognition->award_date ?: now()->toDateString(),
        ]);

        AuditService::log('recognition.approved', "Approved recognition award \"{$recognition->title}\" for {$recognition->person->full_name}", $recognition, $recognition->company_id);

        return back()->with('success', 'Recognition approved! Award certificate is now ready to download.');
    }

    public function downloadRecognitionCertificate(Recognition $recognition, TenantContext $tenant): Response
    {
        $tenant->authorizePermission('hr.recognition', $recognition->company_id);
        $tenant->authorizeCompany($recognition->company_id);

        $recognition->load(['person', 'company', 'approver']);
        $pdf = Pdf::loadView('hr.recognition-certificate-pdf', compact('recognition'))->setPaper('a4', 'landscape');

        return $pdf->download("TEAMHUB_Certificate_{$recognition->certificate_code}.pdf");
    }

    // ---------------------------------------------------------
    // 9.7 EMPLOYEE FEEDBACK
    // ---------------------------------------------------------
    public function feedback(TenantContext $tenant): View
    {
        $tenant->authorizePermission('hr.feedback');
        $user = auth()->user();

        $query = FeedbackSubmission::with(['person', 'company', 'reviewer'])->latest();
        if ($user->isEmployeeOnly() && $user->person_id) {
            $query->where('person_id', $user->person_id);
        } else {
            $tenant->scopeQuery($query);
            if (! $user->hasPermission('hr.feedback.confidential')) {
                $query->where('is_confidential', false);
            }
        }

        $submissions = $query->paginate(15);
        $companies = $tenant->accessibleCompanies();

        return view('hr.feedback', compact('submissions', 'companies'));
    }

    public function storeFeedback(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.feedback');
        $data = $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'category' => ['required', 'in:suggestion,concern,welfare,grievance'],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:3000'],
            'is_confidential' => ['nullable', 'boolean'],
            'is_anonymous' => ['nullable', 'boolean'],
        ]);

        $tenant->authorizeCompany((int) $data['company_id']);
        $isAnon = $request->boolean('is_anonymous');

        $fb = FeedbackSubmission::create([
            'person_id' => $isAnon ? null : auth()->user()->person_id,
            'company_id' => (int) $data['company_id'],
            'category' => $data['category'],
            'subject' => $data['subject'],
            'message' => $data['message'],
            'is_confidential' => $request->boolean('is_confidential'),
            'is_anonymous' => $isAnon,
            'status' => 'new',
        ]);

        AuditService::log('feedback.submitted', "Feedback submitted ({$fb->category}, confidential: ".($fb->is_confidential ? 'yes' : 'no').')', $fb, $fb->company_id);

        return back()->with('success', 'Your feedback has been securely logged for authorised HR review.');
    }

    public function updateFeedback(Request $request, FeedbackSubmission $feedback, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.feedback', $feedback->company_id);
        $tenant->authorizeCompany($feedback->company_id);
        if ($feedback->is_confidential && ! auth()->user()->hasPermission('hr.feedback.confidential')) {
            abort(403, 'Confidential feedback is restricted to authorised reviewers.');
        }

        $data = $request->validate([
            'status' => ['required', 'in:new,under_review,resolved,closed'],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $feedback->update([
            'status' => $data['status'],
            'resolution_notes' => $data['resolution_notes'] ?? $feedback->resolution_notes,
            'assigned_reviewer_id' => auth()->id(),
            'resolved_at' => in_array($data['status'], ['resolved', 'closed'], true) ? now() : null,
        ]);

        return back()->with('success', 'Feedback case updated.');
    }

    // ---------------------------------------------------------
    // 9.8 OFFBOARDING (3-YEAR NIGERIA LABOUR ACT RETENTION)
    // ---------------------------------------------------------
    public function offboarding(TenantContext $tenant): View
    {
        $tenant->authorizePermission('hr.offboarding');

        $query = OffboardingCase::with(['person', 'company', 'employment', 'approver'])->latest('exit_date');
        $tenant->scopeQuery($query);
        $cases = $query->paginate(12);

        $activeEmployments = Employment::with(['person', 'company'])
            ->whereIn('employment_status', ['active', 'probation', 'on_leave', 'suspended'])
            ->when($tenant->effectiveCompanyIds(), fn ($q) => $q->whereIn('company_id', $tenant->effectiveCompanyIds()))
            ->get();

        return view('hr.offboarding', compact('cases', 'activeEmployments'));
    }

    public function storeOffboarding(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.offboarding');

        $data = $request->validate([
            'employment_id' => ['required', 'exists:employments,id'],
            'exit_date' => ['required', 'date'],
            'exit_type' => ['required', 'in:resignation,termination,retirement,contract_end'],
            'notes' => ['nullable', 'string', 'max:1500'],
        ]);

        $emp = Employment::with('person')->findOrFail($data['employment_id']);
        $tenant->authorizeCompany($emp->company_id);

        $retentionYears = (int) config('teamhub.retention_years', 3);
        $retentionUntil = Carbon::parse($data['exit_date'])->addYears($retentionYears)->toDateString();

        $case = OffboardingCase::create([
            'employment_id' => $emp->id,
            'company_id' => $emp->company_id,
            'person_id' => $emp->person_id,
            'exit_date' => $data['exit_date'],
            'exit_type' => $data['exit_type'],
            'handover_tasks' => [
                ['item' => 'Role duties and pending deliverables handover completed', 'done' => false],
                ['item' => 'Shared files & operational records transferred', 'done' => false],
            ],
            'document_checklist' => [
                ['item' => 'Exit letter / resignation acceptance archived', 'done' => false],
                ['item' => 'Final pay & benefit clearance signed', 'done' => false],
            ],
            'property_checklist' => [
                ['item' => 'Company ID badge & facility access returned', 'done' => false],
                ['item' => 'Laptop / phone / company equipment returned', 'done' => false],
            ],
            'account_deactivated' => false,
            'retention_until' => $retentionUntil,
            'approval_status' => 'in_progress',
            'notes' => $data['notes'] ?? null,
        ]);

        $emp->update([
            'offboarding_status' => 'in_progress',
            'end_date' => $data['exit_date'],
            'exit_reason' => ucfirst($data['exit_type']),
        ]);

        AuditService::log('offboarding.initiated', "Initiated offboarding for {$emp->person->full_name} (3-year Labour Act retention until {$retentionUntil})", $case, $emp->company_id);

        return back()->with('success', "Offboarding workflow initiated. Statutory 3-year retention date set to {$retentionUntil}.");
    }

    public function finalizeOffboarding(OffboardingCase $offboardingCase, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('hr.offboarding', $offboardingCase->company_id);
        $tenant->authorizeCompany($offboardingCase->company_id);

        $markAllDone = fn ($list) => collect($list ?? [])->map(fn ($i) => ['item' => $i['item'] ?? '', 'done' => true])->all();

        $offboardingCase->update([
            'handover_tasks' => $markAllDone($offboardingCase->handover_tasks),
            'document_checklist' => $markAllDone($offboardingCase->document_checklist),
            'property_checklist' => $markAllDone($offboardingCase->property_checklist),
            'account_deactivated' => true,
            'approval_status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
        ]);

        $offboardingCase->employment->update([
            'employment_status' => 'exited',
            'offboarding_status' => 'completed',
        ]);

        // If employee has no remaining active employments, deactivate portal login & set 3-year retention lock
        $person = $offboardingCase->person;
        $stillActive = $person->employments()->whereIn('employment_status', ['active', 'probation', 'on_leave'])->exists();
        if (! $stillActive) {
            $person->update([
                'retention_until' => $offboardingCase->retention_until,
                'whatsapp_opt_in' => false,
                'email_opt_in' => false,
            ]);
            if ($person->user) {
                $person->user->update(['status' => 'deactivated']);
            }
        }

        AuditService::log('offboarding.finalized', "Finalized offboarding for {$person->full_name}; portal access deactivated and 3-year retention locked", $offboardingCase, $offboardingCase->company_id);

        return back()->with('success', 'Offboarding approved. Employment marked exited, portal access deactivated, and 3-year Labour Act retention enforced.');
    }
}
