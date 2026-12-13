document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('add-to-cart-form');
    if (!form) return;

    const endpointTemplate = form.dataset.endpointTemplate;
    const variantButtons = document.querySelectorAll('.variant-btn');
    const selectedVariantInput = document.getElementById('selected-variant-id');
    const activePriceEl = document.getElementById('variant-active-price');
    const normalPriceEl = document.getElementById('variant-normal-price');
    const stockBadgeEl = document.getElementById('variant-stock-badge');
    const qtyInput = document.getElementById('order-qty');
    const maxQtyHintEl = document.getElementById('max-qty-hint');
    const submitBtn = document.getElementById('submit-cart-btn');

    const setActiveButtonStyle = (activeBtn) => {
        variantButtons.forEach((btn) => {
            btn.classList.remove('border-shibori', 'bg-shibori-muda', 'font-semibold', 'text-shibori');
            btn.classList.add('border-slate-500', 'bg-white', 'text-tinta');
            btn.setAttribute('aria-pressed', 'false');
        });
        activeBtn.classList.remove('border-slate-500', 'bg-white', 'text-tinta');
        activeBtn.classList.add('border-shibori', 'bg-shibori-muda', 'font-semibold', 'text-shibori');
        activeBtn.setAttribute('aria-pressed', 'true');
    };

    const fetchVariantDetail = async (variantId) => {
        const url = endpointTemplate.replace('__VARIANT_ID__', variantId);

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) return;

            const data = await response.json();

            // 1. Update tampilan harga aktif & harga coret
            if (activePriceEl) {
                activePriceEl.textContent = data.harga_aktif_format;
            }
            if (normalPriceEl) {
                normalPriceEl.textContent = data.harga_normal_format;
                normalPriceEl.classList.toggle('hidden', !data.has_discount);
            }

            // 2. Update lencana status ketersediaan (tanpa membocorkan sisa kuota)
            if (stockBadgeEl) {
                stockBadgeEl.textContent = data.status_label;
                stockBadgeEl.classList.toggle('text-emerald-700', data.is_available);
                stockBadgeEl.classList.toggle('text-red-600', !data.is_available);
            }

            // 3. Update batas maksimal input qty otomatis
            if (qtyInput) {
                if (data.is_available) {
                    qtyInput.disabled = false;
                    qtyInput.max = data.max_qty;
                    if (Number(qtyInput.value) > data.max_qty) {
                        qtyInput.value = data.max_qty;
                    }
                    if (Number(qtyInput.value) < 1) {
                        qtyInput.value = 1;
                    }
                } else {
                    qtyInput.disabled = true;
                    qtyInput.value = 0;
                }
            }

            if (maxQtyHintEl) {
                maxQtyHintEl.textContent = data.is_available
                    ? `(Maks. ${data.max_qty} pcs/order)`
                    : '(Kuota varian habis)';
            }

            // 4. Atur tombol submit
            if (submitBtn) {
                submitBtn.disabled = !data.can_order;
                submitBtn.textContent = data.can_order
                    ? 'Tambah ke Keranjang Pre-Order'
                    : (data.is_available ? 'Pre-Order Ditutup' : 'Kuota Varian Penuh');
            }
        } catch (error) {
            console.error('Gagal mengambil detail varian:', error);
        }
    };

    variantButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const variantId = btn.dataset.variantId;
            selectedVariantInput.value = variantId;
            setActiveButtonStyle(btn);
            fetchVariantDetail(variantId);
        });
    });

    // Jaga agar input manual di keyboard tidak melebihi batas max
    if (qtyInput) {
        qtyInput.addEventListener('input', () => {
            const max = Number(qtyInput.max || 1);
            if (Number(qtyInput.value) > max) {
                qtyInput.value = max;
            }
        });
    }

    // Sinkronkan varian pertama saat halaman pertama kali dibuka
    if (selectedVariantInput && selectedVariantInput.value) {
        fetchVariantDetail(selectedVariantInput.value);
    }
});
