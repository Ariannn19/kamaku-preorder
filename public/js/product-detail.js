document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('add-to-cart-form');
    if (!form) return;

    const endpointTemplate = form.dataset.endpointTemplate;
    const variantButtons = document.querySelectorAll('.variant-btn');
    const selectedVariantInput = document.getElementById('selected-variant-id');
    const selectedDetailInput = document.getElementById('selected-detail-id');
    const detailOptionsEl = document.getElementById('detail-options');
    const mainImageEl = document.getElementById('product-main-image');
    const defaultImageSrc = mainImageEl?.dataset.defaultSrc || mainImageEl?.getAttribute('src') || '';

    const activePriceEl = document.getElementById('variant-active-price');
    const normalPriceEl = document.getElementById('variant-normal-price');
    const discountBadgeEl = document.getElementById('variant-discount-badge');
    const weightEl = document.getElementById('variant-weight');
    const stockBadgeEl = document.getElementById('variant-stock-badge');
    const qtyInput = document.getElementById('order-qty');
    const maxQtyHintEl = document.getElementById('max-qty-hint');
    const submitBtn = document.getElementById('submit-cart-btn');

    const cache = new Map();
    let abortController = null;
    let currentDetail = null;

    const setActiveStyle = (buttons, activeBtn) => {
        buttons.forEach((btn) => {
            btn.classList.remove('border-shibori', 'bg-shibori-muda', 'font-semibold', 'text-shibori');
            btn.classList.add('border-slate-500', 'bg-white', 'text-tinta');
            btn.setAttribute('aria-pressed', 'false');
        });
        if (activeBtn) {
            activeBtn.classList.remove('border-slate-500', 'bg-white', 'text-tinta');
            activeBtn.classList.add('border-shibori', 'bg-shibori-muda', 'font-semibold', 'text-shibori');
            activeBtn.setAttribute('aria-pressed', 'true');
        }
    };

    const setUnavailableState = (message) => {
        currentDetail = null;
        if (selectedDetailInput) selectedDetailInput.value = '';
        if (activePriceEl) activePriceEl.textContent = 'Rp 0';
        if (normalPriceEl) normalPriceEl.classList.add('hidden');
        if (discountBadgeEl) discountBadgeEl.classList.add('hidden');
        if (weightEl) weightEl.textContent = '-';
        if (stockBadgeEl) {
            stockBadgeEl.textContent = 'Tidak Tersedia';
            stockBadgeEl.classList.remove('text-emerald-700');
            stockBadgeEl.classList.add('text-red-600');
        }
        if (qtyInput) {
            qtyInput.disabled = true;
            qtyInput.value = 0;
        }
        if (maxQtyHintEl) maxQtyHintEl.textContent = `(${message})`;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = message;
        }
    };

    const applyDetail = (detail) => {
        currentDetail = detail;
        if (selectedDetailInput) {
            selectedDetailInput.value = String(detail.id);
        }

        if (activePriceEl) {
            activePriceEl.textContent = detail.harga_aktif_format;
        }
        if (normalPriceEl) {
            normalPriceEl.textContent = detail.harga_asli_format;
            normalPriceEl.classList.toggle('hidden', !detail.has_discount);
        }
        if (discountBadgeEl) {
            if (detail.has_discount && detail.harga_asli > 0) {
                const persen = Math.round(((detail.harga_asli - detail.harga_aktif) / detail.harga_asli) * 100);
                discountBadgeEl.textContent = persen > 0 ? `Hemat ${persen}%` : 'Promo';
                discountBadgeEl.classList.remove('hidden');
            } else {
                discountBadgeEl.classList.add('hidden');
            }
        }
        if (weightEl) {
            weightEl.textContent = `${Number(detail.berat_gram || 0).toLocaleString('id-ID')} gram`;
        }
        if (stockBadgeEl) {
            stockBadgeEl.textContent = detail.status_label;
            stockBadgeEl.classList.toggle('text-emerald-700', Boolean(detail.is_available));
            stockBadgeEl.classList.toggle('text-red-600', !detail.is_available);
        }

        if (qtyInput) {
            if (detail.can_order && detail.is_available) {
                qtyInput.disabled = false;
                qtyInput.min = 1;
                qtyInput.max = detail.max_qty;
                const currentVal = Number(qtyInput.value);
                if (!currentVal || currentVal < 1) {
                    qtyInput.value = 1;
                } else if (currentVal > detail.max_qty) {
                    qtyInput.value = detail.max_qty;
                }
            } else {
                qtyInput.disabled = true;
                qtyInput.value = 0;
            }
        }

        if (maxQtyHintEl) {
            maxQtyHintEl.textContent = detail.is_available
                ? `(Maks. ${detail.max_qty} pcs/order)`
                : '(Stok spesifikasi habis)';
        }

        if (submitBtn) {
            submitBtn.disabled = !detail.can_order;
            submitBtn.textContent = detail.can_order
                ? 'Tambah ke Keranjang Pre-Order'
                : (detail.is_available ? 'Pre-Order Ditutup' : 'Stok Habis');
        }
    };

    const renderDetails = (variantData, preferredDetailId = null) => {
        if (!detailOptionsEl) return;

        const details = Array.isArray(variantData.details) ? variantData.details : [];
        detailOptionsEl.textContent = '';

        if (details.length === 0) {
            const empty = document.createElement('p');
            empty.className = 'col-span-full text-xs text-badan';
            empty.textContent = 'Spesifikasi / ukuran belum diatur untuk varian ini.';
            detailOptionsEl.appendChild(empty);
            setUnavailableState('Spesifikasi Belum Tersedia');
            return;
        }

        let initialIdx = 0;
        if (preferredDetailId) {
            const foundIdx = details.findIndex((d) => String(d.id) === String(preferredDetailId));
            if (foundIdx >= 0) initialIdx = foundIdx;
        } else {
            const firstAvailableIdx = details.findIndex((d) => d.is_available);
            if (firstAvailableIdx >= 0) initialIdx = firstAvailableIdx;
        }

        const buttons = [];

        details.forEach((detail, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.dataset.detailId = String(detail.id);
            btn.setAttribute('aria-pressed', idx === initialIdx ? 'true' : 'false');
            btn.className = [
                'detail-btn min-h-11 border px-3 py-2 text-left text-sm',
                idx === initialIdx
                    ? 'border-shibori bg-shibori-muda font-semibold text-shibori'
                    : 'border-slate-500 bg-white text-tinta hover:border-shibori',
                detail.is_available ? '' : 'opacity-75',
            ].join(' ').trim();

            const specSpan = document.createElement('span');
            specSpan.className = 'block';
            specSpan.textContent = detail.spesifikasi || '-';
            btn.appendChild(specSpan);

            const priceSpan = document.createElement('span');
            priceSpan.className = 'mt-0.5 block text-xs font-normal tabular-nums text-tinta';
            priceSpan.textContent = detail.harga_aktif_format;
            btn.appendChild(priceSpan);

            if (detail.has_discount) {
                const strikeSpan = document.createElement('span');
                strikeSpan.className = 'block text-xs font-normal tabular-nums text-badan line-through';
                strikeSpan.textContent = detail.harga_asli_format;
                btn.appendChild(strikeSpan);
            }

            if (!detail.is_available) {
                const soldOutSpan = document.createElement('span');
                soldOutSpan.className = 'block text-xs font-medium text-red-600';
                soldOutSpan.textContent = 'Habis';
                btn.appendChild(soldOutSpan);
            }

            btn.addEventListener('click', () => {
                setActiveStyle(buttons, btn);
                applyDetail(detail);
            });

            buttons.push(btn);
            detailOptionsEl.appendChild(btn);
        });

        applyDetail(details[initialIdx]);
    };

    const fetchVariantDetails = async (variantId, preferredDetailId = null) => {
        if (cache.has(variantId)) {
            renderDetails(cache.get(variantId), preferredDetailId);
            return;
        }

        if (abortController) {
            abortController.abort();
        }
        abortController = new AbortController();

        const url = endpointTemplate.replace('__VARIANT_ID__', variantId);

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memuat varian...';
        }

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: abortController.signal,
            });

            if (!response.ok) {
                setUnavailableState('Gagal Memuat Varian');
                return;
            }

            const data = await response.json();
            cache.set(variantId, data);
            renderDetails(data, preferredDetailId);
        } catch (error) {
            if (error && error.name === 'AbortError') return;
            console.error('Gagal mengambil detail varian:', error);
            setUnavailableState('Koneksi Gagal');
        }
    };

    variantButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const variantId = btn.dataset.variantId;
            if (selectedVariantInput) {
                selectedVariantInput.value = variantId;
            }
            setActiveStyle(variantButtons, btn);

            if (mainImageEl) {
                const variantFoto = btn.dataset.variantFoto || '';
                mainImageEl.src = variantFoto || defaultImageSrc;
            }

            fetchVariantDetails(variantId);
        });
    });

    if (qtyInput) {
        qtyInput.addEventListener('input', () => {
            const max = Number(qtyInput.max || 1);
            if (qtyInput.value !== '' && Number(qtyInput.value) > max) {
                qtyInput.value = max;
            }
        });
        qtyInput.addEventListener('blur', () => {
            const max = Number(qtyInput.max || 1);
            if (!qtyInput.disabled && (qtyInput.value === '' || Number(qtyInput.value) < 1)) {
                qtyInput.value = 1;
            } else if (!qtyInput.disabled && Number(qtyInput.value) > max) {
                qtyInput.value = max;
            }
        });
    }

    form.addEventListener('submit', (event) => {
        if (!selectedDetailInput?.value || !currentDetail?.can_order) {
            event.preventDefault();
        }
    });

    if (selectedVariantInput && selectedVariantInput.value) {
        const initialDetailId = selectedDetailInput?.value || null;
        fetchVariantDetails(selectedVariantInput.value, initialDetailId);
    }
});