<?php
$layout = $layout ?? '';
$baseUrl = defined('APP_BASE_URL') ? APP_BASE_URL : '/aplikasi-depot-air';
$footerScripts = $footerScripts ?? [];
$extraScripts = $extraScripts ?? [];
$footerScripts = array_merge($footerScripts, $extraScripts);
$closeMain = $closeMain ?? false;
?>
<?php if ($layout === 'landing'): ?>
<footer class="foot">
  <div class="wrap">
    <div>
      <b class="big">HYDRO FLOW</b>
      <p>Kelola depot air lebih mudah, dari galon sampai gas 3 kg.</p>
    </div>
    <div>
      <small>MENU</small>
      <a href="<?= $baseUrl ?>/landing.php">Beranda</a>
      <a href="#info">Information</a>
      <a href="<?= $baseUrl ?>/auth/login.php">Login</a>
    </div>
    <div>
      <small>KONTAK</small>
      <span>Batam, Kepulauan Riau</span>
      <span>halo@hydroflow.id</span>
    </div>
  </div>
</footer>
<?php endif; ?>
<?php if ($closeMain): ?>
  </main>
<?php endif; ?>
<?php foreach ($footerScripts as $script): ?>
<script src="<?= htmlspecialchars($script, ENT_QUOTES, 'UTF-8') ?>"></script>
<?php endforeach; ?>
<?php if (!empty($inlineScript)): ?>
<script><?= $inlineScript ?></script>
<?php endif; ?>
</body>
</html>
