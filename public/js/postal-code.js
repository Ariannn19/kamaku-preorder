document.addEventListener('DOMContentLoaded', () => {
    const kelurahanInput = document.getElementById('kelurahan_desa');
    const kecamatanInput = document.getElementById('kecamatan');
    const kotaInput = document.getElementById('kota_kabupaten');
    const provinsiInput = document.getElementById('provinsi');
    const kodePosInput = document.getElementById('kode_pos');
    const statusText = document.getElementById('postal-code-status');
    const suggestionsBox = document.getElementById('postal-code-suggestions');

    if (!kelurahanInput || !kodePosInput) {
        return;
    }

    const endpoint = kelurahanInput.dataset.endpoint || '/api/postal-code';
    let debounceTimer = null;
    let activeController = null;

    const setStatus = (message, tone = 'muted') => {
        if (!statusText) return;
        statusText.textContent = message;
        statusText.className = 'mt-1.5 text-xs';
        if (tone === 'success') {
            statusText.classList.add('text-emerald-800');
        } else if (tone === 'warning') {
            statusText.classList.add('text-amber-800');
        } else {
            statusText.classList.add('text-stone-600');
        }
    };

    const clearSuggestions = () => {
        if (!suggestionsBox) return;
        suggestionsBox.innerHTML = '';
        suggestionsBox.classList.add('hidden');
    };

    const applyRegionData = (item) => {
        if (item.kelurahan_desa) kelurahanInput.value = item.kelurahan_desa;
        if (item.kode_pos) kodePosInput.value = item.kode_pos;
        if (kecamatanInput && item.kecamatan) kecamatanInput.value = item.kecamatan;
        if (kotaInput && item.kota_kabupaten) kotaInput.value = item.kota_kabupaten;
        if (provinsiInput && item.provinsi) provinsiInput.value = item.provinsi;

        clearSuggestions();
        setStatus(`Kode pos ${item.kode_pos} (${item.kecamatan}, ${item.kota_kabupaten}) terisi otomatis.`, 'success');
    };

    const renderSuggestions = (suggestions) => {
        if (!suggestionsBox || !Array.isArray(suggestions) || suggestions.length === 0) {
            clearSuggestions();
            return;
        }

        suggestionsBox.innerHTML = '';
        suggestions.forEach((item) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'flex w-full items-center justify-between border-b border-stone-200 px-3 py-2.5 text-left text-xs text-tinta last:border-b-0 hover:bg-stone-100';
            btn.innerHTML = `
                <span>
                    <strong class="font-medium">${item.kelurahan_desa}</strong>
                    <span class="block text-stone-600">Kec. ${item.kecamatan}, ${item.kota_kabupaten}</span>
                </span>
                <span class="border border-stone-300 bg-kertas px-2 py-0.5 font-mono font-medium">${item.kode_pos}</span>
            `;
            btn.addEventListener('click', () => applyRegionData(item));
            suggestionsBox.appendChild(btn);
        });

        suggestionsBox.classList.remove('hidden');
    };

    const lookupPostalCode = async () => {
        const kelurahan = kelurahanInput.value.trim();
        if (kelurahan.length < 3) {
            clearSuggestions();
            setStatus('Ketik minimal 3 huruf kelurahan/desa untuk mengisi kode pos otomatis.');
            return;
        }

        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        const params = new URLSearchParams({
            kelurahan,
            kecamatan: kecamatanInput ? kecamatanInput.value.trim() : '',
            kota: kotaInput ? kotaInput.value.trim() : '',
        });

        setStatus('Mencari kode pos...');

        try {
            const response = await fetch(`${endpoint}?${params.toString()}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: activeController.signal,
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (data.found) {
                applyRegionData(data);
            } else if (Array.isArray(data.suggestions) && data.suggestions.length > 0) {
                renderSuggestions(data.suggestions);
                setStatus(data.message || 'Pilih kelurahan dari saran di bawah.', 'warning');
            } else {
                clearSuggestions();
                setStatus(data.message || 'Kode pos tidak ditemukan otomatis, silakan isi manual.', 'warning');
            }
        } catch (error) {
            if (error.name === 'AbortError') return;
            clearSuggestions();
            setStatus('Pencarian otomatis sedang tidak tersedia. Silakan isi kode pos secara manual.', 'warning');
        }
    };

    kelurahanInput.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(lookupPostalCode, 300);
    });

    kelurahanInput.addEventListener('blur', () => {
        setTimeout(() => {
            if (suggestionsBox && !suggestionsBox.matches(':hover')) {
                clearSuggestions();
            }
        }, 180);
    });
});