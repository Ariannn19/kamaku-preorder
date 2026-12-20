@extends('layouts.app')

@section('title', 'Keranjang Pre-Order | KamaKu')
@section('description', 'Tinjau item pre-order batik KamaKu sebelum melanjutkan ke proses checkout.')

@section('content')
@php
    $items = collect($cartItems ?? session('cart', []));
    $uniqueEvents = $items->pluck('event_nama')->filter()->unique()->values();
    $hasGeneral = $items->contains(fn ($item) => empty($item['event_nama']));
    $isMixedEvents = $uniqueEvents->count() > 1;
    $isMixedEventAndGeneral = $uniqueEvents->isNotEmpty() && $hasGeneral;
    $hasMixedCart = $isMixedEvents || $isMixedEventAndGeneral;

    $groupedItems = $items->groupBy(function ($item) {
        return ! empty($item['event_nama']) ? 'event:' . $item['event_nama'] : 'general';
    });

    $defaultGroupKey = $groupedItems->keys()->first();
@endphp

<div class="space-y-8">
    <div class="border-b border-garis pb-4">
        <nav aria-label="Breadcrumb" class="text-xs text-badan">
            <ol class="flex items-center gap-2">
                <li><a href="{{ route('home') }}" class="inline-flex min-h-8 items-center hover:text-tinta hover:underline">Home</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="font-medium text-tinta">Keranjang</li>
            </ol>
        </nav>
        <h1 class="mt-2 font-serif text-3xl font-semibold text-tinta">Keranjang Pre-Order</h1>
        <p class="mt-1 text-sm text-badan">Pastikan varian, spesifikasi/ukuran, dan jumlah pesanan sudah sesuai sebelum melakukan checkout.</p>
    </div>

    @if (session('success'))
        <div role="status" class="border border-emerald-800 bg-emerald-50 px-4 py-3 text-sm text-emerald-950">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="border border-red-800 bg-red-50 px-4 py-3 text-sm text-red-950">
            {{ session('error') }}
        </div>
    @endif

    <div id="cart-inline-alert" role="alert" class="hidden border border-red-800 bg-red-50 px-4 py-3 text-sm text-red-950"></div>

    @if ($hasMixedCart)
        <div role="alert" class="border border-amber-400 bg-amber-50 px-4 py-3 text-sm text-amber-950">
            <p class="font-semibold">Isi keranjang boleh campur, tapi checkout tetap per kategori</p>
            <p class="mt-1 text-xs leading-relaxed">
                Dalam satu kali checkout, kamu hanya bisa menggabungkan produk dari event yang sama atau sesama produk General saja. Centang item dari salah satu grup di bawah untuk lanjut checkout.
            </p>
        </div>
    @endif

    @if ($items->isEmpty())
        <section class="border border-garis bg-white px-6 py-12 text-center">
            <h2 class="font-serif text-xl font-semibold text-tinta">Keranjang kamu masih kosong</h2>
            <p class="mx-auto mt-2 max-w-md text-sm text-badan">Jelajahi koleksi batik pre-order KamaKu dan pilih varian warna serta ukuran yang tersedia.</p>
            <a href="{{ route('products.index') }}" class="mt-6 inline-flex min-h-11 items-center bg-shibori px-6 text-sm font-medium text-white hover:bg-shibori-tua active:bg-tinta">
                Lihat Katalog Produk
            </a>
        </section>
    @else
        {{-- Filter Grup Event / General --}}
        <nav aria-label="Filter keranjang" class="flex flex-wrap items-center gap-2">
            <button type="button"
                    data-filter-btn="all"
                    class="cart-filter-btn inline-flex min-h-10 items-center border border-shibori bg-shibori px-4 text-xs font-semibold text-white transition-colors">
                Semua ({{ $items->count() }})
            </button>

            @if ($hasGeneral)
                <button type="button"
                        data-filter-btn="general"
                        class="cart-filter-btn inline-flex min-h-10 items-center border border-garis bg-white px-4 text-xs font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                    General ({{ $groupedItems->get('general', collect())->count() }})
                </button>
            @endif

            @foreach ($uniqueEvents as $eventLabel)
                @php
                    $eventGroupKey = 'event:' . $eventLabel;
                @endphp
                <button type="button"
                        data-filter-btn="{{ $eventGroupKey }}"
                        class="cart-filter-btn inline-flex min-h-10 items-center border border-garis bg-white px-4 text-xs font-semibold text-tinta transition-colors hover:bg-shibori-muda">
                    Event: {{ $eventLabel }} ({{ $groupedItems->get($eventGroupKey, collect())->count() }})
                </button>
            @endforeach
        </nav>

        <div class="grid gap-8 lg:grid-cols-[1.6fr_1fr]">
            {{-- Daftar Item Keranjang Dikelompokkan --}}
            <section aria-labelledby="daftar-item-heading" class="space-y-6">
                <h2 id="daftar-item-heading" class="sr-only">Daftar Item di Keranjang</h2>

                @foreach ($groupedItems as $groupKey => $groupItems)
                    @php
                        $isEventGroup = str_starts_with($groupKey, 'event:');
                        $groupTitle = $isEventGroup ? 'PO Event: ' . substr($groupKey, 6) : 'Katalog General';
                    @endphp

                    <div class="cart-group space-y-3" data-group-key="{{ $groupKey }}">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-l-4 {{ $isEventGroup ? 'border-shibori bg-shibori-muda' : 'border-slate-500 bg-white' }} px-4 py-2.5">
                            <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-tinta">
                                <input type="checkbox"
                                       class="group-select-all h-4 w-4 cursor-pointer accent-[#1B365D]"
                                       data-group-key="{{ $groupKey }}"
                                       @checked($groupKey === $defaultGroupKey)>
                                <span>{{ $groupTitle }}</span>
                            </label>
                            <span class="text-xs text-badan">{{ $groupItems->count() }} item</span>
                        </div>

                        <div class="space-y-3">
                            @foreach ($groupItems as $key => $item)
                                @php
                                    $itemId = $item['detail_id'] ?? $key;
                                    $namaProduk = $item['nama_produk'] ?? $item['name'] ?? 'Produk Batik KamaKu';
                                    $varian = $item['nama_varian'] ?? $item['warna'] ?? '-';
                                    $spesifikasi = $item['spesifikasi'] ?? $item['ukuran'] ?? '-';
                                    $harga = (int) ($item['harga_satuan'] ?? $item['price'] ?? 0);
                                    $hargaAsli = (int) ($item['harga_asli'] ?? $harga);
                                    $hasDiscount = $hargaAsli > $harga;
                                    $beratItem = (int) ($item['berat_gram'] ?? 0);
                                    $qty = (int) ($item['qty'] ?? 1);
                                    $maxQty = (int) ($item['max_qty'] ?? 99);
                                    $gambar = $item['gambar'] ?? $item['image'] ?? null;
                                    $gambarUrl = $gambar
                                        ? (str_starts_with($gambar, 'http://') || str_starts_with($gambar, 'https://') ? $gambar : asset('storage/' . ltrim($gambar, '/')))
                                        : null;
                                @endphp

                                <article class="cart-item-card flex flex-col gap-4 border border-garis bg-white p-4 sm:flex-row sm:items-center sm:justify-between"
                                         data-group-key="{{ $groupKey }}"
                                         data-item-id="{{ $itemId }}">
                                    <div class="flex items-start gap-3">
                                        <div class="flex h-24 items-center">
                                            <input type="checkbox"
                                                   aria-label="Pilih {{ $namaProduk }} untuk checkout"
                                                   value="{{ $itemId }}"
                                                   data-group-key="{{ $groupKey }}"
                                                   data-price="{{ $harga }}"
                                                   data-qty="{{ $qty }}"
                                                   data-weight="{{ $beratItem }}"
                                                   @checked($groupKey === $defaultGroupKey)
                                                   class="cart-item-checkbox h-4 w-4 cursor-pointer accent-[#1B365D]">
                                        </div>

                                        <div class="h-24 w-20 shrink-0 border border-garis bg-shibori-muda">
                                            @if ($gambarUrl)
                                                <img src="{{ $gambarUrl }}" alt="{{ $namaProduk }}" width="160" height="192" class="h-full w-full object-cover">
                                            @else
                                                <div class="flex h-full w-full items-center justify-center text-xs text-badan">KamaKu</div>
                                            @endif
                                        </div>

                                        <div class="min-w-0 space-y-1">
                                            <h3 class="font-serif text-lg font-semibold leading-snug text-tinta">{{ $namaProduk }}</h3>
                                            <p class="text-xs text-badan">
                                                Varian: <span class="text-tinta">{{ $varian }}</span> &middot;
                                                Ukuran/Spesifikasi: <span class="text-tinta">{{ $spesifikasi }}</span>
                                                @if ($beratItem > 0)
                                                    &middot; <span class="item-weight-text tabular-nums">{{ number_format($beratItem * $qty, 0, ',', '.') }} g</span>
                                                @endif
                                            </p>
                                            <div class="flex flex-wrap items-baseline gap-2 pt-1">
                                                <p class="text-sm font-medium tabular-nums text-tinta">Rp {{ number_format($harga, 0, ',', '.') }}</p>
                                                @if ($hasDiscount)
                                                    <p class="text-xs tabular-nums text-badan line-through">Rp {{ number_format($hargaAsli, 0, ',', '.') }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between gap-4 border-t border-garis pt-3 sm:justify-end sm:border-t-0 sm:pt-0">
                                        <form method="POST"
                                              action="{{ Route::has('customer.cart.update') ? route('customer.cart.update', $itemId) : '#' }}"
                                              class="cart-qty-form flex items-center border border-slate-500">
                                            @csrf
                                            @method('PATCH')
                                            <label for="qty-{{ $itemId }}" class="sr-only">Jumlah {{ $namaProduk }}</label>
                                            <input
                                                id="qty-{{ $itemId }}"
                                                name="qty"
                                                type="number"
                                                min="1"
                                                max="{{ $maxQty }}"
                                                value="{{ $qty }}"
                                                data-item-id="{{ $itemId }}"
                                                class="cart-qty-input min-h-11 w-16 border-0 bg-white px-2 text-center text-sm tabular-nums text-tinta focus:outline-none focus:ring-2 focus:ring-inset focus:ring-shibori"
                                            >
                                        </form>

                                        <form method="POST" action="{{ Route::has('customer.cart.destroy') ? route('customer.cart.destroy', $itemId) : '#' }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Hapus {{ $namaProduk }} dari keranjang" class="min-h-11 px-2 text-sm text-red-800 underline underline-offset-4 hover:text-red-950">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </section>

            {{-- Ringkasan Belanja --}}
            <aside aria-labelledby="ringkasan-keranjang" class="h-fit border border-garis bg-white p-4 sm:p-6 lg:sticky lg:top-6">
                <h2 id="ringkasan-keranjang" class="font-serif text-xl font-semibold text-tinta">Ringkasan Keranjang</h2>
                <span aria-hidden="true" class="mt-3 block h-0.5 w-10 bg-shibori"></span>

                <p id="selected-group-label" class="mt-4 text-xs font-medium text-shibori"></p>

                <dl class="mt-4 space-y-3 border-b border-garis pb-4 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-badan">Total Item Dipilih</dt>
                        <dd id="summary-qty" class="font-medium tabular-nums text-tinta">0 pcs</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-badan">Total Berat</dt>
                        <dd id="summary-weight" class="font-medium tabular-nums text-tinta">0 gram</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-badan">Subtotal Produk</dt>
                        <dd id="summary-subtotal" class="font-medium tabular-nums text-tinta">Rp 0</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-badan">Ongkos Kirim</dt>
                        <dd class="text-right text-badan">Dihitung saat checkout</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-badan">Biaya Layanan</dt>
                        <dd class="text-right text-badan">Ditampilkan saat checkout</dd>
                    </div>
                </dl>

                <div class="mt-4 flex items-baseline justify-between gap-3 border border-garis bg-shibori-muda px-4 py-3">
                    <span class="text-sm font-medium text-tinta">Estimasi Total</span>
                    <span id="summary-total" class="font-serif text-xl font-semibold tabular-nums text-tinta">Rp 0</span>
                </div>

                <form id="checkout-selected-form" method="GET" action="{{ route('customer.checkout.index') }}" class="mt-6">
                    <div id="checkout-selected-inputs"></div>
                    <button id="checkout-btn"
                            type="submit"
                            class="flex min-h-11 w-full items-center justify-center bg-shibori px-5 text-sm font-medium text-white hover:bg-shibori-tua active:bg-tinta disabled:cursor-not-allowed disabled:bg-slate-400">
                        Lanjut ke Checkout
                    </button>
                </form>

                <p id="checkout-hint" class="mt-2 hidden text-center text-xs text-red-700">
                    Pilih minimal 1 item untuk lanjut checkout.
                </p>

                <a href="{{ route('products.index') }}" class="mt-3 flex min-h-11 w-full items-center justify-center border border-shibori px-5 text-sm font-medium text-shibori hover:bg-shibori-muda">
                    Tambah Produk Lain
                </a>
            </aside>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var itemCheckboxes = Array.from(document.querySelectorAll('.cart-item-checkbox'));
        var groupSelectAlls = Array.from(document.querySelectorAll('.group-select-all'));
        var filterButtons = Array.from(document.querySelectorAll('.cart-filter-btn'));
        var groupSections = Array.from(document.querySelectorAll('.cart-group'));
        var qtyForms = Array.from(document.querySelectorAll('.cart-qty-form'));
        var inlineAlert = document.getElementById('cart-inline-alert');

        var summaryQty = document.getElementById('summary-qty');
        var summaryWeight = document.getElementById('summary-weight');
        var summarySubtotal = document.getElementById('summary-subtotal');
        var summaryTotal = document.getElementById('summary-total');
        var selectedGroupLabel = document.getElementById('selected-group-label');
        var checkoutInputs = document.getElementById('checkout-selected-inputs');
        var checkoutBtn = document.getElementById('checkout-btn');
        var checkoutHint = document.getElementById('checkout-hint');

        if (!itemCheckboxes.length) {
            return;
        }

        function formatNumber(num) {
            return Number(num || 0).toLocaleString('id-ID');
        }

        function showInlineAlert(msg) {
            if (!inlineAlert) { return; }
            if (!msg) {
                inlineAlert.textContent = '';
                inlineAlert.classList.add('hidden');
                return;
            }
            inlineAlert.textContent = msg;
            inlineAlert.classList.remove('hidden');
        }

        function getActiveGroupKey() {
            var checked = itemCheckboxes.find(function (cb) {
                return cb.checked;
            });
            return checked ? checked.dataset.groupKey : null;
        }

        function syncCartState() {
            var activeGroup = getActiveGroupKey();
            var totalQty = 0;
            var totalWeight = 0;
            var totalPrice = 0;
            var selectedIds = [];

            itemCheckboxes.forEach(function (cb) {
                cb.disabled = false;

                if (cb.checked) {
                    var qty = Number(cb.dataset.qty || 1);
                    var price = Number(cb.dataset.price || 0);
                    var weight = Number(cb.dataset.weight || 0);
                    totalQty += qty;
                    totalWeight += weight * qty;
                    totalPrice += price * qty;
                    selectedIds.push(cb.value);
                }
            });

            groupSelectAlls.forEach(function (master) {
                var key = master.dataset.groupKey;
                var groupCbs = itemCheckboxes.filter(function (cb) {
                    return cb.dataset.groupKey === key;
                });
                master.disabled = false;
                master.checked = groupCbs.length > 0 && groupCbs.every(function (cb) {
                    return cb.checked;
                });
            });

            if (summaryQty) {
                summaryQty.textContent = formatNumber(totalQty) + ' pcs';
            }
            if (summaryWeight) {
                summaryWeight.textContent = formatNumber(totalWeight) + ' gram';
            }
            if (summarySubtotal) {
                summarySubtotal.textContent = 'Rp ' + formatNumber(totalPrice);
            }
            if (summaryTotal) {
                summaryTotal.textContent = 'Rp ' + formatNumber(totalPrice);
            }
            if (selectedGroupLabel) {
                if (!activeGroup) {
                    selectedGroupLabel.textContent = '';
                } else if (activeGroup === 'general') {
                    selectedGroupLabel.textContent = 'Grup terpilih: Katalog General';
                } else {
                    selectedGroupLabel.textContent = 'Grup terpilih: PO Event ' + activeGroup.slice(6);
                }
            }

            if (checkoutInputs) {
                checkoutInputs.innerHTML = '';
                selectedIds.forEach(function (id) {
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'selected_items[]';
                    input.value = id;
                    checkoutInputs.appendChild(input);
                });
            }

            var hasSelection = selectedIds.length > 0;
            if (checkoutBtn) {
                checkoutBtn.disabled = !hasSelection;
            }
            if (checkoutHint) {
                checkoutHint.classList.toggle('hidden', hasSelection);
            }
        }

        // Auto-uncheck grup lain saat user langsung centang item dari grup berbeda
        itemCheckboxes.forEach(function (cb) {
            cb.addEventListener('change', function () {
                if (cb.checked) {
                    var selectedGroup = cb.dataset.groupKey;
                    itemCheckboxes.forEach(function (other) {
                        if (other.dataset.groupKey !== selectedGroup) {
                            other.checked = false;
                        }
                    });
                }
                syncCartState();
            });
        });

        groupSelectAlls.forEach(function (master) {
            master.addEventListener('change', function () {
                var key = master.dataset.groupKey;
                var shouldCheck = master.checked;

                itemCheckboxes.forEach(function (cb) {
                    if (shouldCheck) {
                        cb.checked = cb.dataset.groupKey === key;
                    } else if (cb.dataset.groupKey === key) {
                        cb.checked = false;
                    }
                });
                syncCartState();
            });
        });

        // Update qty lewat fetch tanpa reload & tanpa notifikasi sukses
        qtyForms.forEach(function (form) {
            var input = form.querySelector('.cart-qty-input');
            if (!input) { return; }

            var itemId = input.dataset.itemId;
            var card = form.closest('.cart-item-card');
            var checkbox = card ? card.querySelector('.cart-item-checkbox') : null;
            var weightText = card ? card.querySelector('.item-weight-text') : null;
            var tokenInput = form.querySelector('input[name="_token"]');

            function updateQtyServer() {
                var action = form.getAttribute('action');
                if (!action || action === '#') { return; }

                var parsedQty = parseInt(input.value, 10);
                if (isNaN(parsedQty) || parsedQty < 1) {
                    parsedQty = 1;
                    input.value = '1';
                }

                showInlineAlert('');

                fetch(action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': tokenInput ? tokenInput.value : ''
                    },
                    body: new URLSearchParams({
                        '_method': 'PATCH',
                        'qty': String(parsedQty)
                    }).toString()
                })
                .then(function (res) {
                    return res.json().then(function (data) {
                        return { status: res.status, data: data };
                    });
                })
                .then(function (result) {
                    var data = result.data || {};
                    if (data.deleted) {
                        window.location.reload();
                        return;
                    }

                    if (typeof data.qty !== 'undefined') {
                        input.value = String(data.qty);
                        if (typeof data.max_qty !== 'undefined') {
                            input.setAttribute('max', String(data.max_qty));
                        }
                        if (checkbox) {
                            checkbox.dataset.qty = String(data.qty);
                        }
                        if (weightText && typeof data.berat_gram !== 'undefined') {
                            weightText.textContent = formatNumber(Number(data.berat_gram) * Number(data.qty)) + ' g';
                        }
                        syncCartState();
                    }

                    if (data.adjusted && data.message) {
                        showInlineAlert(data.message);
                    }
                })
                .catch(function () {
                    showInlineAlert('Gagal memperbarui jumlah item ' + itemId + '. Silakan coba lagi.');
                });
            }

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                updateQtyServer();
            });

            input.addEventListener('change', updateQtyServer);
        });

        filterButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var filterVal = btn.dataset.filterBtn;

                filterButtons.forEach(function (b) {
                    var isActive = b === btn;
                    b.classList.toggle('border-shibori', isActive);
                    b.classList.toggle('bg-shibori', isActive);
                    b.classList.toggle('text-white', isActive);
                    b.classList.toggle('border-garis', !isActive);
                    b.classList.toggle('bg-white', !isActive);
                    b.classList.toggle('text-tinta', !isActive);
                });

                groupSections.forEach(function (section) {
                    var show = filterVal === 'all' || section.dataset.groupKey === filterVal;
                    section.classList.toggle('hidden', !show);
                });
            });
        });

        syncCartState();
    })();
</script>
@endpush