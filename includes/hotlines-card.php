      <section class="bcn-card bcn-res-card">
        <h2 class="bcn-h3 mb-0">Emergency hotlines</h2>
        <ul class="bcn-res-hotlines">
          <?php foreach ($hotlines as $h): ?>
            <li>
              <span class="bcn-res-hotline-icon"><?= icon('phone', 18) ?></span>
              <span class="d-flex flex-column flex-grow-1 min-w-0">
                <span class="bcn-body-strong"><?= e($h['name']) ?></span>
                <span class="bcn-caption text-secondary-bcn"><?= e($h['phone_no']) ?></span>
              </span>
              <a href="tel:<?= e(preg_replace('/[^\d+]/', '', $h['phone_no'])) ?>" class="bcn-link-red">Call</a>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
