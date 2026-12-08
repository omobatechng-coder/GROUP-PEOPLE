<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\Celebration;
use App\Models\Department;
use App\Models\Employment;
use App\Models\LeaveRequest;
use App\Services\AuditService;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function index(Request $request, TenantContext $tenant): View
    {
        $tenant->authorizePermission('calendar.view');

        $viewMode = $request->input('view', 'month'); // month, week, list
        $monthParam = $request->input('month', now('Africa/Lagos')->format('Y-m'));
        $currentMonth = Carbon::createFromFormat('Y-m', $monthParam, 'Africa/Lagos')->startOfMonth();

        $rangeStart = $viewMode === 'week'
            ? Carbon::today('Africa/Lagos')->startOfWeek()
            : $currentMonth->copy()->startOfMonth()->startOfWeek();
        $rangeEnd = $viewMode === 'week'
            ? Carbon::today('Africa/Lagos')->endOfWeek()
            : $currentMonth->copy()->endOfMonth()->endOfWeek();

        $filterCo = $request->input('company_id') ? (int) $request->input('company_id') : null;
        $filterDept = $request->input('department_id') ? (int) $request->input('department_id') : null;

        $events = collect();

        // 1. Stored Calendar Events
        $evQuery = CalendarEvent::with(['company', 'department'])
            ->whereBetween('start_at', [$rangeStart->copy()->subDays(1), $rangeEnd->copy()->addDays(1)]);
        $tenant->scopeQuery($evQuery, 'company_id', true);
        if ($filterCo) {
            $evQuery->where(fn ($q) => $q->where('company_id', $filterCo)->orWhereNull('company_id'));
        }
        if ($filterDept) {
            $evQuery->where(fn ($q) => $q->where('department_id', $filterDept)->orWhereNull('department_id'));
        }

        foreach ($evQuery->get() as $ev) {
            $events->push([
                'date' => $ev->start_at->format('Y-m-d'),
                'time' => $ev->all_day ? 'All Day' : $ev->start_at->format('H:i'),
                'title' => $ev->title,
                'category' => $ev->category,
                'company' => $ev->company?->short_name ?? 'ALL COMPANIES',
                'location' => $ev->location,
                'description' => $ev->description,
            ]);
        }

        // 2. Dynamic Birthdays & Celebrations
        $celQuery = Celebration::with(['person', 'company'])
            ->whereBetween('celebration_date', [$rangeStart->toDateString(), $rangeEnd->toDateString()]);
        $tenant->scopeQuery($celQuery);
        if ($filterCo) {
            $celQuery->where('company_id', $filterCo);
        }
        foreach ($celQuery->get() as $cel) {
            $events->push([
                'date' => $cel->celebration_date->format('Y-m-d'),
                'time' => '08:00',
                'title' => ($cel->type === 'birthday' ? 'Birthday: ' : ucfirst(str_replace('_', ' ', $cel->type)).': ').$cel->person?->display_name,
                'category' => $cel->type === 'birthday' ? 'birthday' : 'celebration',
                'company' => $cel->company?->short_name ?? 'TEAMHUB',
                'location' => null,
                'description' => 'Approval: '.ucfirst(str_replace('_', ' ', $cel->approval_status)),
            ]);
        }

        // 3. Dynamic Approved Leaves
        $leaveQuery = LeaveRequest::with(['person', 'company'])
            ->where('status', 'approved')
            ->where('start_date', '<=', $rangeEnd->toDateString())
            ->where('end_date', '>=', $rangeStart->toDateString());
        $tenant->scopeQuery($leaveQuery);
        if ($filterCo) {
            $leaveQuery->where('company_id', $filterCo);
        }
        foreach ($leaveQuery->get() as $lv) {
            $cursor = $lv->start_date->copy()->max($rangeStart);
            $last = $lv->end_date->copy()->min($rangeEnd);
            while ($cursor->lte($last)) {
                $events->push([
                    'date' => $cursor->format('Y-m-d'),
                    'time' => 'Leave',
                    'title' => $lv->person?->display_name.' ('.ucfirst($lv->leave_type).' Leave)',
                    'category' => 'leave',
                    'company' => $lv->company?->short_name ?? 'TEAMHUB',
                    'location' => null,
                    'description' => "{$lv->days_count} days approved",
                ]);
                $cursor->addDay();
            }
        }

        // 4. Work Anniversaries in month
        $empAnniv = Employment::with(['person', 'company'])
            ->whereIn('employment_status', ['active', 'probation', 'on_leave'])
            ->whereMonth('start_date', $currentMonth->month);
        $tenant->scopeQuery($empAnniv);
        if ($filterCo) {
            $empAnniv->where('company_id', $filterCo);
        }
        foreach ($empAnniv->get() as $emp) {
            $years = $currentMonth->year - $emp->start_date->year;
            if ($years >= 1) {
                $annivDate = Carbon::create($currentMonth->year, $emp->start_date->month, min($emp->start_date->day, $currentMonth->daysInMonth));
                $events->push([
                    'date' => $annivDate->format('Y-m-d'),
                    'time' => 'Milestone',
                    'title' => "{$years}-Yr Work Anniversary: {$emp->person?->display_name}",
                    'category' => 'anniversary',
                    'company' => $emp->company?->short_name ?? 'TEAMHUB',
                    'location' => null,
                    'description' => $emp->job_title,
                ]);
            }
        }

        $eventsByDate = $events->sortBy('date')->groupBy('date');
        $companies = $tenant->accessibleCompanies();
        $departments = Department::whereIn('company_id', $companies->pluck('id'))->orderBy('name')->get();

        return view('calendar.index', compact(
            'viewMode',
            'currentMonth',
            'rangeStart',
            'rangeEnd',
            'events',
            'eventsByDate',
            'companies',
            'departments'
        ));
    }

    public function store(Request $request, TenantContext $tenant): RedirectResponse
    {
        $tenant->authorizePermission('calendar.manage');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'in:meeting,training,holiday,celebration,management,other'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'start_at' => ['required', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'all_day' => ['nullable', 'boolean'],
            'location' => ['nullable', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:1200'],
        ]);

        if (! empty($data['company_id'])) {
            $tenant->authorizeCompany((int) $data['company_id']);
        }

        $ev = CalendarEvent::create([
            'company_id' => ! empty($data['company_id']) ? (int) $data['company_id'] : null,
            'department_id' => ! empty($data['department_id']) ? (int) $data['department_id'] : null,
            'title' => $data['title'],
            'category' => $data['category'],
            'start_at' => $data['start_at'],
            'end_at' => $data['end_at'] ?? $data['start_at'],
            'all_day' => $request->boolean('all_day'),
            'location' => $data['location'] ?? null,
            'description' => $data['description'] ?? null,
            'created_by' => auth()->id(),
        ]);

        AuditService::log('calendar.event_created', "Created calendar event \"{$ev->title}\"", $ev, $ev->company_id);

        return back()->with('success', "Event \"{$ev->title}\" added to the TEAMHUB calendar.");
    }
}
