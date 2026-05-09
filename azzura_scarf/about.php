<?php require_once 'includes/config.php'; $pageTitle = 'Tentang Kami'; include 'includes/header.php'; ?>
<meta name="app-url" content="<?= APP_URL ?>">
<div class="bg-white border-bottom py-4">
    <div class="container">
        <h1 style="font-family:'Cormorant Garamond',serif;font-size:1.8rem;color:var(--primary)">Tentang Kami</h1>
    </div>
</div>
<div class="container py-6" style="padding-top:4rem;padding-bottom:4rem">
    <div class="row g-5 align-items-center mb-6">
        <div class="col-lg-6">
            <div class="section-eyebrow">Our Story</div>
            <h2 class="section-title">Azzura Scarf, Lahir dari Cinta</h2>
            <div class="section-divider"></div>
            <p class="text-muted mb-3" style="line-height:1.9">Azzura Scarf berdiri pada tahun 2019 di Bandung, Jawa Barat. Berawal dari keresahan seorang muslimah yang sulit menemukan hijab berkualitas dengan harga terjangkau, kami hadir dengan misi sederhana: menghadirkan koleksi hijab premium untuk setiap perempuan Indonesia.</p>
            <p class="text-muted mb-4" style="line-height:1.9">Nama "Azzura" terinspirasi dari warna biru langit yang melambangkan keluasan, kebebasan, dan keanggunan. Kami percaya bahwa setiap perempuan memiliki hak untuk tampil cantik dan percaya diri setiap harinya.</p>
            <div class="d-flex gap-4">
                <?php foreach ([['2019','Tahun Berdiri'],['500+','Koleksi Produk'],['10K+','Pelanggan Puas'],['4.9★','Rating']] as $s): ?>
                <div class="text-center">
                    <div style="font-family:'Cormorant Garamond',serif;font-size:1.8rem;font-weight:700;color:var(--primary)"><?= $s[0] ?></div>
                    <div style="font-size:0.78rem;color:var(--text-muted)"><?= $s[1] ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-lg-6">
            <div style="background:linear-gradient(135deg,var(--blush),var(--accent-light));border-radius:20px;height:400px;display:flex;align-items:center;justify-content:center;">
                <div class="text-center">
                    <div style="font-family:'Cormorant Garamond',serif;font-size:5rem;color:var(--secondary);opacity:0.3;line-height:1">AZ</div>
                    <div style="font-size:0.85rem;color:var(--secondary);letter-spacing:4px">AZZURA SCARF</div>
                    <div style="font-size:0.75rem;color:var(--text-muted);margin-top:0.5rem">Since 2019 • Bandung, Indonesia</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Values -->
    <div class="row g-4 mt-3">
        <div class="col-12 text-center mb-2">
            <div class="section-eyebrow">Nilai Kami</div>
            <h3 class="section-title">Apa yang Kami Percaya</h3>
            <div class="section-divider mx-auto"></div>
        </div>
        <?php
        $values = [
            ['bi-gem','Kualitas Premium','Setiap produk melewati quality control ketat. Kami tidak berkompromi soal kualitas.'],
            ['bi-heart','Dibuat dengan Cinta','Dari pemilihan bahan hingga pengemasan, semua kami lakukan dengan penuh kasih.'],
            ['bi-people','Komunitas Perempuan','Kami bangga membangun komunitas perempuan Muslim yang saling menginspirasi.'],
            ['bi-globe','Ramah Lingkungan','Kami berkomitmen menggunakan bahan yang ramah lingkungan dan proses produksi yang bertanggung jawab.'],
        ];
        foreach ($values as $v):
        ?>
        <div class="col-md-6 col-lg-3">
            <div class="feature-card h-100">
                <div class="feature-icon-wrap"><i class="bi <?= $v[0] ?>"></i></div>
                <h6><?= $v[1] ?></h6>
                <p><?= $v[2] ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
