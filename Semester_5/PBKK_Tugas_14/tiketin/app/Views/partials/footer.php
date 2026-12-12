<?php /** Penutup: undangan + nama yang terpotong tepi bawah. $slim = versi pendek untuk halaman dalam. */ ?>
<footer class="footer<?= ! empty($slim) ? ' slim' : '' ?>">
  <div class="top">
    <div class="invite rv">
      <h2>Ada acara<br>minggu ini.</h2>
      <a class="btn" href="<?= site_url('events') ?>">Lihat jadwal lengkap</a>
    </div>
    <ul class="links rv">
      <li><a href="<?= site_url('events') ?>">Semua acara</a></li>
      <li><a href="<?= site_url('register') ?>">Buat akun</a></li>
      <li><a href="mailto:<?= esc(setting('support_email', 'bantuan@tiketin.test')) ?>"><?= esc(setting('support_email', 'bantuan@tiketin.test')) ?></a></li>
      <li><a href="<?= site_url('login') ?>">Masuk pengelola</a></li>
    </ul>
  </div>
  <span></span>
  <?php if (empty($slim)): ?>
  <p class="credits">Foto via Wikimedia Commons: <a href="https://commons.wikimedia.org/wiki/File:A_large_crowd_enjoys_a_music_concert_illuminated_by_colorful_lights_and_a_stunning_stage_display.jpg">kerumunan konser</a> oleh Shixart1985, <a href="https://creativecommons.org/licenses/by/2.0">CC BY 2.0</a>; <a href="https://commons.wikimedia.org/w/index.php?curid=201684628">Silje Nergaard di Jazz på Jølst</a> oleh Tore Sætre, <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a>; <a href="https://commons.wikimedia.org/w/index.php?curid=78935787">Gamelan Pasinaon Omah Kendeng</a> oleh Kurnia Yaumil Fajar, <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a>; <a href="https://commons.wikimedia.org/wiki/File:Canting_Batik_Tulis.jpg">Canting batik tulis</a> oleh Ivuvisual, <a href="https://creativecommons.org/licenses/by-sa/4.0">CC BY-SA 4.0</a>; <a href="https://commons.wikimedia.org/w/index.php?curid=194512257">Sate di lapak kaki lima</a> oleh PattayaPatrol, <a href="https://creativecommons.org/licenses/by-sa/4.0/">CC BY-SA 4.0</a>; <a href="https://commons.wikimedia.org/wiki/File:Gallery_exhibition_(13721585945).jpg">Pameran galeri</a> oleh kargaltsev, <a href="https://creativecommons.org/licenses/by/2.0">CC BY 2.0</a>; <a href="https://commons.wikimedia.org/wiki/File:Peserta_Jakarta_International_Marathon_2024.jpg">Peserta Jakarta International Marathon 2024</a> oleh Infineos, <a href="https://creativecommons.org/licenses/by-sa/4.0">CC BY-SA 4.0</a>; <a href="https://commons.wikimedia.org/wiki/File:Audience_Of_Sudeshna_Mukherjee%27s_Talk_On_Gender_Equality_Digital_Rights_And_AI_Ethics_-_WikiConference_India_2026_-_Kochi_2026-09-05_04077.jpg">Peserta WikiConference India 2026</a> oleh Gangulybiswarup, <a href="https://creativecommons.org/licenses/by/4.0">CC BY 4.0</a>; klip <a href="https://commons.wikimedia.org/wiki/File:Saron_Gamelan_Pelog_koleksi_jurusan_Karawitan_ISBI_Bandung.webm">saron gamelan pelog ISBI Bandung</a> oleh Muthi'ah Zahra, <a href="https://creativecommons.org/licenses/by-sa/4.0">CC BY-SA 4.0</a>.</p>
  <?php endif ?>
  <div class="legal"><span>© <?= date('Y') ?> TIKETIN · Tugas PBKK, CodeIgniter 4</span><span>Surabaya, Jawa Timur</span></div>
  <div class="cropped" aria-hidden="true">Tiketin</div>
</footer>
