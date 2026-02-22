<?php
require_once 'config.php';

// Cek Login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

function isRole($role)
{
    return $_SESSION['role'] === $role;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Inventory AC</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Icons (Lucide) -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>

<body class="bg-slate-50 font-sans text-slate-800">

    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside class="w-64 bg-slate-900 text-white hidden md:flex flex-col shadow-xl z-20">
            <div class="p-6 border-b border-slate-800 flex items-center gap-3">
                <div class="w-8 h-8 bg-blue-600 rounded flex items-center justify-center font-bold">AC</div>
                <span class="font-bold text-lg">CoolInv</span>
            </div>

            <nav class="flex-1 p-4 space-y-1 overflow-y-auto">
                <a href="dashboard.php"
                    class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 transition text-slate-300 hover:text-white">
                    <i data-lucide="layout-dashboard" class="w-5 h-5"></i> Dashboard
                </a>

                <!-- MASTER DATA -->
                <?php if (isRole('admin') || isRole('gudang')): ?>
                    <div class="pt-4 pb-2 px-4 text-xs font-bold text-slate-500 uppercase">Master Data</div>
                    <a href="produk.php"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 transition text-slate-300 hover:text-white">
                        <i data-lucide="package" class="w-5 h-5"></i> Data Produk
                    </a>
                    <a href="kategori_satuan.php"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 transition text-slate-300 hover:text-white">
                        <i data-lucide="tags" class="w-5 h-5"></i> Kategori & Satuan
                    </a>
                <?php endif; ?>

                <!-- INFO STOK (TEKNISI) -->
                <?php if (isRole('teknisi')): ?>
                    <div class="pt-4 pb-2 px-4 text-xs font-bold text-slate-500 uppercase">Info Stok</div>
                    <a href="produk.php"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 transition text-slate-300 hover:text-white">
                        <i data-lucide="search" class="w-5 h-5"></i> Cek Stok Barang
                    </a>
                <?php endif; ?>

                <div class="pt-4 pb-2 px-4 text-xs font-bold text-slate-500 uppercase">Transaksi</div>

                <?php if (isRole('admin') || isRole('gudang')): ?>
                    <a href="barang_masuk.php"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 transition text-slate-300 hover:text-white">
                        <i data-lucide="arrow-down-circle" class="w-5 h-5"></i> Barang Masuk
                    </a>
                <?php endif; ?>

                <a href="barang_keluar.php"
                    class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 transition text-slate-300 hover:text-white">
                    <i data-lucide="clipboard-list" class="w-5 h-5"></i> Barang Keluar (SPK)
                </a>

                <!-- SETTINGS (ADMIN ONLY) -->
                <?php if (isRole('admin')): ?>
                    <div class="pt-4 pb-2 px-4 text-xs font-bold text-slate-500 uppercase">Admin Area</div>
                    <a href="users.php"
                        class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-slate-800 transition text-slate-300 hover:text-white">
                        <i data-lucide="users" class="w-5 h-5"></i> Kelola User
                    </a>
                <?php endif; ?>
            </nav>

            <div class="p-4 border-t border-slate-800">
                <a href="logout.php"
                    class="flex items-center gap-3 px-4 py-2 text-red-400 hover:text-red-300 transition text-sm font-medium">
                    <i data-lucide="log-out" class="w-4 h-4"></i> Logout
                </a>
            </div>
        </aside>

        <div class="flex-1 flex flex-col h-screen overflow-hidden relative">
            <header class="bg-white h-16 shadow-sm flex items-center justify-between px-4 md:px-6 z-10 sticky top-0">
                <div class="flex items-center gap-3">
                    <button class="md:hidden p-2 text-slate-600 hover:bg-slate-100 rounded-lg">
                        <i data-lucide="menu" class="w-6 h-6"></i>
                    </button>
                    <div class="hidden md:flex items-center text-slate-500 text-sm">
                        <span class="mr-2">Hari ini:</span> <span
                            class="font-medium text-slate-700"><?= date('l, d F Y') ?></span>
                    </div>
                </div>

                <div class="relative">
                    <button id="profileButton"
                        class="flex items-center gap-3 hover:bg-slate-50 py-1.5 px-3 rounded-full transition border border-transparent hover:border-slate-200 focus:outline-none">
                        <div class="text-right hidden md:block leading-tight">
                            <p class="text-sm font-bold text-slate-700"><?= $_SESSION['nama'] ?? 'User' ?></p>
                            <p class="text-[10px] text-slate-400 font-medium uppercase tracking-wider">
                                <?= $_SESSION['role'] ?? 'Guest' ?></p>
                        </div>
                        <div
                            class="w-9 h-9 bg-blue-100 rounded-full overflow-hidden border-2 border-white shadow-sm ring-1 ring-slate-100">
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['nama'] ?? 'User') ?>&background=0D8ABC&color=fff&bold=true"
                                alt="Profile" class="w-full h-full object-cover">
                        </div>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-slate-400 hidden md:block"></i>
                    </button>
                    <div id="profileDropdown"
                        class="hidden absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-xl border border-slate-100 py-2 animate-in fade-in zoom-in duration-200 origin-top-right z-50">
                        <div class="px-4 py-3 border-b border-slate-50 mb-1 md:hidden">
                            <p class="text-sm font-bold text-slate-800"><?= $_SESSION['nama'] ?></p>
                            <p class="text-xs text-slate-500"><?= $_SESSION['role'] ?></p>
                        </div>
                        <a href="logout.php"
                            class="block px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 flex items-center gap-3 transition-colors">
                            <i data-lucide="log-out" class="w-4 h-4 text-red-400"></i> Keluar Aplikasi
                        </a>
                    </div>
                </div>
            </header>

            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const btn = document.getElementById('profileButton');
                    const menu = document.getElementById('profileDropdown');
                    btn.addEventListener('click', (e) => { e.stopPropagation(); menu.classList.toggle('hidden'); });
                    document.addEventListener('click', (e) => { if (!btn.contains(e.target) && !menu.contains(e.target)) menu.classList.add('hidden'); });
                });
            </script>

            <main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6">