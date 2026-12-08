@extends('layouts.app')

@section('title', 'Edit ' . $person->full_name)
@section('page_title', 'Edit Staff Profile')
@section('breadcrumbs')
    <a href="{{ route('employees.index') }}">Staff</a> <span>/</span>
    <a href="{{ route('employees.show', $person->id) }}">{{ $person->full_name }}</a> <span>/</span> <span>Edit</span>
@endsection

@section('content')
<form method="POST" action="{{ route('employees.update', $person->id) }}" enctype="multipart/form-data" class="th-card" style="max-width:860px;">
    @csrf @method('PUT')
    <div class="th-card-header">
        <h2 class="th-card-title">{{ $person->full_name }} ({{ $person->staff_reference }})</h2>
    </div>
    <div class="th-card-body">
        <div class="th-form-grid">
            <div class="th-field">
                <label class="th-label">First Name *</label>
                <input type="text" name="first_name" value="{{ old('first_name', $person->first_name) }}" class="th-input" required>
            </div>
            <div class="th-field">
                <label class="th-label">Last Name *</label>
                <input type="text" name="last_name" value="{{ old('last_name', $person->last_name) }}" class="th-input" required>
            </div>
            <div class="th-field">
                <label class="th-label">Middle Name</label>
                <input type="text" name="middle_name" value="{{ old('middle_name', $person->middle_name) }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Date of Birth</label>
                <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $person->date_of_birth?->format('Y-m-d')) }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Phone Number *</label>
                <input type="text" name="phone_primary" value="{{ old('phone_primary', $person->phone_primary) }}" class="th-input" required>
            </div>
            <div class="th-field">
                <label class="th-label">WhatsApp Number</label>
                <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $person->whatsapp_number) }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">SMS Number</label>
                <input type="text" name="sms_number" value="{{ old('sms_number', $person->sms_number ?: $person->phone_primary) }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Email Address</label>
                <input type="email" name="work_email" value="{{ old('work_email', $person->work_email) }}" class="th-input">
            </div>
            <div class="th-field th-field-full">
                <label class="th-label">Update Photograph (Optional)</label>
                <input type="file" name="photo" class="th-input" accept="image/*">
            </div>
        </div>

        <div class="th-row th-mt-3" style="gap:20px;padding:12px 14px;background:var(--bg-subtle);border-radius:8px;border:1px solid var(--border-subtle);">
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;">
                <input type="checkbox" name="whatsapp_opt_in" value="1" {{ $person->whatsapp_opt_in ? 'checked' : '' }}>
                WhatsApp Opt-In Permitted
            </label>
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;">
                <input type="checkbox" name="sms_opt_in" value="1" {{ $person->sms_opt_in ? 'checked' : '' }}>
                SMS Permitted
            </label>
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;">
                <input type="checkbox" name="email_opt_in" value="1" {{ $person->email_opt_in ? 'checked' : '' }}>
                Email Permitted
            </label>
        </div>

        <div class="th-row th-mt-4" style="justify-content:flex-end;">
            <a href="{{ route('employees.show', $person->id) }}" class="th-btn th-btn-secondary">Cancel</a>
            <button type="submit" class="th-btn th-btn-primary">Save Changes</button>
        </div>
    </div>
</form>
@endsection
