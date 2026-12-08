@extends('layouts.app')

@section('title', 'Companies')
@section('page_title', 'Company Management')
@section('breadcrumbs')
    <span>Companies</span>
@endsection

@section('content')
<div class="th-between th-mb-3">
    <div>
        <h2 style="font-size:18px;font-weight:700;">Participating Group Companies</h2>
        <div class="th-text-muted">Manage corporate identities, brand colours, communication senders, and departmental structure.</div>
    </div>
    @perm('companies.manage')
        <a href="{{ route('companies.create') }}" class="th-btn th-btn-primary">
            <i data-lucide="plus"></i> Add Company
        </a>
    @endperm
</div>

<div class="th-grid th-grid-3 th-mb-3">
    @foreach($companies as $co)
        <div class="th-company-card">
            <div class="th-company-band" style="background:{{ $co->primary_color }};"></div>
            <div class="th-company-card-body">
                <div class="th-row" style="align-items:flex-start;margin-bottom:14px;">
                    <img src="{{ $co->logoUrl() }}" alt="{{ $co->name }}" style="width:48px;height:48px;border-radius:8px;">
                    <div style="min-width:0;flex:1;">
                        <div style="font-weight:700;font-size:15px;color:var(--navy-900);">{{ $co->name }}</div>
                        <div class="th-text-muted" style="font-size:12px;">{{ $co->legal_name }}</div>
                        <div class="th-row th-mt-1" style="gap:6px;">
                            <span class="th-badge th-badge-neutral">{{ $co->code }}</span>
                            <span class="th-badge {{ $co->status === 'active' ? 'th-badge-success' : 'th-badge-danger' }}">{{ ucfirst($co->status) }}</span>
                        </div>
                    </div>
                </div>

                <div class="th-stack" style="gap:6px;font-size:12.5px;color:var(--text-secondary);margin-bottom:14px;">
                    <div><strong>Reg No:</strong> {{ $co->registration_number ?? '—' }}</div>
                    <div><strong>Company Admin:</strong> {{ $co->admin_name ?? '—' }}</div>
                    <div><strong>Email:</strong> {{ $co->email ?? '—' }}</div>
                    <div><strong>Phone:</strong> {{ $co->phone ?? '—' }}</div>
                    <div class="th-row" style="gap:6px;margin-top:4px;">
                        <span><strong>Brand:</strong></span>
                        <span style="display:inline-block;width:16px;height:16px;border-radius:4px;background:{{ $co->primary_color }};border:1px solid rgba(0,0,0,0.12);" title="Primary {{ $co->primary_color }}"></span>
                        <span style="display:inline-block;width:16px;height:16px;border-radius:4px;background:{{ $co->secondary_color }};border:1px solid rgba(0,0,0,0.12);" title="Secondary {{ $co->secondary_color }}"></span>
                    </div>
                </div>

                <div class="th-grid th-grid-3" style="gap:8px;background:var(--bg-subtle);padding:10px;border-radius:8px;margin-bottom:14px;text-align:center;">
                    <div>
                        <div class="tabular" style="font-size:17px;font-weight:700;color:{{ $co->primary_color }};">{{ $co->employees_count }}</div>
                        <div class="th-text-muted" style="font-size:11px;">Staff</div>
                    </div>
                    <div>
                        <div class="tabular" style="font-size:17px;font-weight:700;">{{ $co->departments_count }}</div>
                        <div class="th-text-muted" style="font-size:11px;">Depts</div>
                    </div>
                    <div>
                        <div class="tabular" style="font-size:17px;font-weight:700;">{{ $co->birthdays_count }}</div>
                        <div class="th-text-muted" style="font-size:11px;">Birthdays</div>
                    </div>
                </div>

                <div class="th-row" style="margin-top:auto;">
                    <a href="{{ route('companies.show', $co->id) }}" class="th-btn th-btn-navy th-btn-sm" style="flex:1;">View Company</a>
                    @perm('companies.manage')
                        <a href="{{ route('companies.edit', $co->id) }}" class="th-btn th-btn-secondary th-btn-sm">Configure</a>
                    @endperm
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
