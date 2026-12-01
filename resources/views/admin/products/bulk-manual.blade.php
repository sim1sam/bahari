@extends('layouts.admin')

@section('title', 'Quick Upload')
@section('page_title', 'Quick Upload')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap4-theme@1.0.0/dist/select2-bootstrap4.min.css" rel="stylesheet" />
<style>
    .select2-container--bootstrap4 .select2-selection--single {
        height: calc(2.25rem + 2px) !important;
        padding: 0.375rem 0.75rem;
        border: 1px solid #ced4da;
        border-radius: 0.25rem;
    }
    .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
        line-height: 1.5;
        padding-left: 0;
        color: #495057;
    }
    .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow {
        height: calc(2.25rem + 2px);
    }
    .select2-container--bootstrap4 .select2-dropdown {
        border-color: #ced4da;
    }
    .select2-container--bootstrap4 .select2-results__option--highlighted[aria-selected] {
        background-color: #007bff;
    }
    .select2-container { width: 100% !important; }
    .image-preview-container {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
        margin-top: 20px;
    }
    @media (min-width: 576px) {
        .image-preview-container { grid-template-columns: repeat(3, 1fr); }
    }
    @media (min-width: 768px) {
        .image-preview-container { grid-template-columns: repeat(6, 1fr); }
    }
    .image-preview-wrapper {
        border: 1px solid #dee2e6;
        border-radius: 8px;
        padding: 15px;
        background: #fff;
        display: flex;
        flex-direction: column;
    }
    .image-preview-item {
        position: relative;
        border: 2px dashed #dee2e6;
        border-radius: 8px;
        padding: 10px;
        background: #f8f9fa;
        width: 100%;
        margin: 0 auto;
    }
    .image-preview-item img {
        width: 100%;
        height: auto;
        border-radius: 4px;
        display: block;
    }
    .image-preview-item .remove-image {
        position: absolute;
        top: 5px;
        right: 5px;
        background: #dc3545;
        color: white;
        border: none;
        border-radius: 50%;
        width: 25px;
        height: 25px;
        cursor: pointer;
        line-height: 1;
    }
    .item-config-per-image {
        background: #f8f9fa;
        padding: 12px;
        border-radius: 8px;
        margin-top: 12px;
    }
    .item-config-per-image .form-label {
        font-size: 0.875rem;
        margin-bottom: 0.25rem;
        font-weight: 600;
    }
    input[type="number"]::-webkit-inner-spin-button,
    input[type="number"]::-webkit-outer-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    input[type="number"] {
        -moz-appearance: textfield;
    }
    .processed-item-card {
        border: 1px solid #dee2e6;
        border-radius: 8px;
        overflow: hidden;
        background: #fff;
    }
    .processed-image-wrapper {
        position: relative;
    }
    .processed-image-wrapper img {
        width: 100%;
        display: block;
    }
    .processed-price-badge {
        position: absolute;
        top: 8px;
        right: 8px;
        background: rgba(220, 53, 69, 0.95);
        color: #fff;
        padding: 4px 10px;
        border-radius: 4px;
        font-weight: 700;
        font-size: 0.85rem;
    }
</style>
@endpush

@section('content')
    <div class="ecom-page">
        <section class="ecom-hero mb-3">
            <div>
                <span class="ecom-eyebrow">Ecommerce</span>
                <h2>Quick Upload</h2>
                <p>Same bulk image flow as K2D - set <strong>BDT price manually</strong> (no auto calculation). Logo + price card + hashtags + sizes still apply.</p>
            </div>
            <div class="ecom-hero-actions">
                <a href="{{ route('admin.products.index') }}" class="btn btn-light">
                    <i class="fas fa-list mr-1"></i> All Products
                </a>
            </div>
        </section>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card card-outline card-secondary">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.products.bulk-manual.store') }}" enctype="multipart/form-data" id="bulk-product-form">
                    @csrf

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <div class="form-group">
                                @php
                                    $currentBrand = old('brand', old('brand_custom'));
                                    $selectedBrand = old('brand_select', $currentBrand ?: '');
                                    if ($selectedBrand && ! $brands->contains($selectedBrand) && $selectedBrand !== '__custom__') {
                                        $selectedBrand = '__custom__';
                                    }
                                @endphp
                                <label>Brand</label>
                                <select name="brand_select" id="brand-select" class="form-control select2-brand">
                                    <option value="">- Select brand -</option>
                                    @foreach ($brands as $brandName)
                                        <option value="{{ $brandName }}" @selected($selectedBrand === $brandName)>{{ $brandName }}</option>
                                    @endforeach
                                    <option value="__custom__" @selected($selectedBrand === '__custom__')>- Add new brand -</option>
                                </select>
                                <input
                                    type="text"
                                    name="brand_custom"
                                    id="brand-custom"
                                    class="form-control mt-2"
                                    maxlength="120"
                                    value="{{ old('brand_custom', $selectedBrand === '__custom__' ? $currentBrand : '') }}"
                                    placeholder="Type new brand name"
                                    style="{{ $selectedBrand === '__custom__' ? '' : 'display:none' }}"
                                >
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Product Category <span class="text-danger">*</span></label>
                                <select name="ecommerce_category_id" id="ecommerce_category_id" class="form-control select2-category" required>
                                    <option value="">Select product category</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}" @selected((string) old('ecommerce_category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Stock (each product)</label>
                                <input type="number" name="stock" class="form-control" min="0" value="{{ old('stock', 100) }}">
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label>Hashtags</label>
                        <input type="text" name="hashtags" class="form-control" value="{{ old('hashtags') }}" placeholder="newarrival sale festive">
                        <small class="text-muted">Brand becomes <code>#brand</code> plus these tags on the image bottom bar.</small>
                    </div>

                    <div class="form-group mb-3">
                        <label>Size Details</label>
                        <textarea name="sizes" id="sizes-field" class="form-control" rows="2" placeholder="XS(36) - XL(44)">{{ old('sizes') }}</textarea>
                        <small class="text-muted">Drawn as <code>Size: ...</code> on the image bottom bar. Also saved on each product.</small>
                    </div>

                    <div class="form-group mb-3">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" name="same_price" id="same-price" value="1" {{ old('same_price') ? 'checked' : '' }}>
                            <label class="custom-control-label" for="same-price">
                                <strong>Same Price</strong> - one BDT price for all images
                            </label>
                        </div>
                    </div>

                    <div id="single-price-config" class="mb-4" style="display: none;">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title">Common configuration for all images</h6>
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Title</label>
                                            <input type="text" name="common_title" id="common-title" class="form-control" maxlength="255" placeholder="Optional" value="{{ old('common_title') }}">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>BDT Price <span class="text-danger">*</span></label>
                                            <input type="number" name="common_price" id="common-price" class="form-control" step="1" min="1" placeholder="e.g. 1990" value="{{ old('common_price') }}">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label>Purchase / Wholesale (optional)</label>
                                            <input type="number" name="common_purchase_price" id="common-purchase-price" class="form-control" step="1" min="0" placeholder="Optional" value="{{ old('common_purchase_price') }}">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold">Upload Images <span class="text-danger">*</span></label>
                        <input type="file" name="images[]" class="form-control-file" id="image-upload" multiple accept="image/*" required>
                        <small class="text-muted d-block">Select multiple images at once. Each image becomes one product with logo + price card.</small>
                    </div>

                    <div id="image-previews" class="image-preview-container"></div>

                    <div class="mt-4">
                        <div class="custom-control custom-checkbox mb-3">
                            <input type="checkbox" class="custom-control-input" name="go_live" id="go-live" value="1" {{ old('go_live', '1') ? 'checked' : '' }}>
                            <label class="custom-control-label" for="go-live">
                                <strong>Go Live</strong> - publish products to storefront immediately
                            </label>
                        </div>
                        <button type="submit" class="btn btn-secondary">
                            <i class="fas fa-check-circle mr-1"></i> Process &amp; Add Products
                        </button>
                        <a href="{{ route('admin.products.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>

                @if (session('bulk_products'))
                    <div class="mt-5">
                        <h5 class="mb-3">Added Products</h5>
                        <div class="row">
                            @foreach (session('bulk_products') as $item)
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="processed-item-card">
                                        <div class="processed-image-wrapper">
                                            @if (!empty($item['image']))
                                                <img src="{{ $item['image'] }}" alt="{{ $item['name'] }}">
                                            @endif
                                            @if (!empty($item['price']))
                                                <div class="processed-price-badge">BDT {{ number_format($item['price'], 0) }}</div>
                                            @endif
                                        </div>
                                        <div class="p-2 small">
                                            <a href="{{ route('admin.products.edit', $item['id']) }}">{{ $item['name'] }}</a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.jQuery) {
        const select2Opts = {
            theme: 'bootstrap4',
            width: '100%',
            allowClear: true,
            placeholder: 'Select...',
        };

        $('#brand-select').select2($.extend({}, select2Opts, { placeholder: 'Select brand' }));
        $('#ecommerce_category_id').select2($.extend({}, select2Opts, { placeholder: 'Select category' }));

        $('#brand-select, #ecommerce_category_id').on('select2:open', function () {
            setTimeout(function () {
                const $search = $('.select2-container--open .select2-search__field');
                if ($search.length) $search[0].focus();
            }, 40);
        });

        function toggleBrandCustom() {
            const isCustom = $('#brand-select').val() === '__custom__';
            $('#brand-custom').toggle(isCustom);
            if (isCustom) $('#brand-custom').focus();
        }

        $('#brand-select').on('change', toggleBrandCustom);
        toggleBrandCustom();
    }

    const imageUpload = document.getElementById('image-upload');
    const imagePreviews = document.getElementById('image-previews');
    const samePriceCheckbox = document.getElementById('same-price');
    const singlePriceConfig = document.getElementById('single-price-config');
    const commonPrice = document.getElementById('common-price');
    const bulkForm = document.getElementById('bulk-product-form');

    function toggleSamePriceMode() {
        const samePrice = samePriceCheckbox.checked;
        singlePriceConfig.style.display = samePrice ? 'block' : 'none';

        if (commonPrice) {
            samePrice ? commonPrice.setAttribute('required', 'required') : commonPrice.removeAttribute('required');
        }

        imagePreviews.querySelectorAll('.item-config-per-image').forEach(function (block) {
            block.style.display = samePrice ? 'none' : 'block';
            block.querySelectorAll('input').forEach(function (el) {
                if (samePrice) {
                    el.disabled = true;
                    el.removeAttribute('required');
                } else {
                    el.disabled = false;
                    if (el.classList.contains('item-price')) {
                        el.setAttribute('required', 'required');
                    }
                }
            });
        });

        if (!samePrice) {
            imagePreviews.querySelectorAll('.image-preview-wrapper').forEach(function (wrapper) {
                if (wrapper.querySelector('.item-config-per-image')) return;
                const index = parseInt(wrapper.dataset.index, 10);
                wrapper.appendChild(createItemConfigForImage(index));
            });
        }
    }

    samePriceCheckbox.addEventListener('change', toggleSamePriceMode);
    toggleSamePriceMode();

    bulkForm.addEventListener('submit', function (e) {
        toggleSamePriceMode();

        const wrappers = imagePreviews.querySelectorAll('.image-preview-wrapper');
        if (wrappers.length === 0) {
            e.preventDefault();
            alert('Please upload at least one image.');
            return;
        }

        if (samePriceCheckbox.checked) {
            if (!commonPrice.value || parseFloat(commonPrice.value) <= 0) {
                e.preventDefault();
                alert('Please enter a BDT price for all images.');
                singlePriceConfig.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
        }

        document.querySelectorAll('input[name="process_indices[]"]').forEach(el => el.remove());
        wrappers.forEach(function (wrapper) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'process_indices[]';
            input.value = parseInt(wrapper.dataset.index, 10);
            bulkForm.appendChild(input);
        });
    });

    imageUpload.addEventListener('change', function (e) {
        const files = Array.from(e.target.files);
        imagePreviews.innerHTML = '';

        files.forEach(function (file, index) {
            if (!file.type.startsWith('image/')) return;

            const reader = new FileReader();
            reader.onload = function (ev) {
                const previewContainer = document.createElement('div');
                previewContainer.className = 'image-preview-wrapper';
                previewContainer.dataset.index = index;

                const previewItem = document.createElement('div');
                previewItem.className = 'image-preview-item';
                previewItem.innerHTML =
                    '<button type="button" class="remove-image" onclick="removeBulkImage(' + index + ')">\u00D7</button>' +
                    '<img src="' + ev.target.result + '" alt="Preview">' +
                    '<small class="d-block mt-2 text-center">Image ' + (index + 1) + '</small>';
                previewContainer.appendChild(previewItem);

                if (!samePriceCheckbox.checked) {
                    previewContainer.appendChild(createItemConfigForImage(index));
                }

                imagePreviews.appendChild(previewContainer);
            };
            reader.readAsDataURL(file);
        });
    });

    window.removeBulkImage = function (index) {
        const previewWrapper = document.querySelector('.image-preview-wrapper[data-index="' + index + '"]');
        if (previewWrapper) previewWrapper.remove();
    };

    function createItemConfigForImage(index) {
        const itemConfig = document.createElement('div');
        itemConfig.className = 'item-config-per-image';
        itemConfig.dataset.index = index;
        itemConfig.innerHTML =
            '<label class="form-label">Title</label>' +
            '<input type="text" name="items[' + index + '][title]" class="form-control form-control-sm mb-2" maxlength="255" placeholder="Optional">' +
            '<label class="form-label">BDT Price <span class="text-danger">*</span></label>' +
            '<input type="number" name="items[' + index + '][price]" class="form-control form-control-sm item-price mb-2" step="1" min="1" required placeholder="e.g. 1990">' +
            '<label class="form-label">Purchase / Wholesale (optional)</label>' +
            '<input type="number" name="items[' + index + '][purchase_price]" class="form-control form-control-sm mb-0" step="1" min="0" placeholder="Optional">';
        return itemConfig;
    }
});
</script>
@endpush
