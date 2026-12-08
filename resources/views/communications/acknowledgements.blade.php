@extends('layouts.app')

@section('title', 'Acknowledgement Tracking')
@section('page_title', 'Policy & Message Acknowledgements')
@section('breadcrumbs')
    <a href="{{ route('communications.index') }}">Communications</a> <span>/</span> <span>Acknowledgements</span>
@endsection

@section('content')
<div class="th-grid th-grid-sidebar" style="align-items:start;">
    <!-- Selected Message Compliance Breakdown -->
    <div class="th-card">
        @if($selectedMessage)
            @php
                $total = $selectedMessage->recipients->count();
                $delivered = $selectedMessage->recipients->whereNotNull('delivered_at')->count();
                $read = $selectedMessage->recipients->whereNotNull('read_at')->count();
                $acked = $selectedMessage->recipients->whereNotNull('acknowledged_at')->count();
                $outstanding = $total - $acked;
            @endphp
            <div class="th-card-header">
                <div>
                    <h2 class="th-card-title">{{ $selectedMessage->subject }}</h2>
                    <div class="th-card-subtitle">Scope: {{ $selectedMessage->company?->name ?? 'All Participating Companies' }}</div>
                </div>
                <a href="{{ route('communications.acknowledgements.export', $selectedMessage->id) }}" class="th-btn th-btn-secondary th-btn-sm">
                    <i data-lucide="download"></i> Export CSV
                </a>
            </div>
            <div class="th-card-body">
                <div class="th-grid th-grid-4 th-mb-3">
                    <div class="th-metric-card"><div class="th-metric-label">Recipients</div><div class="th-metric-value">{{ $total }}</div></div>
                    <div class="th-metric-card"><div class="th-metric-label">Delivered / Read</div><div class="th-metric-value">{{ $delivered }} / {{ $read }}</div></div>
                    <div class="th-metric-card"><div class="th-metric-label">Acknowledged</div><div class="th-metric-value" style="color:#065F46;">{{ $acked }}</div></div>
                    <div class="th-metric-card"><div class="th-metric-label">Outstanding</div><div class="th-metric-value" style="color:#B91C1C;">{{ $outstanding }}</div></div>
                </div>

                <div class="th-table-wrap">
                    <table class="th-table">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th>Company</th>
                                <th>Delivered</th>
                                <th>Status</th>
                                <th>Action / Link</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($selectedMessage->recipients as $rec)
                                <tr>
                                    <td><strong>{{ $rec->person?->full_name }}</strong><div class="th-text-muted">{{ $rec->email }}</div></td>
                                    <td>{{ $rec->company?->short_name ?? 'Group' }}</td>
                                    <td class="tabular">{{ $rec->delivered_at?->format('d M Y H:i') ?? 'Pending' }}</td>
                                    <td>
                                        @if($rec->acknowledged_at)
                                            <span class="th-badge th-badge-success">Acknowledged {{ $rec->acknowledged_at->format('d M, H:i') }}</span>
                                        @else
                                            <span class="th-badge th-badge-danger">Outstanding</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if(!$rec->acknowledged_at)
                                            <a href="{{ route('communications.acknowledge', $rec->acknowledgement_token) }}" target="_blank" class="th-btn th-btn-secondary th-btn-sm">Open Ack Link</a>
                                        @else
                                            <span class="th-text-muted">Verified</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="th-empty">No messages requiring acknowledgement have been sent yet.</div>
        @endif
    </div>

    <!-- Tracked Messages List -->
    <div class="th-card">
        <div class="th-card-header"><h3 class="th-card-title">Tracked Notices</h3></div>
        <div class="th-card-body th-stack" style="gap:8px;">
            @foreach($messages as $m)
                <a href="{{ route('communications.acknowledgements', ['message_id' => $m->id]) }}"
                   style="padding:12px;border-radius:8px;border:1px solid {{ $selectedMessage?->id === $m->id ? 'var(--brand-blue)' : 'var(--border-subtle)' }};background:{{ $selectedMessage?->id === $m->id ? 'var(--brand-blue-soft)' : '#FFF' }};color:var(--text-primary);">
                    <div style="font-weight:700;font-size:13px;">{{ $m->subject }}</div>
                    <div class="th-text-muted" style="font-size:11.5px;margin-top:4px;">
                        {{ $m->company?->short_name ?? 'Group-Wide' }} · {{ $m->recipients->whereNotNull('acknowledged_at')->count() }}/{{ $m->recipients->count() }} acknowledged
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</div>
@endsection
