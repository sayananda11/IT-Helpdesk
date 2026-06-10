@extends('layouts.support', ['pageTitle' => 'Kelola Akun', 'activeMenu' => 'accounts'])

@section('content')
    <div class="support-page-header">
        <div>
            <h2>Kelola Akun</h2>
            <p>Kelola pengguna berdasarkan hotel, department, dan role.</p>
        </div>
    </div>

    <div class="support-outside-actions">
        <a class="btn btn-primary support-card-action" href="{{ route('manager.accounts.create') }}">Tambah</a>
    </div>

    <section class="support-table-card account-card">
        <form class="account-toolbar" method="GET" action="{{ route('manager.accounts') }}" data-account-filter-form>
            <label>Cari
                <input type="search" value="" aria-label="Cari akun" data-account-search data-target="#accountRows">
            </label>
            <label data-account-filter-hotel>Hotel
                <select name="hotel" data-account-filter-hotel-select>
                    <option value="all" @selected($selectedHotel === 'all')>Semua Hotel</option>
                    @foreach ($hotels as $hotel)
                        <option value="{{ $hotel }}" @selected($selectedHotel === $hotel)>{{ $hotel }}</option>
                    @endforeach
                </select>
            </label>
            <label>Role
                <select name="role" data-account-filter-role>
                    <option value="all" @selected($selectedRole === 'all')>Semua Role</option>
                    <option value="employee" @selected($selectedRole === 'employee')>Karyawan</option>
                    <option value="support" @selected($selectedRole === 'support')>IT Support</option>
                </select>
            </label>
        </form>

        <div class="account-grid" id="accountRows">
            @forelse ($users as $account)
                <article class="account-row" data-account-row>
                    <div class="mini-avatar account-avatar">@include('partials.profile-avatar', ['user' => $account, 'fallback' => 'icon'])</div>
                    <strong>{{ $account->name }} - {{ $account->department ?: $account->roleLabel() }}</strong>
                    <span>{{ $account->hotel_unit ?: '-' }}</span>
                    <div class="account-actions">
                        <a class="table-icon-btn light" href="{{ route('manager.accounts.show', $account) }}" title="Lihat"><svg class="icon"><use href="#icon-eye"></use></svg></a>
                        <a class="table-icon-btn light" href="{{ route('manager.accounts.edit', $account) }}" title="Edit"><svg class="icon"><use href="#icon-edit"></use></svg></a>
                        <form method="POST" action="{{ route('manager.accounts.destroy', $account) }}">
                            @csrf
                            @method('DELETE')
                            <button class="table-icon-btn light" type="submit" title="Hapus" data-confirm data-confirm-title="Hapus Akun" data-confirm-message="konfirmasi hapus akun ini?" data-confirm-yes="Ya" data-confirm-no="Tidak"><svg class="icon"><use href="#icon-trash"></use></svg></button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="support-empty-row">Belum ada akun yang cocok.</div>
            @endforelse
            <div class="support-empty-row" data-account-empty hidden>Akun tidak ditemukan.</div>
        </div>

        <div class="employee-pagination">
            <span>Show {{ $users->firstItem() ?? 0 }} - {{ $users->lastItem() ?? 0 }} of {{ $users->total() }} Entries</span>
            <div class="page-arrows">
                @if ($users->onFirstPage())
                    <button type="button" aria-label="Sebelumnya" disabled><svg class="icon rotate-180"><use href="#icon-chevron"></use></svg></button>
                @else
                    <a href="{{ $users->previousPageUrl() }}" aria-label="Sebelumnya"><svg class="icon rotate-180"><use href="#icon-chevron"></use></svg></a>
                @endif
                <span>{{ $users->currentPage() }}</span>
                @if ($users->hasMorePages())
                    <a href="{{ $users->nextPageUrl() }}" aria-label="Berikutnya"><svg class="icon"><use href="#icon-chevron"></use></svg></a>
                @else
                    <button type="button" aria-label="Berikutnya" disabled><svg class="icon"><use href="#icon-chevron"></use></svg></button>
                @endif
            </div>
        </div>
    </section>
@endsection
