@extends($layout)

@section('title', 'Pengeluaran | '.config('shop.name'))

@section('content')
    @include('partials.breadcrumb', [
        'title'   => 'Pengeluaran Kas',
        'parent'  => $parent,
        'current' => 'Pengeluaran',
    ])

    <section class="admin" style="padding-top:50px">
        <div class="container">

            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="row">

                {{-- ================= FORM CATAT ================= --}}
                <div class="col-lg-4">
                    <div class="checkout__form">
                        <h4>Catat Pengeluaran</h4>

                        @unless ($shift)
                            <div class="alert alert-warning" style="font-size:14px">
                                Belum ada shift yang berjalan. Pengeluaran dari <b>kas laci</b> baru bisa dicatat setelah shift dibuka
                                @unless ($admin)
                                    &mdash; <a href="{{ route('kasir.shift') }}" class="alert-link">buka shift</a>
                                @endunless.
                            </div>
                        @endunless

                        <form method="POST" action="{{ route('expense.store') }}" novalidate>
                            @csrf

                            <div class="checkout__input">
                                <p>Kategori<span>*</span></p>
                                <select name="category" class="form-nice">
                                    @foreach ($categories as $code => $label)
                                        <option value="{{ $code }}" @selected(old('category') === $code)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="checkout__input">
                                <p>Uang diambil dari<span>*</span></p>
                                <div class="kasir-methods" style="margin-bottom:0">
                                    @foreach ($sources as $code => $label)
                                        <label>
                                            <input type="radio" name="source" value="{{ $code }}" @checked(old('source', 'cash') === $code)>
                                            <span>{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            <div class="checkout__input">
                                <p>Jumlah (Rp)<span>*</span></p>
                                <input type="number" name="amount" value="{{ old('amount') }}" style="color:#1c1c1c"
                                       min="1" step="1" required placeholder="15000">
                            </div>

                            <div class="checkout__input">
                                <p>Keterangan<span>*</span></p>
                                <input type="text" name="note" value="{{ old('note') }}" style="color:#1c1c1c"
                                       maxlength="200" required autocomplete="off" placeholder="Contoh: parkir, beli plastik">
                                <span class="admin-hint">Tulis untuk apa uang ini keluar. Setiap pengeluaran tercatat atas namamu.</span>
                            </div>

                            <button type="submit" class="site-btn" style="width:100%">CATAT PENGELUARAN</button>
                        </form>
                    </div>
                </div>

                {{-- ================= DAFTAR ================= --}}
                <div class="col-lg-8">
                    <form method="GET" action="{{ route('expense.index') }}" class="admin-filter">
                        <div class="row">
                            <div class="col-md-4 admin-filter__field">
                                <label for="from">Dari tanggal</label>
                                <input type="date" id="from" name="from" value="{{ $filters['from'] ?? '' }}">
                            </div>
                            <div class="col-md-4 admin-filter__field">
                                <label for="to">Sampai tanggal</label>
                                <input type="date" id="to" name="to" value="{{ $filters['to'] ?? '' }}">
                            </div>
                            <div class="col-md-4 admin-filter__field">
                                <label for="category-filter">Kategori</label>
                                <select id="category-filter" name="category" class="form-nice">
                                    <option value="">Semua</option>
                                    @foreach ($categories as $code => $label)
                                        <option value="{{ $code }}" @selected(($filters['category'] ?? '') === $code)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 admin-filter__actions">
                                <button type="submit" class="site-btn">TERAPKAN</button>
                                <a href="{{ route('expense.index') }}">Reset</a>
                            </div>
                        </div>
                    </form>

                    <div class="kasir-stat">
                        <span>Total pengeluaran (sesuai filter, tanpa yang dibatalkan)</span>
                        <strong>{{ \App\Models\Product::rupiah($total) }}</strong>
                    </div>

                    @if ($expenses->isEmpty())
                        <div class="text-center py-4" style="color:#6f6f6f">Belum ada pengeluaran.</div>
                    @else
                        <div class="shoping__cart__table kasir-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th style="text-align:left">Waktu</th>
                                        <th style="text-align:left">Keterangan</th>
                                        <th>Sumber</th>
                                        <th style="text-align:right">Jumlah</th>
                                        @if ($admin)
                                            <th style="text-align:right">Aksi</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($expenses as $expense)
                                        <tr @if ($expense->is_voided) style="opacity:.55" @endif>
                                            <td style="text-align:left;white-space:nowrap">{{ $expense->local_time->format('d/m/Y H:i') }}</td>
                                            <td style="text-align:left">
                                                <span @if ($expense->is_voided) style="text-decoration:line-through" @endif>{{ $expense->note }}</span>
                                                <small class="d-block" style="color:#6f6f6f">
                                                    {{ $expense->category_label }} &middot; {{ $expense->user->name ?? '-' }}
                                                </small>
                                                @if ($expense->is_voided)
                                                    <small class="d-block" style="color:#dd2222">
                                                        Dibatalkan {{ $expense->voider->name ?? '' }}: {{ $expense->void_reason }}
                                                    </small>
                                                @endif
                                            </td>
                                            <td><span @class(['stock-badge', 'off' => $expense->source !== 'cash'])>{{ $expense->source_label }}</span></td>
                                            <td class="total" style="text-align:right">{{ $expense->formatted_amount }}</td>
                                            @if ($admin)
                                                <td style="text-align:right">
                                                    @if (! $expense->is_voided && ! $expense->supplier_bill_id)
                                                        <form method="POST" action="{{ route('admin.expense.void', $expense->id) }}" style="display:inline"
                                                              onsubmit="var r = window.prompt('Alasan membatalkan pengeluaran ini?'); if (!r) { return false; } this.reason.value = r; return true;">
                                                            @csrf
                                                            <input type="hidden" name="reason" value="">
                                                            <button type="submit" class="admin-linkbtn danger">Batalkan</button>
                                                        </form>
                                                    @endif
                                                </td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{ $expenses->links('vendor.pagination.ogani') }}
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
