<?php
require_once '../includes/config.php';
if (!isAdmin()) { flashMessage('danger', 'Akses ditolak.'); redirect('/login.php'); }
$db = getDB();
$pageTitle = 'Akuntansi';

// ─── Inisialisasi tabel jika belum ada ────────────────────────────────────────
$db->exec("CREATE TABLE IF NOT EXISTS accounts (
    id INT AUTO_INCREMENT PRIMARY KEY, code VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(150) NOT NULL, type ENUM('asset','liability','equity','revenue','expense','cogs') NOT NULL,
    category VARCHAR(100), parent_id INT DEFAULT NULL, is_system TINYINT(1) DEFAULT 0,
    balance DECIMAL(15,2) DEFAULT 0, description TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type(type))");
$db->exec("CREATE TABLE IF NOT EXISTS journal_entries (
    id INT AUTO_INCREMENT PRIMARY KEY, entry_number VARCHAR(50) UNIQUE NOT NULL,
    entry_date DATE NOT NULL, reference_type ENUM('order','expense','return','manual','stock','cogs') DEFAULT 'manual',
    reference_id INT DEFAULT NULL, description TEXT NOT NULL,
    total_debit DECIMAL(15,2) DEFAULT 0, total_credit DECIMAL(15,2) DEFAULT 0,
    status ENUM('draft','posted') DEFAULT 'posted', created_by INT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date(entry_date))");
$db->exec("CREATE TABLE IF NOT EXISTS journal_lines (
    id INT AUTO_INCREMENT PRIMARY KEY, journal_id INT NOT NULL, account_id INT NOT NULL,
    description VARCHAR(255), debit DECIMAL(15,2) DEFAULT 0, credit DECIMAL(15,2) DEFAULT 0,
    FOREIGN KEY(journal_id) REFERENCES journal_entries(id) ON DELETE CASCADE,
    FOREIGN KEY(account_id) REFERENCES accounts(id))");
$db->exec("CREATE TABLE IF NOT EXISTS expenses (
    id INT AUTO_INCREMENT PRIMARY KEY, expense_number VARCHAR(50) UNIQUE NOT NULL,
    expense_date DATE NOT NULL, account_id INT, category VARCHAR(100) NOT NULL,
    description TEXT NOT NULL, amount DECIMAL(15,2) NOT NULL,
    payment_method ENUM('cash','transfer','other') DEFAULT 'cash',
    receipt VARCHAR(255), notes TEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(account_id) REFERENCES accounts(id) ON DELETE SET NULL, INDEX idx_date(expense_date))");

// Seed akun default jika kosong
if ($db->query("SELECT COUNT(*) FROM accounts")->fetchColumn() == 0) {
    $defaultAccounts = [
        ['1100','Kas & Bank','asset','Aset Lancar',1],
        ['1110','Kas Tunai','asset','Aset Lancar',1],
        ['1120','Rekening Bank','asset','Aset Lancar',1],
        ['1200','Piutang Usaha','asset','Aset Lancar',1],
        ['1300','Persediaan Barang','asset','Aset Lancar',1],
        ['2100','Hutang Usaha','liability','Hutang Lancar',1],
        ['3100','Modal Usaha','equity','Ekuitas',1],
        ['3200','Laba Ditahan','equity','Ekuitas',1],
        ['4100','Penjualan','revenue','Pendapatan Usaha',1],
        ['4200','Diskon Penjualan','revenue','Pengurang Pendapatan',1],
        ['4300','Pendapatan Ongkos Kirim','revenue','Pendapatan Usaha',1],
        ['5100','Harga Pokok Penjualan','cogs','HPP',1],
        ['6100','Biaya Operasional','expense','Operasional',1],
        ['6110','Biaya Kemasan & Packaging','expense','Operasional',0],
        ['6120','Biaya Iklan & Marketing','expense','Operasional',0],
        ['6130','Biaya Administrasi','expense','Operasional',0],
        ['6140','Biaya Listrik & Internet','expense','Operasional',0],
        ['6150','Biaya Gaji & Upah','expense','Operasional',0],
        ['6160','Biaya Sewa','expense','Operasional',0],
        ['6170','Biaya Lain-lain','expense','Operasional',0],
    ];
    $ins = $db->prepare("INSERT IGNORE INTO accounts(code,name,type,category,is_system) VALUES(?,?,?,?,?)");
    foreach ($defaultAccounts as $a) $ins->execute($a);
}

// ─── Periode filter ───────────────────────────────────────────────────────────
$period   = sanitize($_GET['period'] ?? date('Y-m'));
$pYear    = (int)substr($period, 0, 4);
$pMonth   = (int)substr($period, 5, 2);
$pStart   = "$pYear-" . str_pad($pMonth, 2, '0', STR_PAD_LEFT) . "-01";
$pEnd     = date('Y-m-t', strtotime($pStart));
$activeTab = sanitize($_GET['tab'] ?? 'overview');

// ─── POST handlers ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = sanitize($_POST['action'] ?? '');

    // Tambah jurnal manual
    if ($act === 'add_journal') {
        $date  = sanitize($_POST['entry_date'] ?? date('Y-m-d'));
        $desc  = sanitize($_POST['description'] ?? '');
        $lines = $_POST['lines'] ?? [];
        $debits = $_POST['debits'] ?? [];
        $credits= $_POST['credits'] ?? [];
        $lineDescs = $_POST['line_descs'] ?? [];
        $totalD = $totalC = 0;
        foreach ($lines as $i => $acid) {
            $d = (float)($debits[$i] ?? 0);
            $c = (float)($credits[$i] ?? 0);
            $totalD += $d; $totalC += $c;
        }
        if (abs($totalD - $totalC) < 0.01 && $totalD > 0) {
            $no = 'JRN-' . date('Ymd') . '-' . str_pad($db->query("SELECT COUNT(*)+1 FROM journal_entries WHERE DATE(created_at)=CURDATE()")->fetchColumn(), 3, '0', STR_PAD_LEFT);
            $db->prepare("INSERT INTO journal_entries(entry_number,entry_date,description,total_debit,total_credit,status,created_by) VALUES(?,?,?,?,?,'posted',?)")
               ->execute([$no, $date, $desc, $totalD, $totalC, $_SESSION['user_id']]);
            $jid = $db->lastInsertId();
            $insLine = $db->prepare("INSERT INTO journal_lines(journal_id,account_id,description,debit,credit) VALUES(?,?,?,?,?)");
            foreach ($lines as $i => $acid) {
                if (!$acid) continue;
                $d = (float)($debits[$i] ?? 0);
                $c = (float)($credits[$i] ?? 0);
                if ($d > 0 || $c > 0) $insLine->execute([$jid, $acid, sanitize($lineDescs[$i] ?? ''), $d, $c]);
            }
            // Update account balances
            foreach ($lines as $i => $acid) {
                if (!$acid) continue;
                $acc = $db->query("SELECT type FROM accounts WHERE id=$acid")->fetch();
                $d = (float)($debits[$i] ?? 0); $c = (float)($credits[$i] ?? 0);
                $normal_debit = in_array($acc['type'], ['asset','expense','cogs']);
                $delta = $normal_debit ? ($d - $c) : ($c - $d);
                $db->prepare("UPDATE accounts SET balance = balance + ? WHERE id=?")->execute([$delta, $acid]);
            }
            flashMessage('success', "Jurnal $no berhasil dicatat.");
        } else {
            flashMessage('danger', 'Total debit dan kredit harus seimbang dan lebih dari 0.');
        }
        redirect('/admin/accounting.php?tab=journal&period=' . $period);
    }

    // Tambah pengeluaran
    if ($act === 'add_expense') {
        $edate  = sanitize($_POST['expense_date'] ?? date('Y-m-d'));
        $cat    = sanitize($_POST['category'] ?? '');
        $desc   = sanitize($_POST['description'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);
        $method = sanitize($_POST['payment_method'] ?? 'cash');
        $notes  = sanitize($_POST['notes'] ?? '');
        $acid   = (int)($_POST['account_id'] ?? 0);
        if ($cat && $desc && $amount > 0) {
            $no = 'EXP-' . date('Ymd', strtotime($edate)) . '-' . str_pad($db->query("SELECT COUNT(*)+1 FROM expenses WHERE DATE(expense_date)='$edate'")->fetchColumn(), 3, '0', STR_PAD_LEFT);
            $db->prepare("INSERT INTO expenses(expense_number,expense_date,account_id,category,description,amount,payment_method,notes) VALUES(?,?,?,?,?,?,?,?)")
               ->execute([$no, $edate, $acid ?: null, $cat, $desc, $amount, $method, $notes]);
            $expId = $db->lastInsertId();
            // Auto jurnal: Debit Beban, Kredit Kas
            $cashAcc = $db->query("SELECT id FROM accounts WHERE code='1110'")->fetchColumn();
            $bebanAcc = $acid ?: $db->query("SELECT id FROM accounts WHERE code='6100'")->fetchColumn();
            if ($cashAcc && $bebanAcc) {
                $jno = 'JRN-' . date('Ymd') . '-AUTO-' . $expId;
                $db->prepare("INSERT INTO journal_entries(entry_number,entry_date,reference_type,reference_id,description,total_debit,total_credit,status,created_by) VALUES(?,?,?,?,?,?,?,'posted',?)")
                   ->execute([$jno, $edate, 'expense', $expId, "Beban: $desc", $amount, $amount, $_SESSION['user_id']]);
                $jid = $db->lastInsertId();
                $db->prepare("INSERT INTO journal_lines(journal_id,account_id,description,debit,credit) VALUES(?,?,?,?,?),(?,?,?,?,?)")
                   ->execute([$jid,$bebanAcc,$desc,$amount,0, $jid,$cashAcc,$desc,0,$amount]);
                $db->prepare("UPDATE accounts SET balance=balance+? WHERE id=?")->execute([$amount,$bebanAcc]);
                $db->prepare("UPDATE accounts SET balance=balance-? WHERE id=?")->execute([$amount,$cashAcc]);
            }
            flashMessage('success', "Pengeluaran $no dicatat dan jurnal otomatis dibuat.");
        } else {
            flashMessage('danger', 'Lengkapi semua field wajib.');
        }
        redirect('/admin/accounting.php?tab=expenses&period=' . $period);
    }

    // Tambah akun CoA
    if ($act === 'add_account') {
        $code = sanitize($_POST['code'] ?? '');
        $name = sanitize($_POST['name'] ?? '');
        $type = sanitize($_POST['type'] ?? '');
        $cat  = sanitize($_POST['category'] ?? '');
        $desc = sanitize($_POST['description'] ?? '');
        if ($code && $name && $type) {
            try {
                $db->prepare("INSERT INTO accounts(code,name,type,category,description) VALUES(?,?,?,?,?)")
                   ->execute([$code,$name,$type,$cat,$desc]);
                flashMessage('success', "Akun $code - $name ditambahkan.");
            } catch (Exception $e) { flashMessage('danger','Kode akun sudah digunakan.'); }
        }
        redirect('/admin/accounting.php?tab=coa&period=' . $period);
    }

    // Sinkronisasi jurnal dari orders (penjualan)
    if ($act === 'sync_orders') {
        $salesAcc = $db->query("SELECT id FROM accounts WHERE code='4100'")->fetchColumn();
        $kasAcc   = $db->query("SELECT id FROM accounts WHERE code='1120'")->fetchColumn();
        $discAcc  = $db->query("SELECT id FROM accounts WHERE code='4200'")->fetchColumn();
        $ongkirAcc= $db->query("SELECT id FROM accounts WHERE code='4300'")->fetchColumn();
        // Ambil orders yang sudah paid dan belum dijurnal
        $orders = $db->query("SELECT * FROM orders WHERE payment_status='paid' AND id NOT IN (SELECT reference_id FROM journal_entries WHERE reference_type='order' AND reference_id IS NOT NULL)")->fetchAll();
        $synced = 0;
        foreach ($orders as $o) {
            $jno = 'JRN-ORD-' . $o['order_number'];
            $total = (float)$o['total']; $disc = (float)$o['discount']; $ongkir = (float)$o['shipping_cost'];
            $grossRevenue = (float)$o['subtotal'];
            $db->prepare("INSERT IGNORE INTO journal_entries(entry_number,entry_date,reference_type,reference_id,description,total_debit,total_credit,status) VALUES(?,?,?,?,?,?,?,'posted')")
               ->execute([$jno, date('Y-m-d',strtotime($o['created_at'])), 'order', $o['id'], "Penjualan #{$o['order_number']}", $total, $total]);
            $jid = $db->lastInsertId();
            if (!$jid) continue;
            // Dr Kas, Cr Penjualan, Cr Ongkir, Dr Diskon
            $insL = $db->prepare("INSERT INTO journal_lines(journal_id,account_id,description,debit,credit) VALUES(?,?,?,?,?)");
            if ($kasAcc)   $insL->execute([$jid,$kasAcc,"Penerimaan #{$o['order_number']}",$total,0]);
            if ($salesAcc) $insL->execute([$jid,$salesAcc,"Penjualan barang",$disc,($grossRevenue-$disc)]);
            if ($ongkirAcc && $ongkir > 0) $insL->execute([$jid,$ongkirAcc,"Ongkos kirim",0,$ongkir]);
            $synced++;
        }
        flashMessage('success', "$synced transaksi penjualan berhasil disinkronkan ke jurnal.");
        redirect('/admin/accounting.php?tab=journal&period=' . $period);
    }
}

// ─── Data untuk semua tab ─────────────────────────────────────────────────────

// Pendapatan bulan ini (orders paid)
$revenue = (float)($db->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?")->execute([$period]) ? $db->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?")->execute([$period]) : 0);
$stRev = $db->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?");
$stRev->execute([$period]); $revenue = (float)$stRev->fetchColumn();

// Pengeluaran bulan ini
$stExp = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')=?");
$stExp->execute([$period]); $totalExpenses = (float)$stExp->fetchColumn();

// HPP bulan ini (dari stock_batches cost)
$stCogs = $db->prepare("SELECT COALESCE(SUM(oi.quantity * COALESCE(sb_avg.avg_cost,0)),0)
    FROM order_items oi
    JOIN orders o ON oi.order_id=o.id
    LEFT JOIN (SELECT product_id, AVG(cost_price) as avg_cost FROM stock_batches WHERE cost_price>0 GROUP BY product_id) sb_avg ON oi.product_id=sb_avg.product_id
    WHERE o.payment_status='paid' AND DATE_FORMAT(o.created_at,'%Y-%m')=?");
$stCogs->execute([$period]); $cogs = (float)$stCogs->fetchColumn();

$grossProfit  = $revenue - $cogs;
$netProfit    = $grossProfit - $totalExpenses;
$grossMargin  = $revenue > 0 ? round($grossProfit / $revenue * 100, 1) : 0;
$netMargin    = $revenue > 0 ? round($netProfit / $revenue * 100, 1) : 0;

// Total orders & items bulan ini
$stOrd = $db->prepare("SELECT COUNT(*) FROM orders WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?");
$stOrd->execute([$period]); $totalOrders = (int)$stOrd->fetchColumn();

// Grafik revenue 12 bulan terakhir
$chartRaw = $db->query("SELECT DATE_FORMAT(created_at,'%b') as lbl, DATE_FORMAT(created_at,'%Y-%m') as ym, COALESCE(SUM(total),0) as rev
    FROM orders WHERE payment_status='paid' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY ym ASC")->fetchAll();

// Grafik pengeluaran per kategori bulan ini
$expByCategory = $db->prepare("SELECT category, SUM(amount) as total FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')=? GROUP BY category ORDER BY total DESC");
$expByCategory->execute([$period]); $expByCategory = $expByCategory->fetchAll();

// Jurnal entries
$jWhere = "DATE_FORMAT(entry_date,'%Y-%m')=?";
$jParams = [$period];
$searchJ = sanitize($_GET['qj'] ?? '');
if ($searchJ) { $jWhere .= " AND (entry_number LIKE ? OR description LIKE ?)"; $jParams[] = "%$searchJ%"; $jParams[] = "%$searchJ%"; }
$stJ = $db->prepare("SELECT * FROM journal_entries WHERE $jWhere ORDER BY entry_date DESC, id DESC LIMIT 100");
$stJ->execute($jParams); $journals = $stJ->fetchAll();

// Pengeluaran
$eWhere = "DATE_FORMAT(expense_date,'%Y-%m')=?"; $eParams = [$period];
$searchE = sanitize($_GET['qe'] ?? '');
if ($searchE) { $eWhere .= " AND (expense_number LIKE ? OR description LIKE ? OR category LIKE ?)"; $eParams[] = "%$searchE%"; $eParams[] = "%$searchE%"; $eParams[] = "%$searchE%"; }
$stE = $db->prepare("SELECT e.*, a.name as account_name FROM expenses e LEFT JOIN accounts a ON e.account_id=a.id WHERE $eWhere ORDER BY expense_date DESC LIMIT 100");
$stE->execute($eParams); $expenses = $stE->fetchAll();

// Chart of Accounts
$coa = $db->query("SELECT * FROM accounts ORDER BY code ASC")->fetchAll();
$accounts = $coa; // for dropdowns

// Laporan L/R (P&L) per bulan — 12 bulan
$plMonths = $db->query("SELECT DATE_FORMAT(created_at,'%b %Y') as lbl, DATE_FORMAT(created_at,'%Y-%m') as ym,
    SUM(CASE WHEN payment_status='paid' THEN total ELSE 0 END) as revenue,
    COUNT(CASE WHEN payment_status='paid' THEN 1 END) as orders
    FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY ym ASC")->fetchAll();

// Neraca summary
$assetTotal   = (float)$db->query("SELECT COALESCE(SUM(balance),0) FROM accounts WHERE type='asset'")->fetchColumn();
$liabTotal    = (float)$db->query("SELECT COALESCE(SUM(balance),0) FROM accounts WHERE type='liability'")->fetchColumn();
$equityTotal  = (float)$db->query("SELECT COALESCE(SUM(balance),0) FROM accounts WHERE type='equity'")->fetchColumn();

// Pending orders (unsync)
$unsyncCount  = (int)$db->query("SELECT COUNT(*) FROM orders WHERE payment_status='paid' AND id NOT IN (SELECT reference_id FROM journal_entries WHERE reference_type='order' AND reference_id IS NOT NULL)")->fetchColumn();

// Generate months nav
$months = [];
for ($i = 11; $i >= 0; $i--) {
    $m = date('Y-m', strtotime("-$i months"));
    $months[] = ['value' => $m, 'label' => date('M Y', strtotime($m . '-01'))];
}

// ─── Arus Kas: Operasional, Investasi, Pendanaan ────────────────────────────────

// 1. Aktivitas Operasional
// Kas masuk: penjualan paid
$cfInSales = (float)$db->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?")->execute([$period]) ? 0 : 0;
$stCfInSales = $db->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?");
$stCfInSales->execute([$period]); $cfInSales = (float)$stCfInSales->fetchColumn();

// Kas keluar: pengeluaran operasional
$stCfOut = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')=? AND payment_method='cash'");
$stCfOut->execute([$period]); $cfOutCash = (float)$stCfOut->fetchColumn();
$stCfOutTf = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')=? AND payment_method='transfer'");
$stCfOutTf->execute([$period]); $cfOutTransfer = (float)$stCfOutTf->fetchColumn();
$cfOutOps = $cfOutCash + $cfOutTransfer;

// Net arus kas operasional
$cfNetOps = $cfInSales - $cfOutOps;

// 2. Per-kategori pengeluaran bulan ini (breakdown)
$stCfCat = $db->prepare("SELECT category, payment_method, SUM(amount) as total FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')=? GROUP BY category, payment_method ORDER BY total DESC");
$stCfCat->execute([$period]); $cfByCategory = $stCfCat->fetchAll();

// 3. Arus kas 12 bulan (trend)
$cfMonthly = $db->query("
    SELECT m.ym, m.lbl,
           COALESCE(s.rev,0)  as cash_in,
           COALESCE(e.exp,0)  as cash_out,
           COALESCE(s.rev,0) - COALESCE(e.exp,0) as net_cf
    FROM (
        SELECT DATE_FORMAT(d, '%Y-%m') as ym,
               DATE_FORMAT(d, '%b %Y') as lbl
        FROM (
            SELECT DATE_SUB(CURDATE(), INTERVAL n MONTH) as d
            FROM (SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION
                  SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION
                  SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11) nums
        ) months_sub
    ) m
    LEFT JOIN (
        SELECT DATE_FORMAT(created_at,'%Y-%m') as ym, SUM(total) as rev
        FROM orders WHERE payment_status='paid'
        GROUP BY DATE_FORMAT(created_at,'%Y-%m')
    ) s ON m.ym = s.ym
    LEFT JOIN (
        SELECT DATE_FORMAT(expense_date,'%Y-%m') as ym, SUM(amount) as exp
        FROM expenses GROUP BY DATE_FORMAT(expense_date,'%Y-%m')
    ) e ON m.ym = e.ym
    ORDER BY m.ym ASC
")->fetchAll();

// 4. Returns - refund_amount kolom opsional, cek dulu sebelum query
$cfReturns = 0;
try {
    $retCols = array_column($db->query("SHOW COLUMNS FROM returns")->fetchAll(), 'Field');
    if (in_array('refund_amount', $retCols)) {
        $stRet = $db->prepare("SELECT COALESCE(SUM(refund_amount),0) FROM returns WHERE DATE_FORMAT(created_at,'%Y-%m')=? AND status='completed'");
        $stRet->execute([$period]);
        $cfReturns = (float)$stRet->fetchColumn();
    }
} catch(Exception $e) { $cfReturns = 0; }

include 'admin-header.php';
?>

<style>
.acc-card      { background:#fff;border:1px solid var(--border);border-radius:14px;padding:1.5rem; }
.acc-kpi       { border-left:3px solid var(--accent); }
.acc-tab-nav   { display:flex;gap:0.5rem;flex-wrap:wrap;padding:0 1.5rem;border-bottom:1px solid var(--border);background:#fff; }
.acc-tab-btn   { border:none;background:none;padding:0.85rem 1.1rem;font-size:0.87rem;font-weight:500;color:var(--text-muted);cursor:pointer;border-bottom:2.5px solid transparent;transition:all .18s;white-space:nowrap; }
.acc-tab-btn:hover,.acc-tab-btn.active { color:var(--primary);border-bottom-color:var(--accent); }
.acc-badge     { display:inline-flex;align-items:center;justify-content:center;min-width:18px;height:18px;border-radius:9px;font-size:0.62rem;padding:0 4px;font-weight:700; }
.jrn-row       { cursor:pointer; }
.jrn-row:hover td { background:#fafaf8; }
.coa-type-asset     { color:#0a58ca; }
.coa-type-liability { color:#842029; }
.coa-type-equity    { color:#6f42c1; }
.coa-type-revenue   { color:#0a3622; }
.coa-type-expense,.coa-type-cogs { color:#856404; }
.profit-positive { color:#0a3622; }
.profit-negative { color:#842029; }
</style>

<div style="display:flex;flex-direction:column;height:100%">

    <!-- ── Header ──────────────────────────────────────────────────────────── -->
    <div class="px-4 py-3 bg-white border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h4 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">
                <i class="bi bi-journal-richtext me-2"></i>Modul Akuntansi
            </h4>
            <p class="text-muted small mb-0">Laporan keuangan, jurnal, dan pengeluaran operasional</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <!-- Period selector -->
            <form method="GET" class="d-flex align-items-center gap-2">
                <input type="hidden" name="tab" value="<?= $activeTab ?>">
                <select name="period" class="form-select form-select-sm" onchange="this.form.submit()" style="width:auto">
                    <?php foreach ($months as $m): ?>
                    <option value="<?= $m['value'] ?>" <?= $period===$m['value']?'selected':'' ?>><?= $m['label'] ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <?php if ($unsyncCount > 0): ?>
            <form method="POST">
                <input type="hidden" name="action" value="sync_orders">
                <input type="hidden" name="period" value="<?= $period ?>">
                <button type="submit" class="btn btn-sm" style="background:#fff3cd;color:#856404;border:1px solid #ffc107">
                    <i class="bi bi-arrow-repeat me-1"></i>Sinkron <?= $unsyncCount ?> Order
                </button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- ── Tabs ─────────────────────────────────────────────────────────────── -->
    <div class="acc-tab-nav sticky-top" style="top:57px;z-index:90">
        <?php
        $tabs = [
            ['overview',  'bi-bar-chart-fill', 'Ringkasan'],
            ['pl',        'bi-file-earmark-bar-graph', 'Laba Rugi'],
            ['cashflow',  'bi-water', 'Arus Kas'],
            ['journal',   'bi-journal-text', 'Jurnal Umum', count($journals)],
            ['expenses',  'bi-wallet2', 'Pengeluaran', count($expenses)],
            ['coa',       'bi-list-task', 'Bagan Akun', count($coa)],
            ['balance',   'bi-bank', 'Neraca'],
            ['export',    'bi-download', 'Export'],
        ];
        foreach ($tabs as $t): ?>
        <button class="acc-tab-btn <?= $activeTab===$t[0]?'active':'' ?>"
            onclick="setTab('<?= $t[0] ?>')">
            <i class="bi <?= $t[1] ?> me-1"></i><?= $t[2] ?>
            <?php if (!empty($t[3])): ?>
            <span class="acc-badge ms-1" style="background:var(--blush);color:var(--primary)"><?= $t[3] ?></span>
            <?php endif; ?>
        </button>
        <?php endforeach; ?>
    </div>

    <div class="p-4">

    <!-- ════════════════════════════════════════════════════════════════════════
         TAB: OVERVIEW / RINGKASAN
    ═══════════════════════════════════════════════════════════════════════════ -->
    <div id="tab-overview" class="tab-content-pane" style="display:<?= $activeTab==='overview'?'block':'none' ?>">

        <!-- KPI row -->
        <div class="row g-3 mb-4">
            <?php
            $kpis = [
                ['Pendapatan', formatPrice($revenue), 'bi-graph-up-arrow', '#cfe2ff','#0a58ca', ''],
                ['HPP', formatPrice($cogs), 'bi-box-seam', '#fff3cd','#856404', ''],
                ['Laba Kotor', formatPrice($grossProfit), 'bi-currency-dollar', $grossProfit>=0?'#d1e7dd':'#f8d7da', $grossProfit>=0?'#0a3622':'#842029', $grossMargin.'%'],
                ['Pengeluaran', formatPrice($totalExpenses), 'bi-wallet2', '#fdf0f0','#842029', ''],
                ['Laba Bersih', formatPrice($netProfit), 'bi-trophy', $netProfit>=0?'#d1e7dd':'#f8d7da', $netProfit>=0?'#145c2f':'#842029', $netMargin.'%'],
                ['Total Order', $totalOrders.' pesanan', 'bi-bag-check', '#e8d5f5','#6f42c1', ''],
            ];
            foreach ($kpis as $k): ?>
            <div class="col-6 col-xl-2 col-lg-4">
                <div class="acc-card acc-kpi h-100">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div style="width:34px;height:34px;background:<?= $k[3] ?>;border-radius:8px;display:flex;align-items:center;justify-content:center">
                            <i class="bi <?= $k[2] ?>" style="color:<?= $k[4] ?>"></i>
                        </div>
                        <?php if ($k[5]): ?><span style="font-size:0.75rem;background:var(--blush);color:var(--secondary);padding:2px 7px;border-radius:20px"><?= $k[5] ?></span><?php endif; ?>
                    </div>
                    <div style="font-size:1.15rem;font-family:'Cormorant Garamond',serif;font-weight:700;color:<?= $k[4] ?>"><?= $k[1] ?></div>
                    <div class="text-muted" style="font-size:0.78rem"><?= $k[0] ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Charts row -->
        <div class="row g-4 mb-4">
            <!-- Revenue 12 bulan -->
            <div class="col-lg-8">
                <div class="acc-card">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Tren Revenue 12 Bulan</h6>
                        <span class="text-muted small">Pesanan lunas (paid)</span>
                    </div>
                    <canvas id="revenueChart" height="110"></canvas>
                </div>
            </div>
            <!-- Pengeluaran per kategori -->
            <div class="col-lg-4">
                <div class="acc-card h-100">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.25rem">Pengeluaran Bulan Ini</h6>
                    <?php if (empty($expByCategory)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-wallet2 d-block mb-2" style="font-size:2rem;opacity:0.25"></i>
                        Belum ada pengeluaran
                    </div>
                    <?php else: ?>
                    <canvas id="expenseChart" height="200"></canvas>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Margin & quick stats -->
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="acc-card">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.25rem">Analisis Margin</h6>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">Gross Margin</span>
                            <span class="fw-semibold <?= $grossMargin>=0?'profit-positive':'profit-negative' ?>"><?= $grossMargin ?>%</span>
                        </div>
                        <div style="height:8px;background:#f0ede9;border-radius:4px">
                            <div style="height:8px;background:var(--primary);border-radius:4px;width:<?= min(100,abs($grossMargin)) ?>%"></div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted small">Net Margin</span>
                            <span class="fw-semibold <?= $netMargin>=0?'profit-positive':'profit-negative' ?>"><?= $netMargin ?>%</span>
                        </div>
                        <div style="height:8px;background:#f0ede9;border-radius:4px">
                            <div style="height:8px;background:<?= $netMargin>=0?'#5C8A72':'#842029' ?>;border-radius:4px;width:<?= min(100,abs($netMargin)) ?>%"></div>
                        </div>
                    </div>
                    <hr>
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="fw-bold" style="font-size:1.1rem;color:var(--primary)"><?= formatPrice($revenue) ?></div>
                            <div class="text-muted" style="font-size:0.75rem">Revenue</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold" style="font-size:1.1rem;color:#856404"><?= formatPrice($cogs) ?></div>
                            <div class="text-muted" style="font-size:0.75rem">HPP</div>
                        </div>
                        <div class="col-4">
                            <div class="fw-bold" style="font-size:1.1rem;color:<?= $netProfit>=0?'#0a3622':'#842029' ?>"><?= formatPrice($netProfit) ?></div>
                            <div class="text-muted" style="font-size:0.75rem">Net Profit</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="acc-card">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.25rem">Jurnal Terbaru</h6>
                    <?php foreach (array_slice($journals,0,5) as $j): ?>
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom" style="font-size:0.85rem">
                        <div>
                            <div class="fw-semibold" style="color:var(--primary)"><?= $j['entry_number'] ?></div>
                            <div class="text-muted" style="font-size:0.78rem"><?= sanitize(substr($j['description'],0,40)) ?>...</div>
                        </div>
                        <div class="text-end">
                            <div class="fw-semibold"><?= formatPrice($j['total_debit']) ?></div>
                            <div class="text-muted" style="font-size:0.72rem"><?= date('d/m/Y',strtotime($j['entry_date'])) ?></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($journals)): ?>
                    <div class="text-center text-muted py-3">Belum ada jurnal bulan ini</div>
                    <?php endif; ?>
                    <button class="btn btn-sm w-100 mt-1" style="background:var(--blush);color:var(--primary)" onclick="setTab('journal')">Lihat Semua Jurnal →</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ════════════════════════════════════════════════════════════════════════
         TAB: LABA RUGI
    ═══════════════════════════════════════════════════════════════════════════ -->
    <div id="tab-pl" class="tab-content-pane" style="display:<?= $activeTab==='pl'?'block':'none' ?>">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="acc-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Laporan Laba Rugi</h6>
                        <span class="text-muted small"><?= date('F Y', strtotime($period.'-01')) ?></span>
                    </div>

                    <!-- Pendapatan -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between fw-semibold mb-2" style="color:var(--primary)">
                            <span>Pendapatan</span><span></span>
                        </div>
                        <?php
                        $revDetails = $db->prepare("SELECT COALESCE(SUM(subtotal),0) as sub, COALESCE(SUM(discount),0) as disc, COALESCE(SUM(shipping_cost),0) as ship FROM orders WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?");
                        $revDetails->execute([$period]); $rv = $revDetails->fetch();
                        ?>
                        <div class="d-flex justify-content-between text-muted mb-1" style="font-size:0.88rem;padding-left:1rem">
                            <span>Penjualan Kotor</span><span><?= formatPrice($rv['sub']) ?></span>
                        </div>
                        <?php if ($rv['disc'] > 0): ?>
                        <div class="d-flex justify-content-between text-muted mb-1" style="font-size:0.88rem;padding-left:1rem">
                            <span>(-) Diskon</span><span style="color:#842029">(<?= formatPrice($rv['disc']) ?>)</span>
                        </div>
                        <?php endif; ?>
                        <?php if ($rv['ship'] > 0): ?>
                        <div class="d-flex justify-content-between text-muted mb-1" style="font-size:0.88rem;padding-left:1rem">
                            <span>(+) Ongkos Kirim</span><span><?= formatPrice($rv['ship']) ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2" style="color:var(--primary)">
                            <span>Total Pendapatan</span><span><?= formatPrice($revenue) ?></span>
                        </div>
                    </div>

                    <!-- HPP -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between fw-semibold mb-2" style="color:#856404">
                            <span>Harga Pokok Penjualan</span><span></span>
                        </div>
                        <div class="d-flex justify-content-between text-muted mb-1" style="font-size:0.88rem;padding-left:1rem">
                            <span>HPP (avg. cost per unit)</span><span style="color:#842029">(<?= formatPrice($cogs) ?>)</span>
                        </div>
                        <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2" style="color:<?= $grossProfit>=0?'#0a3622':'#842029' ?>">
                            <span>Laba Kotor</span><span><?= formatPrice($grossProfit) ?></span>
                        </div>
                    </div>

                    <!-- Beban Operasional -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between fw-semibold mb-2" style="color:#856404">
                            <span>Beban Operasional</span><span></span>
                        </div>
                        <?php foreach ($expByCategory as $ec): ?>
                        <div class="d-flex justify-content-between text-muted mb-1" style="font-size:0.88rem;padding-left:1rem">
                            <span><?= sanitize($ec['category']) ?></span>
                            <span style="color:#842029">(<?= formatPrice($ec['total']) ?>)</span>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($expByCategory)): ?>
                        <div class="text-muted" style="font-size:0.85rem;padding-left:1rem">Tidak ada pengeluaran</div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between text-muted fw-semibold border-top pt-2 mt-2" style="font-size:0.88rem">
                            <span>Total Beban</span><span style="color:#842029">(<?= formatPrice($totalExpenses) ?>)</span>
                        </div>
                    </div>

                    <!-- Net Profit -->
                    <div class="p-3 rounded-3 mt-3" style="background:<?= $netProfit>=0?'#d1e7dd':'#f8d7da' ?>">
                        <div class="d-flex justify-content-between fw-bold" style="font-size:1.05rem;color:<?= $netProfit>=0?'#0a3622':'#842029' ?>">
                            <span>Laba Bersih</span>
                            <span><?= formatPrice($netProfit) ?></span>
                        </div>
                        <div class="text-muted small mt-1">Margin: <?= $netMargin ?>%</div>
                    </div>

                    <div class="mt-3 text-center">
                        <button class="btn btn-sm" onclick="window.print()" style="background:var(--primary);color:var(--accent-light)">
                            <i class="bi bi-printer me-1"></i>Cetak Laporan
                        </button>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="acc-card mb-4">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.25rem">Tren Laba Rugi 12 Bulan</h6>
                    <canvas id="plTrendChart" height="120"></canvas>
                </div>
                <div class="acc-card">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.25rem">Perbandingan Bulanan</h6>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0" style="font-size:0.83rem">
                            <thead style="background:var(--cream)">
                                <tr>
                                    <th class="border-0 py-2">Bulan</th>
                                    <th class="border-0 py-2 text-end">Revenue</th>
                                    <th class="border-0 py-2 text-end">Order</th>
                                    <th class="border-0 py-2 text-end">Avg/Order</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach (array_reverse($plMonths) as $pm): ?>
                            <tr style="border-top:1px solid var(--border)">
                                <td class="py-2"><?= $pm['lbl'] ?></td>
                                <td class="py-2 text-end fw-semibold"><?= formatPrice($pm['revenue']) ?></td>
                                <td class="py-2 text-end text-muted"><?= $pm['orders'] ?></td>
                                <td class="py-2 text-end text-muted"><?= $pm['orders'] > 0 ? formatPrice($pm['revenue']/$pm['orders']) : '-' ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ════════════════════════════════════════════════════════════════════════
         TAB: JURNAL UMUM
    ═══════════════════════════════════════════════════════════════════════════ -->
    <div id="tab-journal" class="tab-content-pane" style="display:<?= $activeTab==='journal'?'block':'none' ?>">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div>
                <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Jurnal Umum</h6>
                <p class="text-muted small mb-0"><?= date('F Y', strtotime($period.'-01')) ?> · <?= count($journals) ?> entri</p>
            </div>
            <button class="btn btn-sm" style="background:var(--primary);color:var(--accent-light)" data-bs-toggle="modal" data-bs-target="#modalJurnal">
                <i class="bi bi-plus-lg me-1"></i>Input Jurnal Manual
            </button>
        </div>

        <!-- Search -->
        <form method="GET" class="mb-3 d-flex gap-2">
            <input type="hidden" name="tab" value="journal">
            <input type="hidden" name="period" value="<?= $period ?>">
            <input type="text" name="qj" class="form-control form-control-sm" placeholder="Cari nomor jurnal / deskripsi..." value="<?= $searchJ ?>" style="max-width:320px">
            <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
        </form>

        <div class="acc-card p-0">
            <div class="table-responsive">
                <table class="table mb-0" style="font-size:0.85rem">
                    <thead style="background:var(--cream)">
                        <tr>
                            <th class="py-3 px-4 border-0">No. Jurnal</th>
                            <th class="py-3 px-4 border-0">Tanggal</th>
                            <th class="py-3 px-4 border-0">Deskripsi</th>
                            <th class="py-3 px-4 border-0">Tipe</th>
                            <th class="py-3 px-4 border-0 text-end">Debit</th>
                            <th class="py-3 px-4 border-0 text-end">Kredit</th>
                            <th class="py-3 px-4 border-0"></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($journals)): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">
                        <i class="bi bi-journal d-block mb-2" style="font-size:2rem;opacity:0.25"></i>
                        Belum ada jurnal. <a href="?tab=journal&period=<?= $period ?>&sync=1" onclick="document.querySelector('[name=action][value=sync_orders]')?.closest('form')?.submit();return false">Sinkronkan dari pesanan</a>
                    </td></tr>
                    <?php endif; ?>
                    <?php foreach ($journals as $j): ?>
                    <?php $typeColor=['order'=>'#cfe2ff','expense'=>'#f8d7da','manual'=>'#d1e7dd','return'=>'#fff3cd','stock'=>'#e8d5f5','cogs'=>'#fff3cd'][$j['reference_type']]??'#eee'; ?>
                    <tr class="jrn-row" onclick="toggleJournalDetail(<?= $j['id'] ?>)" style="border-top:1px solid var(--border)">
                        <td class="py-3 px-4 fw-semibold" style="color:var(--primary)"><?= $j['entry_number'] ?></td>
                        <td class="py-3 px-4 text-muted"><?= date('d/m/Y', strtotime($j['entry_date'])) ?></td>
                        <td class="py-3 px-4" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= sanitize($j['description']) ?>"><?= sanitize($j['description']) ?></td>
                        <td class="py-3 px-4"><span class="badge" style="background:<?= $typeColor ?>;color:#333;font-size:0.72rem"><?= ucfirst($j['reference_type']) ?></span></td>
                        <td class="py-3 px-4 text-end fw-semibold"><?= formatPrice($j['total_debit']) ?></td>
                        <td class="py-3 px-4 text-end text-muted"><?= formatPrice($j['total_credit']) ?></td>
                        <td class="py-3 px-4 text-muted" style="font-size:0.75rem">▼</td>
                    </tr>
                    <tr id="jrn-detail-<?= $j['id'] ?>" style="display:none;background:#fafaf8">
                        <td colspan="7" class="px-4 pb-3">
                            <?php
                            $lines = $db->prepare("SELECT jl.*, a.code, a.name as acc_name, a.type FROM journal_lines jl JOIN accounts a ON jl.account_id=a.id WHERE jl.journal_id=?");
                            $lines->execute([$j['id']]); $lines = $lines->fetchAll();
                            ?>
                            <table class="table table-sm mb-0" style="font-size:0.82rem;max-width:600px;margin-left:1rem">
                                <thead><tr style="color:var(--text-muted)">
                                    <th class="border-0 fw-normal">Akun</th>
                                    <th class="border-0 fw-normal text-end">Debit</th>
                                    <th class="border-0 fw-normal text-end">Kredit</th>
                                </tr></thead>
                                <tbody>
                                <?php foreach ($lines as $l): ?>
                                <tr style="border-top:1px solid var(--border)">
                                    <td class="py-1 coa-type-<?= $l['type'] ?>">
                                        <span class="text-muted me-1"><?= $l['code'] ?></span><?= sanitize($l['acc_name']) ?>
                                        <?php if ($l['description']): ?><span class="text-muted"> — <?= sanitize($l['description']) ?></span><?php endif; ?>
                                    </td>
                                    <td class="py-1 text-end"><?= $l['debit'] > 0 ? formatPrice($l['debit']) : '—' ?></td>
                                    <td class="py-1 text-end"><?= $l['credit'] > 0 ? formatPrice($l['credit']) : '—' ?></td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ════════════════════════════════════════════════════════════════════════
         TAB: PENGELUARAN
    ═══════════════════════════════════════════════════════════════════════════ -->
    <div id="tab-expenses" class="tab-content-pane" style="display:<?= $activeTab==='expenses'?'block':'none' ?>">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <div>
                <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Pengeluaran Operasional</h6>
                <p class="text-muted small mb-0"><?= date('F Y', strtotime($period.'-01')) ?> · Total <?= formatPrice($totalExpenses) ?></p>
            </div>
            <button class="btn btn-sm" style="background:var(--primary);color:var(--accent-light)" data-bs-toggle="modal" data-bs-target="#modalExpense">
                <i class="bi bi-plus-lg me-1"></i>Catat Pengeluaran
            </button>
        </div>

        <!-- Summary by category -->
        <?php if (!empty($expByCategory)): ?>
        <div class="row g-2 mb-3">
            <?php foreach ($expByCategory as $ec): ?>
            <div class="col-auto">
                <div class="acc-card py-2 px-3" style="border-color:var(--accent)">
                    <span class="text-muted small"><?= sanitize($ec['category']) ?></span>
                    <span class="fw-semibold ms-2" style="color:var(--primary)"><?= formatPrice($ec['total']) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Search -->
        <form method="GET" class="mb-3 d-flex gap-2">
            <input type="hidden" name="tab" value="expenses">
            <input type="hidden" name="period" value="<?= $period ?>">
            <input type="text" name="qe" class="form-control form-control-sm" placeholder="Cari pengeluaran..." value="<?= $searchE ?>" style="max-width:320px">
            <button type="submit" class="btn btn-sm btn-outline-secondary">Cari</button>
        </form>

        <div class="acc-card p-0">
            <div class="table-responsive">
                <table class="table mb-0" style="font-size:0.85rem">
                    <thead style="background:var(--cream)">
                        <tr>
                            <th class="py-3 px-4 border-0">No.</th>
                            <th class="py-3 px-4 border-0">Tanggal</th>
                            <th class="py-3 px-4 border-0">Kategori</th>
                            <th class="py-3 px-4 border-0">Deskripsi</th>
                            <th class="py-3 px-4 border-0">Akun</th>
                            <th class="py-3 px-4 border-0">Metode</th>
                            <th class="py-3 px-4 border-0 text-end">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($expenses)): ?>
                    <tr><td colspan="7" class="text-center py-5 text-muted">
                        <i class="bi bi-wallet2 d-block mb-2" style="font-size:2rem;opacity:0.25"></i>
                        Belum ada pengeluaran bulan ini.
                    </td></tr>
                    <?php endif; ?>
                    <?php foreach ($expenses as $e): ?>
                    <tr style="border-top:1px solid var(--border)">
                        <td class="py-3 px-4 fw-semibold" style="color:var(--primary);font-size:0.78rem"><?= $e['expense_number'] ?></td>
                        <td class="py-3 px-4 text-muted"><?= date('d/m/Y', strtotime($e['expense_date'])) ?></td>
                        <td class="py-3 px-4"><span class="badge" style="background:#fff3cd;color:#856404;font-size:0.75rem"><?= sanitize($e['category']) ?></span></td>
                        <td class="py-3 px-4" style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= sanitize($e['description']) ?></td>
                        <td class="py-3 px-4 text-muted" style="font-size:0.78rem"><?= sanitize($e['account_name'] ?? '—') ?></td>
                        <td class="py-3 px-4 text-muted text-capitalize"><?= $e['payment_method'] ?></td>
                        <td class="py-3 px-4 text-end fw-bold" style="color:#842029"><?= formatPrice($e['amount']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!empty($expenses)): ?>
                    <tr style="background:var(--cream);border-top:2px solid var(--border)">
                        <td colspan="6" class="py-2 px-4 fw-semibold text-end">Total Pengeluaran</td>
                        <td class="py-2 px-4 fw-bold text-end" style="color:#842029"><?= formatPrice(array_sum(array_column($expenses,'amount'))) ?></td>
                    </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ════════════════════════════════════════════════════════════════════════
         TAB: BAGAN AKUN (CoA)
    ═══════════════════════════════════════════════════════════════════════════ -->
    <div id="tab-coa" class="tab-content-pane" style="display:<?= $activeTab==='coa'?'block':'none' ?>">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Bagan Akun (Chart of Accounts)</h6>
            <button class="btn btn-sm" style="background:var(--primary);color:var(--accent-light)" data-bs-toggle="modal" data-bs-target="#modalCoa">
                <i class="bi bi-plus-lg me-1"></i>Tambah Akun
            </button>
        </div>

        <?php
        $coaGroups = ['asset'=>'Aset','liability'=>'Liabilitas','equity'=>'Ekuitas','revenue'=>'Pendapatan','cogs'=>'HPP','expense'=>'Beban'];
        $coaIcons  = ['asset'=>'bi-safe','liability'=>'bi-arrow-left-circle','equity'=>'bi-person-circle','revenue'=>'bi-graph-up','cogs'=>'bi-box-seam','expense'=>'bi-wallet2'];
        foreach ($coaGroups as $type => $label):
            $group = array_filter($coa, fn($a) => $a['type'] === $type);
            if (empty($group)) continue;
            $groupTotal = array_sum(array_column($group, 'balance'));
        ?>
        <div class="acc-card mb-3 p-0 overflow-hidden">
            <div class="d-flex justify-content-between align-items-center px-4 py-3" style="background:var(--cream);border-bottom:1px solid var(--border)">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi <?= $coaIcons[$type] ?> coa-type-<?= $type ?>"></i>
                    <span class="fw-semibold" style="color:var(--primary)"><?= $label ?></span>
                    <span class="acc-badge" style="background:var(--blush);color:var(--primary)"><?= count($group) ?></span>
                </div>
                <span class="fw-bold coa-type-<?= $type ?>"><?= formatPrice($groupTotal) ?></span>
            </div>
            <table class="table mb-0" style="font-size:0.85rem">
                <tbody>
                <?php foreach ($group as $acc): ?>
                <tr style="border-top:1px solid var(--border)">
                    <td class="py-2 px-4" style="width:80px">
                        <code style="font-size:0.78rem;color:var(--accent)"><?= $acc['code'] ?></code>
                    </td>
                    <td class="py-2 px-2 coa-type-<?= $acc['type'] ?>"><?= sanitize($acc['name']) ?></td>
                    <td class="py-2 px-2 text-muted" style="font-size:0.78rem"><?= sanitize($acc['category'] ?? '') ?></td>
                    <td class="py-2 px-4 text-end fw-semibold coa-type-<?= $acc['type'] ?>"><?= formatPrice($acc['balance']) ?></td>
                    <?php if (!$acc['is_system']): ?>
                    <td class="py-2 px-3 text-muted" style="width:40px;font-size:0.78rem">
                        <a href="?tab=coa&period=<?= $period ?>&del_acc=<?= $acc['id'] ?>" onclick="return confirm('Hapus akun ini?')" class="text-danger text-decoration-none"><i class="bi bi-trash3"></i></a>
                    </td>
                    <?php else: ?><td class="py-2 px-3"></td><?php endif; ?>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- ════════════════════════════════════════════════════════════════════════
         TAB: NERACA
    ═══════════════════════════════════════════════════════════════════════════ -->
    <div id="tab-balance" class="tab-content-pane" style="display:<?= $activeTab==='balance'?'block':'none' ?>">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="acc-card">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">
                        Neraca Saldo <span class="text-muted fw-normal" style="font-size:0.85rem">per <?= date('d F Y', strtotime($pEnd)) ?></span>
                    </h6>

                    <!-- ASET -->
                    <div class="fw-semibold mb-2" style="color:#0a58ca;letter-spacing:0.5px">ASET</div>
                    <?php foreach (array_filter($coa, fn($a)=>$a['type']==='asset') as $a): ?>
                    <div class="d-flex justify-content-between mb-1" style="font-size:0.88rem">
                        <span class="text-muted ps-3"><code style="font-size:0.75rem"><?= $a['code'] ?></code> <?= sanitize($a['name']) ?></span>
                        <span class="fw-semibold"><?= formatPrice($a['balance']) ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2 mb-4" style="color:#0a58ca">
                        <span>Total Aset</span><span><?= formatPrice($assetTotal) ?></span>
                    </div>

                    <!-- LIABILITAS -->
                    <div class="fw-semibold mb-2" style="color:#842029;letter-spacing:0.5px">LIABILITAS</div>
                    <?php foreach (array_filter($coa, fn($a)=>$a['type']==='liability') as $a): ?>
                    <div class="d-flex justify-content-between mb-1" style="font-size:0.88rem">
                        <span class="text-muted ps-3"><code style="font-size:0.75rem"><?= $a['code'] ?></code> <?= sanitize($a['name']) ?></span>
                        <span class="fw-semibold"><?= formatPrice($a['balance']) ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2 mb-4" style="color:#842029">
                        <span>Total Liabilitas</span><span><?= formatPrice($liabTotal) ?></span>
                    </div>

                    <!-- EKUITAS -->
                    <div class="fw-semibold mb-2" style="color:#6f42c1;letter-spacing:0.5px">EKUITAS</div>
                    <?php foreach (array_filter($coa, fn($a)=>$a['type']==='equity') as $a): ?>
                    <div class="d-flex justify-content-between mb-1" style="font-size:0.88rem">
                        <span class="text-muted ps-3"><code style="font-size:0.75rem"><?= $a['code'] ?></code> <?= sanitize($a['name']) ?></span>
                        <span class="fw-semibold"><?= formatPrice($a['balance']) ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2 mb-4" style="color:#6f42c1">
                        <span>Laba Bersih (ditambahkan)</span><span><?= formatPrice($netProfit) ?></span>
                    </div>
                    <div class="d-flex justify-content-between fw-bold border-top pt-2" style="color:#6f42c1">
                        <span>Total Ekuitas</span><span><?= formatPrice($equityTotal + $netProfit) ?></span>
                    </div>

                    <div class="p-3 rounded-3 mt-3" style="background:<?= abs($assetTotal-($liabTotal+$equityTotal+$netProfit))<1?'#d1e7dd':'#f8d7da' ?>">
                        <div class="d-flex justify-content-between fw-bold" style="color:<?= abs($assetTotal-($liabTotal+$equityTotal+$netProfit))<1?'#0a3622':'#842029' ?>">
                            <span>Liabilitas + Ekuitas</span>
                            <span><?= formatPrice($liabTotal + $equityTotal + $netProfit) ?></span>
                        </div>
                        <div class="text-muted small mt-1">
                            <?= abs($assetTotal-($liabTotal+$equityTotal+$netProfit))<1 ? '✓ Neraca seimbang' : '⚠ Periksa entri jurnal' ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="acc-card mb-4">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.25rem">Komposisi Aset</h6>
                    <canvas id="balanceChart" height="200"></canvas>
                </div>
                <div class="acc-card">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1rem">Ringkasan Keuangan</h6>
                    <?php $metrics = [
                        ['Total Aset', formatPrice($assetTotal), '#cfe2ff','#0a58ca'],
                        ['Total Liabilitas', formatPrice($liabTotal), '#f8d7da','#842029'],
                        ['Total Ekuitas', formatPrice($equityTotal), '#e8d5f5','#6f42c1'],
                        ['Laba Bersih', formatPrice($netProfit), $netProfit>=0?'#d1e7dd':'#f8d7da', $netProfit>=0?'#0a3622':'#842029'],
                    ]; foreach ($metrics as $m): ?>
                    <div class="d-flex justify-content-between align-items-center mb-3 p-3 rounded-3" style="background:<?= $m[2] ?>">
                        <span style="color:<?= $m[3] ?>;font-size:0.88rem"><?= $m[0] ?></span>
                        <span class="fw-bold" style="color:<?= $m[3] ?>"><?= $m[1] ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>


    <!-- ════════════════════════════════════════════════════════════════════════
         TAB: ARUS KAS (CASH FLOW)
    ═══════════════════════════════════════════════════════════════════════════ -->
    <div id="tab-cashflow" class="tab-content-pane" style="display:<?= $activeTab==='cashflow'?'block':'none' ?>">

        <!-- KPI Arus Kas -->
        <div class="row g-3 mb-4">
            <?php
            $cfKpis = [
                ['Kas Masuk (Penjualan)',  formatPrice($cfInSales),   'bi-arrow-down-circle-fill', '#d1e7dd', '#0a3622'],
                ['Kas Keluar (Tunai)',     formatPrice($cfOutCash),   'bi-arrow-up-circle-fill',   '#f8d7da', '#842029'],
                ['Kas Keluar (Transfer)', formatPrice($cfOutTransfer),'bi-bank2',                  '#fff3cd', '#856404'],
                ['Net Arus Kas Operasional', formatPrice($cfNetOps), 'bi-activity',               $cfNetOps>=0?'#d1e7dd':'#f8d7da', $cfNetOps>=0?'#0a3622':'#842029'],
            ];
            foreach ($cfKpis as $k):
            ?>
            <div class="col-6 col-lg-3">
                <div class="acc-card h-100" style="border-left:3px solid <?= $k[4] ?>">
                    <div style="width:34px;height:34px;background:<?= $k[3] ?>;border-radius:8px;display:flex;align-items:center;justify-content:center;margin-bottom:.75rem">
                        <i class="bi <?= $k[0] ?>" style="color:<?= $k[4] ?>"></i>
                    </div>
                    <div style="font-size:1.1rem;font-family:'Cormorant Garamond',serif;font-weight:700;color:<?= $k[4] ?>"><?= $k[1] ?></div>
                    <div class="text-muted" style="font-size:0.78rem"><?= $k[2] ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="row g-4">

            <!-- Kiri: Laporan Arus Kas Formal -->
            <div class="col-lg-5">
                <div class="acc-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin:0">Laporan Arus Kas</h6>
                        <span class="text-muted small"><?= date('F Y', strtotime($period.'-01')) ?></span>
                    </div>

                    <!-- I. Aktivitas Operasional -->
                    <div class="fw-semibold mb-2" style="color:#0a3622;font-size:0.82rem;letter-spacing:0.5px">
                        I. AKTIVITAS OPERASIONAL
                    </div>

                    <div class="mb-1 d-flex justify-content-between" style="font-size:0.88rem">
                        <span class="text-muted ps-3">Penerimaan dari pelanggan</span>
                        <span class="fw-semibold" style="color:#0a3622">+<?= formatPrice($cfInSales) ?></span>
                    </div>
                    <?php if ($cfReturns > 0): ?>
                    <div class="mb-1 d-flex justify-content-between" style="font-size:0.88rem">
                        <span class="text-muted ps-3">Pembayaran retur</span>
                        <span style="color:#842029">(-<?= formatPrice($cfReturns) ?>)</span>
                    </div>
                    <?php endif; ?>
                    <div class="mb-1 d-flex justify-content-between" style="font-size:0.88rem">
                        <span class="text-muted ps-3">Pembayaran beban operasional</span>
                        <span style="color:#842029">(-<?= formatPrice($cfOutOps) ?>)</span>
                    </div>

                    <!-- Breakdown by category -->
                    <?php foreach ($cfByCategory as $cc): ?>
                    <div class="d-flex justify-content-between mb-1" style="font-size:0.78rem;padding-left:2rem">
                        <span class="text-muted">↳ <?= htmlspecialchars($cc['category']) ?> (<?= $cc['payment_method'] ?>)</span>
                        <span class="text-muted">-<?= formatPrice($cc['total']) ?></span>
                    </div>
                    <?php endforeach; ?>

                    <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2 mb-4"
                         style="color:<?= $cfNetOps>=0?'#0a3622':'#842029' ?>">
                        <span>Net Kas Operasional</span>
                        <span><?= ($cfNetOps>=0?'+':'') . formatPrice($cfNetOps) ?></span>
                    </div>

                    <!-- II. Aktivitas Investasi (belum ada data, tampilkan 0) -->
                    <div class="fw-semibold mb-2" style="color:#0a58ca;font-size:0.82rem;letter-spacing:0.5px">
                        II. AKTIVITAS INVESTASI
                    </div>
                    <div class="d-flex justify-content-between mb-1" style="font-size:0.88rem">
                        <span class="text-muted ps-3">Pembelian aset tetap</span>
                        <span class="text-muted">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2 mb-4" style="color:#0a58ca">
                        <span>Net Kas Investasi</span><span>Rp 0</span>
                    </div>

                    <!-- III. Aktivitas Pendanaan -->
                    <div class="fw-semibold mb-2" style="color:#6f42c1;font-size:0.82rem;letter-spacing:0.5px">
                        III. AKTIVITAS PENDANAAN
                    </div>
                    <div class="d-flex justify-content-between mb-1" style="font-size:0.88rem">
                        <span class="text-muted ps-3">Setoran / penarikan modal</span>
                        <span class="text-muted">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between fw-bold border-top pt-2 mt-2 mb-4" style="color:#6f42c1">
                        <span>Net Kas Pendanaan</span><span>Rp 0</span>
                    </div>

                    <!-- Total -->
                    <div class="p-3 rounded-3" style="background:<?= $cfNetOps>=0?'#d1e7dd':'#f8d7da' ?>">
                        <div class="d-flex justify-content-between fw-bold" style="color:<?= $cfNetOps>=0?'#0a3622':'#842029' ?>;font-size:1.05rem">
                            <span>Kenaikan (Penurunan) Kas Bersih</span>
                            <span><?= ($cfNetOps>=0?'+':'').formatPrice($cfNetOps) ?></span>
                        </div>
                        <div class="text-muted small mt-1">Bulan <?= date('F Y', strtotime($period.'-01')) ?></div>
                    </div>

                    <div class="mt-3 text-center">
                        <button class="btn btn-sm" onclick="window.print()"
                                style="background:var(--primary);color:var(--accent-light)">
                            <i class="bi bi-printer me-1"></i>Cetak
                        </button>
                    </div>
                </div>
            </div>

            <!-- Kanan: Chart Arus Kas 12 Bulan -->
            <div class="col-lg-7">
                <div class="acc-card mb-4">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.25rem">
                        Tren Arus Kas 12 Bulan
                    </h6>
                    <canvas id="cashflowChart" height="140"></canvas>
                </div>

                <!-- Waterfall summary -->
                <div class="acc-card">
                    <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1rem">
                        Riwayat Arus Kas Bulanan
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0" style="font-size:0.83rem">
                            <thead style="background:var(--cream)">
                                <tr>
                                    <th class="border-0 py-2">Bulan</th>
                                    <th class="border-0 py-2 text-end">Kas Masuk</th>
                                    <th class="border-0 py-2 text-end">Kas Keluar</th>
                                    <th class="border-0 py-2 text-end">Net</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach (array_reverse($cfMonthly) as $cm): ?>
                            <tr style="border-top:1px solid var(--border)">
                                <td class="py-2"><?= $cm['lbl'] ?></td>
                                <td class="py-2 text-end" style="color:#0a3622"><?= formatPrice($cm['cash_in']) ?></td>
                                <td class="py-2 text-end" style="color:#842029"><?= formatPrice($cm['cash_out']) ?></td>
                                <td class="py-2 text-end fw-semibold" style="color:<?= $cm['net_cf']>=0?'#0a3622':'#842029' ?>">
                                    <?= ($cm['net_cf']>=0?'+':'').formatPrice($cm['net_cf']) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ════════════════════════════════════════════════════════════════════════
         TAB: EXPORT
    ═══════════════════════════════════════════════════════════════════════════ -->
    <div id="tab-export" class="tab-content-pane" style="display:<?= $activeTab==='export'?'block':'none' ?>">

        <h6 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">
            <i class="bi bi-download me-2"></i>Export Laporan
        </h6>

        <div class="row g-4">

            <!-- Excel exports -->
            <div class="col-lg-6">
                <div class="acc-card">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div style="width:38px;height:38px;background:#d1e7dd;border-radius:8px;display:flex;align-items:center;justify-content:center">
                            <i class="bi bi-file-earmark-excel-fill" style="color:#0a3622;font-size:1.1rem"></i>
                        </div>
                        <div>
                            <div class="fw-semibold" style="color:var(--primary)">Export Excel (.xlsx)</div>
                            <div class="text-muted small">Data tabular untuk analisis lanjutan</div>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        <a href="export-accounting.php?export=excel_journal&period=<?= $period ?>"
                           class="btn btn-sm d-flex align-items-center gap-2"
                           style="background:#d1e7dd;color:#0a3622;border-radius:8px;text-decoration:none;padding:.55rem 1rem">
                            <i class="bi bi-journal-text"></i>
                            Jurnal Umum — <?= date('F Y', strtotime($period.'-01')) ?>
                        </a>
                        <a href="export-accounting.php?export=excel_expenses&period=<?= $period ?>"
                           class="btn btn-sm d-flex align-items-center gap-2"
                           style="background:#d1e7dd;color:#0a3622;border-radius:8px;text-decoration:none;padding:.55rem 1rem">
                            <i class="bi bi-wallet2"></i>
                            Pengeluaran — <?= date('F Y', strtotime($period.'-01')) ?>
                        </a>
                        <a href="export-accounting.php?export=excel_pl&period=<?= $period ?>"
                           class="btn btn-sm d-flex align-items-center gap-2"
                           style="background:#d1e7dd;color:#0a3622;border-radius:8px;text-decoration:none;padding:.55rem 1rem">
                            <i class="bi bi-bar-chart"></i>
                            Laba Rugi 12 Bulan
                        </a>
                        <a href="export-accounting.php?export=excel_cashflow&period=<?= $period ?>"
                           class="btn btn-sm d-flex align-items-center gap-2"
                           style="background:#d1e7dd;color:#0a3622;border-radius:8px;text-decoration:none;padding:.55rem 1rem">
                            <i class="bi bi-water"></i>
                            Arus Kas 12 Bulan
                        </a>
                        <a href="export-accounting.php?export=excel_coa"
                           class="btn btn-sm d-flex align-items-center gap-2"
                           style="background:#d1e7dd;color:#0a3622;border-radius:8px;text-decoration:none;padding:.55rem 1rem">
                            <i class="bi bi-list-task"></i>
                            Bagan Akun (CoA)
                        </a>
                    </div>
                </div>
            </div>

            <!-- PDF exports -->
            <div class="col-lg-6">
                <div class="acc-card">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div style="width:38px;height:38px;background:#f8d7da;border-radius:8px;display:flex;align-items:center;justify-content:center">
                            <i class="bi bi-file-earmark-pdf-fill" style="color:#842029;font-size:1.1rem"></i>
                        </div>
                        <div>
                            <div class="fw-semibold" style="color:var(--primary)">Export PDF</div>
                            <div class="text-muted small">Laporan siap cetak & kirim</div>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        <a href="export-accounting.php?export=pdf_pl&period=<?= $period ?>" target="_blank"
                           class="btn btn-sm d-flex align-items-center gap-2"
                           style="background:#f8d7da;color:#842029;border-radius:8px;text-decoration:none;padding:.55rem 1rem">
                            <i class="bi bi-file-earmark-bar-graph"></i>
                            Laporan Laba Rugi — <?= date('F Y', strtotime($period.'-01')) ?>
                        </a>
                        <a href="export-accounting.php?export=pdf_cashflow&period=<?= $period ?>" target="_blank"
                           class="btn btn-sm d-flex align-items-center gap-2"
                           style="background:#f8d7da;color:#842029;border-radius:8px;text-decoration:none;padding:.55rem 1rem">
                            <i class="bi bi-water"></i>
                            Laporan Arus Kas — <?= date('F Y', strtotime($period.'-01')) ?>
                        </a>
                        <a href="export-accounting.php?export=pdf_balance&period=<?= $period ?>" target="_blank"
                           class="btn btn-sm d-flex align-items-center gap-2"
                           style="background:#f8d7da;color:#842029;border-radius:8px;text-decoration:none;padding:.55rem 1rem">
                            <i class="bi bi-bank"></i>
                            Neraca — <?= date('F Y', strtotime($period.'-01')) ?>
                        </a>
                        <a href="export-accounting.php?export=pdf_journal&period=<?= $period ?>" target="_blank"
                           class="btn btn-sm d-flex align-items-center gap-2"
                           style="background:#f8d7da;color:#842029;border-radius:8px;text-decoration:none;padding:.55rem 1rem">
                            <i class="bi bi-journal-text"></i>
                            Jurnal Umum — <?= date('F Y', strtotime($period.'-01')) ?>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Catatan -->
            <div class="col-12">
                <div class="p-3 rounded-3" style="background:#fff3cd;border:1px solid #ffc107;font-size:0.84rem">
                    <i class="bi bi-lightbulb me-1 text-warning"></i>
                    <strong>Cara Export:</strong> Excel akan langsung terdownload sebagai file <code>.csv</code> (bisa dibuka di Excel/Sheets).
                    PDF akan membuka halaman cetak di tab baru — gunakan <kbd>Ctrl+P</kbd> lalu pilih <em>Save as PDF</em>.
                </div>
            </div>
        </div>
    </div>

    </div><!-- end .p-4 -->
</div>

<!-- ══════════════════════════════════════════════════════════
     MODALS
══════════════════════════════════════════════════════════════ -->

<!-- Modal: Input Jurnal Manual -->
<div class="modal fade" id="modalJurnal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header" style="background:var(--primary);color:white">
                <h5 class="modal-title" style="font-family:'Cormorant Garamond',serif">
                    <i class="bi bi-journal-plus me-2"></i>Input Jurnal Manual
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_journal">
                <input type="hidden" name="period" value="<?= $period ?>">
                <div class="modal-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-md-5">
                            <label class="form-label fw-semibold">Tanggal *</label>
                            <input type="date" class="form-control" name="entry_date" value="<?= $pEnd ?>" required>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label fw-semibold">Deskripsi *</label>
                            <input type="text" class="form-control" name="description" required placeholder="Keterangan transaksi...">
                        </div>
                    </div>

                    <div class="p-3 rounded-3 mb-3" style="background:var(--cream);font-size:0.82rem;color:var(--text-muted)">
                        <i class="bi bi-info-circle me-1"></i> Total debit <strong>harus sama</strong> dengan total kredit (prinsip double-entry).
                    </div>

                    <div id="journalLines">
                        <!-- Line 1: Debit -->
                        <div class="journal-line-row row g-2 mb-2 align-items-center">
                            <div class="col-md-4">
                                <select class="form-select form-select-sm" name="lines[]" required>
                                    <option value="">— Pilih Akun —</option>
                                    <?php foreach ($coa as $a): ?>
                                    <option value="<?= $a['id'] ?>">[<?= $a['code'] ?>] <?= sanitize($a['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="text" class="form-control form-control-sm" name="line_descs[]" placeholder="Keterangan baris">
                            </div>
                            <div class="col-md-2">
                                <input type="number" class="form-control form-control-sm debit-input" name="debits[]" placeholder="Debit" min="0" step="100" value="0" oninput="calcJournalBalance()">
                            </div>
                            <div class="col-md-2">
                                <input type="number" class="form-control form-control-sm credit-input" name="credits[]" placeholder="Kredit" min="0" step="100" value="0" oninput="calcJournalBalance()">
                            </div>
                            <div class="col-md-1 text-muted" style="font-size:0.75rem">Dr/Cr</div>
                        </div>
                        <!-- Line 2: Credit -->
                        <div class="journal-line-row row g-2 mb-2 align-items-center">
                            <div class="col-md-4">
                                <select class="form-select form-select-sm" name="lines[]" required>
                                    <option value="">— Pilih Akun —</option>
                                    <?php foreach ($coa as $a): ?>
                                    <option value="<?= $a['id'] ?>">[<?= $a['code'] ?>] <?= sanitize($a['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="text" class="form-control form-control-sm" name="line_descs[]" placeholder="Keterangan baris">
                            </div>
                            <div class="col-md-2">
                                <input type="number" class="form-control form-control-sm debit-input" name="debits[]" placeholder="Debit" min="0" step="100" value="0" oninput="calcJournalBalance()">
                            </div>
                            <div class="col-md-2">
                                <input type="number" class="form-control form-control-sm credit-input" name="credits[]" placeholder="Kredit" min="0" step="100" value="0" oninput="calcJournalBalance()">
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeLine(this)"><i class="bi bi-x"></i></button>
                            </div>
                        </div>
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-secondary mb-3" onclick="addJournalLine()">
                        <i class="bi bi-plus me-1"></i>Tambah Baris
                    </button>

                    <!-- Balance indicator -->
                    <div class="p-3 rounded-3" style="background:var(--cream);border:1px solid var(--border)" id="journalBalanceInfo">
                        <div class="row g-0 text-center">
                            <div class="col-4">
                                <div class="fw-bold text-muted" id="totalDebitDisplay">Rp 0</div>
                                <div class="text-muted" style="font-size:0.75rem">Total Debit</div>
                            </div>
                            <div class="col-4">
                                <div class="fw-bold text-muted" id="totalCreditDisplay">Rp 0</div>
                                <div class="text-muted" style="font-size:0.75rem">Total Kredit</div>
                            </div>
                            <div class="col-4">
                                <div class="fw-bold" id="balanceDiffDisplay" style="color:#842029">Tidak Seimbang</div>
                                <div class="text-muted" style="font-size:0.75rem">Status</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn" style="background:var(--primary);color:var(--accent-light)" id="submitJournal">
                        <i class="bi bi-check-lg me-1"></i>Simpan Jurnal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Catat Pengeluaran -->
<div class="modal fade" id="modalExpense" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header" style="background:#856404;color:white">
                <h5 class="modal-title" style="font-family:'Cormorant Garamond',serif">
                    <i class="bi bi-wallet2 me-2"></i>Catat Pengeluaran
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_expense">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal *</label>
                            <input type="date" class="form-control" name="expense_date" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Kategori *</label>
                            <select class="form-select" name="category" required>
                                <option value="">— Pilih —</option>
                                <?php
                                $expCategories = ['Kemasan & Packaging','Iklan & Marketing','Administrasi','Listrik & Internet','Gaji & Upah','Sewa','Transportasi','Bahan Baku','Lain-lain'];
                                foreach ($expCategories as $ec): ?>
                                <option value="<?= $ec ?>"><?= $ec ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Deskripsi *</label>
                            <input type="text" class="form-control" name="description" required placeholder="Keterangan pengeluaran...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Jumlah (Rp) *</label>
                            <input type="number" class="form-control" name="amount" required min="0" step="100" placeholder="0">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Metode Bayar</label>
                            <select class="form-select" name="payment_method">
                                <option value="cash">Tunai</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="other">Lainnya</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Akun Beban (opsional)</label>
                            <select class="form-select" name="account_id">
                                <option value="">— Auto pilih —</option>
                                <?php foreach (array_filter($coa, fn($a)=>$a['type']==='expense') as $a): ?>
                                <option value="<?= $a['id'] ?>">[<?= $a['code'] ?>] <?= sanitize($a['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Catatan</label>
                            <input type="text" class="form-control" name="notes" placeholder="Catatan tambahan...">
                        </div>
                    </div>
                    <div class="p-3 rounded-3 mt-3" style="background:#fff3cd;border:1px solid #ffc107;font-size:0.82rem">
                        <i class="bi bi-lightning me-1"></i>Jurnal otomatis (Debit Beban / Kredit Kas) akan dibuat saat menyimpan.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn" style="background:#856404;color:white">
                        <i class="bi bi-check-lg me-1"></i>Simpan Pengeluaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Tambah Akun CoA -->
<div class="modal fade" id="modalCoa" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header" style="background:var(--primary);color:white">
                <h5 class="modal-title" style="font-family:'Cormorant Garamond',serif">
                    <i class="bi bi-list-task me-2"></i>Tambah Akun Baru
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_account">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Kode Akun *</label>
                            <input type="text" class="form-control" name="code" required placeholder="misal: 6180">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Nama Akun *</label>
                            <input type="text" class="form-control" name="name" required placeholder="Nama akun">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tipe *</label>
                            <select class="form-select" name="type" required>
                                <option value="">— Pilih —</option>
                                <option value="asset">Aset</option>
                                <option value="liability">Liabilitas</option>
                                <option value="equity">Ekuitas</option>
                                <option value="revenue">Pendapatan</option>
                                <option value="cogs">HPP</option>
                                <option value="expense">Beban</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Kategori</label>
                            <input type="text" class="form-control" name="category" placeholder="misal: Operasional">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Deskripsi</label>
                            <textarea class="form-control" name="description" rows="2" placeholder="Penjelasan singkat akun ini..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn" style="background:var(--primary);color:var(--accent-light)">
                        <i class="bi bi-check-lg me-1"></i>Simpan Akun
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════════════════════════
     SCRIPTS
══════════════════════════════════════════════════════════════ -->
<script>
// ─── Tab switching ───────────────────────────────────────────
function setTab(tab) {
    document.querySelectorAll('.tab-content-pane').forEach(p => p.style.display = 'none');
    document.querySelectorAll('.acc-tab-btn').forEach(b => b.classList.remove('active'));
    const pane = document.getElementById('tab-' + tab);
    const btn  = document.querySelector(`.acc-tab-btn[onclick*="${tab}"]`);
    if (pane) pane.style.display = 'block';
    if (btn)  btn.classList.add('active');
    // Update URL
    const url = new URL(window.location);
    url.searchParams.set('tab', tab);
    history.replaceState({}, '', url);
    // Lazy init charts
    if (tab === 'overview') { initRevenueChart(); initExpenseChart(); }
    if (tab === 'pl')       initPlTrendChart();
    if (tab === 'balance')  initBalanceChart();
}

// ─── Journal detail toggle ────────────────────────────────────
function toggleJournalDetail(id) {
    const row = document.getElementById('jrn-detail-' + id);
    if (row) row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
}

// ─── Journal lines ────────────────────────────────────────────
const accountOptions = `<?php foreach($coa as $a): ?><option value="<?= $a['id'] ?>">[<?= $a['code'] ?>] <?= sanitize($a['name']) ?></option><?php endforeach; ?>`;

function addJournalLine() {
    const container = document.getElementById('journalLines');
    const div = document.createElement('div');
    div.className = 'journal-line-row row g-2 mb-2 align-items-center';
    div.innerHTML = `
        <div class="col-md-4"><select class="form-select form-select-sm" name="lines[]"><option value="">— Pilih Akun —</option>${accountOptions}</select></div>
        <div class="col-md-3"><input type="text" class="form-control form-control-sm" name="line_descs[]" placeholder="Keterangan baris"></div>
        <div class="col-md-2"><input type="number" class="form-control form-control-sm debit-input" name="debits[]" placeholder="Debit" min="0" step="100" value="0" oninput="calcJournalBalance()"></div>
        <div class="col-md-2"><input type="number" class="form-control form-control-sm credit-input" name="credits[]" placeholder="Kredit" min="0" step="100" value="0" oninput="calcJournalBalance()"></div>
        <div class="col-md-1"><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeLine(this)"><i class="bi bi-x"></i></button></div>`;
    container.appendChild(div);
}

function removeLine(btn) {
    btn.closest('.journal-line-row').remove();
    calcJournalBalance();
}

function calcJournalBalance() {
    const debits  = [...document.querySelectorAll('.debit-input')].reduce((s,i) => s + parseFloat(i.value||0), 0);
    const credits = [...document.querySelectorAll('.credit-input')].reduce((s,i) => s + parseFloat(i.value||0), 0);
    const fmt = v => 'Rp ' + v.toLocaleString('id-ID');
    document.getElementById('totalDebitDisplay').textContent  = fmt(debits);
    document.getElementById('totalCreditDisplay').textContent = fmt(credits);
    const diff = Math.abs(debits - credits);
    const el   = document.getElementById('balanceDiffDisplay');
    if (diff < 1) { el.textContent = '✓ Seimbang'; el.style.color = '#0a3622'; }
    else          { el.textContent = 'Selisih ' + fmt(diff); el.style.color = '#842029'; }
}

// ─── Chart Data ───────────────────────────────────────────────
const chartColors = ['#5C8A72','#C4926A','#C4829A','#85A290','#3D2B2B','#856404','#6f42c1','#0a58ca'];

const revenueChartData = <?= json_encode(array_map(fn($r) => ['lbl'=>$r['lbl'], 'rev'=>(float)$r['rev']], $chartRaw)) ?>;
const expenseCatData   = <?= json_encode(array_map(fn($e) => ['cat'=>$e['category'],'total'=>(float)$e['total']], $expByCategory)) ?>;
const plMonthsData     = <?= json_encode(array_map(fn($m) => ['lbl'=>$m['lbl'],'rev'=>(float)$m['revenue']], $plMonths)) ?>;
const balancePieData   = <?= json_encode(array_map(fn($a) => ['name'=>$a['name'],'bal'=>(float)$a['balance']], array_filter($coa, fn($a)=>$a['type']==='asset' && $a['balance']>0))) ?>;

let revenueChartInst, expenseChartInst, plTrendInst, balanceChartInst;

function initRevenueChart() {
    if (revenueChartInst) return;
    const ctx = document.getElementById('revenueChart');
    if (!ctx || !revenueChartData.length) return;
    revenueChartInst = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: revenueChartData.map(d => d.lbl),
            datasets: [{
                label: 'Revenue',
                data: revenueChartData.map(d => d.rev),
                backgroundColor: 'rgba(92,138,114,0.15)',
                borderColor: '#5C8A72',
                borderWidth: 2,
                borderRadius: 6,
                type: 'bar'
            }, {
                label: 'Tren',
                data: revenueChartData.map(d => d.rev),
                borderColor: '#C4926A',
                borderWidth: 2.5,
                fill: false,
                tension: 0.4,
                pointRadius: 4,
                pointBackgroundColor: '#C4926A',
                type: 'line'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ' Rp ' + Number(ctx.raw).toLocaleString('id-ID') } } },
            scales: {
                x: { grid: { display: false } },
                y: { grid: { color: '#f0ede9' }, ticks: { callback: v => 'Rp ' + (v/1e6).toFixed(1) + 'jt' }, beginAtZero: true }
            }
        }
    });
}

function initExpenseChart() {
    if (expenseChartInst || !expenseCatData.length) return;
    const ctx = document.getElementById('expenseChart');
    if (!ctx) return;
    expenseChartInst = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: expenseCatData.map(d => d.cat),
            datasets: [{ data: expenseCatData.map(d => d.total), backgroundColor: chartColors, borderWidth: 2, borderColor: '#fff', hoverOffset: 6 }]
        },
        options: { responsive: true, cutout: '60%', plugins: { legend: { position: 'bottom', labels: { font: { size: 11 }, padding: 10, boxWidth: 10 } }, tooltip: { callbacks: { label: ctx => ' Rp ' + Number(ctx.raw).toLocaleString('id-ID') } } } }
    });
}

function initPlTrendChart() {
    if (plTrendInst) return;
    const ctx = document.getElementById('plTrendChart');
    if (!ctx || !plMonthsData.length) return;
    plTrendInst = new Chart(ctx, {
        type: 'line',
        data: {
            labels: plMonthsData.map(d => d.lbl),
            datasets: [{ label: 'Revenue', data: plMonthsData.map(d => d.rev), borderColor: '#5C8A72', backgroundColor: 'rgba(92,138,114,0.08)', fill: true, tension: 0.4, pointRadius: 4, pointBackgroundColor: '#5C8A72', borderWidth: 2.5 }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: ctx => ' Rp ' + Number(ctx.raw).toLocaleString('id-ID') } } },
            scales: {
                x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                y: { grid: { color: '#f0ede9' }, ticks: { callback: v => 'Rp ' + (v/1e6).toFixed(1) + 'jt' }, beginAtZero: true }
            }
        }
    });
}

function initBalanceChart() {
    if (balanceChartInst || !balancePieData.length) return;
    const ctx = document.getElementById('balanceChart');
    if (!ctx) return;
    balanceChartInst = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: balancePieData.map(d => d.name),
            datasets: [{ data: balancePieData.map(d => d.bal), backgroundColor: chartColors, borderWidth: 2, borderColor: '#fff', hoverOffset: 6 }]
        },
        options: { responsive: true, cutout: '55%', plugins: { legend: { position: 'bottom', labels: { font: { size: 11 }, padding: 8, boxWidth: 10 } }, tooltip: { callbacks: { label: ctx => ' Rp ' + Number(ctx.raw).toLocaleString('id-ID') } } } }
    });
}

// ─── Auto init active tab charts ─────────────────────────────
// ─── Cashflow Chart ───────────────────────────────────────
const cfMonthlyData = <?= json_encode(array_map(fn($m)=>['lbl'=>$m['lbl'],'in'=>(float)$m['cash_in'],'out'=>(float)$m['cash_out'],'net'=>(float)$m['net_cf']], $cfMonthly)) ?>;
let cashflowChartInst;

function initCashflowChart() {
    if (cashflowChartInst || !cfMonthlyData.length) return;
    const ctx = document.getElementById('cashflowChart');
    if (!ctx) return;
    cashflowChartInst = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: cfMonthlyData.map(d => d.lbl),
            datasets: [
                {
                    label: 'Kas Masuk',
                    data: cfMonthlyData.map(d => d.in),
                    backgroundColor: 'rgba(92,138,114,0.75)',
                    borderRadius: 5,
                    order: 2
                },
                {
                    label: 'Kas Keluar',
                    data: cfMonthlyData.map(d => d.out),
                    backgroundColor: 'rgba(196,99,122,0.75)',
                    borderRadius: 5,
                    order: 2
                },
                {
                    label: 'Net Cash Flow',
                    data: cfMonthlyData.map(d => d.net),
                    type: 'line',
                    borderColor: '#3D2B2B',
                    borderWidth: 2.5,
                    pointRadius: 4,
                    pointBackgroundColor: d => d.raw >= 0 ? '#5C8A72' : '#C4637A',
                    fill: false,
                    tension: 0.4,
                    order: 1
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom', labels: { font:{size:11}, padding:12, boxWidth:10 } },
                tooltip: { callbacks: { label: ctx => ' Rp ' + Number(ctx.raw).toLocaleString('id-ID') } }
            },
            scales: {
                x: { grid: { display: false } },
                y: {
                    grid: { color: '#f0ede9' },
                    ticks: { callback: v => 'Rp '+(Math.abs(v)/1e6).toFixed(1)+'jt' },
                    beginAtZero: true
                }
            }
        }
    });
}

// Extend setTab to init cashflow chart
const _origSetTab = window.setTab;
window.setTab = function(tab) {
    _origSetTab(tab);
    if (tab === 'cashflow') setTimeout(initCashflowChart, 50);
};

document.addEventListener('DOMContentLoaded', () => {
    const tab = new URLSearchParams(window.location.search).get('tab') || 'overview';
    if (tab === 'overview') { initRevenueChart(); initExpenseChart(); }
    if (tab === 'pl')       initPlTrendChart();
    if (tab === 'balance')  initBalanceChart();
    if (tab === 'cashflow') initCashflowChart();
    calcJournalBalance();
});
</script>

<?php include 'admin-footer.php'; ?>
