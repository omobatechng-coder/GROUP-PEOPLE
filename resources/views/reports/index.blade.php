@extends('layouts.app')

@section('title', 'Reports & Analytics')
@section('page_title', 'Reports & Analytics Centre')
@section('breadcrumbs')
    <span>Reports &amp; Analytics</span>
@endsection

@section('content')
@php
    $reportTabs = [
        'workforce' => 'Workforce Roster',
        'company' => 'Companies',
        'department' => 'Departments',
        'engagement' => 'Engagement & Ack',
        'birthday' => 'Birthday Comms',
        'leave' => 'Leave',
        'training' => 'Training',
        'performance' => 'Performance',
        'movements' => 'Staff Movements',
    ];
@endphp

<div class="th-tabs">
    @foreach($reportTabs as $key => $label)
        <a href="{{ route('reports.index', ['type' => $key]) }}" class="th-tab {{ $reportType === $key ? 'active' : '' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<div class="th-card">
    <div class="th-card-header">
        <div>
            <h2 class="th-card-title">{{ $dataset['title'] }}</h2>
            <div class="th-card-subtitle">{{ $dataset['subtitle'] }} · Scope: <strong>{{ $activeCompany ? $activeCompany->name : 'All Authorised Companies' }}</strong> ({{ count($dataset['rows']) }} records)</div>
        </div>
        @if($canExport)
            <div class="th-row">
                <a href="{{ route('reports.export', ['type' => $reportType, 'format' => 'pdf']) }}" class="th-btn th-btn-navy th-btn-sm">
                    <i data-lucide="file-text"></i> Export PDF
                </a>
                <a href="{{ route('reports.export', ['type' => $reportType, 'format' => 'excel']) }}" class="th-btn th-btn-secondary th-btn-sm">
                    <i data-lucide="file-spreadsheet"></i> Export Excel
                </a>
                <a href="{{ route('reports.export', ['type' => $reportType, 'format' => 'csv']) }}" class="th-btn th-btn-secondary th-btn-sm">
                    <i data-lucide="download"></i> Export CSV
                </a>
            </div>
        @endif
    </div>

    <div class="th-table-wrap">
        <table class="th-table">
            <thead>
                <tr>
                    @foreach($dataset['headers'] as $h)
                        <th>{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($dataset['rows'] as $row)
                    <tr>
                        @foreach($row as $cell)
                            <td class="tabular">{{ $cell }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($dataset['headers']) }}" class="th-empty">No data records found for this report within your current company scope.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
