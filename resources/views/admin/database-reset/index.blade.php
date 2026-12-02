@extends('layouts.admin')

@section('title', 'Database Reset')
@section('page_title', 'Database Reset')

@section('content')
    <div class="settings-page">
        <a href="{{ route('admin.terminal.index') }}" class="settings-back-link">
            <i class="fas fa-arrow-left"></i> Back to Terminal
        </a>

        <section class="settings-hero" style="background: linear-gradient(135deg, #7f1d1d 0%, #b91c1c 55%, #dc2626 100%);">
            <div>
                <span class="settings-eyebrow">Terminal</span>
                <h2>Database Reset</h2>
                <p>Delete all data from the database and start fresh. This cannot be undone.</p>
                <div class="settings-hero-meta">
                    <span class="settings-hero-chip"><i class="fas fa-database"></i> {{ count($counts) }} tables · {{ number_format($totalRows) }} rows</span>
                </div>
            </div>
        </section>

        @include('admin.terminal.partials.nav')

        <div class="row">
            <div class="col-lg-7 mb-3">
                <div class="settings-card" style="border: 2px solid #fecaca;">
                    <div class="settings-card-head">
                        <div>
                            <h3 class="text-danger"><i class="fas fa-exclamation-triangle mr-1"></i> Reset Entire Database</h3>
                            <p>Every table will be emptied — orders, payments, transactions, customers, products, categories, settings, everything.</p>
                        </div>
                    </div>
                    <div class="settings-card-body">
                        <div class="alert alert-danger mb-3">
                            <strong>This permanently deletes all data.</strong> There is no undo and no automatic backup.
                            Take a backup first (Laragon → Database → export) if you might need this data later.
                        </div>

                        <p class="mb-2"><strong>What is kept:</strong></p>
                        <ul class="mb-3 small pl-3">
                            <li>Your admin account (<strong>{{ auth()->user()->email }}</strong>) — every other user, staff and customer is deleted</li>
                            <li>Roles &amp; permissions (needed for login and customer registration)</li>
                            <li>Database structure (tables and migrations)</li>
                            <li>Uploaded image files in storage are not deleted</li>
                        </ul>

                        <form action="{{ route('admin.database-reset.store') }}" method="POST"
                              onsubmit="return confirm('LAST WARNING: delete ALL data from the database? This cannot be undone.')">
                            @csrf
                            <div class="form-group">
                                <label for="confirm_text">Type <code>RESET</code> to confirm</label>
                                <input type="text" id="confirm_text" name="confirm_text" autocomplete="off"
                                       class="form-control @error('confirm_text') is-invalid @enderror"
                                       placeholder="RESET"
                                       oninput="document.getElementById('reset-btn').disabled = this.value !== 'RESET'">
                                @error('confirm_text')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                            <button type="submit" id="reset-btn" class="btn btn-danger btn-lg" disabled>
                                <i class="fas fa-trash-restore mr-1"></i> Reset Database
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 mb-3">
                <div class="settings-card">
                    <div class="settings-card-head">
                        <div>
                            <h3>Data that will be deleted</h3>
                            <p>Current row count per table.</p>
                        </div>
                    </div>
                    <div class="settings-card-body p-0" style="max-height: 480px; overflow-y: auto;">
                        <table class="table table-sm mb-0">
                            <tbody>
                                @foreach ($counts as $table => $rows)
                                    <tr>
                                        <td><code>{{ $table }}</code>@if ($table === 'users') <small class="text-muted">(except you)</small>@endif</td>
                                        <td class="text-right {{ $rows > 0 ? 'font-weight-bold' : 'text-muted' }}">{{ number_format($rows) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('styles')
    @include('admin.terminal.partials.page-styles')
@endpush
