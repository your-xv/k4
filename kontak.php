<?php
require 'inc.php';
head('Contact Us', 'kontak');
?>
<h2>Contact Us</h2>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr))">
  <div class="card"><b>Hubungi kami</b>
    <p class="mu" style="margin:6px 0 14px">Tim kami siap membantu pemesanan dan pertanyaan Anda.</p>
    <p style="margin:8px 0"><span class="mu">Telepon / WhatsApp</span><br>0859-4288-3252</p>
    <p style="margin:8px 0"><span class="mu">Email</span><br>def112618@gmail.com</p>
    <p style="margin:8px 0"><span class="mu">Alamat</span><br>Jl. cangkir No.24, Sei Putih Tengah, Kec. Medan Petisah, Kota Medan, Sumatera Utara</p>
    <p style="margin:8px 0"><span class="mu">Jam operasional</span><br>Setiap hari, 08.00 – 21.00</p>
  </div>
  <div class="card"><b>Kirim pesan</b>
    <form action="https://wa.me/6281234567890" method="get" target="_blank" rel="noopener">
      <label>Pesan</label><textarea name="text" rows="4" required></textarea>
      <p><button class="p">Kirim lewat WhatsApp</button></p>
    </form>
  </div>
</div>
<?php foot();
