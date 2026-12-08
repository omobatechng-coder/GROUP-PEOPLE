@extends('layouts.app')

@section('title', 'Register New Staff')
@section('page_title', 'Employee Registration')
@section('breadcrumbs')
    <a href="{{ route('employees.index') }}">Employees</a> <span>/</span> <span>Register Staff</span>
@endsection

@section('content')
<form method="POST" action="{{ route('employees.store') }}" enctype="multipart/form-data" class="th-card" style="max-width:1060px;">
    @csrf
    <div class="th-card-header">
        <div>
            <h2 class="th-card-title">Central Employee Registration Form</h2>
            <div class="th-card-subtitle">Creates ONE central personal profile ({{ $nextRef }}) linked to one or more participating company assignments without duplicating identity or birthday records.</div>
        </div>
    </div>

    <div class="th-card-body">
        <!-- Section 1: Personal Information -->
        <div class="th-section-title">1. Personal Information</div>
        <div class="th-form-grid-3">
            <div class="th-field">
                <label class="th-label">First Name *</label>
                <input type="text" name="first_name" value="{{ old('first_name') }}" class="th-input" required>
            </div>
            <div class="th-field">
                <label class="th-label">Middle Name</label>
                <input type="text" name="middle_name" value="{{ old('middle_name') }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Last Name *</label>
                <input type="text" name="last_name" value="{{ old('last_name') }}" class="th-input" required>
            </div>
            <div class="th-field">
                <label class="th-label">Preferred Name</label>
                <input type="text" name="preferred_name" value="{{ old('preferred_name') }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Gender</label>
                <select name="gender" class="th-select">
                    <option value="">Select...</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                </select>
            </div>
            <div class="th-field">
                <label class="th-label">Date of Birth (Encrypted / Protected)</label>
                <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Marital Status</label>
                <select name="marital_status" class="th-select">
                    <option value="">Select...</option>
                    <option value="Single">Single</option>
                    <option value="Married">Married</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="th-field">
                <label class="th-label">State of Origin</label>
                <input type="text" name="state_of_origin" value="{{ old('state_of_origin') }}" class="th-input" placeholder="e.g. Lagos, Ogun, Anambra">
            </div>
            <div class="th-field">
                <label class="th-label">Employee Photograph</label>
                <input type="file" name="photo" class="th-input" accept="image/*">
            </div>
            <div class="th-field">
                <label class="th-label">National ID (NIN — Encrypted)</label>
                <input type="text" name="national_id_number" value="{{ old('national_id_number') }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">NITF / Tax Number (Encrypted)</label>
                <input type="text" name="nitf_number" value="{{ old('nitf_number') }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Nationality</label>
                <input type="text" name="nationality" value="{{ old('nationality', 'Nigerian') }}" class="th-input">
            </div>
        </div>

        <!-- Section 2: Contact Information -->
        <div class="th-section-title">2. Contact Information</div>
        <div class="th-form-grid-3">
            <div class="th-field">
                <label class="th-label">Work Email</label>
                <input type="email" name="work_email" value="{{ old('work_email') }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Personal Email</label>
                <input type="email" name="personal_email" value="{{ old('personal_email') }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Primary Telephone *</label>
                <input type="text" name="phone_primary" value="{{ old('phone_primary') }}" class="th-input" placeholder="+234 80X XXX XXXX" required>
            </div>
            <div class="th-field">
                <label class="th-label">WhatsApp Number</label>
                <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number') }}" class="th-input" placeholder="+234 ...">
            </div>
            <div class="th-field">
                <label class="th-label">City</label>
                <input type="text" name="city" value="{{ old('city', 'Lagos') }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">State</label>
                <input type="text" name="state" value="{{ old('state', 'Lagos') }}" class="th-input">
            </div>
            <div class="th-field th-field-full">
                <label class="th-label">Residential Address</label>
                <input type="text" name="address" value="{{ old('address') }}" class="th-input">
            </div>
        </div>

        <!-- Section 3: Emergency Contact -->
        <div class="th-section-title">3. Emergency Contact</div>
        <div class="th-form-grid-3">
            <div class="th-field">
                <label class="th-label">Emergency Contact Name</label>
                <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name') }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Relationship</label>
                <input type="text" name="emergency_contact_relationship" value="{{ old('emergency_contact_relationship') }}" class="th-input" placeholder="e.g. Spouse, Sibling">
            </div>
            <div class="th-field">
                <label class="th-label">Emergency Telephone</label>
                <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone') }}" class="th-input">
            </div>
        </div>

        <!-- Section 4, 5, 6: Employment & Multi-Company Assignments -->
        <div class="th-section-title th-between" style="border-bottom:1px solid var(--border-subtle);">
            <span>4–6. Company Assignments, Departments &amp; Job Titles (Multi-Company Supported)</span>
            <button type="button" id="btn-add-assignment" class="th-btn th-btn-secondary th-btn-sm">
                <i data-lucide="plus"></i> Add Another Company Assignment
            </button>
        </div>

        <div id="assignments-container" class="th-stack">
            <div class="assignment-block" style="padding:16px;background:var(--bg-subtle);border:1px solid var(--border-subtle);border-radius:8px;">
                <div class="th-between th-mb-2">
                    <strong style="color:var(--navy-900);font-size:13px;">Primary Employment Assignment (#1)</strong>
                </div>
                <div class="th-form-grid-3">
                    <div class="th-field">
                        <label class="th-label">Company *</label>
                        <select name="assignments[0][company_id]" class="th-select" required>
                            @foreach($companies as $co)
                                <option value="{{ $co->id }}">{{ $co->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Department</label>
                        <select name="assignments[0][department_id]" class="th-select">
                            <option value="">Select Department...</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->company?->code }} — {{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Company Staff ID *</label>
                        <input type="text" name="assignments[0][staff_id]" class="th-input" placeholder="e.g. STI-010" required>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Job Title *</label>
                        <input type="text" name="assignments[0][job_title]" class="th-input" required>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Employment Type *</label>
                        <select name="assignments[0][employment_type]" class="th-select">
                            <option value="full_time">Full-Time</option>
                            <option value="part_time">Part-Time</option>
                            <option value="contract">Contract</option>
                            <option value="intern">Intern</option>
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Status *</label>
                        <select name="assignments[0][employment_status]" class="th-select">
                            <option value="active">Active</option>
                            <option value="probation">Probation</option>
                            <option value="on_leave">On Leave</option>
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Work Location</label>
                        <input type="text" name="assignments[0][work_location]" class="th-input" placeholder="e.g. Victoria Island HQ">
                    </div>
                    <div class="th-field">
                        <label class="th-label">Date of Employment *</label>
                        <input type="date" name="assignments[0][start_date]" value="{{ now()->toDateString() }}" class="th-input" required>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 7, 8, 9: Documents, Qualifications & Initial Training -->
        <div class="th-section-title">7–9. Employment Documents, Qualifications &amp; Initial Training</div>
        <div class="th-form-grid">
            <div class="th-field">
                <label class="th-label">Qualifications &amp; Certifications (one per line)</label>
                <textarea name="qualifications_text" class="th-textarea" rows="3" placeholder="e.g. BSc Accounting — UNILAG&#10;ICAN Associate">{{ old('qualifications_text') }}</textarea>
            </div>
            <div class="th-stack">
                <div class="th-field">
                    <label class="th-label">Upload Employment Contract / ID (Private Storage)</label>
                    <input type="file" name="employment_document" class="th-input" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                </div>
                <div class="th-field">
                    <label class="th-label">Assign Initial Onboarding Training (Optional)</label>
                    <input type="text" name="initial_training_title" value="{{ old('initial_training_title') }}" class="th-input" placeholder="e.g. NDPA Data Protection & Workplace Safety">
                </div>
            </div>
        </div>

        <!-- Section 10 & 11: Communication Preferences & Portal Access -->
        <div class="th-section-title">10–11. Communication Consent (NDPA) &amp; Selective Portal Access</div>
        <div class="th-form-grid">
            <div class="th-stack" style="gap:10px;padding:14px;background:var(--bg-subtle);border-radius:8px;border:1px solid var(--border-subtle);">
                <label style="display:flex;gap:8px;align-items:flex-start;font-size:13px;">
                    <input type="checkbox" name="whatsapp_opt_in" value="1" checked>
                    <span><strong>WhatsApp Opt-In Consent:</strong> Employee consents to official company announcements and management-approved birthday greetings via WhatsApp (may reply STOP anytime).</span>
                </label>
                <label style="display:flex;gap:8px;align-items:flex-start;font-size:13px;">
                    <input type="checkbox" name="email_opt_in" value="1" checked>
                    <span><strong>Email Communications Opt-In:</strong> Receive official HR notices and company communications via email.</span>
                </label>
                <label style="display:flex;gap:8px;align-items:flex-start;font-size:13px;">
                    <input type="checkbox" name="privacy_notice_accepted" value="1" checked>
                    <span><strong>NDPA Privacy Notice:</strong> Employee provided with TEAMHUB Employee Privacy Notice and DPO contact details.</span>
                </label>
            </div>

            <div class="th-stack" style="gap:10px;padding:14px;background:var(--bg-subtle);border-radius:8px;border:1px solid var(--border-subtle);">
                <label style="display:flex;gap:8px;align-items:flex-start;font-size:13px;">
                    <input type="checkbox" name="grant_portal_access" value="1" id="chk-portal-access">
                    <span><strong>Provision Portal Login Account?</strong><br><span class="th-text-muted">Only selected staff need logins. Unchecked staff remain fully managed in TEAMHUB and receive approved WhatsApp/Email communications.</span></span>
                </label>
                <div class="th-field">
                    <label class="th-label">Portal Role (if login provisioned)</label>
                    <select name="portal_role_id" class="th-select">
                        @foreach($roles as $r)
                            <option value="{{ $r->id }}" {{ $r->slug === 'employee' ? 'selected' : '' }}>{{ $r->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="th-row th-mt-4" style="justify-content:flex-end;">
            <a href="{{ route('employees.index') }}" class="th-btn th-btn-secondary">Cancel</a>
            <button type="submit" class="th-btn th-btn-primary">Register Employee in Central Database</button>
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
    const num = assignIdx + 1;
    clone.querySelector('strong').textContent = `Additional Company Assignment (#${num}) — Linked to Same Central Profile`;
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
</script>
@endpush
