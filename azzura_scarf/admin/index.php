<?php
require_once '../includes/config.php';
if (!isAdmin()) { flashMessage('danger','Akses ditolak.'); redirect('/login.php'); }
$db = getDB();
$pageTitle = 'Dashboard Admin';

// Stats
$totalOrders   = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalRevenue  = $db->query("SELECT SUM(total) FROM orders WHERE payment_status='paid'")->fetchColumn() ?? 0;
$totalProducts = $db->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn();
$totalUsers    = $db->query("SELECT COUNT(*) FROM users WHERE role='customer'")->fetchColumn();
$pendingOrders = $db->query("SELECT COUNT(*) FROM orders WHERE order_status='pending'")->fetchColumn();

// FIFO alerts: produk dengan stok menipis
$lowStockProducts = $db->query("SELECT id, name, stock FROM products WHERE status='active' AND stock > 0 AND stock <= 10 ORDER BY stock ASC LIMIT 5")->fetchAll();
$oldBatchAlert    = $db->query("
    SELECT p.name, sb.received_at, sb.quantity_remaining, p.id as product_id
    FROM stock_batches sb
    JOIN products p ON sb.product_id = p.id
    WHERE sb.quantity_remaining > 0
      AND sb.received_at <= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
    ORDER BY sb.received_at ASC LIMIT 3
")->fetchAll();

// Recent orders
$recentOrders = $db->query("SELECT o.*, u.name as user_name FROM orders o LEFT JOIN users u ON o.user_id=u.id ORDER BY o.created_at DESC LIMIT 8")->fetchAll();

// Top products
$topProducts = $db->query("SELECT p.name, p.image, SUM(oi.quantity) as sold, SUM(oi.subtotal) as revenue FROM order_items oi JOIN products p ON oi.product_id=p.id GROUP BY oi.product_id ORDER BY sold DESC LIMIT 5")->fetchAll();

// === GRAFIK PENJUALAN: 6 bulan terakhir ===
$salesChartData = $db->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') as bulan,
           DATE_FORMAT(created_at, '%b %Y') as label,
           COUNT(*) as jumlah_order,
           SUM(total) as total_revenue
    FROM orders
    WHERE payment_status = 'paid'
      AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY bulan ASC
")->fetchAll();

// Siapkan data untuk Chart.js
$chartLabels   = array_column($salesChartData, 'label');
$chartRevenue  = array_column($salesChartData, 'total_revenue');
$chartOrders   = array_column($salesChartData, 'jumlah_order');

// === NOTIFIKASI RETUR ===
// Cek apakah tabel returns sudah ada
$returTableExists = false;
try {
    $db->query("SELECT 1 FROM returns LIMIT 1");
    $returTableExists = true;
} catch (Exception $e) {
    $returTableExists = false;
}

$pendingReturns = [];
$totalReturns   = 0;
if ($returTableExists) {
    $pendingReturns = $db->query("
        SELECT r.*, o.order_number, u.name as customer_name
        FROM returns r
        LEFT JOIN orders o ON r.order_id = o.id
        LEFT JOIN users u ON r.user_id = u.id
        WHERE r.status = 'pending'
        ORDER BY r.created_at DESC
        LIMIT 5
    ")->fetchAll();
    $totalReturns = $db->query("SELECT COUNT(*) FROM returns WHERE status='pending'")->fetchColumn();
}

include 'admin-header.php';
?>

<div class="p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:0.25rem">Dashboard</h2>
            <p class="text-muted mb-0 small">Selamat datang, <?= sanitize($_SESSION['user_name']) ?>!</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="text-muted small me-2"><?= date('l, d F Y') ?></span>
            <a href="<?= APP_URL ?>" target="_blank"
               style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.45rem 1rem;background:var(--blush);color:var(--primary);border:1px solid var(--border);border-radius:8px;font-size:0.82rem;font-weight:600;text-decoration:none;transition:all 0.2s"
               onmouseover="this.style.background='var(--cream)'" onmouseout="this.style.background='var(--blush)'">
                <i class="bi bi-globe2" style="font-size:0.9rem"></i> Lihat Toko
            </a>
            <a href="<?= APP_URL ?>/logout.php"
               onclick="return confirm('Yakin ingin keluar dari panel admin?')"
               style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.45rem 1rem;background:transparent;color:#c0392b;border:1px solid rgba(192,57,43,0.3);border-radius:8px;font-size:0.82rem;font-weight:600;text-decoration:none;transition:all 0.2s"
               onmouseover="this.style.background='rgba(192,57,43,0.07)'" onmouseout="this.style.background='transparent'">
                <i class="bi bi-box-arrow-right" style="font-size:0.9rem"></i> Keluar
            </a>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-3 mb-4">
        <?php
        $stats = [
            ['bi-bag-check','Total Pesanan',$totalOrders,'#fde8ee','#c4637a', APP_URL.'/admin/orders.php'],
            ['bi-currency-dollar','Pendapatan',formatPrice($totalRevenue),'#fce4ec','#ad1457','#'],
            ['bi-box-seam','Produk Aktif',$totalProducts,'#fdf3e7','#c9a07a', APP_URL.'/admin/products.php'],
            ['bi-people','Pelanggan',$totalUsers,'#f3e5f5','#7b1fa2', APP_URL.'/admin/users.php'],
        ];
        foreach ($stats as $s):
        ?>
        <div class="col-6 col-lg-3">
            <a href="<?= $s[5] ?>" class="text-decoration-none">
                <div class="stat-card">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div class="stat-icon" style="background:<?= $s[3] ?>;color:<?= $s[4] ?>"><i class="bi <?= $s[0] ?>"></i></div>
                        <i class="bi bi-arrow-up-right text-muted" style="font-size:0.85rem"></i>
                    </div>
                    <div style="font-size:1.6rem;font-family:'Cormorant Garamond',serif;font-weight:700;color:var(--primary)"><?= $s[2] ?></div>
                    <div class="text-muted small"><?= $s[1] ?></div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($pendingOrders > 0): ?>
    <div class="alert mb-4" style="background:#fce4ec;border:1px solid var(--rose);border-radius:var(--radius)">
        <i class="bi bi-exclamation-triangle me-2" style="color:var(--rose)"></i>Ada <strong><?= $pendingOrders ?></strong> pesanan menunggu diproses.
        <a href="<?= APP_URL ?>/admin/orders.php?status=pending" class="alert-link ms-2">Proses sekarang →</a>
    </div>
    <?php endif; ?>

    <?php if ($totalReturns > 0): ?>
    <div class="alert mb-4 d-flex align-items-center gap-2" style="background:#fff0f5;border:2px solid var(--rose);border-radius:var(--radius)">
        <span style="background:var(--rose);color:white;width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-weight:700;font-size:0.85rem"><?= $totalReturns ?></span>
        <div class="flex-grow-1">
            <strong style="color:var(--rose)">🔄 Permintaan Retur Baru!</strong>
            <span class="text-muted ms-2" style="font-size:0.88rem">Ada <?= $totalReturns ?> permintaan retur menunggu persetujuan.</span>
            <?php foreach ($pendingReturns as $ret): ?>
            <div class="mt-1" style="font-size:0.82rem;color:var(--text-muted)">
                <i class="bi bi-dot"></i> <strong><?= sanitize($ret['customer_name'] ?? 'Pelanggan') ?></strong> — Order #<?= sanitize($ret['order_number']) ?>
            </div>
            <?php endforeach; ?>
        </div>
        <a href="<?= APP_URL ?>/admin/returns.php" class="btn btn-sm" style="background:var(--rose);color:white;white-space:nowrap">Kelola Retur →</a>
    </div>
    <?php endif; ?>

    <?php if (!empty($oldBatchAlert)): ?>
    <div class="alert mb-4 d-flex align-items-start gap-2" style="background:#fdf6ee;border:1px solid var(--accent);border-radius:var(--radius)">
        <i class="bi bi-layers me-1 mt-1" style="color:var(--accent)"></i>
        <div>
            <strong style="color:var(--primary)">⚠ Peringatan FIFO:</strong> Ada batch stok yang sudah masuk lebih dari 60 hari namun belum habis terpakai —
            <?php foreach ($oldBatchAlert as $ob): ?>
            <strong><?= sanitize($ob['name']) ?></strong> (<?= $ob['quantity_remaining'] ?> unit sejak <?= date('d/m/Y', strtotime($ob['received_at'])) ?>)<?= !end($oldBatchAlert) ? ', ' : '' ?>
            <?php endforeach; ?>.
            <a href="<?= APP_URL ?>/admin/stock.php" class="alert-link ms-1">Kelola Stok FIFO →</a>
        </div>
    </div>
    <?php endif; ?>

    <!-- Grafik Penjualan -->
    <div class="bg-white border rounded-3 p-4 mb-4" style="border-color:var(--border)!important">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h5 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Grafik Penjualan</h5>
                <p class="text-muted mb-0" style="font-size:0.82rem">Pendapatan & jumlah order 6 bulan terakhir</p>
            </div>
            <div class="d-flex gap-3" style="font-size:0.8rem">
                <span><span style="display:inline-block;width:12px;height:12px;background:var(--primary);border-radius:3px;margin-right:4px"></span>Pendapatan</span>
                <span><span style="display:inline-block;width:12px;height:12px;background:var(--accent);border-radius:3px;margin-right:4px"></span>Jumlah Order</span>
            </div>
        </div>
        <?php if (empty($salesChartData)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-bar-chart" style="font-size:3rem;opacity:0.3"></i>
            <p class="mt-2 mb-0">Belum ada data penjualan untuk ditampilkan.</p>
        </div>
        <?php else: ?>
        <div style="position:relative;height:280px">
            <canvas id="salesChart"></canvas>
        </div>
        <script>
        (function() {
            var labels   = <?= json_encode($chartLabels) ?>;
            var revenue  = <?= json_encode(array_map('floatval', $chartRevenue)) ?>;
            var orders   = <?= json_encode(array_map('intval', $chartOrders)) ?>;
            var rootStyle = getComputedStyle(document.documentElement);
            var pink  = '#C4637A';
            var gold  = '#C9A07A';
            var blush = '#FDE8EE';

            var ctx = document.getElementById('salesChart').getContext('2d');
            var chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Pendapatan (Rp)',
                            data: revenue,
                            backgroundColor: function(ctx) {
                                var gradient = ctx.chart.ctx.createLinearGradient(0, 0, 0, 280);
                                gradient.addColorStop(0, 'rgba(196,99,122,0.85)');
                                gradient.addColorStop(1, 'rgba(196,99,122,0.25)');
                                return gradient;
                            },
                            borderRadius: 8,
                            borderSkipped: false,
                            yAxisID: 'y',
                            order: 2
                        },
                        {
                            label: 'Jumlah Order',
                            data: orders,
                            type: 'line',
                            borderColor: gold,
                            backgroundColor: 'rgba(201,160,122,0.15)',
                            borderWidth: 2.5,
                            pointBackgroundColor: gold,
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointRadius: 5,
                            tension: 0.4,
                            fill: true,
                            yAxisID: 'y1',
                            order: 1
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#fff',
                            titleColor: '#2E1520',
                            bodyColor: '#8B5C6A',
                            borderColor: '#F0C5D0',
                            borderWidth: 1,
                            padding: 12,
                            callbacks: {
                                label: function(ctx) {
                                    if (ctx.datasetIndex === 0)
                                        return ' Rp ' + ctx.parsed.y.toLocaleString('id-ID');
                                    return ' ' + ctx.parsed.y + ' order';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            position: 'left',
                            grid: { color: 'rgba(240,197,208,0.4)' },
                            ticks: {
                                color: '#8B5C6A',
                                font: { size: 11 },
                                callback: function(v) {
                                    if (v >= 1000000) return 'Rp' + (v/1000000).toFixed(1) + 'jt';
                                    if (v >= 1000) return 'Rp' + (v/1000).toFixed(0) + 'rb';
                                    return 'Rp' + v;
                                }
                            }
                        },
                        y1: {
                            position: 'right',
                            grid: { display: false },
                            ticks: {
                                color: '#C9A07A',
                                font: { size: 11 },
                                stepSize: 1
                            }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { color: '#8B5C6A', font: { size: 11 } }
                        }
                    }
                }
            });
        })();
        </script>
        <?php endif; ?>
    </div>

    <div class="row g-4">
        <!-- Recent Orders -->
        <div class="col-lg-8">
            <div class="bg-white border rounded-3 p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Pesanan Terbaru</h5>
                    <a href="<?= APP_URL ?>/admin/orders.php" style="font-size:0.85rem;color:var(--accent)">Lihat Semua →</a>
                </div>
                <div class="table-responsive">
                    <table class="table" style="font-size:0.88rem">
                        <thead><tr style="color:var(--text-muted)">
                            <th class="fw-normal border-0">No. Pesanan</th>
                            <th class="fw-normal border-0">Pelanggan</th>
                            <th class="fw-normal border-0">Total</th>
                            <th class="fw-normal border-0">Status</th>
                            <th class="fw-normal border-0">Aksi</th>
                        </tr></thead>
                        <tbody>
                        <?php foreach ($recentOrders as $o): ?>
                        <tr>
                            <td class="py-2 border-0"><strong><?= $o['order_number'] ?></strong></td>
                            <td class="py-2 border-0"><?= sanitize($o['name']) ?></td>
                            <td class="py-2 border-0 fw-semibold"><?= formatPrice($o['total']) ?></td>
                            <td class="py-2 border-0"><span class="status-badge status-<?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
                            <td class="py-2 border-0"><a href="<?= APP_URL ?>/admin/order-edit.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Top Products -->
        <div class="col-lg-4">
            <div class="bg-white border rounded-3 p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Produk Terlaris</h5>
                </div>
                <?php foreach ($topProducts as $i => $tp): ?>
                <div class="d-flex align-items-center gap-3 mb-3 pb-3 <?= $i < count($topProducts)-1 ? 'border-bottom' : '' ?>">
                    <div style="width:32px;height:32px;background:var(--blush);border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.85rem;color:var(--secondary);flex-shrink:0"><?= $i+1 ?></div>
                    <img src="<?= getProductImage($tp['image']) ?>" style="width:44px;height:55px;object-fit:cover;border-radius:6px;background:var(--blush)" alt="">
                    <div class="flex-grow-1" style="min-width:0">
                        <div class="fw-semibold text-truncate" style="font-size:0.88rem;color:var(--primary)"><?= sanitize($tp['name']) ?></div>
                        <div class="text-muted" style="font-size:0.78rem"><?= $tp['sold'] ?> terjual</div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- ── Akuntansi Quick Widget ──────────────────────────────── -->
    <?php
    $accRevenue = 0; $accExpenses = 0; $accNetProfit = 0;
    try {
        $curPeriod = date('Y-m');
        $s1 = $db->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?"); $s1->execute([$curPeriod]); $accRevenue = (float)$s1->fetchColumn();
        $s2 = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')=?"); $s2->execute([$curPeriod]); $accExpenses = (float)$s2->fetchColumn();
        $accNetProfit = $accRevenue - $accExpenses;
    } catch(Exception $e) {}
    ?>
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="bg-white border rounded-3 p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">
                        <i class="bi bi-journal-richtext me-2" style="color:var(--accent)"></i>Ringkasan Keuangan <?= date('F Y') ?>
                    </h5>
                    <a href="<?= APP_URL ?>/admin/accounting.php" class="btn btn-sm" style="background:var(--blush);color:var(--primary);border:1px solid var(--border)">
                        Buka Akuntansi →
                    </a>
                </div>
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="p-3 rounded-3 text-center" style="background:#cfe2ff">
                            <div style="font-size:1.4rem;font-family:'Cormorant Garamond',serif;font-weight:700;color:#0a58ca"><?= formatPrice($accRevenue) ?></div>
                            <div class="text-muted small">Pendapatan</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded-3 text-center" style="background:#f8d7da">
                            <div style="font-size:1.4rem;font-family:'Cormorant Garamond',serif;font-weight:700;color:#842029"><?= formatPrice($accExpenses) ?></div>
                            <div class="text-muted small">Pengeluaran</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 rounded-3 text-center" style="background:<?= $accNetProfit>=0?'#d1e7dd':'#f8d7da' ?>">
                            <div style="font-size:1.4rem;font-family:'Cormorant Garamond',serif;font-weight:700;color:<?= $accNetProfit>=0?'#0a3622':'#842029' ?>"><?= formatPrice($accNetProfit) ?></div>
                            <div class="text-muted small">Laba Bersih (est.)</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<?php include 'admin-footer.php'; ?>
