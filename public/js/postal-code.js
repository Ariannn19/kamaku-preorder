document.addEventListener("DOMContentLoaded", () => {
    const kodePosInput = document.getElementById("kode_pos");
    const kelurahanInput = document.getElementById("kelurahan_desa");
    const kecamatanInput = document.getElementById("kecamatan");
    const kotaInput = document.getElementById("kota_kabupaten");
    const provinsiInput = document.getElementById("provinsi");
    const statusText = document.getElementById("postal-code-status");
    const suggestionsBox = document.getElementById("postal-code-suggestions");

    if (!kodePosInput || !kelurahanInput) {
        return;
    }

    const endpoint = kodePosInput.dataset.endpoint || "/api/postal-code";
    let debounceTimer = null;
    let activeController = null;
    let currentSuggestions = [];

    const setStatus = (message, tone = "muted") => {
        if (!statusText) return;
        statusText.textContent = message;
        statusText.className = "mt-1.5 text-xs";
        if (tone === "success") {
            statusText.classList.add("text-emerald-800");
        } else if (tone === "warning") {
            statusText.classList.add("text-amber-800");
        } else {
            statusText.classList.add("text-stone-600");
        }
    };

    const clearSuggestions = () => {
        if (!suggestionsBox) return;
        suggestionsBox.innerHTML = "";
        suggestionsBox.classList.add("hidden");
    };

    const renderKelurahanSuggestions = (suggestions) => {
        if (
            !suggestionsBox ||
            !Array.isArray(suggestions) ||
            suggestions.length === 0
        ) {
            clearSuggestions();
            return;
        }

        suggestionsBox.innerHTML = "";
        suggestions.forEach((item) => {
            const btn = document.createElement("button");
            btn.type = "button";
            btn.className =
                "flex w-full items-center justify-between border-b border-stone-200 px-3 py-2 text-left text-xs text-tinta last:border-b-0 hover:bg-stone-100";
            btn.innerHTML = `
                <span class="font-medium">${item.kelurahan_desa}</span>
                <span class="text-stone-500">Kec. ${item.kecamatan}</span>
            `;
            btn.addEventListener("click", () => {
                kelurahanInput.value = item.kelurahan_desa;
                clearSuggestions();
                setStatus(
                    `Wilayah ${item.kelurahan_desa}, Kec. ${item.kecamatan} terisi.`,
                    "success",
                );
            });
            suggestionsBox.appendChild(btn);
        });

        suggestionsBox.classList.remove("hidden");
    };

    const lookupByPostalCode = async () => {
        const digitsOnly = kodePosInput.value.replace(/\D/g, "").slice(0, 5);
        kodePosInput.value = digitsOnly;

        if (digitsOnly.length < 5) {
            currentSuggestions = [];
            clearSuggestions();
            setStatus("Ketik 5 digit kode pos untuk mengisi wilayah otomatis.");
            return;
        }

        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();

        setStatus("Mencari data wilayah dari kode pos...");

        try {
            const response = await fetch(
                `${endpoint}?kode_pos=${encodeURIComponent(digitsOnly)}`,
                {
                    method: "GET",
                    headers: {
                        Accept: "application/json",
                        "X-Requested-With": "XMLHttpRequest",
                    },
                    signal: activeController.signal,
                },
            );

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();

            if (data.found) {
                if (provinsiInput && data.provinsi)
                    provinsiInput.value = data.provinsi;
                if (kotaInput && data.kota_kabupaten)
                    kotaInput.value = data.kota_kabupaten;
                if (kecamatanInput && data.kecamatan)
                    kecamatanInput.value = data.kecamatan;

                currentSuggestions = Array.isArray(data.suggestions)
                    ? data.suggestions
                    : [];

                if (data.kelurahan_desa) {
                    kelurahanInput.value = data.kelurahan_desa;
                    clearSuggestions();
                    setStatus(
                        `Wilayah ${data.kelurahan_desa}, Kec. ${data.kecamatan}, ${data.kota_kabupaten} terisi otomatis.`,
                        "success",
                    );
                } else {
                    kelurahanInput.value = "";
                    kelurahanInput.focus();
                    renderKelurahanSuggestions(currentSuggestions);
                    setStatus(
                        `Kec. ${data.kecamatan}, ${data.kota_kabupaten} terisi. Pilih kelurahan/desa di bawah.`,
                        "success",
                    );
                }
            } else {
                currentSuggestions = [];
                clearSuggestions();
                setStatus(
                    data.message ||
                        "Kode pos tidak ditemukan otomatis, silakan isi wilayah manual.",
                    "warning",
                );
            }
        } catch (error) {
            if (error.name === "AbortError") return;
            currentSuggestions = [];
            clearSuggestions();
            setStatus(
                "Pencarian otomatis sedang tidak tersedia. Silakan isi wilayah secara manual.",
                "warning",
            );
        }
    };

    kodePosInput.addEventListener("input", () => {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(lookupByPostalCode, 250);
    });

    kelurahanInput.addEventListener("focus", () => {
        if (currentSuggestions.length > 1) {
            renderKelurahanSuggestions(currentSuggestions);
        }
    });

    kelurahanInput.addEventListener("blur", () => {
        setTimeout(() => {
            if (suggestionsBox && !suggestionsBox.matches(":hover")) {
                clearSuggestions();
            }
        }, 180);
    });
});
