document.addEventListener('DOMContentLoaded', () => {
    const toast = document.getElementById('toast');
    const navCartCount = document.getElementById('navCartCount');
    let toastTimer = null;

    function tampilkanToast(pesan) {
        if (!toast) return;
        toast.textContent = pesan;
        toast.classList.add('show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toast.classList.remove('show');
        }, 2600);
    }

    function formatRupiah(angka) {
        return 'Rp ' + Number(angka || 0).toLocaleString('id-ID');
    }

    function formatBerat(gram) {
        const g = Number(gram || 0);
        if (g >= 1000) {
            return (g / 1000).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' kg';
        }
        return g + ' g';
    }

    function updateBadgeKeranjang(totalItems) {
        if (navCartCount && typeof totalItems !== 'undefined') {
            navCartCount.textContent = totalItems;
        }
    }

    async function kirimAksiKeranjang(payload) {
        const formData = new FormData();
        Object.keys(payload).forEach((key) => {
            formData.append(key, payload[key]);
        });

        try {
            const response = await fetch('cart_action.php', {
                method: 'POST',
                body: formData
            });
            return await response.json();
        } catch (err) {
            return { success: false, message: 'Gagal terhubung ke server.' };
        }
    }

    // ==================================================
    // 1. LOGIKA HALAMAN KATALOG (index.php)
    // ==================================================
    const productGrid = document.getElementById('productGrid');
    if (productGrid) {
        const searchInput = document.getElementById('searchInput');
        const filterKategori = document.getElementById('filterKategori');
        const filterBerat = document.getElementById('filterBerat');
        const sortProduk = document.getElementById('sortProduk');
        const btnReset = document.getElementById('btnReset');
        const chipButtons = document.querySelectorAll('.chip-hewan');
        const jumlahTampil = document.getElementById('jumlahTampil');
        const emptyState = document.getElementById('emptyState');

        const detailModal = document.getElementById('detailModal');
        const modalClose = document.getElementById('modalClose');
        const modalImg = document.getElementById('modalImg');
        const modalIconWrap = document.getElementById('modalIconWrap');
        const modalIcon = document.getElementById('modalIcon');
        const modalHewan = document.getElementById('modalHewan');
        const modalKategori = document.getElementById('modalKategori');
        const modalNama = document.getElementById('modalNama');
        const modalHarga = document.getElementById('modalHarga');
        const modalBerat = document.getElementById('modalBerat');
        const modalStok = document.getElementById('modalStok');
        const modalDeskripsi = document.getElementById('modalDeskripsi');
        const modalCartBtn = document.getElementById('modalCartBtn');

        const cards = Array.from(productGrid.querySelectorAll('.product-card'));
        let hewanAktif = 'semua';

        function cocokBerat(berat, pilihan) {
            if (pilihan === 'semua') return true;
            if (pilihan === 'kecil') return berat <= 500;
            if (pilihan === 'sedang') return berat > 500 && berat <= 1500;
            if (pilihan === 'besar') return berat > 1500;
            return true;
        }

        function terapkanFilterDanUrutan() {
            const keyword = searchInput.value.trim().toLowerCase();
            const kategori = filterKategori.value;
            const beratPilihan = filterBerat.value;
            const urutan = sortProduk.value;

            const sortedCards = [...cards].sort((a, b) => {
                const hargaA = parseInt(a.dataset.harga, 10) || 0;
                const hargaB = parseInt(b.dataset.harga, 10) || 0;
                const beratA = parseInt(a.dataset.berat, 10) || 0;
                const beratB = parseInt(b.dataset.berat, 10) || 0;
                const urutA = parseInt(a.dataset.urutan, 10) || 0;
                const urutB = parseInt(b.dataset.urutan, 10) || 0;

                if (urutan === 'harga_asc') return hargaA - hargaB;
                if (urutan === 'harga_desc') return hargaB - hargaA;
                if (urutan === 'berat_asc') return beratA - beratB;
                return urutA - urutB;
            });

            let tampil = 0;

            sortedCards.forEach((card) => {
                productGrid.appendChild(card);

                const nama = card.dataset.nama || '';
                const deskripsi = card.dataset.deskripsi || '';
                const hewan = card.dataset.hewan || '';
                const kat = card.dataset.kategori || '';
                const berat = parseInt(card.dataset.berat, 10) || 0;

                const sesuaiKeyword = keyword === '' || nama.includes(keyword) || deskripsi.includes(keyword);
                const sesuaiHewan = hewanAktif === 'semua' || hewan === hewanAktif;
                const sesuaiKategori = kategori === 'semua' || kat === kategori;
                const sesuaiBerat = cocokBerat(berat, beratPilihan);

                if (sesuaiKeyword && sesuaiHewan && sesuaiKategori && sesuaiBerat) {
                    card.classList.remove('hidden');
                    tampil++;
                } else {
                    card.classList.add('hidden');
                }
            });

            jumlahTampil.textContent = `Menampilkan ${tampil} dari ${cards.length} produk`;
            emptyState.classList.toggle('show', tampil === 0);
        }

        chipButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                chipButtons.forEach((b) => b.classList.remove('active'));
                btn.classList.add('active');
                hewanAktif = btn.dataset.hewan;
                terapkanFilterDanUrutan();
            });
        });

        searchInput.addEventListener('input', terapkanFilterDanUrutan);
        filterKategori.addEventListener('change', terapkanFilterDanUrutan);
        filterBerat.addEventListener('change', terapkanFilterDanUrutan);
        sortProduk.addEventListener('change', terapkanFilterDanUrutan);

        btnReset.addEventListener('click', () => {
            searchInput.value = '';
            filterKategori.value = 'semua';
            filterBerat.value = 'semua';
            sortProduk.value = 'default';
            hewanAktif = 'semua';

            chipButtons.forEach((b) => {
                b.classList.toggle('active', b.dataset.hewan === 'semua');
            });

            terapkanFilterDanUrutan();
        });

        async function tambahKeKeranjang(productId) {
            if (!productId) return;
            const data = await kirimAksiKeranjang({
                action: 'add',
                product_id: productId
            });

            updateBadgeKeranjang(data.total_items);
            tampilkanToast(data.message || 'Gagal menambahkan produk.');
        }

        function bukaModal(card) {
            const gambar = card.dataset.gambarTampil || '';
            if (gambar !== '') {
                modalImg.src = gambar;
                modalImg.alt = card.dataset.namaTampil || 'Produk';
                modalImg.style.display = 'block';
                modalIconWrap.style.display = 'none';
            } else {
                modalImg.style.display = 'none';
                modalIconWrap.style.display = 'block';
                modalIcon.textContent = card.dataset.ikonTampil || '🐾';
            }

            const stok = parseInt(card.dataset.stokTampil, 10) || 0;
            modalHewan.textContent = card.dataset.hewan || '';
            modalKategori.textContent = card.dataset.kategori || '';
            modalNama.textContent = card.dataset.namaTampil || '';
            modalHarga.textContent = card.dataset.hargaTampil || '';
            modalBerat.textContent = 'Berat: ' + (card.dataset.beratTampil || '-');
            modalStok.textContent = 'Stok: ' + stok;
            modalDeskripsi.textContent = card.dataset.descTampil || 'Tidak ada deskripsi tambahan.';

            modalCartBtn.dataset.id = card.dataset.id || '';
            modalCartBtn.disabled = stok <= 0;
            modalCartBtn.textContent = stok <= 0 ? 'Stok Habis' : '+ Tambah ke Keranjang';

            detailModal.classList.add('show');
        }

        function tutupModal() {
            detailModal.classList.remove('show');
        }

        productGrid.addEventListener('click', (e) => {
            const detailBtn = e.target.closest('.btn-detail');
            if (detailBtn) {
                const card = detailBtn.closest('.product-card');
                if (card) bukaModal(card);
                return;
            }

            const cartBtn = e.target.closest('.btn-cart');
            if (cartBtn) {
                const card = cartBtn.closest('.product-card');
                if (card) tambahKeKeranjang(card.dataset.id);
            }
        });

        modalClose.addEventListener('click', tutupModal);
        detailModal.addEventListener('click', (e) => {
            if (e.target === detailModal) tutupModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') tutupModal();
        });

        modalCartBtn.addEventListener('click', () => {
            tambahKeKeranjang(modalCartBtn.dataset.id);
        });

        terapkanFilterDanUrutan();
    }

    // ==================================================
    // 2. LOGIKA HALAMAN KERANJANG (keranjang.php)
    // ==================================================
    const cartList = document.getElementById('cartList');
    if (cartList) {
        const cartLayout = document.getElementById('cartLayout');
        const cartEmpty = document.getElementById('cartEmpty');
        const summaryTotalItem = document.getElementById('summaryTotalItem');
        const summaryTotalBerat = document.getElementById('summaryTotalBerat');
        const summaryGrandTotal = document.getElementById('summaryGrandTotal');
        const btnClearCart = document.getElementById('btnClearCart');
        const btnCheckoutPlaceholder = document.getElementById('btnCheckoutPlaceholder');

        function perbaruiRingkasan(data) {
            updateBadgeKeranjang(data.total_items);
            if (summaryTotalItem) summaryTotalItem.textContent = (data.total_items || 0) + ' pcs';
            if (summaryTotalBerat) summaryTotalBerat.textContent = formatBerat(data.total_berat || 0);
            if (summaryGrandTotal) summaryGrandTotal.textContent = formatRupiah(data.grand_total || 0);

            if ((data.total_items || 0) <= 0) {
                cartLayout.classList.add('hidden');
                cartEmpty.classList.add('show');
            }
        }

        cartList.addEventListener('click', async (e) => {
            const btnPlus = e.target.closest('.btn-qty-plus');
            const btnMinus = e.target.closest('.btn-qty-minus');
            const btnHapus = e.target.closest('.btn-hapus-item');

            if (btnPlus || btnMinus) {
                const itemEl = e.target.closest('.cart-item');
                const productId = itemEl.dataset.id;
                const qtyEl = itemEl.querySelector('.qty-value');
                const subtotalEl = itemEl.querySelector('.item-subtotal');
                const qtySekarang = parseInt(qtyEl.textContent, 10) || 1;
                const qtyBaru = btnPlus ? qtySekarang + 1 : qtySekarang - 1;

                const data = await kirimAksiKeranjang({
                    action: 'update',
                    product_id: productId,
                    qty: qtyBaru
                });

                if (data.removed) {
                    itemEl.remove();
                    if (data.message) tampilkanToast(data.message);
                } else if (data.success) {
                    qtyEl.textContent = data.item_qty;
                    subtotalEl.textContent = formatRupiah(data.item_subtotal);
                } else if (data.message) {
                    tampilkanToast(data.message);
                }

                perbaruiRingkasan(data);
                return;
            }

            if (btnHapus) {
                const itemEl = e.target.closest('.cart-item');
                const productId = itemEl.dataset.id;

                const data = await kirimAksiKeranjang({
                    action: 'remove',
                    product_id: productId
                });

                if (data.success) {
                    itemEl.remove();
                    perbaruiRingkasan(data);
                    tampilkanToast(data.message);
                }
            }
        });

        if (btnClearCart) {
            btnClearCart.addEventListener('click', async () => {
                if (!confirm('Kosongkan semua produk di keranjang?')) return;

                const data = await kirimAksiKeranjang({ action: 'clear' });
                if (data.success) {
                    cartList.innerHTML = '';
                    perbaruiRingkasan(data);
                    tampilkanToast(data.message);
                }
            });
        }

        if (btnCheckoutPlaceholder) {
            btnCheckoutPlaceholder.addEventListener('click', () => {
                tampilkanToast('Fitur Login & Checkout kita pasang di Langkah 6 & 7!');
            });
        }
    }
});