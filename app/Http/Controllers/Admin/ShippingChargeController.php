<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CostCalculationSetting;
use App\Models\ShippingCharge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShippingChargeController extends Controller
{
    public function index(Request $request): View
    {
        $channel = $this->resolveChannel($request->query('channel'));

        return view('admin.shipping-charges.index', [
            'channel' => $channel,
            'shippingCharges' => ShippingCharge::query()
                ->forChannel($channel)
                ->orderBy('sort_order')
                ->orderBy('item_name')
                ->paginate(50)
                ->appends(['channel' => $channel]),
            'setting' => CostCalculationSetting::getSetting(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'channel' => 'required|in:k2d,l2d',
            'item_name' => 'required|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'unit' => 'required|in:KG,PC',
            'retail_rate' => 'required|numeric|min:0',
            'show_in_cost_calculation' => 'nullable',
        ]);

        $channel = $validated['channel'];

        ShippingCharge::create([
            'channel' => $channel,
            'item_name' => $validated['item_name'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'unit' => $validated['unit'],
            'retail_rate' => $validated['retail_rate'],
            'show_in_cost_calculation' => $request->boolean('show_in_cost_calculation', true),
        ]);

        return redirect()
            ->route('admin.shipping-charges.index', ['channel' => $channel])
            ->with('success', strtoupper($channel).' shipping category created.');
    }

    public function update(Request $request, ShippingCharge $shippingCharge): RedirectResponse
    {
        $validated = $request->validate([
            'item_name' => 'required|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'unit' => 'required|in:KG,PC',
            'retail_rate' => 'required|numeric|min:0',
            'show_in_cost_calculation' => 'nullable',
        ]);

        $shippingCharge->update([
            'item_name' => $validated['item_name'],
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'unit' => $validated['unit'],
            'retail_rate' => $validated['retail_rate'],
            'show_in_cost_calculation' => $request->boolean('show_in_cost_calculation'),
        ]);

        return redirect()
            ->route('admin.shipping-charges.index', ['channel' => $shippingCharge->channel ?: 'k2d'])
            ->with('success', 'Shipping category updated.');
    }

    public function destroy(ShippingCharge $shippingCharge): RedirectResponse
    {
        $channel = $shippingCharge->channel ?: 'k2d';
        $shippingCharge->delete();

        return redirect()
            ->route('admin.shipping-charges.index', ['channel' => $channel])
            ->with('success', 'Shipping category deleted.');
    }

    public function updateConversionRate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'conversion_rate' => 'required|numeric|min:0.01|max:100',
        ]);

        $setting = CostCalculationSetting::getSetting();
        $setting->update([
            'conversion_rate' => round((float) $validated['conversion_rate'], 2),
        ]);

        return redirect()
            ->route('admin.shipping-charges.index', ['channel' => 'k2d'])
            ->with('success', 'INR to BDT rate updated to '.$setting->conversion_rate.'.');
    }

    public function updateGbpConversionRate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'gbp_conversion_rate' => 'required|numeric|min:0.01|max:1000',
        ]);

        $setting = CostCalculationSetting::getSetting();
        $setting->update([
            'gbp_conversion_rate' => round((float) $validated['gbp_conversion_rate'], 2),
        ]);

        return redirect()
            ->route('admin.shipping-charges.index', ['channel' => 'l2d'])
            ->with('success', 'GBP to BDT rate updated to '.$setting->gbp_conversion_rate.'.');
    }

    private function resolveChannel(?string $channel): string
    {
        return in_array($channel, [ShippingCharge::CHANNEL_K2D, ShippingCharge::CHANNEL_L2D], true)
            ? $channel
            : ShippingCharge::CHANNEL_K2D;
    }
}
