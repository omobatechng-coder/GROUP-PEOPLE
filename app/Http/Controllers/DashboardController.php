<?php

namespace App\Http\Controllers;

use App\Models\Celebration;
use App\Models\Company;
use App\Models\DirectMessage;
use App\Models\Employment;
use App\Models\LeaveRequest;
use App\Models\Message;
use App\Models\Person;
use App\Models\ProfileChangeRequest;
use App\Services\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(TenantContext $tenant): View|RedirectResponse
    {
        $user = auth()->user();
        if ($user->isEmployeeOnly() && $user->person_id) {
            return redirect()->route('employees.show', $user->person_id);
        }

        $today = Carbon::today('Africa/Lagos');
        $companyIds = $tenant->effectiveCompanyIds();
        $deptIds = $user->accessibleDepartmentIds();

        // Real staff query scoped strictly to user permissions
        $empQuery = Employment::query()->whereHas('person', fn ($p) => $p->where('is_anonymized', false));
        if ($companyIds !== null) {
            $empQuery->whereIn('company_id', $companyIds);
        }
        if ($deptIds !== null) {
            $empQuery->whereIn('department_id', $deptIds);
        }

        $totalStaff = (clone $empQuery)->distinct('person_id')->count('person_id');
        $activeStaff = (clone $empQuery)->whereIn('employment_status', ['active', 'probation', 'on_leave'])->distinct('person_id')->count('person_id');

        // Companies summary (real database counts only)
        $companies = $tenant->accessibleCompanies()->map(function (Company $co) {
            $co->active_staff_count = Employment::where('company_id', $co->id)
                ->whereIn('employment_status', ['active', 'probation', 'on_leave'])
                ->whereHas('person', fn ($p) => $p->where('is_anonymized', false))
                ->count();
            $co->total_staff_count = Employment::where('company_id', $co->id)
                ->whereHas('person', fn ($p) => $p->where('is_anonymized', false))
                ->count();

            return $co;
        });

        // Upcoming birthdays (from real people with DOB in the next 30 days)
        $upcomingBirthdays = Person::with(['primaryEmployment.company'])
            ->where('is_anonymized', false)
            ->whereNotNull('birth_month')
            ->whereNotNull('birth_day')
            ->whereHas('employments', function ($q) use ($companyIds, $deptIds) {
                $q->whereIn('employment_status', ['active', 'probation', 'on_leave']);
                if ($companyIds !== null) {
                    $q->whereIn('company_id', $companyIds);
                }
                if ($deptIds !== null) {
                    $q->whereIn('department_id', $deptIds);
                }
            })
            ->get()
            ->map(function (Person $p) use ($today) {
                $year = (int) $today->format('Y');
                $nextBday = Carbon::create($year, $p->birth_month, min($p->birth_day, 28));
                if ($nextBday->lt($today)) {
                    $nextBday->addYear();
                }
                $p->next_birthday_date = $nextBday;
                $p->days_until_birthday = (int) $today->diffInDays($nextBday, false);

                return $p;
            })
            ->filter(fn (Person $p) => $p->days_until_birthday >= 0 && $p->days_until_birthday <= 30)
            ->sortBy('days_until_birthday')
            ->values();

        // Recent staff additions (real DB)
        $recentStaffQuery = Person::with(['employments.company', 'employments.department'])
            ->where('is_anonymized', false)
            ->latest();
        if ($companyIds !== null || $deptIds !== null) {
            $recentStaffQuery->whereHas('employments', function ($q) use ($companyIds, $deptIds) {
                if ($companyIds !== null) {
                    $q->whereIn('company_id', $companyIds);
                }
                if ($deptIds !== null) {
                    $q->whereIn('department_id', $deptIds);
                }
            });
        }
        $recentStaff = $recentStaffQuery->limit(6)->get();

        // Recent messages (real direct/test messages + broadcasts)
        $recentDirectQuery = DirectMessage::with(['person', 'company'])->latest()->limit(6);
        $tenant->scopeQuery($recentDirectQuery, 'company_id', true);
        $recentDirectMessages = $recentDirectQuery->get();

        $recentBroadcastsQuery = Message::with('company')->latest()->limit(5);
        $tenant->scopeQuery($recentBroadcastsQuery, 'company_id', true);
        $recentBroadcasts = $recentBroadcastsQuery->get();

        // Pending approvals (real DB counts)
        $pendingBirthdays = $tenant->scopeQuery(Celebration::where('approval_status', 'pending_approval'))->count();
        $pendingLeaves = $tenant->scopeQuery(LeaveRequest::where('status', 'pending'))->count();
        $pendingProfileChanges = $tenant->scopeQuery(ProfileChangeRequest::where('status', 'pending'))->count();
        $pendingMessages = $tenant->scopeQuery(Message::where('status', 'pending_approval'), 'company_id', true)->count();
        $pendingApprovalsTotal = $pendingBirthdays + $pendingLeaves + $pendingProfileChanges + $pendingMessages;

        $hour = (int) Carbon::now('Africa/Lagos')->format('G');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

        return view('dashboard.index', compact(
            'greeting',
            'today',
            'totalStaff',
            'activeStaff',
            'companies',
            'upcomingBirthdays',
            'recentStaff',
            'recentDirectMessages',
            'recentBroadcasts',
            'pendingBirthdays',
            'pendingLeaves',
            'pendingProfileChanges',
            'pendingMessages',
            'pendingApprovalsTotal'
        ));
    }

    public function more(): View
    {
        return view('dashboard.more');
    }

    public function switchCompany(Request $request, TenantContext $tenant): RedirectResponse
    {
        $companyId = $request->input('company_id');
        if ($companyId === '' || $companyId === null || $companyId === 'all') {
            if (! auth()->user()->isGroupScoped()) {
                abort(403, 'Only group-level administrators can view all companies simultaneously.');
            }
            session()->forget('active_company_id');

            return back()->with('success', 'Viewing all participating companies.');
        }

        $companyId = (int) $companyId;
        $tenant->authorizeCompany($companyId);
        $company = Company::findOrFail($companyId);
        session(['active_company_id' => $company->id]);

        return back()->with('success', "Switched context to {$company->name}.");
    }

    public function globalSearch(Request $request, TenantContext $tenant): JsonResponse
    {
        $q = trim((string) $request->input('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $companyIds = $tenant->effectiveCompanyIds();
        $deptIds = auth()->user()->accessibleDepartmentIds();
        $results = [];

        $peopleQuery = Person::with('primaryEmployment.company')
            ->where('is_anonymized', false)
            ->where(function ($w) use ($q) {
                $w->where('first_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('staff_reference', 'like', "%{$q}%")
                    ->orWhere('work_email', 'like', "%{$q}%")
                    ->orWhere('phone_primary', 'like', "%{$q}%");
            });

        if (auth()->user()->isEmployeeOnly()) {
            $peopleQuery->where('id', auth()->user()->person_id);
        } elseif ($companyIds !== null || $deptIds !== null) {
            $peopleQuery->whereHas('employments', function ($e) use ($companyIds, $deptIds) {
                if ($companyIds !== null) {
                    $e->whereIn('company_id', $companyIds);
                }
                if ($deptIds !== null) {
                    $e->whereIn('department_id', $deptIds);
                }
            });
        }

        foreach ($peopleQuery->limit(6)->get() as $person) {
            $results[] = [
                'type' => 'Staff',
                'title' => $person->full_name,
                'subtitle' => ($person->primaryEmployment?->job_title ?? 'Staff').' · '.($person->primaryEmployment?->company?->name ?? 'TEAMHUB'),
                'url' => route('employees.show', $person->id),
            ];
        }

        foreach ($tenant->accessibleCompanies()->filter(fn ($c) => stripos($c->name, $q) !== false)->take(3) as $co) {
            $results[] = [
                'type' => 'Company',
                'title' => $co->name,
                'subtitle' => $co->code.' · '.ucfirst($co->status),
                'url' => route('companies.show', $co->id),
            ];
        }

        return response()->json(['results' => $results]);
    }
}
