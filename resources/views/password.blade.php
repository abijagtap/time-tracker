<div>
<label for="{{ $name }}">{{ $label }}</label>
<div class="relative">
<input id="{{ $name }}" type="password" placeholder="{{ ($current ?? false) ? 'Enter your password' : ($name === 'password_confirmation' ? 'Repeat your password' : 'At least 8 characters') }}" class="field" style="padding-right:50px" name="{{ $name }}" autocomplete="{{ $current ?? false ? 'current-password':'new-password' }}" required>
<button data-reveal type="button" aria-label="Show {{ $label }}"><svg viewBox="0 0 24 24"><path d="M2 12Q12-3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3"/><line x1="3" y1="3" x2="21" y2="21" style="display:none"/></svg></button>
</div>
</div>