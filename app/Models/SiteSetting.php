<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = [
        'site_name', 'tagline', 'logo', 'favicon',
        'meta_title', 'meta_description', 'meta_keywords',
        'og_title', 'og_description', 'og_image',
        'gtm_container_id', 'gtm_enabled',
        'meta_capi_enabled', 'meta_capi_access_token', 'meta_capi_test_event_code',
        'sslcommerz_enabled', 'sslcommerz_sandbox', 'sslcommerz_store_id', 'sslcommerz_store_password',
        'footer_description', 'contact_email', 'contact_phone',
        'facebook_url', 'instagram_url', 'tiktok_url', 'youtube_url',
        'top_bar_text', 'top_bar_text_mobile',
        'top_bar_bg_color', 'top_bar_text_color', 'top_bar_link_color',
        'newsletter_title', 'newsletter_text', 'newsletter_placeholder', 'newsletter_button_text',
        'newsletter_enabled', 'newsletter_success_message',
        'footer_shop_title', 'footer_support_title', 'footer_copyright',
        'theme_primary', 'theme_primary_dark', 'theme_footer_bg', 'theme_text', 'theme_background',
        'admin_primary', 'admin_primary_dark', 'admin_sidebar_bg', 'admin_sidebar_text',
        'admin_navbar_bg', 'admin_navbar_text', 'admin_background',
        'shipping_fee_inside_dhaka', 'shipping_fee_outside_dhaka', 'free_shipping_threshold',
        'guest_checkout_enabled',
        'api_webhook_url', 'api_auto_publish', 'api_logo', 'api_logo_scale',
    ];

    protected function casts(): array
    {
        return [
            'newsletter_enabled' => 'boolean',
            'api_auto_publish' => 'boolean',
            'api_logo_scale' => 'integer',
            'gtm_enabled' => 'boolean',
            'meta_capi_enabled' => 'boolean',
            'meta_capi_access_token' => 'encrypted',
            'sslcommerz_enabled' => 'boolean',
            'sslcommerz_sandbox' => 'boolean',
            'sslcommerz_store_password' => 'encrypted',
            'shipping_fee_inside_dhaka' => 'decimal:2',
            'shipping_fee_outside_dhaka' => 'decimal:2',
            'free_shipping_threshold' => 'decimal:2',
            'guest_checkout_enabled' => 'boolean',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'site_name' => config('app.name'),
        ]);
    }
}
