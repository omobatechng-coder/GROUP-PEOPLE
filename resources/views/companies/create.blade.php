@extends('layouts.app')

@section('title', 'Add Company')
@section('page_title', 'Register New Company')
@section('breadcrumbs')
    <a href="{{ route('companies.index') }}">Companies</a> <span>/</span> <span>Add Company</span>
@endsection

@section('content')
<div class="th-card" style="max-width:920px;">
    <div class="th-card-header">
        <div>
            <h2 class="th-card-title">New Participating Group Company</h2>
            <div class="th-card-subtitle">Expand TEAMHUB by registering a new company with independent branding, departments, and tenant isolation.</div>
        </div>
    </div>
    <div class="th-card-body">
        <form method="POST" action="{{ route('companies.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="th-section-title">1. Corporate Identity &amp; Registration</div>
            <div class="th-form-grid">
                <div class="th-field">
                    <label class="th-label">Company Code (Short Prefix) *</label>
                    <input type="text" name="code" value="{{ old('code') }}" class="th-input" placeholder="e.g. NGL" required maxlength="16">
                </div>
                <div class="th-field">
                    <label class="th-label">Short Display Name *</label>
                    <input type="text" name="short_name" value="{{ old('short_name') }}" class="th-input" placeholder="e.g. NEWCO LOGISTICS" required>
                </div>
                <div class="th-field">
                    <label class="th-label">Company Display Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="th-input" required>
                </div>
                <div class="th-field">
                    <label class="th-label">Registered Legal Name *</label>
                    <input type="text" name="legal_name" value="{{ old('legal_name') }}" class="th-input" required>
                </div>
                <div class="th-field">
                    <label class="th-label">CAC Registration Number</label>
                    <input type="text" name="registration_number" value="{{ old('registration_number') }}" class="th-input" placeholder="RC-XXXXXXX">
                </div>
                <div class="th-field">
                    <label class="th-label">Company Administrator</label>
                    <input type="text" name="admin_name" value="{{ old('admin_name') }}" class="th-input">
                </div>
            </div>

            <div class="th-section-title">2. Contact &amp; Business Address</div>
            <div class="th-form-grid">
                <div class="th-field">
                    <label class="th-label">Corporate Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="th-input">
                </div>
                <div class="th-field">
                    <label class="th-label">Telephone</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" class="th-input" placeholder="+234 ...">
                </div>
                <div class="th-field th-field-full">
                    <label class="th-label">Business Address</label>
                    <textarea name="address" class="th-textarea" rows="2">{{ old('address') }}</textarea>
                </div>
            </div>

            <div class="th-section-title">3. Brand Identity &amp; Communication Settings</div>
            <div class="th-form-grid">
                <div class="th-field">
                    <label class="th-label">Primary Brand Colour *</label>
                    <input type="color" name="primary_color" value="{{ old('primary_color', '#1B365D') }}" class="th-input" style="height:40px;padding:4px;">
                </div>
                <div class="th-field">
                    <label class="th-label">Secondary Accent Colour *</label>
                    <input type="color" name="secondary_color" value="{{ old('secondary_color', '#2563EB') }}" class="th-input" style="height:40px;padding:4px;">
                </div>
                <div class="th-field">
                    <label class="th-label">Company Logo (SVG/PNG/JPG)</label>
                    <input type="file" name="logo" class="th-input" accept=".svg,.png,.jpg,.jpeg,.webp">
                </div>
                <div class="th-field">
                    <label class="th-label">Operational Status *</label>
                    <select name="status" class="th-select">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="th-field">
                    <label class="th-label">Email Sender Name</label>
                    <input type="text" name="communication_sender_name" value="{{ old('communication_sender_name') }}" class="th-input" placeholder="e.g. Company HR Team">
                </div>
                <div class="th-field">
                    <label class="th-label">Email Sender Address</label>
                    <input type="email" name="communication_sender_email" value="{{ old('communication_sender_email') }}" class="th-input">
                </div>
                <div class="th-field">
                    <label class="th-label">Meta WhatsApp Phone Number ID (Optional Override)</label>
                    <input type="text" name="whatsapp_phone_number_id" value="{{ old('whatsapp_phone_number_id') }}" class="th-input">
                </div>
                <div class="th-field">
                    <label class="th-label">Default Annual Leave Entitlement (Days)</label>
                    <input type="number" name="default_annual_leave_days" value="{{ old('default_annual_leave_days', 20) }}" class="th-input" min="5" max="60">
                </div>
            </div>

            <div class="th-row th-mt-4" style="justify-content:flex-end;">
                <a href="{{ route('companies.index') }}" class="th-btn th-btn-secondary">Cancel</a>
                <button type="submit" class="th-btn th-btn-primary">Register Company</button>
            </div>
        </form>
    </div>
</div>
@endsection
