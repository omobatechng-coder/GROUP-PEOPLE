@extends('layouts.app')

@section('title', 'Edit ' . $person->full_name)
@section('page_title', 'Edit Central Employee Profile')
@section('breadcrumbs')
    <a href="{{ route('employees.index') }}">Employees</a> <span>/</span>
    <a href="{{ route('employees.show', $person->id) }}">{{ $person->full_name }}</a> <span>/</span> <span>Edit</span>
@endsection

@section('content')
<form method="POST" action="{{ route('employees.update', $person->id) }}" enctype="multipart/form-data" class="th-card" style="max-width:960px;">
    @csrf @method('PUT')
    <div class="th-card-header">
        <h2 class="th-card-title">{{ $person->full_name }} ({{ $person->staff_reference }})</h2>
    </div>
    <div class="th-card-body">
        <div class="th-section-title">Personal &amp; Contact Information</div>
        <div class="th-form-grid-3">
            <div class="th-field">
                <label class="th-label">First Name *</label>
                <input type="text" name="first_name" value="{{ old('first_name', $person->first_name) }}" class="th-input" required>
            </div>
            <div class="th-field">
                <label class="th-label">Middle Name</label>
                <input type="text" name="middle_name" value="{{ old('middle_name', $person->middle_name) }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Last Name *</label>
                <input type="text" name="last_name" value="{{ old('last_name', $person->last_name) }}" class="th-input" required>
            </div>
            <div class="th-field">
                <label class="th-label">Preferred Name</label>
                <input type="text" name="preferred_name" value="{{ old('preferred_name', $person->preferred_name) }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Date of Birth</label>
                <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $person->date_of_birth?->format('Y-m-d')) }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Update Photograph</label>
                <input type="file" name="photo" class="th-input" accept="image/*">
            </div>
            <div class="th-field">
                <label class="th-label">Work Email</label>
                <input type="email" name="work_email" value="{{ old('work_email', $person->work_email) }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Personal Email</label>
                <input type="email" name="personal_email" value="{{ old('personal_email', $person->personal_email) }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Primary Phone *</label>
                <input type="text" name="phone_primary" value="{{ old('phone_primary', $person->phone_primary) }}" class="th-input" required>
            </div>
            <div class="th-field">
                <label class="th-label">WhatsApp Number</label>
                <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $person->whatsapp_number) }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">NIN (Encrypted)</label>
                <input type="text" name="national_id_number" value="{{ old('national_id_number', $person->national_id_number) }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">NITF Number (Encrypted)</label>
                <input type="text" name="nitf_number" value="{{ old('nitf_number', $person->nitf_number) }}" class="th-input">
            </div>
            <div class="th-field th-field-full">
                <label class="th-label">Address</label>
                <input type="text" name="address" value="{{ old('address', $person->address) }}" class="th-input">
            </div>
        </div>

        <div class="th-section-title">Emergency Contact, Qualifications &amp; Consent</div>
        <div class="th-form-grid-3">
            <div class="th-field">
                <label class="th-label">Emergency Contact Name</label>
                <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name', $person->emergency_contact_name) }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Relationship</label>
                <input type="text" name="emergency_contact_relationship" value="{{ old('emergency_contact_relationship', $person->emergency_contact_relationship) }}" class="th-input">
            </div>
            <div class="th-field">
                <label class="th-label">Emergency Phone</label>
                <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $person->emergency_contact_phone) }}" class="th-input">
            </div>
            <div class="th-field th-field-full">
                <label class="th-label">Qualifications (one per line)</label>
                <textarea name="qualifications_text" class="th-textarea" rows="3">{{ old('qualifications_text', implode("\n", $person->qualifications ?? [])) }}</textarea>
            </div>
        </div>

        <div class="th-row th-mt-2" style="gap:20px;">
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;">
                <input type="checkbox" name="whatsapp_opt_in" value="1" {{ $person->whatsapp_opt_in ? 'checked' : '' }}>
                WhatsApp Opt-In Active
            </label>
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;">
                <input type="checkbox" name="email_opt_in" value="1" {{ $person->email_opt_in ? 'checked' : '' }}>
                Email Opt-In Active
            </label>
        </div>

        <div class="th-row th-mt-4" style="justify-content:flex-end;">
            <a href="{{ route('employees.show', $person->id) }}" class="th-btn th-btn-secondary">Cancel</a>
            <button type="submit" class="th-btn th-btn-primary">Save Profile Changes</button>
        </div>
    </div>
</form>
@endsection
