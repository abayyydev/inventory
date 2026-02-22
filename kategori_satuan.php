<?php
include 'templates/layout_top.php';

// Fetch Data
$categories = $pdo->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll();
$units = $pdo->query("SELECT * FROM units ORDER BY id DESC")->fetchAll();
?>

<!-- HEADER -->
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-800">Master Atribut</h1>
    <p class="text-slate-500 text-sm">Kelola Kategori Barang dan Satuan Ukuran.</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">

    <!-- KOLOM KATEGORI -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 flex flex-col h-full">
        <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50 rounded-t-xl">
            <div class="flex items-center gap-2">
                <i data-lucide="tags" class="text-blue-600 w-5 h-5"></i>
                <h3 class="font-bold text-slate-700">Kategori Barang</h3>
            </div>
            <button onclick="openModal('kategori')"
                class="text-xs bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 rounded-lg font-bold transition flex items-center gap-1">
                <i data-lucide="plus" class="w-3 h-3"></i> Tambah
            </button>
        </div>
        <div class="flex-1 overflow-x-auto p-0">
            <table class="w-full text-left text-sm">
                <thead class="bg-white text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Nama Kategori</th>
                        <th class="px-5 py-3 font-semibold">Kode</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($categories as $c): ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-5 py-3 font-medium text-slate-700">
                                <?= $c['nama_kategori'] ?>
                            </td>
                            <td class="px-5 py-3"><span
                                    class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded text-xs font-mono">
                                    <?= $c['kode_kategori'] ?>
                                </span></td>
                            <td class="px-5 py-3 text-right">
                                <button onclick='editKategori(<?= json_encode($c) ?>)'
                                    class="text-blue-500 hover:text-blue-700 mr-2"><i data-lucide="edit-2"
                                        class="w-4 h-4"></i></button>
                                <button onclick="confirmDelete('proses_atribut.php?hapus=<?= $c['id'] ?>&tipe=kategori')"
                                    class="text-red-400 hover:text-red-600"><i data-lucide="trash-2"
                                        class="w-4 h-4"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($categories))
                        echo "<tr><td colspan='3' class='text-center py-4 text-slate-400 text-xs italic'>Belum ada kategori</td></tr>"; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- KOLOM SATUAN -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 flex flex-col h-full">
        <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50 rounded-t-xl">
            <div class="flex items-center gap-2">
                <i data-lucide="scale" class="text-emerald-600 w-5 h-5"></i>
                <h3 class="font-bold text-slate-700">Satuan Unit</h3>
            </div>
            <button onclick="openModal('satuan')"
                class="text-xs bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 rounded-lg font-bold transition flex items-center gap-1">
                <i data-lucide="plus" class="w-3 h-3"></i> Tambah
            </button>
        </div>
        <div class="flex-1 overflow-x-auto p-0">
            <table class="w-full text-left text-sm">
                <thead class="bg-white text-slate-500 border-b border-slate-100">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Nama Satuan</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($units as $u): ?>
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-5 py-3 font-medium text-slate-700">
                                <?= $u['nama_satuan'] ?>
                            </td>
                            <td class="px-5 py-3 text-right">
                                <button onclick='editSatuan(<?= json_encode($u) ?>)'
                                    class="text-blue-500 hover:text-blue-700 mr-2"><i data-lucide="edit-2"
                                        class="w-4 h-4"></i></button>
                                <button onclick="confirmDelete('proses_atribut.php?hapus=<?= $u['id'] ?>&tipe=satuan')"
                                    class="text-red-400 hover:text-red-600"><i data-lucide="trash-2"
                                        class="w-4 h-4"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($units))
                        echo "<tr><td colspan='2' class='text-center py-4 text-slate-400 text-xs italic'>Belum ada satuan</td></tr>"; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- SINGLE MODAL FOR BOTH -->
<div id="modalForm" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity opacity-0" id="modalBackdrop"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-center justify-center p-4 text-center">
            <div class="relative transform overflow-hidden rounded-xl bg-white text-left shadow-2xl transition-all w-full max-w-sm opacity-0 scale-95"
                id="modalPanel">

                <div class="bg-white px-4 pb-4 pt-5 sm:p-6">
                    <h3 class="text-lg font-bold text-slate-800 mb-4" id="modalTitle">Tambah Data</h3>

                    <form action="proses_atribut.php" method="POST" id="formAtribut">
                        <input type="hidden" name="tipe_atribut" id="tipe_atribut">
                        <input type="hidden" name="id_atribut" id="id_atribut">

                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1" id="labelNama">Nama</label>
                            <input type="text" name="nama" id="nama" required
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                        </div>

                        <div class="mb-4" id="fieldKode">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kode Singkatan</label>
                            <input type="text" name="kode" id="kode"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono focus:ring-2 focus:ring-blue-500 outline-none"
                                placeholder="Ex: FR">
                        </div>

                        <div class="flex gap-2 mt-6">
                            <button type="button" onclick="closeModal()"
                                class="flex-1 px-4 py-2 bg-slate-100 text-slate-600 rounded-lg text-sm font-bold hover:bg-slate-200 transition">Batal</button>
                            <button type="submit"
                                class="flex-1 px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-bold hover:bg-blue-700 transition shadow-lg shadow-blue-200">Simpan</button>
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
    const form = document.getElementById('formAtribut');

    function openModal(tipe) {
        // Setup Modal UI based on Type
        document.getElementById('tipe_atribut').value = tipe;
        document.getElementById('id_atribut').value = '';
        document.getElementById('nama').value = '';
        document.getElementById('kode').value = '';

        if (tipe === 'kategori') {
            document.getElementById('modalTitle').innerText = 'Tambah Kategori Barang';
            document.getElementById('labelNama').innerText = 'Nama Kategori';
            document.getElementById('fieldKode').style.display = 'block';
        } else {
            document.getElementById('modalTitle').innerText = 'Tambah Satuan Unit';
            document.getElementById('labelNama').innerText = 'Nama Satuan';
            document.getElementById('fieldKode').style.display = 'none'; // Satuan gak butuh kode
        }

        // Show Animation
        modal.classList.remove('hidden');
        setTimeout(() => {
            modalBackdrop.classList.remove('opacity-0');
            modalPanel.classList.remove('opacity-0', 'scale-95');
            modalPanel.classList.add('opacity-100', 'scale-100');
        }, 10);
        document.getElementById('nama').focus();
    }

    function closeModal() {
        modalBackdrop.classList.add('opacity-0');
        modalPanel.classList.remove('opacity-100', 'scale-100');
        modalPanel.classList.add('opacity-0', 'scale-95');
        setTimeout(() => { modal.classList.add('hidden'); }, 300);
    }

    function editKategori(data) {
        openModal('kategori');
        document.getElementById('modalTitle').innerText = 'Edit Kategori';
        document.getElementById('id_atribut').value = data.id;
        document.getElementById('nama').value = data.nama_kategori;
        document.getElementById('kode').value = data.kode_kategori;
    }

    function editSatuan(data) {
        openModal('satuan');
        document.getElementById('modalTitle').innerText = 'Edit Satuan';
        document.getElementById('id_atribut').value = data.id;
        document.getElementById('nama').value = data.nama_satuan;
    }

    modalBackdrop.addEventListener('click', closeModal);
</script>

<?php include 'templates/layout_bottom.php'; ?>