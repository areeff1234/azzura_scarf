<?php
/**
 * Azzura Scarf — Accounting Export Handler
 * Handles: ?export=excel_journal|excel_expenses|excel_pl|excel_cashflow|excel_coa|pdf_pl|pdf_cashflow|pdf_balance|pdf_journal
 */
require_once '../includes/config.php';
if (!isAdmin()) { http_response_code(403); exit('Akses ditolak.'); }
$db = getDB();

$type   = sanitize($_GET['export'] ?? '');
$period = sanitize($_GET['period'] ?? date('Y-m'));
$pYear  = (int)substr($period,0,4);
$pMonth = (int)substr($period,5,2);
$pStart = "$pYear-".str_pad($pMonth,2,'0',STR_PAD_LEFT)."-01";
$pEnd   = date('Y-m-t', strtotime($pStart));
$pLabel = date('F Y', strtotime($pStart));
$bizName= APP_NAME ?? 'Azzura Scarf';

/* ══════════════════════════════════════════════════════════════════
   EXCEL / CSV EXPORTS
══════════════════════════════════════════════════════════════════ */

if (str_starts_with($type, 'excel_')) {

    function csvOut(string $filename, array $headers, array $rows, array $summary=[]): void {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="'.$filename.'"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        $out = fopen('php://output','w');
        // UTF-8 BOM for Excel
        fwrite($out, "\xEF\xBB\xBF");
        // Headers row
        fputcsv($out, $headers, ',');
        // Data rows
        foreach ($rows as $row) fputcsv($out, $row, ',');
        // Summary rows
        if ($summary) {
            fputcsv($out, [], ',');
            foreach ($summary as $s) fputcsv($out, $s, ',');
        }
        fclose($out);
        exit;
    }

    // ── Journal Export ────────────────────────────────────────────
    if ($type === 'excel_journal') {
        $rows = $db->prepare(
            "SELECT je.entry_number, je.entry_date, je.description, je.reference_type,
                    je.total_debit, je.total_credit, je.status,
                    GROUP_CONCAT(DISTINCT a.code ORDER BY a.code SEPARATOR ', ') as accounts
             FROM journal_entries je
             LEFT JOIN journal_lines jl ON jl.journal_id = je.id
             LEFT JOIN accounts a ON a.id = jl.account_id
             WHERE DATE_FORMAT(je.entry_date,'%Y-%m')=?
             GROUP BY je.id
             ORDER BY je.entry_date DESC, je.id DESC"
        );
        $rows->execute([$period]);
        $data = $rows->fetchAll();

        csvOut(
            "Jurnal_Umum_{$period}.csv",
            ['No. Jurnal','Tanggal','Deskripsi','Tipe','Akun','Total Debit (Rp)','Total Kredit (Rp)','Status'],
            array_map(fn($r) => [
                $r['entry_number'],
                $r['entry_date'],
                $r['description'],
                ucfirst($r['reference_type']),
                $r['accounts'],
                number_format($r['total_debit'],2,',','.'),
                number_format($r['total_credit'],2,',','.'),
                ucfirst($r['status']),
            ], $data),
            [
                ['','','','','Total Debit', number_format(array_sum(array_column($data,'total_debit')),2,',','.')],
                ['','','','','Total Kredit',number_format(array_sum(array_column($data,'total_credit')),2,',','.')],
            ]
        );
    }

    // ── Expenses Export ───────────────────────────────────────────
    if ($type === 'excel_expenses') {
        $rows = $db->prepare(
            "SELECT e.expense_number, e.expense_date, e.category, e.description,
                    a.name as account_name, e.payment_method, e.amount, e.notes
             FROM expenses e
             LEFT JOIN accounts a ON a.id = e.account_id
             WHERE DATE_FORMAT(e.expense_date,'%Y-%m')=?
             ORDER BY e.expense_date DESC"
        );
        $rows->execute([$period]);
        $data = $rows->fetchAll();

        csvOut(
            "Pengeluaran_{$period}.csv",
            ['No. Pengeluaran','Tanggal','Kategori','Deskripsi','Akun','Metode Bayar','Jumlah (Rp)','Catatan'],
            array_map(fn($r) => [
                $r['expense_number'],
                $r['expense_date'],
                $r['category'],
                $r['description'],
                $r['account_name'] ?? '-',
                ucfirst($r['payment_method']),
                number_format($r['amount'],2,',','.'),
                $r['notes'],
            ], $data),
            [['','','','','','TOTAL', number_format(array_sum(array_column($data,'amount')),2,',','.')]]
        );
    }

    // ── P&L 12 Months Export ──────────────────────────────────────
    if ($type === 'excel_pl') {
        $months = $db->query(
            "SELECT DATE_FORMAT(d,'%Y-%m') as ym, DATE_FORMAT(d,'%B %Y') as lbl
             FROM (SELECT DATE_SUB(CURDATE(), INTERVAL n MONTH) as d
                   FROM (SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION
                         SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION
                         SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11) nums) m
             ORDER BY ym ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $rows = [];
        foreach ($months as $m) {
            $ym = $m['ym'];
            $rev = (float)$db->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?")->execute([$ym]) ? 0 : 0;
            $stR = $db->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?");
            $stR->execute([$ym]); $rev = (float)$stR->fetchColumn();
            $stE = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')=?");
            $stE->execute([$ym]); $exp = (float)$stE->fetchColumn();
            $stO = $db->prepare("SELECT COUNT(*) FROM orders WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?");
            $stO->execute([$ym]); $cnt = (int)$stO->fetchColumn();
            $net = $rev - $exp;
            $rows[] = [$m['lbl'], $cnt, number_format($rev,2,',','.'), number_format($exp,2,',','.'), number_format($net,2,',','.')];
        }

        csvOut(
            "LabaRugi_12Bulan.csv",
            ['Bulan','Jumlah Order','Revenue (Rp)','Total Beban (Rp)','Laba Bersih (Rp)'],
            $rows
        );
    }

    // ── Cash Flow 12 Months ───────────────────────────────────────
    if ($type === 'excel_cashflow') {
        $cfData = $db->query(
            "SELECT m.ym, m.lbl, COALESCE(s.rev,0) as cash_in, COALESCE(e.exp,0) as cash_out,
                    COALESCE(s.rev,0)-COALESCE(e.exp,0) as net_cf
             FROM (SELECT DATE_FORMAT(d,'%Y-%m') as ym, DATE_FORMAT(d,'%B %Y') as lbl
                   FROM (SELECT DATE_SUB(CURDATE(), INTERVAL n MONTH) as d
                         FROM (SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION
                               SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION
                               SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11) nums) sub
                   ) m
             LEFT JOIN (SELECT DATE_FORMAT(created_at,'%Y-%m') ym, SUM(total) rev FROM orders WHERE payment_status='paid' GROUP BY 1) s ON m.ym=s.ym
             LEFT JOIN (SELECT DATE_FORMAT(expense_date,'%Y-%m') ym, SUM(amount) exp FROM expenses GROUP BY 1) e ON m.ym=e.ym
             ORDER BY m.ym ASC"
        )->fetchAll();

        csvOut(
            "ArusKas_12Bulan.csv",
            ['Bulan','Kas Masuk (Rp)','Kas Keluar (Rp)','Net Arus Kas (Rp)'],
            array_map(fn($r) => [
                $r['lbl'],
                number_format($r['cash_in'],2,',','.'),
                number_format($r['cash_out'],2,',','.'),
                number_format($r['net_cf'],2,',','.'),
            ], $cfData)
        );
    }

    // ── CoA Export ────────────────────────────────────────────────
    if ($type === 'excel_coa') {
        $coa = $db->query("SELECT code,name,type,category,balance,description FROM accounts ORDER BY code")->fetchAll();
        csvOut(
            "BaganAkun_CoA.csv",
            ['Kode','Nama Akun','Tipe','Kategori','Saldo (Rp)','Deskripsi'],
            array_map(fn($a) => [
                $a['code'], $a['name'], ucfirst($a['type']),
                $a['category'], number_format($a['balance'],2,',','.'), $a['description'],
            ], $coa)
        );
    }

    exit; // fallback
}

/* ══════════════════════════════════════════════════════════════════
   PDF EXPORTS (HTML print page)
══════════════════════════════════════════════════════════════════ */

if (str_starts_with($type, 'pdf_')) {

    // Shared data
    $revenue = 0; $cogs = 0; $totalExpenses = 0;
    $stR = $db->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?");
    $stR->execute([$period]); $revenue = (float)$stR->fetchColumn();
    $stE = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')=?");
    $stE->execute([$period]); $totalExpenses = (float)$stE->fetchColumn();
    $stCogs = $db->prepare("SELECT COALESCE(SUM(oi.quantity*COALESCE(sb.avg_cost,0)),0) FROM order_items oi JOIN orders o ON oi.order_id=o.id LEFT JOIN (SELECT product_id,AVG(cost_price) avg_cost FROM stock_batches WHERE cost_price>0 GROUP BY product_id) sb ON oi.product_id=sb.product_id WHERE o.payment_status='paid' AND DATE_FORMAT(o.created_at,'%Y-%m')=?");
    $stCogs->execute([$period]); $cogs = (float)$stCogs->fetchColumn();
    $grossProfit = $revenue - $cogs;
    $netProfit   = $grossProfit - $totalExpenses;
    $netMargin   = $revenue > 0 ? round($netProfit/$revenue*100,1) : 0;

    $expByCategory = $db->prepare("SELECT category,SUM(amount) total FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')=? GROUP BY category ORDER BY total DESC");
    $expByCategory->execute([$period]); $expByCategory = $expByCategory->fetchAll();

    $coa = $db->query("SELECT * FROM accounts ORDER BY code")->fetchAll();
    $assetTotal  = (float)$db->query("SELECT COALESCE(SUM(balance),0) FROM accounts WHERE type='asset'")->fetchColumn();
    $liabTotal   = (float)$db->query("SELECT COALESCE(SUM(balance),0) FROM accounts WHERE type='liability'")->fetchColumn();
    $equityTotal = (float)$db->query("SELECT COALESCE(SUM(balance),0) FROM accounts WHERE type='equity'")->fetchColumn();

    // Cash flow
    $stCfIn = $db->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?");
    $stCfIn->execute([$period]); $cfInSales = (float)$stCfIn->fetchColumn();
    $stCfOut = $db->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')=?");
    $stCfOut->execute([$period]); $cfOutOps = (float)$stCfOut->fetchColumn();
    $cfNet = $cfInSales - $cfOutOps;
    $cfCatRows = $db->prepare("SELECT category,payment_method,SUM(amount) total FROM expenses WHERE DATE_FORMAT(expense_date,'%Y-%m')=? GROUP BY category,payment_method ORDER BY total DESC");
    $cfCatRows->execute([$period]); $cfCatRows = $cfCatRows->fetchAll();

    // Journal lines
    $journals = $db->prepare("SELECT * FROM journal_entries WHERE DATE_FORMAT(entry_date,'%Y-%m')=? ORDER BY entry_date ASC LIMIT 200");
    $journals->execute([$period]); $journals = $journals->fetchAll();

    $fmt = fn($v) => 'Rp '.number_format((float)$v,0,',','.');

    // ── Common print page wrapper ─────────────────────────────────
    function printPage(string $title, string $period, string $bizName, string $body): void { ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($title) ?> — <?= htmlspecialchars($bizName) ?></title>
<style>
  * { box-sizing:border-box; margin:0; padding:0; }
  body { font-family:'Times New Roman',Times,serif; font-size:11pt; color:#111; background:#fff; padding:20mm 18mm; }
  h1 { font-size:16pt; font-weight:bold; margin-bottom:4px; }
  h2 { font-size:13pt; font-weight:bold; margin:18px 0 8px; border-bottom:2px solid #111; padding-bottom:4px; }
  h3 { font-size:11pt; font-weight:bold; margin:14px 0 6px; }
  .header { text-align:center; margin-bottom:20px; }
  .header .biz { font-size:14pt; font-weight:bold; }
  .header .sub { font-size:11pt; margin-top:4px; }
  .header .period { font-size:10pt; color:#444; margin-top:2px; }
  table { width:100%; border-collapse:collapse; margin-bottom:12px; font-size:10pt; }
  th { background:#f0ede9; border:1px solid #ccc; padding:5px 8px; text-align:left; font-size:9.5pt; }
  td { border:1px solid #ddd; padding:5px 8px; vertical-align:top; }
  .num { text-align:right; }
  .total-row td { font-weight:bold; background:#f8f8f6; }
  .section { margin-bottom:20px; }
  .indent { padding-left:24px; }
  .row-kv { display:flex; justify-content:space-between; margin-bottom:4px; }
  .row-kv.bold { font-weight:bold; border-top:1px solid #aaa; margin-top:4px; padding-top:4px; }
  .row-kv.result { font-weight:bold; font-size:12pt; background:#e8f5e9; padding:8px; border-radius:4px; margin-top:8px; }
  .negative { color:#8b0000; }
  .positive { color:#1a5c2f; }
  .footer { margin-top:24px; font-size:9pt; color:#666; text-align:center; border-top:1px solid #ccc; padding-top:8px; }
  @media print {
    body { padding:15mm; }
    @page { size:A4 portrait; margin:15mm; }
    .no-print { display:none; }
    a { text-decoration:none; color:inherit; }
  }
</style>
</head>
<body>
<div class="no-print" style="position:fixed;top:12px;right:16px;z-index:999;display:flex;gap:8px">
  <button onclick="window.print()" style="background:#3D2B2B;color:#fff;border:none;padding:8px 18px;border-radius:6px;font-size:13px;cursor:pointer">🖨 Cetak / Save PDF</button>
  <button onclick="window.close()" style="background:#eee;border:1px solid #ccc;padding:8px 14px;border-radius:6px;font-size:13px;cursor:pointer">✕ Tutup</button>
</div>
<div class="header">
  <div class="biz"><?= htmlspecialchars($bizName) ?></div>
  <div class="sub"><?= htmlspecialchars($title) ?></div>
  <div class="period">Periode: <?= htmlspecialchars($period) ?></div>
  <div class="period" style="font-size:9pt;color:#888;margin-top:2px">Dicetak: <?= date('d/m/Y H:i') ?></div>
</div>
<?= $body ?>
<div class="footer">
  Laporan ini digenerate otomatis oleh sistem <?= htmlspecialchars($bizName) ?> — <?= date('d/m/Y H:i') ?>
</div>
</body></html>
<?php
    }

    // ── PDF: Laba Rugi ────────────────────────────────────────────
    if ($type === 'pdf_pl') {
        ob_start();
        ?>
        <div class="section">
            <h2>I. Pendapatan</h2>
            <?php
            $stRV = $db->prepare("SELECT COALESCE(SUM(subtotal),0) sub, COALESCE(SUM(discount),0) disc, COALESCE(SUM(shipping_cost),0) ship FROM orders WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m')=?");
            $stRV->execute([$period]); $rv = $stRV->fetch();
            ?>
            <div class="row-kv indent"><span>Penjualan Kotor</span><span><?= $fmt($rv['sub']) ?></span></div>
            <?php if ($rv['disc']>0): ?><div class="row-kv indent negative"><span>(–) Diskon</span><span>(<?= $fmt($rv['disc']) ?>)</span></div><?php endif; ?>
            <?php if ($rv['ship']>0): ?><div class="row-kv indent"><span>(+) Ongkos Kirim</span><span><?= $fmt($rv['ship']) ?></span></div><?php endif; ?>
            <div class="row-kv bold"><span>Total Pendapatan</span><span><?= $fmt($revenue) ?></span></div>
        </div>

        <div class="section">
            <h2>II. Harga Pokok Penjualan</h2>
            <div class="row-kv indent negative"><span>HPP (rata-rata biaya per unit)</span><span>(<?= $fmt($cogs) ?>)</span></div>
            <div class="row-kv bold <?= $grossProfit>=0?'positive':'negative' ?>"><span>Laba Kotor</span><span><?= $fmt($grossProfit) ?></span></div>
        </div>

        <div class="section">
            <h2>III. Beban Operasional</h2>
            <?php foreach ($expByCategory as $ec): ?>
            <div class="row-kv indent negative"><span><?= htmlspecialchars($ec['category']) ?></span><span>(<?= $fmt($ec['total']) ?>)</span></div>
            <?php endforeach; ?>
            <?php if (empty($expByCategory)): ?><div class="row-kv indent"><span>Tidak ada pengeluaran</span><span><?= $fmt(0) ?></span></div><?php endif; ?>
            <div class="row-kv bold negative"><span>Total Beban</span><span>(<?= $fmt($totalExpenses) ?>)</span></div>
        </div>

        <div class="row-kv result <?= $netProfit>=0?'positive':'negative' ?>">
            <span>LABA BERSIH</span>
            <span><?= $fmt($netProfit) ?> (<?= $netMargin ?>%)</span>
        </div>
        <?php
        $body = ob_get_clean();
        printPage("Laporan Laba Rugi", $pLabel, $bizName, $body);
        exit;
    }

    // ── PDF: Arus Kas ─────────────────────────────────────────────
    if ($type === 'pdf_cashflow') {
        ob_start();
        ?>
        <div class="section">
            <h2>I. Aktivitas Operasional</h2>
            <div class="row-kv indent positive"><span>Penerimaan dari pelanggan</span><span>+<?= $fmt($cfInSales) ?></span></div>
            <div class="row-kv indent negative"><span>Pembayaran beban operasional</span><span>(<?= $fmt($cfOutOps) ?>)</span></div>
            <?php foreach ($cfCatRows as $c): ?>
            <div class="row-kv indent" style="font-size:9.5pt;padding-left:40px;color:#555">
                <span>↳ <?= htmlspecialchars($c['category']) ?> (<?= $c['payment_method'] ?>)</span>
                <span>–<?= $fmt($c['total']) ?></span>
            </div>
            <?php endforeach; ?>
            <div class="row-kv bold <?= $cfNet>=0?'positive':'negative' ?>"><span>Net Kas Operasional</span><span><?= ($cfNet>=0?'+':'').$fmt($cfNet) ?></span></div>
        </div>

        <div class="section">
            <h2>II. Aktivitas Investasi</h2>
            <div class="row-kv indent"><span>Pembelian aset tetap</span><span>Rp 0</span></div>
            <div class="row-kv bold"><span>Net Kas Investasi</span><span>Rp 0</span></div>
        </div>

        <div class="section">
            <h2>III. Aktivitas Pendanaan</h2>
            <div class="row-kv indent"><span>Setoran / penarikan modal</span><span>Rp 0</span></div>
            <div class="row-kv bold"><span>Net Kas Pendanaan</span><span>Rp 0</span></div>
        </div>

        <div class="row-kv result <?= $cfNet>=0?'positive':'negative' ?>">
            <span>KENAIKAN (PENURUNAN) KAS BERSIH</span>
            <span><?= ($cfNet>=0?'+':'').$fmt($cfNet) ?></span>
        </div>
        <?php
        $body = ob_get_clean();
        printPage("Laporan Arus Kas", $pLabel, $bizName, $body);
        exit;
    }

    // ── PDF: Neraca ───────────────────────────────────────────────
    if ($type === 'pdf_balance') {
        ob_start();
        ?>
        <table>
            <tr>
                <th colspan="3">ASET</th>
                <th colspan="3">LIABILITAS & EKUITAS</th>
            </tr>
            <tr>
                <td colspan="3">
                    <?php foreach (array_filter($coa,fn($a)=>$a['type']==='asset') as $a): ?>
                    <div class="row-kv" style="margin-bottom:3px">
                        <span class="indent" style="font-size:9.5pt"><code><?= $a['code'] ?></code> <?= htmlspecialchars($a['name']) ?></span>
                        <span><?= $fmt($a['balance']) ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="row-kv bold positive" style="border-top:2px solid #333;margin-top:6px;padding-top:4px">
                        <span>Total Aset</span><span><?= $fmt($assetTotal) ?></span>
                    </div>
                </td>
                <td colspan="3">
                    <div style="font-weight:bold;margin-bottom:6px;color:#842029">Liabilitas</div>
                    <?php foreach (array_filter($coa,fn($a)=>$a['type']==='liability') as $a): ?>
                    <div class="row-kv" style="margin-bottom:3px">
                        <span class="indent" style="font-size:9.5pt"><code><?= $a['code'] ?></code> <?= htmlspecialchars($a['name']) ?></span>
                        <span><?= $fmt($a['balance']) ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="row-kv bold negative" style="border-top:1px solid #ccc;margin:6px 0;padding-top:4px"><span>Total Liabilitas</span><span><?= $fmt($liabTotal) ?></span></div>
                    <div style="font-weight:bold;margin-bottom:6px;color:#6f42c1;margin-top:12px">Ekuitas</div>
                    <?php foreach (array_filter($coa,fn($a)=>$a['type']==='equity') as $a): ?>
                    <div class="row-kv" style="margin-bottom:3px">
                        <span class="indent" style="font-size:9.5pt"><code><?= $a['code'] ?></code> <?= htmlspecialchars($a['name']) ?></span>
                        <span><?= $fmt($a['balance']) ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="row-kv" style="margin-bottom:3px"><span class="indent">Laba Bersih (ditambahkan)</span><span><?= $fmt($netProfit) ?></span></div>
                    <div class="row-kv bold" style="border-top:2px solid #333;margin-top:6px;padding-top:4px;color:#6f42c1">
                        <span>Total Liabilitas + Ekuitas</span><span><?= $fmt($liabTotal+$equityTotal+$netProfit) ?></span>
                    </div>
                </td>
            </tr>
        </table>
        <div style="text-align:center;padding:8px;font-size:9.5pt;color:<?= abs($assetTotal-($liabTotal+$equityTotal+$netProfit))<1?'#1a5c2f':'#8b0000' ?>">
            <?= abs($assetTotal-($liabTotal+$equityTotal+$netProfit))<1 ? '✓ Neraca Seimbang' : '⚠ Periksa entri jurnal — neraca tidak seimbang' ?>
        </div>
        <?php
        $body = ob_get_clean();
        printPage("Neraca (Balance Sheet)", $pLabel, $bizName, $body);
        exit;
    }

    // ── PDF: Jurnal ───────────────────────────────────────────────
    if ($type === 'pdf_journal') {
        ob_start();
        ?>
        <table>
            <thead>
                <tr>
                    <th>No. Jurnal</th><th>Tanggal</th><th>Deskripsi</th>
                    <th>Tipe</th><th class="num">Debit (Rp)</th><th class="num">Kredit (Rp)</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($journals as $j): ?>
            <tr>
                <td><?= htmlspecialchars($j['entry_number']) ?></td>
                <td><?= date('d/m/Y',strtotime($j['entry_date'])) ?></td>
                <td><?= htmlspecialchars(mb_substr($j['description'],0,50)) ?></td>
                <td><?= ucfirst($j['reference_type']) ?></td>
                <td class="num"><?= $fmt($j['total_debit']) ?></td>
                <td class="num"><?= $fmt($j['total_credit']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!empty($journals)): ?>
            <tr class="total-row">
                <td colspan="4" style="text-align:right">Total</td>
                <td class="num"><?= $fmt(array_sum(array_column($journals,'total_debit'))) ?></td>
                <td class="num"><?= $fmt(array_sum(array_column($journals,'total_credit'))) ?></td>
            </tr>
            <?php endif; ?>
            <?php if (empty($journals)): ?>
            <tr><td colspan="6" style="text-align:center;color:#888">Belum ada jurnal pada periode ini</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        <?php
        $body = ob_get_clean();
        printPage("Jurnal Umum", $pLabel, $bizName, $body);
        exit;
    }
}

// Fallback
redirect('/admin/accounting.php');
