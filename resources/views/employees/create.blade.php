@extends('layouts.app')

@section('title', 'Add Staff')
@section('page_title', 'Add Staff Member')
@section('breadcrumbs')
    <a href="{{ route('employees.index') }}">Staff</a> <span>/</span> <span>Add Staff</span>
@endsection

@section('content')
<form method="POST" action="{{ route('employees.store') }}" enctype="multipart/form-data" class="th-card" style="max-width:860px;" id="add-staff-form">
    @csrf
    <div class="th-card-header">
        <div>
            <h2 class="th-card-title">Add New Staff Member</h2>
            <div class="th-card-subtitle">Saves directly to the database. Adding a staff profile does not create a login account.</div>
        </div>
    </div>

    <div class="th-card-body">
        <div class="th-section-title">1. Basic Information</div>
        <div class="th-form-grid">
            <div class="th-field">
                <label for="full_name" class="th-label">Full Name *</label>
                <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" class="th-input" required autofocus placeholder="e.g. Adebayo Okafor">
            </div>
            <div class="th-field">
                <label for="photo" class="th-label">Photograph (Optional)</label>
                <input type="file" id="photo" name="photo" class="th-input" accept="image/*">
            </div>
            <div class="th-field">
                <label for="date_of_birth" class="th-label">Date of Birth (Optional)</label>
                <input type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth') }}" class="th-input">
                <div class="th-help">Never shown in full in the staff directory. Used for management-approved birthdays.</div>
            </div>
            <div class="th-field">
                <label for="work_email" class="th-label">Email Address (Optional)</label>
                <input type="email" id="work_email" name="work_email" value="{{ old('work_email') }}" class="th-input" placeholder="name@company.com">
            </div>
        </div>

        <div class="th-section-title">2. Contact Numbers &amp; Communication Permissions</div>
        <div class="th-form-grid-3">
            <div class="th-field">
                <label for="phone_primary" class="th-label">Phone Number *</label>
                <input type="text" id="phone_primary" name="phone_primary" value="{{ old('phone_primary') }}" class="th-input" required placeholder="+234 80X XXX XXXX">
            </div>
            <div class="th-field">
                <label for="whatsapp_number" class="th-label">WhatsApp Number</label>
                <input type="text" id="whatsapp_number" name="whatsapp_number" value="{{ old('whatsapp_number') }}" class="th-input" placeholder="Leave blank to use Phone">
            </div>
            <div class="th-field">
                <label for="sms_number" class="th-label">SMS Number</label>
                <input type="text" id="sms_number" name="sms_number" value="{{ old('sms_number') }}" class="th-input" placeholder="Leave blank to use Phone">
            </div>
        </div>

        <div class="th-row th-mt-2" style="gap:18px;padding:12px 14px;background:var(--bg-subtle);border-radius:8px;border:1px solid var(--border-subtle);">
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;cursor:pointer;">
                <input type="checkbox" name="whatsapp_opt_in" value="1" {{ old('whatsapp_opt_in', '1') ? 'checked' : '' }}>
                WhatsApp Opt-In Permitted
            </label>
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;cursor:pointer;">
                <input type="checkbox" name="sms_opt_in" value="1" {{ old('sms_opt_in', '1') ? 'checked' : '' }}>
                SMS Permitted
            </label>
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;cursor:pointer;">
                <input type="checkbox" name="email_opt_in" value="1" {{ old('email_opt_in', '1') ? 'checked' : '' }}>
                Email Permitted
            </label>
        </div>

        <div class="th-section-title th-between">
            <span>3. Company &amp; Role Assignment</span>
            <button type="button" id="btn-add-assignment" class="th-btn th-btn-secondary th-btn-sm">
                <i data-lucide="plus"></i> Add Another Company
            </button>
        </div>

        <div id="assignments-container" class="th-stack">
            <div class="assignment-block" style="padding:16px;background:var(--bg-subtle);border:1px solid var(--border-subtle);border-radius:8px;">
                <div class="th-between th-mb-2">
                    <strong style="color:var(--navy-900);font-size:13px;">Primary Company Assignment</strong>
                </div>
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Company *</label>
                        <select name="assignments[0][company_id]" class="th-select" required>
                            @foreach($companies as $co)
                                <option value="{{ $co->id }}" {{ (string)old('assignments.0.company_id', $activeCompanyId) === (string)$co->id ? 'selected' : '' }}>
                                    {{ $co->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Department (Optional)</label>
                        <select name="assignments[0][department_id]" class="th-select">
                            <option value="">None / General</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->company?->code }} — {{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Job Title *</label>
                        <input type="text" name="assignments[0][job_title]" value="{{ old('assignments.0.job_title') }}" class="th-input" required placeholder="e.g. Operations Supervisor">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Employment Date *</label>
                        <input type="date" name="assignments[0][start_date]" value="{{ old('assignments.0.start_date', now()->toDateString()) }}" class="th-input" required>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Employment Status *</label>
                        <select name="assignments[0][employment_status]" class="th-select">
                            <option value="active">Active</option>
                            <option value="probation">Probation</option>
                            <option value="on_leave">On Leave</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Staff ID (Optional — auto-generated if blank)</label>
                        <input type="text" name="assignments[0][staff_id]" value="{{ old('assignments.0.staff_id') }}" class="th-input" placeholder="Auto-generated e.g. STI-001">
                    </div>
                </div>
            </div>
        </div>

        <div class="th-row th-mt-4" style="justify-content:flex-end;">
            <a href="{{ route('employees.index') }}" class="th-btn th-btn-secondary">Cancel</a>
            <button type="submit" class="th-btn th-btn-primary" id="btn-save-staff">
                <i data-lucide="check"></i> Save Staff Member
            </button>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
let assignIdx = 1;
document.getElementById('btn-add-assignment')?.addEventListener('click', () => {
    const container = document.getElementById('assignments-container');
    const first = container.querySelector('.assignment-block');
    const clone = first.cloneNode(true);
    clone.querySelector('strong').textContent = `Additional Company Assignment (#${assignIdx + 1}) — Same Central Profile`;
    clone.querySelectorAll('input, select').forEach((el) => {
        if (el.name) el.name = el.name.replace(/assignments\[\d+\]/, `assignments[${assignIdx}]`);
        if (el.tagName === 'INPUT' && el.type !== 'date') el.value = '';
    });
    const rmBtn = document.createElement('button');
    rmBtn.type = 'button';
    rmBtn.className = 'th-btn th-btn-ghost th-btn-sm';
    rmBtn.style.color = '#B91C1C';
    rmBtn.textContent = 'Remove';
    rmBtn.onclick = () => clone.remove();
    clone.querySelector('.th-between').appendChild(rmBtn);
    container.appendChild(clone);
    assignIdx++;
});

document.getElementById('add-staff-form')?.addEventListener('submit', () => {
    const btn = document.getElementById('btn-save-staff');
    if (btn) { btn.disabled = true; btn.textContent = 'Saving...'; }
});
</script>
@endpush
