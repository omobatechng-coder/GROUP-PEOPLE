@extends('layouts.app')

@section('title', 'Compose Message')
@section('page_title', 'Message Composer')
@section('breadcrumbs')
    <a href="{{ route('communications.index') }}">Communications</a> <span>/</span> <span>Compose</span>
@endsection

@section('content')
<div class="th-grid th-grid-sidebar" style="align-items:start;">
    <!-- Composer Form -->
    <form method="POST" action="{{ route('communications.store') }}" enctype="multipart/form-data" class="th-card" id="composer-form">
        @csrf
        <div class="th-card-header">
            <div>
                <h2 class="th-card-title">Compose Internal Announcement</h2>
                <div class="th-card-subtitle">Target verified staff from the central database across WhatsApp and Email.</div>
            </div>
        </div>
        <div class="th-card-body th-stack">
            <div class="th-form-grid">
                <div class="th-field">
                    <label class="th-label">Audience Scope *</label>
                    <select name="audience_type" id="audience-type" class="th-select" required>
                        @if($currentUser->isGroupScoped())
                            <option value="group">Group-Wide (All Companies)</option>
                        @endif
                        <option value="company">Individual Company</option>
                        <option value="department">Specific Department</option>
                        <option value="selected">Selected Employees</option>
                        <option value="individual">Individual Recipient</option>
                    </select>
                </div>

                <div class="th-field" id="field-company">
                    <label class="th-label">Company Branding / Target</label>
                    <select name="company_id" id="composer-company" class="th-select">
                        @if($currentUser->isGroupScoped())
                            <option value="">TEAMHUB Group Identity</option>
                        @endif
                        @foreach($companies as $c)
                            <option value="{{ $c->id }}" data-color="{{ $c->primary_color }}" data-name="{{ $c->name }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="th-field" id="field-department" style="display:none;">
                    <label class="th-label">Target Department</label>
                    <select name="department_id" id="composer-department" class="th-select">
                        <option value="">Select department...</option>
                        @foreach($departments as $d)
                            <option value="{{ $d->id }}">{{ $d->company?->code }} — {{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="th-field th-field-full" id="field-people" style="display:none;">
                    <label class="th-label">Select Recipients</label>
                    <select name="person_ids[]" id="composer-people" class="th-select" multiple style="min-height:120px;">
                        @foreach($people as $p)
                            <option value="{{ $p->id }}">{{ $p->full_name }} — {{ $p->primaryEmployment?->company?->short_name }}</option>
                        @endforeach
                    </select>
                    <div class="th-help">Hold Ctrl/Cmd to select multiple recipients.</div>
                </div>
            </div>

            <!-- Delivery Channels -->
            <div class="th-field">
                <label class="th-label">Delivery Channels *</label>
                <div class="th-row" style="gap:20px;padding:10px 14px;background:var(--bg-subtle);border-radius:8px;border:1px solid var(--border-subtle);">
                    <label style="display:flex;align-items:center;gap:8px;font-size:13.5px;font-weight:600;">
                        <input type="checkbox" name="channels[]" value="email" checked> Email (Transactional SMTP)
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;font-size:13.5px;font-weight:600;">
                        <input type="checkbox" name="channels[]" value="whatsapp" checked> WhatsApp (Meta Business Cloud API — Opted-in Only)
                    </label>
                </div>
            </div>

            <div class="th-field">
                <label class="th-label">Message Subject *</label>
                <input type="text" name="subject" id="composer-subject" class="th-input" required placeholder="e.g. Updated Safety Compliance Guidelines for Q4">
            </div>

            <div class="th-field">
                <div class="th-between">
                    <label class="th-label">Message Body (Rich Text) *</label>
                    <div class="th-row" style="gap:4px;">
                        <button type="button" class="th-btn th-btn-secondary th-btn-sm" onclick="wrapTag('strong')"><b>B</b></button>
                        <button type="button" class="th-btn th-btn-secondary th-btn-sm" onclick="wrapTag('em')"><i>I</i></button>
                        <button type="button" class="th-btn th-btn-secondary th-btn-sm" onclick="wrapTag('p')">Paragraph</button>
                    </div>
                </div>
                <textarea name="body_html" id="composer-body" class="th-textarea" rows="7" required placeholder="<p>Dear Colleagues,</p><p>Write your official announcement here...</p>"></textarea>
            </div>

            <div class="th-form-grid">
                <div class="th-field">
                    <label class="th-label">Attachment (Private Storage, Optional)</label>
                    <input type="file" name="attachment" class="th-input" accept=".pdf,.doc,.docx,.xlsx,.png,.jpg,.jpeg">
                </div>
                <div class="th-field">
                    <label class="th-label">Schedule Send Time (WAT, Optional)</label>
                    <input type="datetime-local" name="scheduled_at" class="th-input">
                </div>
            </div>

            <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;padding:10px 12px;background:var(--info-bg);border:1px solid var(--info-border);border-radius:8px;color:var(--info-text);">
                <input type="checkbox" name="require_acknowledgement" value="1" id="composer-ack">
                Require Staff Click-to-Acknowledge Compliance Tracking
            </label>

            <div class="th-row" style="justify-content:flex-end;margin-top:8px;">
                <button type="submit" name="submit_action" value="draft" class="th-btn th-btn-secondary">Save as Draft</button>
                <button type="submit" name="submit_action" value="schedule" class="th-btn th-btn-navy">Schedule</button>
                <button type="submit" name="submit_action" value="submit_approval" class="th-btn th-btn-primary">Submit for Approval</button>
            </div>
        </div>
    </form>

    <!-- Right Column: Live Audience Count + Live Message Preview -->
    <div class="th-stack">
        <div class="th-card">
            <div class="th-card-header">
                <h3 class="th-card-title">Live Recipient Count (Database)</h3>
            </div>
            <div class="th-card-body">
                <div style="display:flex;align-items:baseline;gap:8px;">
                    <span id="aud-count" class="tabular" style="font-size:32px;font-weight:800;color:var(--navy-900);">—</span>
                    <span class="th-text-muted">intended staff recipients</span>
                </div>
                <div class="th-row th-mt-2" style="gap:10px;">
                    <span class="th-badge th-badge-info">Email Opted-In: <strong id="aud-email">—</strong></span>
                    <span class="th-badge th-badge-success">WhatsApp Opted-In: <strong id="aud-wa">—</strong></span>
                </div>
                <div id="aud-sample" class="th-mt-2 th-text-muted" style="font-size:12px;"></div>
            </div>
        </div>

        <div class="th-card">
            <div class="th-card-header"><h3 class="th-card-title">Live Branded Message Preview</h3></div>
            <div class="th-card-body" style="padding:0;overflow:hidden;">
                <div id="preview-header" style="background:#0F1F3D;color:#FFFFFF;padding:16px 18px;">
                    <div id="preview-company" style="font-weight:700;font-size:14px;">TEAMHUB Group Announcement</div>
                    <div style="font-size:10px;opacity:0.8;letter-spacing:0.08em;">SOL-TAYLOR INVESTMENTS | MEAT CONNOISSEUR | WARE LOG</div>
                </div>
                <div style="padding:18px;">
                    <div id="preview-subject" style="font-size:16px;font-weight:700;color:var(--navy-900);margin-bottom:10px;">Message subject preview...</div>
                    <div id="preview-body" style="font-size:13.5px;color:var(--text-secondary);line-height:1.6;">Message body preview will update as you type.</div>
                    <div id="preview-ack-box" style="display:none;margin-top:14px;padding:12px;background:var(--info-bg);border:1px solid var(--info-border);border-radius:6px;font-size:12px;color:var(--info-text);">
                        <strong>Compliance Action:</strong> Staff will receive a tracked <em>Acknowledge Receipt</em> button.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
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
        document.getElementById('aud-count').textContent = d.count;
        document.getElementById('aud-email').textContent = d.email_opted_in;
        document.getElementById('aud-wa').textContent = d.whatsapp_opted_in;
        document.getElementById('aud-sample').innerHTML = d.sample.length
            ? 'Sample: ' + d.sample.map((s) => `${s.name} (${s.company})`).join(', ')
            : 'No active staff match the selected audience filter.';
    } catch (e) {}
}

function updatePreview() {
    const opt = coEl.selectedOptions[0];
    document.getElementById('preview-header').style.background = opt?.dataset.color || '#0F1F3D';
    document.getElementById('preview-company').textContent = opt?.dataset.name || 'TEAMHUB Group Announcement';
    document.getElementById('preview-subject').textContent = document.getElementById('composer-subject').value || 'Message subject preview...';
    document.getElementById('preview-body').innerHTML = document.getElementById('composer-body').value || 'Message body preview will update as you type.';
    document.getElementById('preview-ack-box').style.display = document.getElementById('composer-ack').checked ? 'block' : 'none';
}

function wrapTag(tag) {
    const ta = document.getElementById('composer-body');
    const s = ta.selectionStart, e = ta.selectionEnd;
    const sel = ta.value.substring(s, e) || 'text';
    ta.setRangeText(`<${tag}>${sel}</${tag}>`, s, e, 'end');
    updatePreview();
}

[typeEl, coEl, deptEl, peopleEl].forEach((el) => el?.addEventListener('change', () => { syncAudienceFields(); updatePreview(); }));
['composer-subject', 'composer-body', 'composer-ack'].forEach((id) => {
    document.getElementById(id)?.addEventListener('input', updatePreview);
    document.getElementById(id)?.addEventListener('change', updatePreview);
});

document.addEventListener('DOMContentLoaded', () => { syncAudienceFields(); updatePreview(); });
</script>
@endpush
