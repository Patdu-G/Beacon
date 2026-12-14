<?php if ($pages > 1): ?>
        <nav class="bcn-pager" aria-label="Pages">
<?php if ($page > 1): ?>
          <a href="<?= e($pageUrl($page - 1)) ?>">← Prev</a>
<?php endif; ?>
<?php foreach (page_numbers($page, $pages) as $p): ?>
<?php if ($p === null): ?>
          <span aria-hidden="true">…</span>
<?php else: ?>
          <a href="<?= e($pageUrl($p)) ?>"<?= $p === $page ? ' class="active" aria-current="page"' : '' ?>><?= number_format($p) ?></a>
<?php endif; ?>
<?php endforeach; ?>
<?php if ($page < $pages): ?>
          <a href="<?= e($pageUrl($page + 1)) ?>">Next →</a>
<?php endif; ?>
        </nav>
<?php endif; ?>
