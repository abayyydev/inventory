<?php
include 'templates/layout_top.php';

// Fetch Data
$stmt = $pdo->query("SELECT p.*, c.nama_kategori, u.nama_satuan 
                     FROM products p 
                     LEFT JOIN categories c ON p.category_id = c.id 
                     LEFT JOIN units u ON p.unit_id = u.id 
                     ORDER BY p.id DESC");
$products = $stmt->fetchAll();

// Dropdown data hanya diambil jika user berhak input (Admin/Gudang)
$categories = [];
$units = [];
if ($_SESSION['role'] !== 'teknisi') {
    $categories = $pdo->query("SELECT * FROM categories")->fetchAll();
    $units = $pdo->query("SELECT * FROM units")->fetchAll();
}
?>

<!-- HEADER PAGE -->
<div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">
            <?= ($_SESSION['role'] === 'teknisi') ? 'Cek Stok Barang' : 'Data Produk Master' ?>
        </h1>
        <p class="text-slate-500 text-sm">
            <?= ($_SESSION['role'] === 'teknisi') ? 'Daftar stok sparepart yang tersedia di gudang.' : 'Database barang, sparepart, dan material.' ?>
        </p>
    </div>
    
    <!-- TOMBOL TAMBAH: HANYA ADMIN & GUDANG -->
    <?php if ($_SESSION['role'] !== 'teknisi'): ?>
        <button onclick="openModal()" class="w-full md:w-auto bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg flex items-center justify-center gap-2 shadow-lg shadow-blue-200 transition active:scale-95">
            <i data-lucide="plus-circle" class="w-5 h-5"></i> Tambah Produk
        </button>
    <?php endif; ?>
</div>

<!-- TABEL DATA -->
<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm whitespace-nowrap">
            <thead class="bg-slate-50 text-slate-600 border-b border-slate-100 uppercase text-xs font-bold tracking-wider">
                <tr>
                    <th class="px-6 py-4">Kode</th>
                    <th class="px-6 py-4">Nama Produk</th>
                    <th class="px-6 py-4">Kategori</th>
                    <th class="px-6 py-4 text-right">Stok</th>
                    
                    <!-- HPP: HANYA ADMIN -->
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <th class="px-6 py-4 text-right">HPP (Modal)</th>
                    <?php endif; ?>

                    <th class="px-6 py-4 text-right">Harga Jual</th>
                    
                    <!-- AKSI: HANYA ADMIN & GUDANG -->
                    <?php if ($_SESSION['role'] !== 'teknisi'): ?>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($products as $p): ?>
                    <tr class="hover:bg-slate-50 transition group">
                        <td class="px-6 py-4 font-mono text-xs font-bold text-slate-500 border-r border-transparent group-hover:border-slate-100">
                            <?= $p['kode_produk'] ?>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-medium text-slate-800"><?= $p['nama_produk'] ?></div>
                            <?php if ($p['stok'] <= $p['min_stok']): ?>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-red-600 bg-red-50 px-2 py-0.5 rounded-full mt-1 border border-red-100">
                                        <i data-lucide="alert-circle" class="w-3 h-3"></i> Stok Menipis
                                    </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-slate-600">
                            <span class="bg-slate-100 border border-slate-200 text-slate-600 px-2 py-1 rounded text-xs"><?= $p['nama_kategori'] ?></span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <span class="font-bold text-slate-700"><?= floatval($p['stok']) ?></span> 
                            <span class="text-slate-400 text-xs"><?= $p['nama_satuan'] ?></span>
                        </td>

                        <!-- HPP VALUE: HANYA ADMIN -->
                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <td class="px-6 py-4 text-right text-slate-500 font-mono text-xs">
                                <?= formatRupiah($p['hpp']) ?>
                            </td>
                        <?php endif; ?>

                        <td class="px-6 py-4 text-right font-bold text-emerald-600 font-mono text-xs">
                            <?= formatRupiah($p['harga_jual']) ?>
                        </td>
                    
                        <!-- AKSI BUTTONS: HANYA ADMIN & GUDANG -->
                        <?php if ($_SESSION['role'] !== 'teknisi'): ?>
                            <td class="px-6 py-4 text-center">
                                <div class="flex justify-center gap-2">
                                    <button onclick='editData(<?= json_encode($p) ?>)' class="p-2 text-blue-600 bg-blue-50 hover:bg-blue-100 rounded-lg transition" title="Edit">
                                        <i data-lucide="edit-3" class="w-4 h-4"></i>
                                    </button>
                                    <button onclick="confirmDelete('proses_produk.php?hapus=<?= $p['id'] ?>')" class="p-2 text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition" title="Hapus">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($products)): ?>
                        <tr><td colspan="8" class="text-center py-8 text-slate-400">Belum ada data produk.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form -->
<!-- (Hanya di-render untuk Admin/Gudang untuk menghemat resource dan keamanan) -->
<?php if ($_SESSION['role'] !== 'teknisi'): ?>
    <div id="modalForm" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity opacity-0" id="modalBackdrop"></div>
        <div class="fixed inset-0 z-10 overflow-y-auto">
            <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
                <div class="relative transform overflow-hidden rounded-xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-2xl opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" id="modalPanel">
                    <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                        <div class="flex justify-between items-center mb-5 border-b border-slate-100 pb-3">
                            <h3 class="text-lg font-bold leading-6 text-slate-800" id="modalTitle">Tambah Produk Baru</h3>
                            <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600 transition"><i data-lucide="x" class="w-6 h-6"></i></button>
                        </div>

                        <form action="proses_produk.php" method="POST" id="formProduk">
                            <input type="hidden" name="id_produk" id="id_produk">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Kode Produk <span class="text-red-500">*</span></label>
                                    <input type="text" name="kode_produk" id="kode_produk" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none" placeholder="Misal: FR-32">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Produk <span class="text-red-500">*</span></label>
                                    <input type="text" name="nama_produk" id="nama_produk" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Kategori</label>
                                    <select name="category_id" id="category_id" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                                        <option value="">-- Pilih Kategori --</option>
                                        <?php foreach ($categories as $c): ?>
                                                <option value="<?= $c['id'] ?>"><?= $c['nama_kategori'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Satuan</label>
                                    <select name="unit_id" id="unit_id" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                                        <option value="">-- Pilih Satuan --</option>
                                        <?php foreach ($units as $u): ?>
                                                <option value="<?= $u['id'] ?>"><?= $u['nama_satuan'] ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4 bg-slate-50 p-3 rounded-lg border border-slate-100">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">HPP (Modal)</label>
                                    <input type="number" name="hpp" id="hpp" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none" placeholder="0">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Harga Jual</label>
                                    <input type="number" name="harga_jual" id="harga_jual" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 outline-none" placeholder="0">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-2">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Min. Stok</label>
                                    <input type="number" name="min_stok" id="min_stok" value="5" required class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                                </div>
                                <div id="stok_awal_wrapper">
                                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Stok Awal</label>
                                    <input type="number" step="0.01" name="stok_awal" id="stok_awal" value="0" class="w-full px-3 py-2 border border-slate-300 bg-yellow-50 rounded-lg text-sm focus:ring-2 focus:ring-yellow-500 outline-none">
                                </div>
                            </div>

                            <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 -mx-6 -mb-6 mt-6 rounded-b-xl border-t border-slate-100">
                                <button type="submit" class="inline-flex w-full justify-center rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 sm:ml-3 sm:w-auto transition">Simpan Data</button>
                                <button type="button" onclick="closeModal()" class="mt-3 inline-flex w-full justify-center rounded-lg bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto transition">Batal</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // JS Logic untuk Modal (Sama seperti sebelumnya)
        const modal = document.getElementById('modalForm');
        const modalBackdrop = document.getElementById('modalBackdrop');
        const modalPanel = document.getElementById('modalPanel');
        const form = document.getElementById('formProduk');
        const stokWrapper = document.getElementById('stok_awal_wrapper');

        function openModal() {
            modal.classList.remove('hidden');
            setTimeout(() => {
                modalBackdrop.classList.remove('opacity-0');
                modalPanel.classList.remove('opacity-0', 'translate-y-4', 'sm:translate-y-0', 'sm:scale-95');
                modalPanel.classList.add('opacity-100', 'translate-y-0', 'sm:scale-100');
            }, 10);
            form.reset();
            document.getElementById('id_produk').value = '';
            document.getElementById('modalTitle').innerText = 'Tambah Produk Baru';
            stokWrapper.style.display = 'block'; 
        }

        function closeModal() {
            modalBackdrop.classList.add('opacity-0');
            modalPanel.classList.remove('opacity-100', 'translate-y-0', 'sm:scale-100');
            modalPanel.classList.add('opacity-0', 'translate-y-4', 'sm:translate-y-0', 'sm:scale-95');
            setTimeout(() => { modal.classList.add('hidden'); }, 300);
        }

        function editData(data) {
            openModal();
            document.getElementById('modalTitle').innerText = 'Edit Produk';
            document.getElementById('id_produk').value = data.id;
            document.getElementById('kode_produk').value = data.kode_produk;
            document.getElementById('nama_produk').value = data.nama_produk;
            document.getElementById('category_id').value = data.category_id;
            document.getElementById('unit_id').value = data.unit_id;
            document.getElementById('hpp').value = data.hpp;
            document.getElementById('harga_jual').value = data.harga_jual;
            document.getElementById('min_stok').value = data.min_stok;
            stokWrapper.style.display = 'none';
        }

        modalBackdrop.addEventListener('click', closeModal);
    </script>
<?php endif; ?>

<?php include 'templates/layout_bottom.php'; ?>