<?php
declare(strict_types=1);

$layout = (string) ($layout ?? '');
$baseUrl = defined('APP_BASE_URL') ? APP_BASE_URL : '/aplikasi-depot-air';
$rawFooterScripts = is_array($footerScripts ?? null) ? $footerScripts : [];
$rawExtraScripts = is_array($extraScripts ?? null) ? $extraScripts : [];
$closeMain = (bool) ($closeMain ?? false);

$validScripts = [];
foreach (array_merge($rawFooterScripts, $rawExtraScripts) as $script) {
    if (!is_string($script)) {
        continue;
    }
    $trimmed = trim($script);
    if ($trimmed === '') {
        continue;
    }
    if (str_starts_with($trimmed, '/') && !str_starts_with($trimmed, '//') && !str_contains($trimmed, '..')) {
        $validScripts[] = $trimmed;
    } elseif (preg_match('#^https://(cdn\.jsdelivr\.net|fonts\.googleapis\.com)/#i', $trimmed)) {
        $validScripts[] = $trimmed;
    }
}
?>
<?php if ($layout === 'landing'): ?>
<footer class="hf-landing-footer">
  <div class="hf-landing-wrap hf-landing-footer-grid">
    <div>
      <b class="fs-5 text-primary">HYDRO FLOW</b>
      <p class="text-muted mt-2 mb-0 small">Kelola depot air lebih mudah, dari galon sampai gas 3 kg.</p>
    </div>
    <div>
      <small>MENU</small>
      <a href="<?= htmlspecialchars($baseUrl . '/landing.php', ENT_QUOTES, 'UTF-8') ?>">Beranda</a>
      <a href="#info">Informasi</a>
      <a href="<?= htmlspecialchars($baseUrl . '/auth/login.php', ENT_QUOTES, 'UTF-8') ?>">Login</a>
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
  <footer class="hf-app-footer">
    &copy; 2026 Hydro Flow &mdash; Aplikasi Pengelolaan Depot Air
  </footer>
</div>
<?php endif; ?>
<?php foreach ($validScripts as $script): ?>
<script src="<?= htmlspecialchars($script, ENT_QUOTES, 'UTF-8') ?>"></script>
<?php endforeach; ?>
<?php if (!empty($inlineScript) && is_string($inlineScript)): ?>
<script><?= $inlineScript ?></script>
<?php endif; ?>
</body>
</html>
