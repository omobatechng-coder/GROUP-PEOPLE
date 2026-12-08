@extends('layouts.app')

@section('title', 'Configure ' . $company->name)
@section('page_title', 'Configure Company Identity')
@section('breadcrumbs')
    <a href="{{ route('companies.index') }}">Companies</a> <span>/</span>
    <a href="{{ route('companies.show', $company->id) }}">{{ $company->short_name }}</a> <span>/</span> <span>Edit</span>
@endsection

@section('content')
<div class="th-card" style="max-width:920px;">
    <div class="th-card-header">
        <div>
            <h2 class="th-card-title">{{ $company->name }} — Branding &amp; Configuration</h2>
            <div class="th-card-subtitle">Customise company identity, colours, logo, and communication preferences independently.</div>
        </div>
    </div>
    <div class="th-card-body">
        <form method="POST" action="{{ route('companies.update', $company->id) }}" enctype="multipart/form-data">
            @csrf @method('PUT')

            <div class="th-section-title">1. Corporate Details</div>
            <div class="th-form-grid">
                <div class="th-field">
                    <label class="th-label">Company Display Name *</label>
                    <input type="text" name="name" value="{{ old('name', $company->name) }}" class="th-input" required>
                </div>
                <div class="th-field">
                    <label class="th-label">Short Display Name *</label>
                    <input type="text" name="short_name" value="{{ old('short_name', $company->short_name) }}" class="th-input" required>
                </div>
                <div class="th-field">
                    <label class="th-label">Legal Name *</label>
                    <input type="text" name="legal_name" value="{{ old('legal_name', $company->legal_name) }}" class="th-input" required>
                </div>
                <div class="th-field">
                    <label class="th-label">Registration Number</label>
                    <input type="text" name="registration_number" value="{{ old('registration_number', $company->registration_number) }}" class="th-input">
                </div>
                <div class="th-field">
                    <label class="th-label">Company Administrator</label>
                    <input type="text" name="admin_name" value="{{ old('admin_name', $company->admin_name) }}" class="th-input">
                </div>
                <div class="th-field">
                    <label class="th-label">Status *</label>
                    <select name="status" class="th-select">
                        <option value="active" {{ $company->status === 'active' ? 'selected' : '' }}>Active</option>
                        <option value="inactive" {{ $company->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    </select>
                </div>
                <div class="th-field">
                    <label class="th-label">Corporate Email</label>
                    <input type="email" name="email" value="{{ old('email', $company->email) }}" class="th-input">
                </div>
                <div class="th-field">
                    <label class="th-label">Telephone</label>
                    <input type="text" name="phone" value="{{ old('phone', $company->phone) }}" class="th-input">
                </div>
                <div class="th-field th-field-full">
                    <label class="th-label">Business Address</label>
                    <textarea name="address" class="th-textarea" rows="2">{{ old('address', $company->address) }}</textarea>
                </div>
            </div>

            <div class="th-section-title">2. Brand Identity &amp; Communications</div>
            <div class="th-form-grid">
                <div class="th-field">
                    <label class="th-label">Primary Brand Colour *</label>
                    <input type="color" name="primary_color" value="{{ old('primary_color', $company->primary_color) }}" class="th-input" style="height:40px;padding:4px;">
                </div>
                <div class="th-field">
                    <label class="th-label">Secondary Accent Colour *</label>
                    <input type="color" name="secondary_color" value="{{ old('secondary_color', $company->secondary_color) }}" class="th-input" style="height:40px;padding:4px;">
                </div>
                <div class="th-field">
                    <label class="th-label">Replace Company Logo</label>
                    <input type="file" name="logo" class="th-input" accept=".svg,.png,.jpg,.jpeg,.webp">
                </div>
                <div class="th-field">
                    <label class="th-label">Annual Leave Default (Days)</label>
                    <input type="number" name="default_annual_leave_days" value="{{ old('default_annual_leave_days', $company->settings['default_annual_leave_days'] ?? 20) }}" class="th-input">
                </div>
                <div class="th-field">
                    <label class="th-label">Email Sender Name</label>
                    <input type="text" name="communication_sender_name" value="{{ old('communication_sender_name', $company->communication_sender_name) }}" class="th-input">
                </div>
                <div class="th-field">
                    <label class="th-label">Email Sender Address</label>
                    <input type="email" name="communication_sender_email" value="{{ old('communication_sender_email', $company->communication_sender_email) }}" class="th-input">
                </div>
                <div class="th-field th-field-full">
                    <label class="th-label">Meta WhatsApp Phone Number ID (Company Override)</label>
                    <input type="text" name="whatsapp_phone_number_id" value="{{ old('whatsapp_phone_number_id', $company->whatsapp_phone_number_id) }}" class="th-input" placeholder="Leave blank to use Group Meta WhatsApp configuration">
                </div>
            </div>

            <div class="th-row th-mt-4" style="justify-content:flex-end;">
                <a href="{{ route('companies.show', $company->id) }}" class="th-btn th-btn-secondary">Cancel</a>
                <button type="submit" class="th-btn th-btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endsection
