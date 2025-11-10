<?php
session_start();

// Cek login
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

require_once 'db_connect.php';

// Inisialisasi pesan
$success_message = '';
$error_message = '';

// **TAMBAH DATA PERBAIKAN**
if (isset($_POST['add_perbaikan'])) {
    $tanggal_masuk = $_POST['tanggal_masuk'];
    $plat_nomor = strtoupper(trim($_POST['plat_nomor']));
    $nama_pelanggan = trim($_POST['nama_pelanggan']);
    $alamat = trim($_POST['alamat']);
    $no_telepon = trim($_POST['no_telepon']);
    $jenis_mobil = trim($_POST['jenis_mobil']);
    $jenis_perbaikan = trim($_POST['jenis_perbaikan']);
    $biaya_perbaikan = floatval($_POST['biaya_perbaikan']);
    $status_perbaikan = $_POST['status_perbaikan'];
    $status_pembayaran = $_POST['status_pembayaran'];
    $jumlah_dp = floatval($_POST['jumlah_dp']);
    $tanggal_selesai = !empty($_POST['tanggal_selesai']) ? $_POST['tanggal_selesai'] : null;
    $keterangan = trim($_POST['keterangan']);

    try {
        $stmt = $pdo->prepare("INSERT INTO perbaikan (tanggal_masuk, plat_nomor, nama_pelanggan, alamat, no_telepon, jenis_mobil, jenis_perbaikan, biaya_perbaikan, status_perbaikan, status_pembayaran, jumlah_dp, tanggal_selesai, keterangan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$tanggal_masuk, $plat_nomor, $nama_pelanggan, $alamat, $no_telepon, $jenis_mobil, $jenis_perbaikan, $biaya_perbaikan, $status_perbaikan, $status_pembayaran, $jumlah_dp, $tanggal_selesai, $keterangan])) {
            $success_message = "Data perbaikan berhasil ditambahkan!";
        }
    } catch (PDOException $e) {
        $error_message = "Gagal menambahkan data: " . $e->getMessage();
    }
}

// **EDIT DATA PERBAIKAN**
if (isset($_POST['edit_perbaikan'])) {
    $id = intval($_POST['id']);
    $tanggal_masuk = $_POST['tanggal_masuk'];
    $plat_nomor = strtoupper(trim($_POST['plat_nomor']));
    $nama_pelanggan = trim($_POST['nama_pelanggan']);
    $alamat = trim($_POST['alamat']);
    $no_telepon = trim($_POST['no_telepon']);
    $jenis_mobil = trim($_POST['jenis_mobil']);
    $jenis_perbaikan = trim($_POST['jenis_perbaikan']);
    $biaya_perbaikan = floatval($_POST['biaya_perbaikan']);
    $status_perbaikan = $_POST['status_perbaikan'];
    $status_pembayaran = $_POST['status_pembayaran'];
    $jumlah_dp = floatval($_POST['jumlah_dp']);
    $tanggal_selesai = !empty($_POST['tanggal_selesai']) ? $_POST['tanggal_selesai'] : null;
    $keterangan = trim($_POST['keterangan']);

    try {
        $stmt = $pdo->prepare("UPDATE perbaikan SET tanggal_masuk=?, plat_nomor=?, nama_pelanggan=?, alamat=?, no_telepon=?, jenis_mobil=?, jenis_perbaikan=?, biaya_perbaikan=?, status_perbaikan=?, status_pembayaran=?, jumlah_dp=?, tanggal_selesai=?, keterangan=? WHERE id=?");
        
        if ($stmt->execute([$tanggal_masuk, $plat_nomor, $nama_pelanggan, $alamat, $no_telepon, $jenis_mobil, $jenis_perbaikan, $biaya_perbaikan, $status_perbaikan, $status_pembayaran, $jumlah_dp, $tanggal_selesai, $keterangan, $id])) {
            $success_message = "Data perbaikan berhasil diperbarui!";
        }
    } catch (PDOException $e) {
        $error_message = "Gagal memperbarui data: " . $e->getMessage();
    }
}

// **HAPUS DATA PERBAIKAN**
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']);
    try {
        $stmt = $pdo->prepare("DELETE FROM perbaikan WHERE id = ?");
        if ($stmt->execute([$id])) {
            $success_message = "Data perbaikan berhasil dihapus!";
        }
    } catch (PDOException $e) {
        $error_message = "Gagal menghapus data: " . $e->getMessage();
    }
}

// **EXPORT TO CSV**
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $filename = "ebs_understell_" . date('Y-m-d_His') . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    
    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM
    
    // Header
    fputcsv($output, ['ID', 'Tanggal Masuk', 'Plat Nomor', 'Nama Pelanggan', 'Alamat', 'No Telepon', 'Jenis Mobil', 'Jenis Perbaikan', 'Biaya Perbaikan', 'Status Perbaikan', 'Status Pembayaran', 'Jumlah DP', 'Tanggal Selesai', 'Keterangan']);
    
    // Data
    $stmt = $pdo->query("SELECT * FROM perbaikan ORDER BY tanggal_masuk DESC");
    while ($row = $stmt->fetch()) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
}

// **STATISTIK DASHBOARD**
try {
    // Total perbaikan
    $total_perbaikan = $pdo->query("SELECT COUNT(*) FROM perbaikan")->fetchColumn();
    
    // Total pendapatan (hanya yang lunas)
    $total_pendapatan = $pdo->query("SELECT SUM(biaya_perbaikan) FROM perbaikan WHERE status_pembayaran = 'Lunas'")->fetchColumn() ?: 0;
    
    // Total DP yang sudah masuk
    $total_dp = $pdo->query("SELECT SUM(jumlah_dp) FROM perbaikan WHERE status_pembayaran IN ('DP', 'Belum Lunas')")->fetchColumn() ?: 0;
    
    // Piutang (belum dibayar)
    $total_piutang = $pdo->query("SELECT SUM(biaya_perbaikan - jumlah_dp) FROM perbaikan WHERE status_pembayaran IN ('DP', 'Belum Lunas')")->fetchColumn() ?: 0;
    
    // Perbaikan selesai
    $perbaikan_selesai = $pdo->query("SELECT COUNT(*) FROM perbaikan WHERE status_perbaikan = 'Selesai'")->fetchColumn();
    
    // Perbaikan dalam proses
    $perbaikan_proses = $pdo->query("SELECT COUNT(*) FROM perbaikan WHERE status_perbaikan IN ('Belum Dikerjakan', 'Sedang Dikerjakan')")->fetchColumn();
    
    // Pembayaran belum lunas
    $belum_lunas = $pdo->query("SELECT COUNT(*) FROM perbaikan WHERE status_pembayaran IN ('Belum Lunas', 'DP')")->fetchColumn();
    
    // Statistik bulan ini
    $bulan_ini = date('Y-m');
    $perbaikan_bulan_ini = $pdo->query("SELECT COUNT(*) FROM perbaikan WHERE DATE_FORMAT(tanggal_masuk, '%Y-%m') = '$bulan_ini'")->fetchColumn();
    $pendapatan_bulan_ini = $pdo->query("SELECT SUM(biaya_perbaikan) FROM perbaikan WHERE DATE_FORMAT(tanggal_masuk, '%Y-%m') = '$bulan_ini' AND status_pembayaran = 'Lunas'")->fetchColumn() ?: 0;
    
} catch (PDOException $e) {
    $error_message = "Gagal mengambil statistik: " . $e->getMessage();
}

// **PENCARIAN & FILTER**
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_status_perbaikan = isset($_GET['filter_status_perbaikan']) ? $_GET['filter_status_perbaikan'] : '';
$filter_status_pembayaran = isset($_GET['filter_status_pembayaran']) ? $_GET['filter_status_pembayaran'] : '';
$filter_tanggal_dari = isset($_GET['filter_tanggal_dari']) ? $_GET['filter_tanggal_dari'] : '';
$filter_tanggal_sampai = isset($_GET['filter_tanggal_sampai']) ? $_GET['filter_tanggal_sampai'] : '';

// **PAGINATION**
$items_per_page = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $items_per_page;

// Build query
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(plat_nomor LIKE ? OR nama_pelanggan LIKE ? OR no_telepon LIKE ? OR jenis_mobil LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

if (!empty($filter_status_perbaikan)) {
    $where_conditions[] = "status_perbaikan = ?";
    $params[] = $filter_status_perbaikan;
}

if (!empty($filter_status_pembayaran)) {
    $where_conditions[] = "status_pembayaran = ?";
    $params[] = $filter_status_pembayaran;
}

if (!empty($filter_tanggal_dari)) {
    $where_conditions[] = "tanggal_masuk >= ?";
    $params[] = $filter_tanggal_dari;
}

if (!empty($filter_tanggal_sampai)) {
    $where_conditions[] = "tanggal_masuk <= ?";
    $params[] = $filter_tanggal_sampai;
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Count total
$count_query = "SELECT COUNT(*) FROM perbaikan $where_clause";
$stmt = $pdo->prepare($count_query);
$stmt->execute($params);
$total_items = $stmt->fetchColumn();
$total_pages = ceil($total_items / $items_per_page);

// Get data - FIXED: Gunakan query terpisah dengan binding yang benar
$query = "SELECT * FROM perbaikan $where_clause ORDER BY tanggal_masuk DESC, id DESC LIMIT $items_per_page OFFSET $offset";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$data_perbaikan = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - EBS UNDERSTELL</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .modal { display: none; }
        .modal.active { display: flex; }
        @media print {
            .no-print { display: none; }
            body { background: white; }
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navbar -->
    <nav class="bg-white shadow-lg sticky top-0 z-40 no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-4">
                    <div class="bg-blue-600 text-white p-2 rounded-lg">
                        <i class="fas fa-car-side text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-gray-800">EBS UNDERSTELL</h1>
                        <p class="text-xs text-gray-500">Sistem Manajemen Bengkel</p>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-gray-600">
                        <i class="fas fa-user-circle mr-2"></i><?php echo htmlspecialchars($_SESSION['admin_nama']); ?>
                    </span>
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                        <i class="fas fa-sign-out-alt mr-2"></i>Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- Alert Messages -->
        <?php if ($success_message): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg shadow-md no-print">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-2xl mr-3"></i>
                    <p class="font-medium"><?php echo $success_message; ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg shadow-md no-print">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-2xl mr-3"></i>
                    <p class="font-medium"><?php echo $error_message; ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Dashboard Stats -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium mb-1">Total Perbaikan</p>
                        <p class="text-3xl font-bold"><?php echo number_format($total_perbaikan); ?></p>
                        <p class="text-xs text-blue-100 mt-1">Bulan ini: <?php echo number_format($perbaikan_bulan_ini); ?></p>
                    </div>
                    <i class="fas fa-tools text-4xl opacity-80"></i>
                </div>
            </div>

            <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium mb-1">Pendapatan Lunas</p>
                        <p class="text-2xl font-bold">Rp <?php echo number_format($total_pendapatan, 0, ',', '.'); ?></p>
                        <p class="text-xs text-green-100 mt-1">Bulan ini: Rp <?php echo number_format($pendapatan_bulan_ini, 0, ',', '.'); ?></p>
                    </div>
                    <i class="fas fa-money-bill-wave text-4xl opacity-80"></i>
                </div>
            </div>

            <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 rounded-xl shadow-lg p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-yellow-100 text-sm font-medium mb-1">Total DP Masuk</p>
                        <p class="text-2xl font-bold">Rp <?php echo number_format($total_dp, 0, ',', '.'); ?></p>
                        <p class="text-xs text-yellow-100 mt-1">Dari <?php echo $belum_lunas; ?> transaksi</p>
                    </div>
                    <i class="fas fa-hand-holding-usd text-4xl opacity-80"></i>
                </div>
            </div>

            <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-xl shadow-lg p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100 text-sm font-medium mb-1">Total Piutang</p>
                        <p class="text-2xl font-bold">Rp <?php echo number_format($total_piutang, 0, ',', '.'); ?></p>
                        <p class="text-xs text-red-100 mt-1"><?php echo $belum_lunas; ?> belum lunas</p>
                    </div>
                    <i class="fas fa-exclamation-triangle text-4xl opacity-80"></i>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm font-medium mb-1">Perbaikan Selesai</p>
                        <p class="text-3xl font-bold text-green-600"><?php echo number_format($perbaikan_selesai); ?></p>
                    </div>
                    <div class="bg-green-100 p-3 rounded-full">
                        <i class="fas fa-check-circle text-2xl text-green-600"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm font-medium mb-1">Dalam Proses</p>
                        <p class="text-3xl font-bold text-orange-600"><?php echo number_format($perbaikan_proses); ?></p>
                    </div>
                    <div class="bg-orange-100 p-3 rounded-full">
                        <i class="fas fa-cog text-2xl text-orange-600"></i>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm font-medium mb-1">Tingkat Penyelesaian</p>
                        <p class="text-3xl font-bold text-blue-600">
                            <?php echo $total_perbaikan > 0 ? round(($perbaikan_selesai / $total_perbaikan) * 100) : 0; ?>%
                        </p>
                    </div>
                    <div class="bg-blue-100 p-3 rounded-full">
                        <i class="fas fa-chart-line text-2xl text-blue-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="mb-6 flex flex-wrap gap-3 no-print">
            <button onclick="openModal('addModal')" class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-6 py-3 rounded-lg font-semibold shadow-lg transition-all transform hover:scale-105">
                <i class="fas fa-plus mr-2"></i>Tambah Data Perbaikan
            </button>
            <a href="?export=csv" class="bg-gradient-to-r from-green-600 to-green-700 hover:from-green-700 hover:to-green-800 text-white px-6 py-3 rounded-lg font-semibold shadow-lg transition-all transform hover:scale-105 inline-block">
                <i class="fas fa-file-excel mr-2"></i>Export ke Excel
            </a>
            <button onclick="window.print()" class="bg-gradient-to-r from-purple-600 to-purple-700 hover:from-purple-700 hover:to-purple-800 text-white px-6 py-3 rounded-lg font-semibold shadow-lg transition-all transform hover:scale-105">
                <i class="fas fa-print mr-2"></i>Print Laporan
            </button>
            <button onclick="openModal('piutangModal')" class="bg-gradient-to-r from-red-600 to-red-700 hover:from-red-700 hover:to-red-800 text-white px-6 py-3 rounded-lg font-semibold shadow-lg transition-all transform hover:scale-105">
                <i class="fas fa-file-invoice-dollar mr-2"></i>Daftar Piutang
            </button>
        </div>

        <!-- Search & Filter -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-6 no-print">
            <form method="GET" class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- Search -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-search mr-2 text-blue-600"></i>Pencarian
                        </label>
                        <input 
                            type="text" 
                            name="search" 
                            value="<?php echo htmlspecialchars($search); ?>"
                            placeholder="Plat nomor, nama, telepon, mobil..."
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        >
                    </div>

                    <!-- Filter Status Perbaikan -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-filter mr-2 text-blue-600"></i>Status Perbaikan
                        </label>
                        <select name="filter_status_perbaikan" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Semua Status</option>
                            <option value="Belum Dikerjakan" <?php echo $filter_status_perbaikan == 'Belum Dikerjakan' ? 'selected' : ''; ?>>Belum Dikerjakan</option>
                            <option value="Sedang Dikerjakan" <?php echo $filter_status_perbaikan == 'Sedang Dikerjakan' ? 'selected' : ''; ?>>Sedang Dikerjakan</option>
                            <option value="Selesai" <?php echo $filter_status_perbaikan == 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                        </select>
                    </div>

                    <!-- Filter Status Pembayaran -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-money-check-alt mr-2 text-blue-600"></i>Status Pembayaran
                        </label>
                        <select name="filter_status_pembayaran" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="">Semua Status</option>
                            <option value="Belum Lunas" <?php echo $filter_status_pembayaran == 'Belum Lunas' ? 'selected' : ''; ?>>Belum Lunas</option>
                            <option value="DP" <?php echo $filter_status_pembayaran == 'DP' ? 'selected' : ''; ?>>DP</option>
                            <option value="Lunas" <?php echo $filter_status_pembayaran == 'Lunas' ? 'selected' : ''; ?>>Lunas</option>
                        </select>
                    </div>

                    <!-- Filter Tanggal Dari -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-calendar mr-2 text-blue-600"></i>Tanggal Dari
                        </label>
                        <input 
                            type="date" 
                            name="filter_tanggal_dari" 
                            value="<?php echo htmlspecialchars($filter_tanggal_dari); ?>"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        >
                    </div>

                    <!-- Filter Tanggal Sampai -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-calendar mr-2 text-blue-600"></i>Tanggal Sampai
                        </label>
                        <input 
                            type="date" 
                            name="filter_tanggal_sampai" 
                            value="<?php echo htmlspecialchars($filter_tanggal_sampai); ?>"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                        >
                    </div>

                    <!-- Buttons -->
                    <div class="flex items-end space-x-2">
                        <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg font-medium transition-colors">
                            <i class="fas fa-search mr-2"></i>Cari
                        </button>
                        <a href="admin_dashboard.php" class="flex-1 bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg font-medium transition-colors text-center">
                            <i class="fas fa-redo mr-2"></i>Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Data Table -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-blue-600 to-blue-700 text-white">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">ID</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Tanggal</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Plat Nomor</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Nama Pelanggan</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Telepon</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Jenis Mobil</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Perbaikan</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Biaya</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Pembayaran</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Sisa</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (empty($data_perbaikan)): ?>
                            <tr>
                                <td colspan="12" class="px-4 py-8 text-center text-gray-500">
                                    <i class="fas fa-inbox text-4xl mb-2"></i>
                                    <p>Tidak ada data perbaikan</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($data_perbaikan as $row): ?>
                                <?php $sisa_bayar = $row['biaya_perbaikan'] - $row['jumlah_dp']; ?>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-4 py-3 text-sm"><?php echo $row['id']; ?></td>
                                    <td class="px-4 py-3 text-sm"><?php echo date('d/m/Y', strtotime($row['tanggal_masuk'])); ?></td>
                                    <td class="px-4 py-3">
                                        <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-semibold">
                                            <?php echo htmlspecialchars($row['plat_nomor']); ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm font-medium"><?php echo htmlspecialchars($row['nama_pelanggan']); ?></td>
                                    <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($row['no_telepon']); ?></td>
                                    <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($row['jenis_mobil']); ?></td>
                                    <td class="px-4 py-3 text-sm max-w-xs truncate" title="<?php echo htmlspecialchars($row['jenis_perbaikan']); ?>">
                                        <?php echo htmlspecialchars($row['jenis_perbaikan']); ?>
                                    </td>
                                    <td class="px-4 py-3 text-sm font-semibold">Rp <?php echo number_format($row['biaya_perbaikan'], 0, ',', '.'); ?></td>
                                    <td class="px-4 py-3">
                                        <?php
                                        $status_colors = [
                                            'Belum Dikerjakan' => 'bg-red-100 text-red-800',
                                            'Sedang Dikerjakan' => 'bg-yellow-100 text-yellow-800',
                                            'Selesai' => 'bg-green-100 text-green-800'
                                        ];
                                        $color = $status_colors[$row['status_perbaikan']] ?? 'bg-gray-100 text-gray-800';
                                        ?>
                                        <span class="<?php echo $color; ?> px-2 py-1 rounded text-xs font-semibold">
                                            <?php echo $row['status_perbaikan']; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <?php
                                        $payment_colors = [
                                            'Belum Lunas' => 'bg-red-100 text-red-800',
                                            'DP' => 'bg-yellow-100 text-yellow-800',
                                            'Lunas' => 'bg-green-100 text-green-800'
                                        ];
                                        $color = $payment_colors[$row['status_pembayaran']] ?? 'bg-gray-100 text-gray-800';
                                        ?>
                                        <span class="<?php echo $color; ?> px-2 py-1 rounded text-xs font-semibold">
                                            <?php echo $row['status_pembayaran']; ?>
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <?php if ($row['status_pembayaran'] != 'Lunas'): ?>
                                            <span class="text-red-600 font-semibold">Rp <?php echo number_format($sisa_bayar, 0, ',', '.'); ?></span>
                                        <?php else: ?>
                                            <span class="text-green-600 font-semibold">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-3 text-center no-print">
                                        <button onclick='openEditModal(<?php echo json_encode($row); ?>)' class="bg-yellow-500 hover:bg-yellow-600 text-white px-3 py-1 rounded text-xs font-medium mr-1 transition-colors">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button onclick="confirmDelete(<?php echo $row['id']; ?>)" class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded text-xs font-medium transition-colors">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="bg-gray-50 px-4 py-3 border-t border-gray-200 sm:px-6 no-print">
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-700">
                            Menampilkan <span class="font-medium"><?php echo $offset + 1; ?></span> sampai 
                            <span class="font-medium"><?php echo min($offset + $items_per_page, $total_items); ?></span> dari 
                            <span class="font-medium"><?php echo $total_items; ?></span> hasil
                        </div>
                        <div class="flex space-x-2">
                            <?php if ($page > 1): ?>
                                <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&filter_status_perbaikan=<?php echo urlencode($filter_status_perbaikan); ?>&filter_status_pembayaran=<?php echo urlencode($filter_status_pembayaran); ?>&filter_tanggal_dari=<?php echo urlencode($filter_tanggal_dari); ?>&filter_tanggal_sampai=<?php echo urlencode($filter_tanggal_sampai); ?>" 
                                   class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                                    <i class="fas fa-chevron-left mr-1"></i>Sebelumnya
                                </a>
                            <?php endif; ?>

                            <?php
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);
                            
                            for ($i = $start_page; $i <= $end_page; $i++):
                            ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&filter_status_perbaikan=<?php echo urlencode($filter_status_perbaikan); ?>&filter_status_pembayaran=<?php echo urlencode($filter_status_pembayaran); ?>&filter_tanggal_dari=<?php echo urlencode($filter_tanggal_dari); ?>&filter_tanggal_sampai=<?php echo urlencode($filter_tanggal_sampai); ?>" 
                                   class="<?php echo $i == $page ? 'bg-blue-600 text-white' : 'bg-white text-blue-600 hover:bg-blue-50'; ?> px-4 py-2 rounded-lg text-sm font-medium transition-colors border border-blue-600">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&filter_status_perbaikan=<?php echo urlencode($filter_status_perbaikan); ?>&filter_status_pembayaran=<?php echo urlencode($filter_status_pembayaran); ?>&filter_tanggal_dari=<?php echo urlencode($filter_tanggal_dari); ?>&filter_tanggal_sampai=<?php echo urlencode($filter_tanggal_sampai); ?>" 
                                   class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition-colors">
                                    Selanjutnya<i class="fas fa-chevron-right ml-1"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal Tambah Data -->
    <div id="addModal" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
            <div class="bg-gradient-to-r from-blue-600 to-blue-700 text-white px-6 py-4 rounded-t-2xl flex items-center justify-between">
                <h3 class="text-xl font-bold">
                    <i class="fas fa-plus-circle mr-2"></i>Tambah Data Perbaikan
                </h3>
                <button onclick="closeModal('addModal')" class="text-white hover:text-gray-200 transition-colors">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            <form method="POST" class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Tanggal Masuk -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-calendar text-blue-600 mr-2"></i>Tanggal Masuk
                        </label>
                        <input type="date" name="tanggal_masuk" required value="<?php echo date('Y-m-d'); ?>"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <!-- Plat Nomor -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-car text-blue-600 mr-2"></i>Plat Nomor
                        </label>
                        <input type="text" name="plat_nomor" required placeholder="B 1234 ABC"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent uppercase">
                    </div>

                    <!-- Nama Pelanggan -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-user text-blue-600 mr-2"></i>Nama Pelanggan
                        </label>
                        <input type="text" name="nama_pelanggan" required placeholder="Nama lengkap pelanggan"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <!-- No Telepon -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-phone text-blue-600 mr-2"></i>No Telepon
                        </label>
                        <input type="text" name="no_telepon" required placeholder="08xxxxxxxxxx"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <!-- Alamat -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-map-marker-alt text-blue-600 mr-2"></i>Alamat
                        </label>
                        <textarea name="alamat" required rows="2" placeholder="Alamat lengkap pelanggan"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                    </div>

                    <!-- Jenis Mobil -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-car-side text-blue-600 mr-2"></i>Jenis Mobil
                        </label>
                        <input type="text" name="jenis_mobil" placeholder="Toyota Avanza, Honda Jazz, dll"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <!-- Biaya Perbaikan -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-money-bill-wave text-blue-600 mr-2"></i>Biaya Perbaikan (Rp)
                        </label>
                        <input type="number" name="biaya_perbaikan" min="0" step="1000" placeholder="0"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <!-- Jenis Perbaikan -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-tools text-blue-600 mr-2"></i>Jenis Perbaikan
                        </label>
                        <textarea name="jenis_perbaikan" required rows="3" placeholder="Deskripsi perbaikan yang dilakukan"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                    </div>

                    <!-- Status Perbaikan -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-tasks text-blue-600 mr-2"></i>Status Perbaikan
                        </label>
                        <select name="status_perbaikan" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="Belum Dikerjakan">Belum Dikerjakan</option>
                            <option value="Sedang Dikerjakan">Sedang Dikerjakan</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </div>

                    <!-- Status Pembayaran -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-money-check-alt text-blue-600 mr-2"></i>Status Pembayaran
                        </label>
                        <select name="status_pembayaran" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="Belum Lunas">Belum Lunas</option>
                            <option value="DP">DP</option>
                            <option value="Lunas">Lunas</option>
                        </select>
                    </div>

                    <!-- Jumlah DP -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-hand-holding-usd text-blue-600 mr-2"></i>Jumlah DP (Rp)
                        </label>
                        <input type="number" name="jumlah_dp" min="0" step="1000" value="0" placeholder="0"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <!-- Tanggal Selesai -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-calendar-check text-blue-600 mr-2"></i>Tanggal Selesai (Opsional)
                        </label>
                        <input type="date" name="tanggal_selesai"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <!-- Keterangan -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-sticky-note text-blue-600 mr-2"></i>Keterangan (Opsional)
                        </label>
                        <textarea name="keterangan" rows="2" placeholder="Catatan tambahan"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                    </div>
                </div>

                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeModal('addModal')"
                            class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg font-medium transition-colors">
                        <i class="fas fa-times mr-2"></i>Batal
                    </button>
                    <button type="submit" name="add_perbaikan"
                            class="bg-gradient-to-r from-blue-600 to-blue-700 hover:from-blue-700 hover:to-blue-800 text-white px-6 py-2 rounded-lg font-medium transition-all transform hover:scale-105">
                        <i class="fas fa-save mr-2"></i>Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Data -->
    <div id="editModal" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
            <div class="bg-gradient-to-r from-yellow-500 to-yellow-600 text-white px-6 py-4 rounded-t-2xl flex items-center justify-between">
                <h3 class="text-xl font-bold">
                    <i class="fas fa-edit mr-2"></i>Edit Data Perbaikan
                </h3>
                <button onclick="closeModal('editModal')" class="text-white hover:text-gray-200 transition-colors">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            <form method="POST" class="p-6" id="editForm">
                <input type="hidden" name="id" id="edit_id">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Same fields as add modal but with edit_ prefix for IDs -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-calendar text-blue-600 mr-2"></i>Tanggal Masuk
                        </label>
                        <input type="date" name="tanggal_masuk" id="edit_tanggal_masuk" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-car text-blue-600 mr-2"></i>Plat Nomor
                        </label>
                        <input type="text" name="plat_nomor" id="edit_plat_nomor" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent uppercase">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-user text-blue-600 mr-2"></i>Nama Pelanggan
                        </label>
                        <input type="text" name="nama_pelanggan" id="edit_nama_pelanggan" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-phone text-blue-600 mr-2"></i>No Telepon
                        </label>
                        <input type="text" name="no_telepon" id="edit_no_telepon" required
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-map-marker-alt text-blue-600 mr-2"></i>Alamat
                        </label>
                        <textarea name="alamat" id="edit_alamat" required rows="2"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-car-side text-blue-600 mr-2"></i>Jenis Mobil
                        </label>
                        <input type="text" name="jenis_mobil" id="edit_jenis_mobil"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-money-bill-wave text-blue-600 mr-2"></i>Biaya Perbaikan (Rp)
                        </label>
                        <input type="number" name="biaya_perbaikan" id="edit_biaya_perbaikan" min="0" step="1000"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-tools text-blue-600 mr-2"></i>Jenis Perbaikan
                        </label>
                        <textarea name="jenis_perbaikan" id="edit_jenis_perbaikan" required rows="3"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-tasks text-blue-600 mr-2"></i>Status Perbaikan
                        </label>
                        <select name="status_perbaikan" id="edit_status_perbaikan" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="Belum Dikerjakan">Belum Dikerjakan</option>
                            <option value="Sedang Dikerjakan">Sedang Dikerjakan</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-money-check-alt text-blue-600 mr-2"></i>Status Pembayaran
                        </label>
                        <select name="status_pembayaran" id="edit_status_pembayaran" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                            <option value="Belum Lunas">Belum Lunas</option>
                            <option value="DP">DP</option>
                            <option value="Lunas">Lunas</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-hand-holding-usd text-blue-600 mr-2"></i>Jumlah DP (Rp)
                        </label>
                        <input type="number" name="jumlah_dp" id="edit_jumlah_dp" min="0" step="1000"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-calendar-check text-blue-600 mr-2"></i>Tanggal Selesai (Opsional)
                        </label>
                        <input type="date" name="tanggal_selesai" id="edit_tanggal_selesai"
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            <i class="fas fa-sticky-note text-blue-600 mr-2"></i>Keterangan (Opsional)
                        </label>
                        <textarea name="keterangan" id="edit_keterangan" rows="2"
                                  class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent"></textarea>
                    </div>
                </div>

                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="closeModal('editModal')"
                            class="bg-gray-500 hover:bg-gray-600 text-white px-6 py-2 rounded-lg font-medium transition-colors">
                        <i class="fas fa-times mr-2"></i>Batal
                    </button>
                    <button type="submit" name="edit_perbaikan"
                            class="bg-gradient-to-r from-yellow-500 to-yellow-600 hover:from-yellow-600 hover:to-yellow-700 text-white px-6 py-2 rounded-lg font-medium transition-all transform hover:scale-105">
                        <i class="fas fa-save mr-2"></i>Update Data
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Piutang -->
    <div id="piutangModal" class="modal fixed inset-0 bg-black bg-opacity-50 items-center justify-center z-50 p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-6xl w-full max-h-[90vh] overflow-y-auto">
            <div class="bg-gradient-to-r from-red-600 to-red-700 text-white px-6 py-4 rounded-t-2xl flex items-center justify-between">
                <h3 class="text-xl font-bold">
                    <i class="fas fa-file-invoice-dollar mr-2"></i>Daftar Piutang Pelanggan
                </h3>
                <button onclick="closeModal('piutangModal')" class="text-white hover:text-gray-200 transition-colors">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            <div class="p-6">
                <?php
                try {
                    $piutang_query = $pdo->query("SELECT * FROM perbaikan WHERE status_pembayaran IN ('Belum Lunas', 'DP') ORDER BY tanggal_masuk DESC");
                    $data_piutang = $piutang_query->fetchAll();
                    $total_semua_piutang = 0;
                } catch (PDOException $e) {
                    $data_piutang = [];
                }
                ?>
                
                <?php if (empty($data_piutang)): ?>
                    <div class="text-center py-8 text-gray-500">
                        <i class="fas fa-check-circle text-6xl mb-4 text-green-500"></i>
                        <p class="text-xl font-semibold">Tidak ada piutang!</p>
                        <p class="text-sm">Semua pembayaran sudah lunas</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-100">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">No</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Tanggal</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Plat Nomor</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Nama</th>
                                    <th class="px-4 py-3 text-left text-xs font-semibold uppercase">Telepon</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase">Total Biaya</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase">DP</th>
                                    <th class="px-4 py-3 text-right text-xs font-semibold uppercase">Sisa Bayar</th>
                                    <th class="px-4 py-3 text-center text-xs font-semibold uppercase">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                <?php 
                                $no = 1;
                                foreach ($data_piutang as $piutang): 
                                    $sisa = $piutang['biaya_perbaikan'] - $piutang['jumlah_dp'];
                                    $total_semua_piutang += $sisa;
                                ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 text-sm"><?php echo $no++; ?></td>
                                        <td class="px-4 py-3 text-sm"><?php echo date('d/m/Y', strtotime($piutang['tanggal_masuk'])); ?></td>
                                        <td class="px-4 py-3">
                                            <span class="bg-blue-100 text-blue-800 px-2 py-1 rounded text-xs font-semibold">
                                                <?php echo htmlspecialchars($piutang['plat_nomor']); ?>
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-sm font-medium"><?php echo htmlspecialchars($piutang['nama_pelanggan']); ?></td>
                                        <td class="px-4 py-3 text-sm"><?php echo htmlspecialchars($piutang['no_telepon']); ?></td>
                                        <td class="px-4 py-3 text-sm text-right font-semibold">Rp <?php echo number_format($piutang['biaya_perbaikan'], 0, ',', '.'); ?></td>
                                        <td class="px-4 py-3 text-sm text-right text-green-600">Rp <?php echo number_format($piutang['jumlah_dp'], 0, ',', '.'); ?></td>
                                        <td class="px-4 py-3 text-sm text-right font-bold text-red-600">Rp <?php echo number_format($sisa, 0, ',', '.'); ?></td>
                                        <td class="px-4 py-3 text-center">
                                            <span class="<?php echo $piutang['status_pembayaran'] == 'DP' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800'; ?> px-2 py-1 rounded text-xs font-semibold">
                                                <?php echo $piutang['status_pembayaran']; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="bg-gray-100 font-bold">
                                <tr>
                                    <td colspan="7" class="px-4 py-3 text-right">TOTAL PIUTANG:</td>
                                    <td class="px-4 py-3 text-right text-red-600 text-lg">Rp <?php echo number_format($total_semua_piutang, 0, ',', '.'); ?></td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                    
                    <div class="mt-6 flex justify-end">
                        <button onclick="printPiutang()" class="bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg font-medium transition-colors">
                            <i class="fas fa-print mr-2"></i>Print Daftar Piutang
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        function openEditModal(data) {
            document.getElementById('edit_id').value = data.id;
            document.getElementById('edit_tanggal_masuk').value = data.tanggal_masuk;
            document.getElementById('edit_plat_nomor').value = data.plat_nomor;
            document.getElementById('edit_nama_pelanggan').value = data.nama_pelanggan;
            document.getElementById('edit_alamat').value = data.alamat;
            document.getElementById('edit_no_telepon').value = data.no_telepon;
            document.getElementById('edit_jenis_mobil').value = data.jenis_mobil;
            document.getElementById('edit_jenis_perbaikan').value = data.jenis_perbaikan;
            document.getElementById('edit_biaya_perbaikan').value = data.biaya_perbaikan;
            document.getElementById('edit_status_perbaikan').value = data.status_perbaikan;
            document.getElementById('edit_status_pembayaran').value = data.status_pembayaran;
            document.getElementById('edit_jumlah_dp').value = data.jumlah_dp;
            document.getElementById('edit_tanggal_selesai').value = data.tanggal_selesai || '';
            document.getElementById('edit_keterangan').value = data.keterangan || '';
            
            openModal('editModal');
        }

        function confirmDelete(id) {
            if (confirm('Apakah Anda yakin ingin menghapus data perbaikan ini?')) {
                window.location.href = 'admin_dashboard.php?delete_id=' + id;
            }
        }

        function printPiutang() {
            const modalContent = document.querySelector('#piutangModal .overflow-x-auto').cloneNode(true);
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <!DOCTYPE html>
                <html>
                <head>
                    <title>Daftar Piutang - EBS UNDERSTELL</title>
                    <style>
                        body { font-family: Arial, sans-serif; padding: 20px; }
                        h1 { text-align: center; color: #1e40af; }
                        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #1e40af; color: white; }
                        .text-right { text-align: right; }
                        .text-center { text-align: center; }
                        tfoot { font-weight: bold; background-color: #f3f4f6; }
                    </style>
                </head>
                <body>
                    <h1>DAFTAR PIUTANG PELANGGAN</h1>
                    <h3>EBS UNDERSTELL</h3>
                    <p>Tanggal Cetak: ${new Date().toLocaleDateString('id-ID')}</p>
                    ${modalContent.innerHTML}
                </body>
                </html>
            `);
            printWindow.document.close();
            setTimeout(() => {
                printWindow.print();
                printWindow.close();
            }, 250);
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.bg-green-50, .bg-red-50');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>