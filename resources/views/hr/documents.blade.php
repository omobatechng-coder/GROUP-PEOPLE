@extends('layouts.app')

@section('title', 'Staff Documents')
@section('page_title', 'Secure Staff Document Vault')
@section('breadcrumbs')
    <span>HR Management</span> <span>/</span> <span>Staff Documents</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Private HR Documents &amp; Expiry Tracking</h2>
        <div class="th-text-muted">All files are stored outside the public web root in private encrypted storage and streamed only after server-side permission verification.</div>
    </div>
    <button type="button" class="th-btn th-btn-primary" data-modal-open="modal-upload-doc">
        <i data-lucide="upload"></i> Upload Document
    </button>
</div>

<div class="th-card th-mb-3">
    <div class="th-card-body">
        <form method="GET" action="{{ route('hr.documents') }}" class="th-row" style="gap:10px;">
            <input type="text" name="search" value="{{ request('search') }}" class="th-input" style="max-width:260px;" placeholder="Search document title...">
            <select name="category" class="th-select" style="max-width:200px;">
                <option value="">All Categories</option>
                @foreach(['contract','id_card','certificate','policy','medical','tax_nitf','onboarding','other'] as $cat)
                    <option value="{{ $cat }}" {{ request('category') === $cat ? 'selected' : '' }}>{{ ucfirst(str_replace('_', ' ', $cat)) }}</option>
                @endforeach
            </select>
            <label style="display:flex;align-items:center;gap:6px;font-size:13px;">
                <input type="checkbox" name="expiring" value="1" {{ request('expiring') ? 'checked' : '' }}> Expiring within 45 days
            </label>
            <button type="submit" class="th-btn th-btn-navy th-btn-sm">Filter</button>
            <a href="{{ route('hr.documents') }}" class="th-btn th-btn-ghost th-btn-sm">Reset</a>
        </form>
    </div>
</div>

<div class="th-card">
    <div class="th-table-wrap">
        <table class="th-table">
            <thead>
                <tr>
                    <th>Document Title</th>
                    <th>Category</th>
                    <th>Employee / Scope</th>
                    <th>Company</th>
                    <th>Version</th>
                    <th>Expiry Date</th>
                    <th>Access</th>
                </tr>
            </thead>
            <tbody>
                @forelse($documents as $doc)
                    @php
                        $isExpiring = $doc->expiry_date && $doc->expiry_date->lte(now()->addDays(45));
                    @endphp
                    <tr>
                        <td>
                            <strong style="color:var(--navy-900);">{{ $doc->title }}</strong>
                            <div class="th-text-muted" style="font-size:11.5px;">{{ $doc->original_filename }} · {{ $doc->human_size }}</div>
                        </td>
                        <td><span class="th-badge th-badge-neutral">{{ ucfirst(str_replace('_', ' ', $doc->category)) }}</span></td>
                        <td>{{ $doc->person?->full_name ?? 'Company Policy / General' }}</td>
                        <td>{{ $doc->company?->short_name ?? 'Group' }}</td>
                        <td class="tabular">v{{ $doc->version }}</td>
                        <td class="tabular">
                            @if($doc->expiry_date)
                                <span class="th-badge {{ $isExpiring ? 'th-badge-warning' : 'th-badge-success' }}">
                                    {{ $doc->expiry_date->format('d M Y') }}
                                </span>
                            @else
                                <span class="th-text-muted">No Expiry</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('hr.documents.download', $doc->id) }}" class="th-btn th-btn-secondary th-btn-sm">
                                <i data-lucide="download"></i> Secure Download
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="th-empty">No documents found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="padding:12px 20px;">{{ $documents->links() }}</div>
</div>

<div class="th-modal-backdrop" id="modal-upload-doc">
    <div class="th-modal">
        <div class="th-modal-header">
            <h3 class="th-card-title">Upload Secure HR Document</h3>
            <button type="button" class="th-btn th-btn-ghost th-btn-sm" data-modal-close>&times;</button>
        </div>
        <div class="th-modal-body">
            <form method="POST" action="{{ route('hr.documents.store') }}" enctype="multipart/form-data" class="th-stack">
                @csrf
                <div class="th-field">
                    <label class="th-label">Document Title *</label>
                    <input type="text" name="title" class="th-input" required>
                </div>
                <div class="th-form-grid">
                    <div class="th-field">
                        <label class="th-label">Category *</label>
                        <select name="category" class="th-select">
                            <option value="contract">Employment Contract</option>
                            <option value="certificate">Professional Certificate</option>
                            <option value="id_card">ID / NIN Verification</option>
                            <option value="tax_nitf">Tax / NITF Record</option>
                            <option value="policy">Corporate Policy</option>
                            <option value="medical">Medical Fitness</option>
                            <option value="onboarding">Onboarding Form</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Company *</label>
                        <select name="company_id" class="th-select" required>
                            @foreach($companies as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Assign to Employee (Optional)</label>
                        <select name="person_id" class="th-select">
                            <option value="">Company-wide / General</option>
                            @foreach($people as $p)<option value="{{ $p->id }}">{{ $p->full_name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="th-field">
                        <label class="th-label">Expiry Date (Optional)</label>
                        <input type="date" name="expiry_date" class="th-input">
                    </div>
                </div>
                <div class="th-field">
                    <label class="th-label">Select File (PDF, Office, Image — Max 10MB) *</label>
                    <input type="file" name="file" class="th-input" required>
                </div>
                <div class="th-row" style="justify-content:flex-end;">
                    <button type="button" class="th-btn th-btn-secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="th-btn th-btn-primary">Upload to Private Vault</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
