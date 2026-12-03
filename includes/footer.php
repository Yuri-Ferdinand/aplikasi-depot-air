<?php
$footerScripts = $footerScripts ?? [];
$extraScripts = $extraScripts ?? [];
$footerScripts = array_merge($footerScripts, $extraScripts);
$closeMain = $closeMain ?? false;
?>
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
