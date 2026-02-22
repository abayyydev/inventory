<?php 
include 'templates/layout_top.php'; 

// --- 1. DATA RINGKASAN (STATS) ---

// Total Aset (Hanya query jika admin untuk efisiensi)
$total_aset = 0;
if ($_SESSION['role'] === 'admin') {
    $stmtAset = $pdo->query("SELECT SUM(stok * hpp) as total_aset FROM products");
    $total_aset = $stmtAset->fetchColumn() ?? 0;
}

// Total Item
$stmtItem = $pdo->query("SELECT COUNT(*) FROM products");
$total_item = $stmtItem->fetchColumn();

// Stok Menipis
$stmtLow = $pdo->query("SELECT COUNT(*) FROM products WHERE stok <= min_stok AND stok > 0");
$low_stock = $stmtLow->fetchColumn();

// Transaksi Bulan Ini
$bulan_ini = date('Y-m');
$stmtSpk = $pdo->prepare("SELECT COUNT(*) FROM stock_out WHERE DATE_FORMAT(tanggal, '%Y-%m') = ?");
$stmtSpk->execute([$bulan_ini]);
$spk_bulan_ini = $stmtSpk->fetchColumn();


// --- 2. DATA TIMELINE ---
$sqlTimeline = "
    (SELECT 'masuk' as tipe, s.tanggal, s.qty, p.nama_produk, u.nama_satuan, user.nama as user_name, s.created_at
     FROM stock_in s
     JOIN products p ON s.product_id = p.id
     LEFT JOIN units u ON p.unit_id = u.id
     LEFT JOIN users user ON s.user_id = user.id
     LIMIT 5)
    UNION ALL
    (SELECT 'keluar' as tipe, k.tanggal, k.qty, p.nama_produk, u.nama_satuan, user.nama as user_name, k.created_at
     FROM stock_out k
     JOIN products p ON k.product_id = p.id
     LEFT JOIN units u ON p.unit_id = u.id
     LEFT JOIN users user ON k.user_id = user.id
     LIMIT 5)
    ORDER BY created_at DESC
    LIMIT 6
";
$timeline = $pdo->query($sqlTimeline)->fetchAll();
?>

<!-- HEADER DASHBOARD -->
<div class="mb-8 flex justify-between items-end">
    <div>
        <h1 class="text-3xl font-bold text-slate-800 tracking-tight">Dashboard Overview</h1>
        <p class="text-slate-500 mt-1">Pantauan realtime stok inventory dan performa bisnis.</p>
    </div>
</div>

<!-- STATS CARDS GRID -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    
    <!-- Card 1: CONDITIONAL RENDERING -->
    <?php if($_SESSION['role'] === 'admin'): ?>
        <!-- TAMPILAN ADMIN: LIHAT DUIT (ASET) -->
        <div class="bg-gradient-to-br from-blue-600 to-blue-700 rounded-2xl p-6 text-white shadow-lg shadow-blue-200 relative overflow-hidden group">
            <div class="absolute right-0 top-0 opacity-10 transform translate-x-2 -translate-y-2 group-hover:scale-110 transition duration-500">
                <i data-lucide="wallet" class="w-32 h-32"></i>
            </div>
            <div class="relative z-10">
                <p class="text-blue-100 text-xs font-bold uppercase tracking-wider mb-1">Total Nilai Aset</p>
                <h3 class="text-2xl font-bold"><?= formatRupiah($total_aset) ?></h3>
                <p class="text-xs text-blue-200 mt-2 flex items-center gap-1">
                    <i data-lucide="trending-up" class="w-3 h-3"></i> Estimasi Modal
                </p>
            </div>
        </div>
    <?php else: ?>
        <!-- TAMPILAN GUDANG/TEKNISI: SAPAAN RAMAH -->
        <div class="bg-gradient-to-br from-indigo-500 to-purple-600 rounded-2xl p-6 text-white shadow-lg relative overflow-hidden">
            <div class="absolute right-0 top-0 opacity-10 transform translate-x-2 -translate-y-2">
                <i data-lucide="smile" class="w-32 h-32"></i>
            </div>
            <div class="relative z-10">
                <p class="text-indigo-100 text-xs font-bold uppercase tracking-wider mb-1">Halo, <?= $_SESSION['nama'] ?></p>
                <h3 class="text-xl font-bold">Selamat Bekerja!</h3>
                <p class="text-xs text-indigo-200 mt-2">Role: <?= ucfirst($_SESSION['role']) ?></p>
            </div>
        </div>
    <?php endif; ?>

    <!-- Card 2: Total Produk -->
    <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex items-center justify-between group hover:border-blue-400 transition">
        <div>
            <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">Varian Produk</p>
            <h3 class="text-2xl font-bold text-slate-800"><?= $total_item ?> <span class="text-sm font-normal text-slate-500">Item</span></h3>
            <!-- Link hanya aktif untuk Admin/Gudang -->
            <?php if($_SESSION['role'] !== 'teknisi'): ?>
                <a href="produk.php" class="text-xs text-blue-600 font-medium mt-2 inline-flex items-center gap-1 hover:underline">
                    Kelola <i data-lucide="arrow-right" class="w-3 h-3"></i>
                </a>
            <?php else: ?>
                <span class="text-xs text-slate-400 mt-2 block">Tersedia di Gudang</span>
            <?php endif; ?>
        </div>
        <div class="p-4 bg-blue-50 text-blue-600 rounded-xl">
            <i data-lucide="package" class="w-6 h-6"></i>
        </div>
    </div>

    <!-- Card 3: Stok Menipis -->
    <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex items-center justify-between group hover:border-red-400 transition">
        <div>
            <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">Perlu Restock</p>
            <h3 class="text-2xl font-bold text-slate-800"><?= $low_stock ?> <span class="text-sm font-normal text-slate-500">Item</span></h3>
            <p class="text-xs text-red-500 mt-2 font-medium">Stok Kritis</p>
        </div>
        <div class="p-4 bg-red-50 text-red-600 rounded-xl">
            <i data-lucide="alert-triangle" class="w-6 h-6"></i>
        </div>
    </div>

    <!-- Card 4: SPK Bulan Ini -->
    <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex items-center justify-between group hover:border-emerald-400 transition">
        <div>
            <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">SPK Bulan Ini</p>
            <h3 class="text-2xl font-bold text-slate-800"><?= $spk_bulan_ini ?> <span class="text-sm font-normal text-slate-500">Job</span></h3>
            <p class="text-xs text-emerald-600 mt-2 font-medium">Aktivitas Service</p>
        </div>
        <div class="p-4 bg-emerald-50 text-emerald-600 rounded-xl">
            <i data-lucide="clipboard-check" class="w-6 h-6"></i>
        </div>
    </div>
</div>

<!-- CONTENT SPLIT: TIMELINE & QUICK ACTION -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- TIMELINE (Sama seperti sebelumnya, semua role bisa lihat aktivitas) -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
            <div class="flex items-center justify-between mb-6">
                <h3 class="font-bold text-lg text-slate-800">Aktivitas Gudang Terkini</h3>
                <span class="text-xs font-medium text-slate-400 bg-slate-100 px-2 py-1 rounded">Realtime Log</span>
            </div>

            <div class="relative pl-4 border-l-2 border-slate-100 space-y-8">
                <?php foreach ($timeline as $log): ?>
                    <div class="relative">
                        <div class="absolute -left-[25px] top-0 bg-white border-4 <?= $log['tipe'] == 'masuk' ? 'border-emerald-100' : 'border-blue-100' ?> rounded-full p-1">
                            <div class="w-2 h-2 rounded-full <?= $log['tipe'] == 'masuk' ? 'bg-emerald-500' : 'bg-blue-500' ?>"></div>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-start gap-2">
                            <div>
                                <p class="text-sm font-bold text-slate-700">
                                    <?= $log['tipe'] == 'masuk' ? 'Barang Masuk' : 'Barang Keluar (SPK)' ?>
                                </p>
                                <p class="text-sm text-slate-500 mt-0.5">
                                    <?= $log['nama_produk'] ?> 
                                    <span class="font-medium <?= $log['tipe'] == 'masuk' ? 'text-emerald-600' : 'text-blue-600' ?>">
                                        (<?= $log['tipe'] == 'masuk' ? '+' : '-' ?><?= floatval($log['qty']) ?> <?= $log['nama_satuan'] ?>)
                                    </span>
                                </p>
                                <p class="text-xs text-slate-400 mt-1 flex items-center gap-1">
                                    <i data-lucide="user" class="w-3 h-3"></i> Oleh: <?= $log['user_name'] ?>
                                </p>
                            </div>
                            <div class="text-right">
                                <span class="text-xs font-mono text-slate-400 bg-slate-50 px-2 py-1 rounded border border-slate-100">
                                    <?= date('d M, H:i', strtotime($log['created_at'])) ?>
                                </span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (empty($timeline)): ?>
                    <div class="text-center py-8 text-slate-400 italic">Belum ada aktivitas.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- QUICK ACTIONS (Disesuaikan Role) -->
    <div class="space-y-6">
        <div class="bg-gradient-to-br from-slate-800 to-slate-900 rounded-2xl p-6 text-white shadow-xl">
            <h3 class="font-bold text-lg mb-4 flex items-center gap-2">
                <i data-lucide="zap" class="text-yellow-400 w-5 h-5"></i> Akses Cepat
            </h3>
            <div class="grid grid-cols-2 gap-3">
                <!-- INPUT STOK: ADMIN & GUDANG -->
                <?php if($_SESSION['role'] !== 'teknisi'): ?>
                <a href="barang_masuk.php" class="bg-white/10 hover:bg-white/20 p-3 rounded-xl flex flex-col items-center justify-center gap-2 transition border border-white/5">
                    <i data-lucide="download" class="w-6 h-6 text-emerald-400"></i>
                    <span class="text-xs font-medium">Input Stok</span>
                </a>
                <?php endif; ?>

                <!-- BUAT SPK: SEMUA -->
                <a href="barang_keluar.php" class="bg-white/10 hover:bg-white/20 p-3 rounded-xl flex flex-col items-center justify-center gap-2 transition border border-white/5">
                    <i data-lucide="clipboard-list" class="w-6 h-6 text-blue-400"></i>
                    <span class="text-xs font-medium">Buat SPK</span>
                </a>

                <!-- PRODUK BARU: ADMIN & GUDANG -->
                <?php if($_SESSION['role'] !== 'teknisi'): ?>
                <a href="produk.php" class="bg-white/10 hover:bg-white/20 p-3 rounded-xl flex flex-col items-center justify-center gap-2 transition border border-white/5">
                    <i data-lucide="plus-circle" class="w-6 h-6 text-purple-400"></i>
                    <span class="text-xs font-medium">Produk Baru</span>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'templates/layout_bottom.php'; ?>