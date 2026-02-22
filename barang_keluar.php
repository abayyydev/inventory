<?php
include 'templates/layout_top.php';

// Ambil Riwayat Barang Keluar (SPK)
$sql = "SELECT k.*, p.nama_produk, p.kode_produk, u.nama_satuan, t.nama as nama_teknisi 
        FROM stock_out k
        LEFT JOIN products p ON k.product_id = p.id
        LEFT JOIN units u ON p.unit_id = u.id
        LEFT JOIN users t ON k.teknisi_id = t.id
        ORDER BY k.tanggal DESC, k.id DESC";
$history = $pdo->query($sql)->fetchAll();

// Ambil Data Produk (Hanya yang stoknya > 0)
$products = $pdo->query("SELECT id, kode_produk, nama_produk, stok, unit_id FROM products WHERE stok > 0 ORDER BY nama_produk ASC")->fetchAll();

// Ambil Data Teknisi (User dengan role 'teknisi' atau 'admin' jika merangkap)
$teknisi = $pdo->query("SELECT id, nama FROM users ORDER BY nama ASC")->fetchAll();
?>

<!-- HEADER -->
<div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Barang Keluar (SPK)</h1>
        <p class="text-slate-500 text-sm">Pemakaian sparepart & material oleh teknisi.</p>
    </div>
    <button onclick="openModal()"
        class="w-full md:w-auto bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg flex items-center justify-center gap-2 shadow-lg shadow-blue-200 transition active:scale-95">
        <i data-lucide="clipboard-list" class="w-5 h-5"></i> Buat SPK Baru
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
                    <th class="px-6 py-4">No. SPK</th>
                    <th class="px-6 py-4">Teknisi</th>
                    <th class="px-6 py-4">Barang</th>
                    <th class="px-6 py-4 text-right">Qty Keluar</th>
                    <th class="px-6 py-4">Ket</th>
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
                            <span class="bg-slate-100 text-slate-600 px-2 py-1 rounded text-xs font-mono font-bold">
                                <?= $row['no_spk'] ?>
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                <div
                                    class="w-6 h-6 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-[10px] font-bold">
                                    <?= substr($row['nama_teknisi'], 0, 1) ?>
                                </div>
                                <span class="text-slate-700 font-medium"><?= $row['nama_teknisi'] ?></span>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-bold text-slate-700"><?= $row['nama_produk'] ?></div>
                            <div class="text-xs text-slate-400"><?= $row['kode_produk'] ?></div>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <span class="font-bold text-red-500">-<?= floatval($row['qty']) ?></span>
                            <span class="text-xs text-slate-400"><?= $row['nama_satuan'] ?></span>
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-500 max-w-[150px] truncate">
                            <?= $row['keterangan'] ?: '-' ?>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex justify-center gap-2">
                                <button onclick='editData(<?= json_encode($row) ?>)'
                                    class="text-blue-500 hover:text-blue-700 p-2 rounded hover:bg-blue-50 transition"
                                    title="Edit">
                                    <i data-lucide="edit-3" class="w-4 h-4"></i>
                                </button>
                                <button onclick="confirmDelete('proses_keluar.php?hapus=<?= $row['id'] ?>')"
                                    class="text-red-400 hover:text-red-600 p-2 rounded hover:bg-red-50 transition"
                                    title="Batal/Hapus">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (count($history) == 0): ?>
                    <tr>
                        <td colspan="7" class="text-center py-10 text-slate-400">Belum ada data SPK / barang keluar.</td>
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
                        <h3 class="text-lg font-bold text-slate-800" id="modalTitle">Buat SPK Baru</h3>
                        <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600">
                            <i data-lucide="x" class="w-6 h-6"></i>
                        </button>
                    </div>

                    <form action="proses_keluar.php" method="POST" id="formKeluar">
                        <input type="hidden" name="id_transaksi" id="id_transaksi">

                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Nomor SPK</label>
                                <div class="relative">
                                    <input type="text" name="no_spk" id="no_spk" required
                                        class="w-full pl-3 pr-8 py-2 border border-slate-300 rounded-lg text-sm font-mono focus:ring-2 focus:ring-blue-500 outline-none uppercase"
                                        placeholder="SPK-...">
                                    <button type="button" onclick="generateSPK()"
                                        class="absolute right-2 top-2 text-slate-400 hover:text-blue-600"
                                        title="Generate Auto">
                                        <i data-lucide="refresh-cw" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal</label>
                                <input type="date" name="tanggal" id="tanggal" value="<?= date('Y-m-d') ?>" required
                                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Teknisi Penanggung Jawab</label>
                            <select name="teknisi_id" id="teknisi_id" required
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                                <option value="">-- Pilih Teknisi --</option>
                                <?php foreach ($teknisi as $t): ?>
                                    <option value="<?= $t['id'] ?>"><?= $t['nama'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Produk</label>
                            <select name="product_id" id="product_id" required onchange="cekStok()"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                                <option value="" data-stok="0">-- Pilih Produk --</option>
                                <?php foreach ($products as $p): ?>
                                    <option value="<?= $p['id'] ?>" data-stok="<?= $p['stok'] ?>">
                                        <?= $p['kode_produk'] ?> - <?= $p['nama_produk'] ?> (Sisa:
                                        <?= floatval($p['stok']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Qty Keluar</label>
                                <input type="number" step="0.01" name="qty" id="qty" required
                                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                                    placeholder="0">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Info Stok</label>
                                <input type="text" id="info_stok" disabled
                                    class="w-full px-3 py-2 border border-slate-200 bg-slate-100 rounded-lg text-sm text-slate-500"
                                    value="-">
                            </div>
                        </div>

                        <div class="mb-6">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Lokasi
                                Service</label>
                            <textarea name="keterangan" id="keterangan" rows="2"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                                placeholder="Contoh: Service AC di Rumah Pak Budi"></textarea>
                        </div>

                        <div
                            class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 -mx-6 -mb-6 mt-6 rounded-b-xl border-t border-slate-100">
                            <button type="submit"
                                class="inline-flex w-full justify-center rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 sm:ml-3 sm:w-auto transition">Proses
                                SPK</button>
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
    const form = document.getElementById('formKeluar');

    function openModal() {
        modal.classList.remove('hidden');
        setTimeout(() => {
            modalBackdrop.classList.remove('opacity-0');
            modalPanel.classList.remove('opacity-0', 'translate-y-4', 'sm:translate-y-0', 'sm:scale-95');
            modalPanel.classList.add('opacity-100', 'translate-y-0', 'sm:scale-100');
        }, 10);

        // Reset Form
        form.reset();
        document.getElementById('id_transaksi').value = '';
        document.getElementById('modalTitle').innerText = 'Buat SPK Baru';
        document.getElementById('tanggal').value = new Date().toISOString().split('T')[0];
        generateSPK(); // Auto generate nomor
    }

    function closeModal() {
        modalBackdrop.classList.add('opacity-0');
        modalPanel.classList.remove('opacity-100', 'translate-y-0', 'sm:scale-100');
        modalPanel.classList.add('opacity-0', 'translate-y-4', 'sm:translate-y-0', 'sm:scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300);
    }

    function editData(data) {
        openModal();
        document.getElementById('modalTitle').innerText = 'Edit SPK';

        document.getElementById('id_transaksi').value = data.id;
        document.getElementById('no_spk').value = data.no_spk;
        document.getElementById('tanggal').value = data.tanggal;
        document.getElementById('teknisi_id').value = data.teknisi_id;
        document.getElementById('product_id').value = data.product_id;
        document.getElementById('qty').value = data.qty;
        document.getElementById('keterangan').value = data.keterangan || '';

        cekStok(); // Update info stok
    }

    function cekStok() {
        const select = document.getElementById('product_id');
        const infoInput = document.getElementById('info_stok');
        const selectedOption = select.options[select.selectedIndex];
        const stok = selectedOption.getAttribute('data-stok');

        if (stok) {
            infoInput.value = 'Tersedia: ' + stok;
        } else {
            infoInput.value = '-';
        }
    }

    function generateSPK() {
        // Simple Random Generator untuk Demo
        // Di real app, sebaiknya ambil max number dari DB via AJAX
        const today = new Date();
        const year = today.getFullYear();
        const month = String(today.getMonth() + 1).padStart(2, '0');
        const random = Math.floor(1000 + Math.random() * 9000);

        const spk = `SPK-${year}/${month}/${random}`;
        document.getElementById('no_spk').value = spk;
    }

    modalBackdrop.addEventListener('click', closeModal);
</script>

<?php include 'templates/layout_bottom.php'; ?>