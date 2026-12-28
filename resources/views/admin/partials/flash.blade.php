@if (session('success'))
    <div class="adm-alert adm-alert-success" role="status" data-autodismiss>
        <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
        <div>{{ session('success') }}</div>
    </div>
@endif

@if (session('error'))
    <div class="adm-alert adm-alert-danger" role="alert">
        <i class="bi bi-exclamation-octagon-fill" aria-hidden="true"></i>
        <div>{{ session('error') }}</div>
    </div>
@endif

@if (session('warning'))
    <div class="adm-alert adm-alert-warning" role="alert">
        <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
        <div>{{ session('warning') }}</div>
    </div>
@endif
