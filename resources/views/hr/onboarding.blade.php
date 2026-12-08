@extends('layouts.app')

@section('title', 'Onboarding')
@section('page_title', 'Employee Onboarding')
@section('breadcrumbs')
    <span>HR Management</span> <span>/</span> <span>Onboarding</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Onboarding Dashboard &amp; Configurable Checklists</h2>
        <div class="th-text-muted">Track new employee orientation, compliance verification, and IT provisioning across all companies.</div>
    </div>
    <button type="button" class="th-btn th-btn-primary" data-modal-open="modal-add-onboard-task">
        <i data-lucide="plus"></i> Add Checklist Task
    </button>
</div>

<div class="th-grid th-grid-4 th-mb-3">
    <div class="th-metric-card"><div class="th-metric-label">New Hires (90d)</div><div class="th-metric-value">{{ $stats['new_hires'] }}</div></div>
    <div class="th-metric-card"><div class="th-metric-label">Incomplete Onboarding</div><div class="th-metric-value" style="color:#B45309;">{{ $stats['incomplete'] }}</div></div>
    <div class="th-metric-card"><div class="th-metric-label">Completed Onboarding</div><div class="th-metric-value" style="color:#065F46;">{{ $stats['completed'] }}</div></div>
    <div class="th-metric-card"><div class="th-metric-label">Outstanding Tasks</div><div class="th-metric-value" style="color:#B91C1C;">{{ $stats['outstanding_tasks'] }}</div></div>
</div>

<div class="th-card">
    <div class="th-card-header"><h3 class="th-card-title">Active Onboarding Checklist Tasks</h3></div>
    <div class="th-table-wrap">
        <table class="th-table">
            <thead>
                <tr>
                    <th>Status</th>
                    <th>Employee</th>
                    <th>Company</th>
                    <th>Task</th>
                    <th>Category</th>
                    <th>Assigned To</th>
                    <th>Due Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tasks as $task)
                    <tr>
                        <td>
                            <span class="th-badge {{ $task->status === 'completed' ? 'th-badge-success' : 'th-badge-warning' }}">
                                {{ ucfirst($task->status) }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('employees.show', $task->employment->person_id) }}" style="font-weight:600;">
                                {{ $task->employment?->person?->full_name }}
                            </a>
                        </td>
                        <td>{{ $task->company?->short_name }}</td>
                        <td style="{{ $task->status === 'completed' ? 'text-decoration:line-through;color:var(--text-muted);' : 'font-weight:500;' }}">{{ $task->title }}</td>
                        <td><span class="th-badge th-badge-neutral">{{ $task->category }}</span></td>
                        <td>{{ $task->assigned_to ?? 'HR Team' }}</td>
                        <td class="tabular">{{ $task->due_date?->format('d M Y') ?? '—' }}</td>
                        <td>
                            <form method="POST" action="{{ route('hr.onboarding.tasks.toggle', $task->id) }}">
                                @csrf
                                <button type="submit" class="th-btn {{ $task->status === 'completed' ? 'th-btn-secondary' : 'th-btn-success' }} th-btn-sm">
                                    {{ $task->status === 'completed' ? 'Reopen' : 'Mark Done' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="th-empty">No onboarding tasks currently tracked.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="th-modal-backdrop" id="modal-add-onboard-task">
    <div class="th-modal">
        <div class="th-modal-header">
            <h3 class="th-card-title">Add Onboarding Checklist Item</h3>
            <button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button>
        </div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('hr.onboarding.tasks.store') }}" class="th-stack">
                @csrf
                <div class="th-field">
                    <label class="th-label">Employee Assignment *</label>
                    <select name="employment_id" class="th-select" required>
                        @foreach($employments as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->person?->full_name }} ({{ $emp->company?->short_name }} — {{ $emp->staff_id }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="th-field">
                    <label class="th-label">Task Description *</label>
                    <input type="text" name="title" class="th-input" required placeholder="e.g. Issue corporate ID & biometric access">
                </div>
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Category *</label>
                        <select name="category" class="th-select">
                            <option value="HR">HR</option>
                            <option value="Compliance">Compliance</option>
                            <option value="IT">IT</option>
                            <option value="Operations">Operations</option>
                            <option value="Orientation">Orientation</option>
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Due Date</label>
                        <input type="date" name="due_date" value="{{ now()->addDays(7)->toDateString() }}" class="th-input">
                    </div>
                </div>
                <div class="th-field">
                    <label class="th-label">Assigned To</label>
                    <input type="text" name="assigned_to" class="th-input" placeholder="e.g. Group HR / IT Admin">
                </div>
                <div class="th-row" style="justify-content:flex-end;">
                    <button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="th-btn th-btn-primary">Add Task</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
