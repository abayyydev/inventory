<?php
// Update path layout ke folder templates
include 'templates/layout_top.php';

// Ambil Riwayat Barang Masuk
$sql = "SELECT m.*, p.nama_produk, p.kode_produk, u.nama_satuan, user.nama as penanggung_jawab 
        FROM stock_in m
        LEFT JOIN products p ON m.product_id = p.id
        LEFT JOIN units u ON p.unit_id = u.id
        LEFT JOIN users user ON m.user_id = user.id
        ORDER BY m.tanggal DESC, m.id DESC";
$history = $pdo->query($sql)->fetchAll();

// Ambil Data Produk untuk Dropdown
$products = $pdo->query("SELECT id, kode_produk, nama_produk, unit_id, hpp FROM products ORDER BY nama_produk ASC")->fetchAll();
?>

<!-- HEADER -->
<div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Barang Masuk (Pembelian)</h1>
        <p class="text-slate-500 text-sm">Input stok baru dari supplier.</p>
    </div>
    <button onclick="openModal()"
        class="w-full md:w-auto bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-lg flex items-center justify-center gap-2 shadow-lg shadow-emerald-200 transition active:scale-95">
        <i data-lucide="download" class="w-5 h-5"></i> Input Barang Masuk
    </button>
</div>

<!-- TABEL RIWAYAT -->
<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm whitespace-nowrap">
            <thead
                class="bg-slate-50 text-slate-600 border-b border-slate-100 uppercase text-xs font-bold tracking-wider">
                <tr>
                    <th class="px-6 py-4">Tanggal</th>
                    <th class="px-6 py-4">Barang</th>
                    <th class="px-6 py-4">Supplier</th>
                    <th class="px-6 py-4 text-right">Qty Masuk</th>
                    <th class="px-6 py-4 text-right">Harga Beli</th>
                    <th class="px-6 py-4 text-right">Total</th>
                    <th class="px-6 py-4">Admin</th>
                    <th class="px-6 py-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($history as $row): ?>
                    <tr class="hover:bg-slate-50 transition">
                        <td class="px-6 py-4 text-slate-500 font-mono text-xs">
                            <?= date('d/m/Y', strtotime($row['tanggal'])) ?>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-bold text-slate-700"><?= $row['nama_produk'] ?></div>
                            <div class="text-xs text-slate-400"><?= $row['kode_produk'] ?></div>
                        </td>
                        <td class="px-6 py-4 text-slate-600">
                            <?= $row['supplier'] ?: '-' ?>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <span class="font-bold text-emerald-600">+<?= floatval($row['qty']) ?></span>
                            <span class="text-xs text-slate-400"><?= $row['nama_satuan'] ?></span>
                        </td>
                        <td class="px-6 py-4 text-right text-slate-500 text-xs font-mono">
                            <?= formatRupiah($row['harga_beli']) ?>
                        </td>
                        <td class="px-6 py-4 text-right font-bold text-slate-700 text-xs font-mono">
                            <?= formatRupiah($row['total_harga']) ?>
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-500">
                            <?= $row['penanggung_jawab'] ?>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex justify-center gap-2">
                                <!-- Tombol Edit -->
                                <button onclick='editData(<?= json_encode($row) ?>)'
                                    class="text-blue-500 hover:text-blue-700 p-2 rounded hover:bg-blue-50 transition"
                                    title="Edit Transaksi">
                                    <i data-lucide="edit-3" class="w-4 h-4"></i>
                                </button>
                                <!-- Tombol Hapus -->
                                <button onclick="confirmDelete('proses_masuk.php?hapus=<?= $row['id'] ?>')"
                                    class="text-red-400 hover:text-red-600 p-2 rounded hover:bg-red-50 transition"
                                    title="Batalkan Transaksi">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($history) == 0): ?>
                    <tr>
                        <td colspan="8" class="text-center py-10 text-slate-400">Belum ada riwayat barang masuk.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL FORM -->
<div id="modalForm" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity opacity-0" id="modalBackdrop"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                id="modalPanel">

                <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                    <div class="flex justify-between items-center mb-5 border-b border-slate-100 pb-3">
                        <h3 class="text-lg font-bold text-slate-800" id="modalTitle">Input Stok Masuk</h3>
                        <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600">
                            <i data-lucide="x" class="w-6 h-6"></i>
                        </button>
                    </div>

                    <form action="proses_masuk.php" method="POST" id="formMasuk">
                        <!-- Input Hidden ID Transaksi untuk Edit -->
                        <input type="hidden" name="id_transaksi" id="id_transaksi" value="">

                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal</label>
                                <input type="date" name="tanggal" id="tanggal" value="<?= date('Y-m-d') ?>" required
                                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Supplier (Opsional)</label>
                                <input type="text" name="supplier" id="supplier" placeholder="Toko..."
                                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Produk</label>
                            <select name="product_id" id="product_id" required onchange="updateHargaBeli()"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-emerald-500 outline-none">
                                <option value="" data-hpp="0">-- Pilih Produk --</option>
                                <?php foreach ($products as $p): ?>
                                    <option value="<?= $p['id'] ?>" data-hpp="<?= $p['hpp'] ?>">
                                        <?= $p['kode_produk'] ?> - <?= $p['nama_produk'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Qty Masuk</label>
                                <input type="number" step="0.01" name="qty" id="qty" required
                                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none"
                                    placeholder="0">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Harga Beli / Satuan</label>
                                <div class="relative">
                                    <span class="absolute left-3 top-2 text-slate-400 text-sm">Rp</span>
                                    <input type="number" name="harga_beli" id="harga_beli" required
                                        class="w-full pl-9 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none"
                                        placeholder="0">
                                </div>
                                <p class="text-[10px] text-slate-400 mt-1">*HPP Otomatis Terupdate</p>
                            </div>
                        </div>

                        <div class="mb-6">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan</label>
                            <textarea name="keterangan" id="keterangan" rows="2"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none"
                                placeholder="Catatan tambahan..."></textarea>
                        </div>

                        <div
                            class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 -mx-6 -mb-6 mt-6 rounded-b-xl border-t border-slate-100">
                            <button type="submit"
                                class="inline-flex w-full justify-center rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500 sm:ml-3 sm:w-auto transition">Simpan
                                Transaksi</button>
                            <button type="button" onclick="closeModal()"
                                class="mt-3 inline-flex w-full justify-center rounded-lg bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto transition">Batal</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const modal = document.getElementById('modalForm');
    const modalBackdrop = document.getElementById('modalBackdrop');
    const modalPanel = document.getElementById('modalPanel');
    const form = document.getElementById('formMasuk');

    function openModal() {
        modal.classList.remove('hidden');
        setTimeout(() => {
            modalBackdrop.classList.remove('opacity-0');
            modalPanel.classList.remove('opacity-0', 'translate-y-4', 'sm:translate-y-0', 'sm:scale-95');
            modalPanel.classList.add('opacity-100', 'translate-y-0', 'sm:scale-100');
        }, 10);

        // Reset Form untuk Input Baru
        form.reset();
        document.getElementById('id_transaksi').value = '';
        document.getElementById('modalTitle').innerText = 'Input Stok Masuk';
        document.getElementById('tanggal').value = new Date().toISOString().split('T')[0];
    }

    function closeModal() {
        modalBackdrop.classList.add('opacity-0');
        modalPanel.classList.remove('opacity-100', 'translate-y-0', 'sm:scale-100');
        modalPanel.classList.add('opacity-0', 'translate-y-4', 'sm:translate-y-0', 'sm:scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }

    // Fungsi Edit Data: Mengisi form dengan data yang diklik
    function editData(data) {
        openModal();
        document.getElementById('modalTitle').innerText = 'Edit Transaksi Masuk';

        document.getElementById('id_transaksi').value = data.id;
        document.getElementById('tanggal').value = data.tanggal;
        document.getElementById('supplier').value = data.supplier || '';
        document.getElementById('product_id').value = data.product_id;
        document.getElementById('qty').value = data.qty;
        document.getElementById('harga_beli').value = data.harga_beli;
        document.getElementById('keterangan').value = data.keterangan || '';
    }

    function updateHargaBeli() {
        const select = document.getElementById('product_id');
        const hargaInput = document.getElementById('harga_beli');
        const selectedOption = select.options[select.selectedIndex];
        const hpp = selectedOption.getAttribute('data-hpp');

        // Hanya update otomatis jika sedang input baru (id kosong)
        if (hpp && document.getElementById('id_transaksi').value === '') {
            hargaInput.value = hpp;
        }
    }

    // Close on backdrop
    modalBackdrop.addEventListener('click', closeModal);
</script>

<?php include 'templates/layout_bottom.php'; ?>