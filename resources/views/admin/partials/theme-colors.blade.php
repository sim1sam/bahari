@php
    // Admin panel colors from Settings → Website Colors. Empty value = keep the built-in default look.
    $adminTheme = app(\App\Services\SiteSettingsService::class)->get();
    $hex = function (?string $value): ?string {
        $value = trim((string) $value);

        return preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $value) ? $value : null;
    };
    $primary = $hex($adminTheme->admin_primary ?? null);
    $primaryDark = $hex($adminTheme->admin_primary_dark ?? null);
    $sidebarBg = $hex($adminTheme->admin_sidebar_bg ?? null);
    $sidebarText = $hex($adminTheme->admin_sidebar_text ?? null);
    $navbarBg = $hex($adminTheme->admin_navbar_bg ?? null);
    $navbarText = $hex($adminTheme->admin_navbar_text ?? null);
    $background = $hex($adminTheme->admin_background ?? null);
    $heroFrom = $primaryDark ?? '#0f3d47';
    $heroTo = $primary ?? '#0891b2';
@endphp
@if ($primary || $primaryDark || $sidebarBg || $sidebarText || $navbarBg || $navbarText || $background)
<style id="admin-theme-colors">
    :root {
        --admin-primary: {{ $heroTo }};
        --admin-primary-dark: {{ $heroFrom }};
    }

@if ($primary)
    /* Buttons, badges, pagination, focus, mobile tab bar */
    .btn-info, .btn-primary,
    .btn-info:not(:disabled):not(.disabled):active, .btn-primary:not(:disabled):not(.disabled):active {
        background-color: {{ $primary }} !important;
        border-color: {{ $primary }} !important;
        color: #fff !important;
    }
    .btn-info:hover, .btn-primary:hover, .btn-info:focus, .btn-primary:focus { filter: brightness(0.92); }
    .btn-outline-info, .btn-outline-primary { color: {{ $primary }} !important; border-color: {{ $primary }} !important; }
    .btn-outline-info:hover, .btn-outline-primary:hover { background-color: {{ $primary }} !important; color: #fff !important; }
    .badge-info, .badge-primary, .bg-info, .bg-primary { background-color: {{ $primary }} !important; }
    .text-info, .text-primary { color: {{ $primary }} !important; }
    .page-item.active .page-link { background-color: {{ $primary }}; border-color: {{ $primary }}; }
    .page-link { color: {{ $primary }}; }
    .form-control:focus { border-color: {{ $primary }}; box-shadow: 0 0 0 0.2rem color-mix(in srgb, {{ $primary }} 22%, transparent); }
    .custom-control-input:checked ~ .custom-control-label::before { background-color: {{ $primary }}; border-color: {{ $primary }}; }
    .admin-mobile-tab:hover, .admin-mobile-tab:focus, .admin-mobile-tab.is-active { color: {{ $primary }}; }
    .admin-mobile-tab.is-active .admin-mobile-tab-icon { background: color-mix(in srgb, {{ $primary }} 12%, white); }
    .admin-more-item:hover, .admin-more-item.is-active {
        color: {{ $primary }};
        background: color-mix(in srgb, {{ $primary }} 8%, white);
        border-color: color-mix(in srgb, {{ $primary }} 35%, white);
    }
    .admin-sidebar-logo-fallback { background: {{ $primary }}; }

    /* Sidebar accents */
    .admin-sidebar .nav-sidebar .nav-link:hover { background: color-mix(in srgb, {{ $primary }} 18%, transparent); }
    .admin-sidebar .nav-sidebar .nav-link.active {
        background: linear-gradient(90deg, color-mix(in srgb, {{ $primary }} 35%, transparent) 0%, color-mix(in srgb, {{ $primary }} 12%, transparent) 100%);
        box-shadow: inset 3px 0 0 {{ $primary }};
    }
    .admin-sidebar .admin-nav-child:hover { background: color-mix(in srgb, {{ $primary }} 14%, transparent) !important; }
    .admin-sidebar .admin-nav-child.active { background: color-mix(in srgb, {{ $primary }} 22%, transparent) !important; box-shadow: inset 2px 0 0 {{ $primary }}; }
    .admin-sidebar .admin-nav-group.menu-open > .admin-nav-parent { background: color-mix(in srgb, {{ $primary }} 12%, transparent); }
    .admin-sidebar .admin-nav-submenu { border-left-color: color-mix(in srgb, {{ $primary }} 35%, transparent); }
    .admin-sidebar .nav-sidebar .nav-icon,
    .admin-sidebar .admin-nav-child .nav-icon,
    .admin-sidebar .admin-nav-child.active .nav-icon { color: color-mix(in srgb, {{ $primary }} 45%, white); }
@endif

@if ($primary || $primaryDark)
    /* Page header banners on every admin page (…-hero sections) */
    .content-wrapper [class$="-hero"],
    .content-wrapper [class*="-hero "] {
        background: radial-gradient(circle at 88% 15%, rgba(255, 255, 255, 0.16), transparent 35%),
                    linear-gradient(135deg, {{ $heroFrom }} 0%, {{ $heroTo }} 100%);
        box-shadow: 0 14px 32px color-mix(in srgb, {{ $heroTo }} 18%, transparent);
    }
@endif

@if ($sidebarBg)
    .main-sidebar.admin-sidebar {
        background: linear-gradient(180deg, {{ $sidebarBg }} 0%, {{ $sidebarBg }} 48%, {{ $primaryDark ?? $sidebarBg }} 100%);
    }
@endif

@if ($sidebarText)
    .admin-sidebar .nav-sidebar .nav-link,
    .admin-sidebar .nav-sidebar .nav-link:hover,
    .admin-sidebar .nav-sidebar .nav-link.active,
    .admin-sidebar .admin-nav-group.menu-open > .admin-nav-parent { color: {{ $sidebarText }}; }
    .admin-sidebar .admin-nav-child { color: color-mix(in srgb, {{ $sidebarText }} 75%, transparent) !important; }
    .admin-sidebar .admin-nav-child:hover,
    .admin-sidebar .admin-nav-child.active { color: {{ $sidebarText }} !important; }
@endif

@if ($navbarBg)
    .main-header.navbar { background-color: {{ $navbarBg }} !important; }
@endif

@if ($navbarText)
    .main-header .admin-header-title,
    .main-header .nav-link,
    .main-header .btn-link.nav-link { color: {{ $navbarText }} !important; }
@endif

@if ($background)
    .content-wrapper { background-color: {{ $background }}; }
@endif
</style>
@endif
