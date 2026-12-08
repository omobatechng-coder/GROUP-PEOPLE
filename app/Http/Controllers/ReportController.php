<?php

namespace App\Http\Controllers;

use App\Models\Celebration;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employment;
use App\Models\EmploymentMovement;
use App\Models\LeaveRequest;
use App\Models\Message;
use App\Models\PerformanceReview;
use App\Models\TrainingRecord;
use App\Services\AuditService;
use App\Services\ReportExportService;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, TenantContext $tenant): View
    {
        $tenant->authorizePermission('reports.view');

        $reportType = $request->input('type', 'workforce');
        $dataset = $this->buildDataset($reportType, $tenant);
        $companies = $tenant->accessibleCompanies();

        return view('reports.index', [
            'reportType' => $reportType,
            'dataset' => $dataset,
            'companies' => $companies,
            'canExport' => auth()->user()->hasPermission('reports.export'),
        ]);
    }

    public function export(Request $request, TenantContext $tenant, ReportExportService $exporter): Response|StreamedResponse
    {
        $tenant->authorizePermission('reports.export');

        $reportType = $request->input('type', 'workforce');
        $format = $request->input('format', 'csv'); // pdf, excel, csv
        $dataset = $this->buildDataset($reportType, $tenant);

        $filename = 'teamhub_'.$reportType.'_report_'.now()->format('Ymd_Hi');
        $companyName = $tenant->activeCompany()?->name ?? 'All Participating Companies';

        AuditService::log('report.exported', "Exported {$dataset['title']} as ".strtoupper($format).' ('.count($dataset['rows']).' rows)');

        return match ($format) {
            'pdf' => $exporter->exportPdf($filename, $dataset['title'], $dataset['subtitle'], $dataset['headers'], $dataset['rows'], $companyName),
            'excel' => $exporter->exportExcel($filename, $dataset['title'], $dataset['headers'], $dataset['rows']),
            default => $exporter->exportCsv($filename, $dataset['headers'], $dataset['rows']),
        };
    }

    private function buildDataset(string $type, TenantContext $tenant): array
    {
        $companyIds = $tenant->effectiveCompanyIds();
        $deptIds = auth()->user()->accessibleDepartmentIds();

        return match ($type) {
            'company' => [
                'title' => 'Company Workforce Summary Report',
                'subtitle' => 'Headcount, department structure, and active status across participating companies.',
                'headers' => ['Code', 'Company Name', 'Legal Name', 'Active Staff', 'Probation', 'On Leave', 'Exited', 'Departments', 'Status'],
                'rows' => $tenant->accessibleCompanies()->map(function (Company $c) {
                    return [
                        $c->code,
                        $c->name,
                        $c->legal_name,
                        Employment::where('company_id', $c->id)->where('employment_status', 'active')->count(),
                        Employment::where('company_id', $c->id)->where('employment_status', 'probation')->count(),
                        Employment::where('company_id', $c->id)->where('employment_status', 'on_leave')->count(),
                        Employment::where('company_id', $c->id)->where('employment_status', 'exited')->count(),
                        Department::where('company_id', $c->id)->count(),
                        ucfirst($c->status),
                    ];
                })->all(),
            ],

            'department' => [
                'title' => 'Departmental Staffing Report',
                'subtitle' => 'Breakdown of active employees per department and company.',
                'headers' => ['Company', 'Department', 'Code', 'Department Head', 'Location', 'Active Staff'],
                'rows' => Department::with('company')
                    ->when($companyIds !== null, fn ($q) => $q->whereIn('company_id', $companyIds))
                    ->when($deptIds !== null, fn ($q) => $q->whereIn('id', $deptIds))
                    ->withCount(['employments as active_count' => fn ($q) => $q->whereIn('employment_status', ['active', 'probation', 'on_leave'])])
                    ->orderBy('company_id')->orderBy('name')
                    ->get()
                    ->map(fn ($d) => [
                        $d->company?->short_name,
                        $d->name,
                        $d->code ?? '—',
                        $d->head_name ?? '—',
                        $d->location ?? '—',
                        $d->active_count,
                    ])->all(),
            ],

            'engagement' => [
                'title' => 'Employee Engagement & Acknowledgement Report',
                'subtitle' => 'Communication reach, delivery, and policy acknowledgement compliance.',
                'headers' => ['Subject', 'Scope', 'Channels', 'Status', 'Recipients', 'Acknowledged', 'Compliance Rate', 'Sent At'],
                'rows' => $tenant->scopeQuery(
                    Message::with('company')->withCount([
                        'recipients',
                        'recipients as ack_count' => fn ($q) => $q->whereNotNull('acknowledged_at'),
                    ])->latest(),
                    'company_id',
                    true
                )->get()->map(function ($m) {
                    $rate = $m->recipients_count > 0 ? round(($m->ack_count / $m->recipients_count) * 100).'%' : '—';

                    return [
                        $m->subject,
                        $m->company?->short_name ?? 'Group-Wide',
                        strtoupper(implode(', ', $m->channels ?? [])),
                        ucfirst(str_replace('_', ' ', $m->status)),
                        $m->recipients_count,
                        $m->ack_count,
                        $m->require_acknowledgement ? $rate : 'N/A',
                        $m->sent_at?->format('Y-m-d H:i') ?? 'Not sent',
                    ];
                })->all(),
            ],

            'birthday' => [
                'title' => 'Birthday & Celebration Communications Report',
                'subtitle' => 'Approval audit trail and WhatsApp/Email delivery status for staff celebrations.',
                'headers' => ['Employee', 'Company', 'Type', 'Date', 'Approval Status', 'Approved By', 'WhatsApp', 'Email'],
                'rows' => $tenant->scopeQuery(
                    Celebration::with(['person', 'company', 'approver'])->orderByDesc('celebration_date')
                )->get()->map(fn ($c) => [
                    $c->person?->full_name,
                    $c->company?->short_name,
                    ucfirst(str_replace('_', ' ', $c->type)),
                    $c->celebration_date?->format('Y-m-d'),
                    ucfirst(str_replace('_', ' ', $c->approval_status)),
                    $c->approver?->name ?? 'Pending',
                    ucfirst(str_replace('_', ' ', $c->whatsapp_status)),
                    ucfirst(str_replace('_', ' ', $c->email_status)),
                ])->all(),
            ],

            'leave' => [
                'title' => 'Leave Requests & Absence Report',
                'subtitle' => 'All leave applications, durations, approval decisions, and reviewers.',
                'headers' => ['Employee', 'Company', 'Leave Type', 'Start Date', 'End Date', 'Days', 'Status', 'Reviewed By'],
                'rows' => $tenant->scopeQuery(
                    LeaveRequest::with(['person', 'company', 'reviewer'])->latest()
                )->get()->map(fn ($l) => [
                    $l->person?->full_name,
                    $l->company?->short_name,
                    ucfirst($l->leave_type),
                    $l->start_date?->format('Y-m-d'),
                    $l->end_date?->format('Y-m-d'),
                    $l->days_count,
                    ucfirst($l->status),
                    $l->reviewer?->name ?? 'Pending',
                ])->all(),
            ],

            'training' => [
                'title' => 'Training & Certificate Compliance Report',
                'subtitle' => 'Assigned programmes, completion rates, overdue items, and expiring certifications.',
                'headers' => ['Employee', 'Company', 'Programme', 'Category', 'Assigned', 'Due Date', 'Status', 'Cert Expiry'],
                'rows' => $tenant->scopeQuery(
                    TrainingRecord::with(['person', 'company'])->latest('assigned_date')
                )->get()->map(fn ($t) => [
                    $t->person?->full_name,
                    $t->company?->short_name,
                    $t->title,
                    $t->category,
                    $t->assigned_date?->format('Y-m-d'),
                    $t->due_date?->format('Y-m-d') ?? '—',
                    ucfirst(str_replace('_', ' ', $t->status)),
                    $t->certificate_expiry_date?->format('Y-m-d') ?? 'N/A',
                ])->all(),
            ],

            'performance' => [
                'title' => 'Performance Appraisal Report',
                'subtitle' => 'Employee appraisal ratings, review statuses, and cycle coverage.',
                'headers' => ['Cycle', 'Employee', 'Company', 'Rating (/5)', 'Status', 'Reviewer', 'Reviewed At'],
                'rows' => $tenant->scopeQuery(
                    PerformanceReview::with(['cycle', 'person', 'company', 'reviewer'])->latest()
                )->get()->map(fn ($r) => [
                    $r->cycle?->name,
                    $r->person?->full_name,
                    $r->company?->short_name,
                    $r->rating ?? '—',
                    ucfirst($r->status),
                    $r->reviewer?->name ?? '—',
                    $r->reviewed_at?->format('Y-m-d') ?? '—',
                ])->all(),
            ],

            'movements' => [
                'title' => 'Employee Movement & Transfer History Report',
                'subtitle' => 'Hires, multi-company assignments, transfers, promotions, and exits.',
                'headers' => ['Effective Date', 'Employee', 'Movement Type', 'From Company', 'To Company', 'New Job Title', 'Notes'],
                'rows' => EmploymentMovement::with(['person', 'fromCompany', 'toCompany'])
                    ->when($companyIds !== null, fn ($q) => $q->where(fn ($w) => $w->whereIn('to_company_id', $companyIds)->orWhereIn('from_company_id', $companyIds)))
                    ->latest('effective_date')
                    ->get()
                    ->map(fn ($m) => [
                        $m->effective_date?->format('Y-m-d'),
                        $m->person?->full_name,
                        ucfirst(str_replace('_', ' ', $m->movement_type)),
                        $m->fromCompany?->short_name ?? '—',
                        $m->toCompany?->short_name ?? '—',
                        $m->new_job_title ?? '—',
                        $m->notes ?? '—',
                    ])->all(),
            ],

            default => [
                'title' => 'Workforce Roster Report',
                'subtitle' => 'Complete authorised employment roster across scoped companies (DOB omitted per NDPA minimisation).',
                'headers' => ['Staff Ref', 'Staff ID', 'Employee Name', 'Company', 'Department', 'Job Title', 'Type', 'Status', 'Start Date'],
                'rows' => Employment::with(['person', 'company', 'department'])
                    ->when($companyIds !== null, fn ($q) => $q->whereIn('company_id', $companyIds))
                    ->when($deptIds !== null, fn ($q) => $q->whereIn('department_id', $deptIds))
                    ->orderBy('company_id')->orderBy('staff_id')
                    ->get()
                    ->map(fn ($e) => [
                        $e->person?->staff_reference,
                        $e->staff_id,
                        $e->person?->full_name,
                        $e->company?->short_name,
                        $e->department?->name ?? '—',
                        $e->job_title,
                        ucfirst(str_replace('_', ' ', $e->employment_type)),
                        ucfirst(str_replace('_', ' ', $e->employment_status)),
                        $e->start_date?->format('Y-m-d'),
                    ])->all(),
            ],
        };
    }
}
