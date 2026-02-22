<?php
include 'templates/layout_top.php';

// Security: Hanya Admin
if ($_SESSION['role'] !== 'admin') {
    echo "<script>window.location='dashboard.php';</script>";
    exit;
}

// Fetch Users
$users = $pdo->query("SELECT * FROM users ORDER BY role ASC, nama ASC")->fetchAll();
?>

<!-- HEADER -->
<div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-800">Manajemen Pengguna</h1>
        <p class="text-slate-500 text-sm">Kelola akun akses aplikasi (Admin, Gudang, Teknisi).</p>
    </div>
    <button onclick="openModal()"
        class="w-full md:w-auto bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-lg flex items-center justify-center gap-2 shadow-lg shadow-blue-200 transition active:scale-95">
        <i data-lucide="user-plus" class="w-5 h-5"></i> Tambah User
    </button>
</div>

<!-- TABEL USER -->
<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm whitespace-nowrap">
            <thead
                class="bg-slate-50 text-slate-600 border-b border-slate-100 uppercase text-xs font-bold tracking-wider">
                <tr>
                    <th class="px-6 py-4">Nama Lengkap</th>
                    <th class="px-6 py-4">Username</th>
                    <th class="px-6 py-4">Role / Jabatan</th>
                    <th class="px-6 py-4">Terdaftar</th>
                    <th class="px-6 py-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($users as $u): ?>
                    <tr class="hover:bg-slate-50 transition">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div
                                    class="w-8 h-8 rounded-full bg-slate-200 flex items-center justify-center text-slate-600 font-bold text-xs">
                                    <?= substr($u['nama'], 0, 1) ?>
                                </div>
                                <span class="font-bold text-slate-700">
                                    <?= $u['nama'] ?>
                                </span>
                            </div>
                        </td>
                        <td class="px-6 py-4 font-mono text-slate-500 text-xs">@
                            <?= $u['username'] ?>
                        </td>
                        <td class="px-6 py-4">
                            <?php
                            $badgeColor = match ($u['role']) {
                                'admin' => 'bg-purple-100 text-purple-700 border-purple-200',
                                'gudang' => 'bg-blue-100 text-blue-700 border-blue-200',
                                'teknisi' => 'bg-orange-100 text-orange-700 border-orange-200',
                                default => 'bg-slate-100 text-slate-600'
                            };
                            ?>
                            <span
                                class="<?= $badgeColor ?> border px-2 py-1 rounded-md text-xs font-bold uppercase tracking-wide">
                                <?= $u['role'] ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-slate-400 text-xs">
                            <?= date('d M Y', strtotime($u['created_at'])) ?>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex justify-center gap-2">
                                <button onclick='editUser(<?= json_encode($u) ?>)'
                                    class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Edit User">
                                    <i data-lucide="user-cog" class="w-4 h-4"></i>
                                </button>

                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                    <button onclick="confirmDelete('proses_user.php?hapus=<?= $u['id'] ?>')"
                                        class="p-2 text-red-500 hover:bg-red-50 rounded-lg transition" title="Hapus User">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                <?php else: ?>
                                    <span class="p-2 text-slate-300 cursor-not-allowed" title="Anda Sendiri"><i
                                            data-lucide="trash-2" class="w-4 h-4"></i></span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL FORM -->
<div id="modalForm" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity opacity-0" id="modalBackdrop"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-md opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                id="modalPanel">

                <div class="bg-white px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                    <div class="flex justify-between items-center mb-5 border-b border-slate-100 pb-3">
                        <h3 class="text-lg font-bold text-slate-800" id="modalTitle">Tambah User Baru</h3>
                        <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600">
                            <i data-lucide="x" class="w-6 h-6"></i>
                        </button>
                    </div>

                    <form action="proses_user.php" method="POST" id="formUser">
                        <input type="hidden" name="id_user" id="id_user">

                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap</label>
                            <input type="text" name="nama" id="nama" required
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                                placeholder="Contoh: Budi Santoso">
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Username (Login)</label>
                            <div class="relative">
                                <span class="absolute left-3 top-2 text-slate-400 text-sm">@</span>
                                <input type="text" name="username" id="username" required
                                    class="w-full pl-7 pr-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                                    placeholder="budi123">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Role / Jabatan</label>
                            <select name="role" id="role" required
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-500 outline-none">
                                <option value="admin">Admin (Akses Penuh)</option>
                                <option value="gudang">Gudang (Kelola Stok)</option>
                                <option value="teknisi">Teknisi (Hanya Request & Lihat)</option>
                            </select>
                        </div>

                        <div class="mb-6">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Password</label>
                            <input type="password" name="password" id="password"
                                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-blue-500 outline-none"
                                placeholder="******">
                            <p class="text-[10px] text-slate-400 mt-1" id="passwordHint">*Wajib diisi untuk user baru.
                            </p>
                        </div>

                        <div
                            class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 -mx-6 -mb-6 mt-6 rounded-b-xl border-t border-slate-100">
                            <button type="submit"
                                class="inline-flex w-full justify-center rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 sm:ml-3 sm:w-auto transition">Simpan
                                User</button>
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
    const form = document.getElementById('formUser');
    const passHint = document.getElementById('passwordHint');

    function openModal() {
        modal.classList.remove('hidden');
        setTimeout(() => {
            modalBackdrop.classList.remove('opacity-0');
            modalPanel.classList.remove('opacity-0', 'translate-y-4', 'sm:translate-y-0', 'sm:scale-95');
            modalPanel.classList.add('opacity-100', 'translate-y-0', 'sm:scale-100');
        }, 10);

        form.reset();
        document.getElementById('id_user').value = '';
        document.getElementById('modalTitle').innerText = 'Tambah User Baru';
        document.getElementById('password').required = true;
        passHint.innerText = '*Wajib diisi untuk user baru.';
        passHint.classList.remove('text-blue-500');
    }

    function closeModal() {
        modalBackdrop.classList.add('opacity-0');
        modalPanel.classList.remove('opacity-100', 'translate-y-0', 'sm:scale-100');
        modalPanel.classList.add('opacity-0', 'translate-y-4', 'sm:translate-y-0', 'sm:scale-95');
        setTimeout(() => { modal.classList.add('hidden'); }, 300);
    }

    function editUser(data) {
        openModal();
        document.getElementById('modalTitle').innerText = 'Edit User';
        document.getElementById('id_user').value = data.id;
        document.getElementById('nama').value = data.nama;
        document.getElementById('username').value = data.username;
        document.getElementById('role').value = data.role;

        // Password opsional saat edit
        document.getElementById('password').required = false;
        passHint.innerText = '*Kosongkan jika tidak ingin mengganti password.';
        passHint.classList.add('text-blue-500');
    }

    modalBackdrop.addEventListener('click', closeModal);
</script>

<?php include 'templates/layout_bottom.php'; ?>