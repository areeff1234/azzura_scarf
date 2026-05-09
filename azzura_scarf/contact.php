<?php require_once 'includes/config.php'; $pageTitle = 'Kontak'; include 'includes/header.php'; ?>
<meta name="app-url" content="<?= APP_URL ?>">
<div class="bg-white border-bottom py-4"><div class="container"><h1 style="font-family:'Cormorant Garamond',serif;font-size:1.8rem;color:var(--primary)">Hubungi Kami</h1></div></div>
<div class="container py-5">
    <div class="row g-5">
        <div class="col-lg-5">
            <div class="section-eyebrow">Get in Touch</div>
            <h2 class="section-title">Kami Siap Membantu</h2>
            <div class="section-divider"></div>
            <p class="text-muted mb-4">Punya pertanyaan, saran, atau ingin berkolaborasi? Jangan ragu untuk menghubungi kami!</p>
            <div class="d-flex flex-column gap-4">
                <?php
                $contacts = [
                    ['bi-whatsapp','WhatsApp','text-success','Senin - Sabtu, 08:00 - 21:00','+62 812-3456-7890'],
                    ['bi-envelope','Email','text-accent','Balasan dalam 1x24 jam','hello@azzura-scarf.com'],
                    ['bi-instagram','Instagram','text-danger','Follow untuk update terbaru','@azzurascarf.id'],
                    ['bi-geo-alt','Alamat','text-primary','Kunjungi showroom kami','Jl. Rancabali No. 15, Bandung'],
                ];
                foreach ($contacts as $c):
                ?>
                <div class="d-flex gap-3">
                    <div style="width:48px;height:48px;background:var(--blush);border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                        <i class="bi <?= $c[0] ?> fs-5 <?= $c[2] ?>"></i>
                    </div>
                    <div>
                        <div class="fw-semibold" style="color:var(--primary)"><?= $c[1] ?></div>
                        <div class="text-muted" style="font-size:0.82rem"><?= $c[3] ?></div>
                        <div style="color:var(--secondary);font-size:0.9rem"><?= $c[4] ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="bg-white border rounded-3 p-4">
                <h5 style="font-family:'Cormorant Garamond',serif;color:var(--primary);margin-bottom:1.5rem">Kirim Pesan</h5>
                <form>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Nama</label><input type="text" class="form-control" placeholder="Nama Anda" required></div>
                        <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" placeholder="nama@email.com" required></div>
                        <div class="col-12"><label class="form-label">Subjek</label><input type="text" class="form-control" placeholder="Topik pesan Anda"></div>
                        <div class="col-12"><label class="form-label">Pesan</label><textarea class="form-control" rows="5" placeholder="Tuliskan pesan Anda di sini..." required></textarea></div>
                        <div class="col-12">
                            <button type="submit" class="btn" style="background:var(--primary);color:var(--accent-light);padding:0.85rem 2.5rem;font-weight:600">
                                <i class="bi bi-send me-2"></i>Kirim Pesan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php include 'includes/footer.php'; ?>
