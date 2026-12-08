@extends('layouts.app')

@section('title', 'Send Message')
@section('page_title', 'Send Message')
@section('breadcrumbs')
    <a href="{{ route('communications.index') }}">Messages</a> <span>/</span> <span>New Message</span>
@endsection

@section('content')
<div class="th-grid th-grid-sidebar" style="align-items:start;">
    <form method="POST" action="{{ route('communications.store') }}" enctype="multipart/form-data" class="th-card" id="composer-form">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

        <div class="th-card-header">
            <div>
                <h2 class="th-card-title">Compose WhatsApp / SMS Message</h2>
                <div class="th-card-subtitle">Select company, recipients, and channel. Multi-recipient sends ask for confirmation to prevent accidental broadcasts.</div>
            </div>
        </div>

        <div class="th-card-body th-stack">
            <div class="th-form-grid">
                <div class="th-field">
                    <label class="th-label">1. Select Company</label>
                    <select name="company_id" id="composer-company" class="th-select">
                        @if($currentUser->isGroupScoped())
                            <option value="">All Companies (Group-Wide)</option>
                        @endif
                        @foreach($companies as $c)
                            <option value="{{ $c->id }}" data-color="{{ $c->primary_color }}" data-name="{{ $c->name }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="th-field">
                    <label class="th-label">2. Recipient Selection *</label>
                    <select name="audience_type" id="audience-type" class="th-select" required>
                        <option value="company">All Staff in Selected Company</option>
                        @if($currentUser->isGroupScoped())
                            <option value="group">All Staff Across All Companies</option>
                        @endif
                        <option value="department">Specific Department</option>
                        <option value="selected">Selected Staff Members</option>
                        <option value="individual">Single Employee</option>
                    </select>
                </div>

                <div class="th-field th-field-full" id="field-department" style="display:none;">
                    <label class="th-label">Department</label>
                    <select name="department_id" id="composer-department" class="th-select">
                        <option value="">Select department...</option>
                        @foreach($departments as $d)
                            <option value="{{ $d->id }}">{{ $d->company?->code }} — {{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="th-field th-field-full" id="field-people" style="display:none;">
                    <label class="th-label">Select Employee(s)</label>
                    <select name="person_ids[]" id="composer-people" class="th-select" multiple style="min-height:130px;">
                        @forelse($people as $p)
                            <option value="{{ $p->id }}">{{ $p->full_name }} ({{ $p->primaryEmployment?->company?->code ?? 'Staff' }} · {{ $p->phone_primary }})</option>
                        @empty
                            <option disabled>No active staff registered yet — add staff first</option>
                        @endforelse
                    </select>
                    <div class="th-help">Hold Ctrl/Cmd to pick multiple staff.</div>
                </div>
            </div>

            <!-- Channel Selection: Independent WhatsApp, SMS, optional Email -->
            <div class="th-field">
                <label class="th-label">3. Choose Channel(s) *</label>
                <div class="th-row" style="gap:20px;padding:12px 14px;background:var(--bg-subtle);border-radius:8px;border:1px solid var(--border-subtle);">
                    <label style="display:flex;align-items:center;gap:8px;font-size:13.5px;font-weight:600;cursor:pointer;">
                        <input type="checkbox" name="channels[]" value="whatsapp" checked> WhatsApp (Meta Cloud API)
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:13.5px;font-weight:600;cursor:pointer;">
                        <input type="checkbox" name="channels[]" value="sms"> SMS (Configured SMS Gateway)
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:13.5px;font-weight:600;cursor:pointer;">
                        <input type="checkbox" name="channels[]" value="email"> Email (Optional SMTP)
                    </label>
                </div>
            </div>

            <div class="th-field">
                <label class="th-label">4. Subject / Heading *</label>
                <input type="text" name="subject" id="composer-subject" class="th-input" required placeholder="e.g. Shift Schedule Update">
            </div>

            <div class="th-field">
                <label class="th-label">5. Message *</label>
                <textarea name="body_html" id="composer-body" class="th-textarea" rows="5" required placeholder="Write a clear, concise message..."></textarea>
            </div>

            <div class="th-form-grid">
                <div class="th-field">
                    <label class="th-label">Schedule For Later (Optional, WAT)</label>
                    <input type="datetime-local" name="scheduled_at" class="th-input">
                </div>
                <div class="th-field" style="justify-content:flex-end;">
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;padding:8px 0;">
                        <input type="checkbox" name="require_acknowledgement" value="1">
                        Require click-to-acknowledge (Email)
                    </label>
                </div>
            </div>

            <div class="th-row" style="justify-content:flex-end;margin-top:8px;">
                <button type="submit" name="submit_action" value="draft" class="th-btn th-btn-secondary">Save Draft</button>
                <button type="submit" name="submit_action" value="schedule" class="th-btn th-btn-navy">Schedule</button>
                <button type="submit" name="submit_action" value="send_now" id="btn-send-now" class="th-btn th-btn-primary">
                    <i data-lucide="send"></i> Send Now
                </button>
            </div>
        </div>
    </form>

    <!-- Live Recipient Count & Preview -->
    <div class="th-stack">
        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">Recipient Count (Database)</h3></div>
            <div class="th-card-body">
                <div style="display:flex;align-items:baseline;gap:8px;">
                    <span id="aud-count" class="tabular" style="font-size:32px;font-weight:800;color:var(--navy-900);">0</span>
                    <span class="th-text-muted">matched staff</span>
                </div>
                <div class="th-row th-mt-2" style="gap:8px;">
                    <span class="th-badge th-badge-success">WhatsApp Opted-In: <strong id="aud-wa">0</strong></span>
                    <span class="th-badge th-badge-info">SMS Permitted: <strong id="aud-sms">0</strong></span>
                </div>
                <div id="aud-sample" class="th-mt-2 th-text-muted" style="font-size:12px;"></div>
            </div>
        </div>

        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">Message Preview</h3></div>
            <div class="th-card-body">
                <div id="preview-subject" style="font-weight:700;font-size:15px;color:var(--navy-900);margin-bottom:8px;">Subject preview...</div>
                <div id="preview-body" style="font-size:13.5px;color:var(--text-secondary);white-space:pre-line;line-height:1.55;">Your message text will appear here.</div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let currentRecipientCount = 0;
const typeEl = document.getElementById('audience-type');
const coEl = document.getElementById('composer-company');
const deptEl = document.getElementById('composer-department');
const peopleEl = document.getElementById('composer-people');

function syncAudienceFields() {
    const t = typeEl.value;
    document.getElementById('field-department').style.display = t === 'department' ? 'flex' : 'none';
    document.getElementById('field-people').style.display = (t === 'selected' || t === 'individual') ? 'flex' : 'none';
    fetchAudienceCount();
}

async function fetchAudienceCount() {
    const params = new URLSearchParams();
    params.set('audience_type', typeEl.value);
    if (coEl.value) params.set('company_id', coEl.value);
    if (deptEl.value) params.set('department_id', deptEl.value);
    Array.from(peopleEl.selectedOptions).forEach((o) => params.append('person_ids[]', o.value));

    try {
        const res = await fetch('{{ route('communications.audience-preview') }}?' + params.toString(), { headers: { Accept: 'application/json' } });
        const d = await res.json();
        currentRecipientCount = d.count || 0;
        document.getElementById('aud-count').textContent = currentRecipientCount;
        document.getElementById('aud-wa').textContent = d.whatsapp_opted_in || 0;
        document.getElementById('aud-sms').textContent = d.sms_opted_in || 0;
        document.getElementById('aud-sample').textContent = d.sample?.length
            ? 'Recipients: ' + d.sample.map((s) => s.name).join(', ') + (d.count > d.sample.length ? '…' : '')
            : 'No active staff matched yet.';
    } catch (e) {}
}

function updatePreview() {
    document.getElementById('preview-subject').textContent = document.getElementById('composer-subject').value || 'Subject preview...';
    document.getElementById('preview-body').textContent = document.getElementById('composer-body').value || 'Your message text will appear here.';
}

[typeEl, coEl, deptEl, peopleEl].forEach((el) => el?.addEventListener('change', syncAudienceFields));
['composer-subject', 'composer-body'].forEach((id) => document.getElementById(id)?.addEventListener('input', updatePreview));

// Require explicit confirmation before sending to multiple recipients
document.getElementById('composer-form')?.addEventListener('submit', (e) => {
    const submitter = e.submitter;
    if (submitter && submitter.value === 'send_now' && currentRecipientCount > 1) {
        if (!confirm(`Confirm sending this message now to ${currentRecipientCount} staff recipients?`)) {
            e.preventDefault();
        }
    }
});

document.addEventListener('DOMContentLoaded', () => { syncAudienceFields(); updatePreview(); });
</script>
@endpush
