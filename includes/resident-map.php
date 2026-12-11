<?php
/**
 * Small Brgy. Wawa map (same drawing as the admin Live Dashboard map).
 * Set before including:
 *   $mapCenter = [x, y]   point to centre on, in map-base pixels (760 × 532)
 *   $mapHeight = 268      height of the map box in px
 *   $mapPins   = [['type' => 'fire', 'x' => 125, 'y' => 264], ...]  (pin tip, map-base pixels)
 *   $mapYou    = [x, y] or null   blue "you are here" dot
 */
$mapCenter = $mapCenter ?? [190, 250];
$mapHeight = $mapHeight ?? 268;
$mapPins   = $mapPins ?? [];
$mapYou    = $mapYou ?? null;
$ico = '../assets/img/icons/';
?>
<div class="bcn-res-map" style="height: <?= (int) $mapHeight ?>px; --cx: <?= (int) $mapCenter[0] ?>px; --cy: <?= (int) $mapCenter[1] ?>px">
  <div class="bcn-map-base">
    <img class="bcn-map-layer" src="<?= $ico ?>map-water-park.svg" width="760" height="532" alt="">
    <?php
    $blocks = [[38,38,171,114],[238,38,133,114],[399,38,105,114],[38,181,171,105],[238,181,133,105],[399,181,105,105],[532,181,190,105],[38,314,171,67],[238,314,133,76],[399,314,105,86],[532,314,190,76]];
    $roads  = [[0,160,760,13],[0,296,760,10],[217,0,13,532],[380,0,10,494],[513,0,11,494],[0,19,760,6]];
    foreach ($blocks as [$l,$t,$w,$h]) echo "<div class=\"bcn-map-block\" style=\"left:{$l}px;top:{$t}px;width:{$w}px;height:{$h}px\"></div>";
    foreach ($roads as [$l,$t,$w,$h])  echo "<div class=\"bcn-map-road\" style=\"left:{$l}px;top:{$t}px;width:{$w}px;height:{$h}px\"></div>";
    ?>
    <img class="bcn-map-layer" src="<?= $ico ?>map-boundary.svg" width="760" height="532" alt="">
    <?php foreach ([['PUROK 1',57,57],['PUROK 2',257,57],['PUROK 3',57,200],['PUROK 4',257,200],['PUROK 5',551,200],['PUROK 6',257,328],['PARK',570,95]] as [$label,$l,$t]): ?>
      <span class="bcn-map-label" style="left:<?= $l ?>px;top:<?= $t ?>px"><?= $label ?></span>
    <?php endforeach; ?>
    <div class="bcn-hall-marker" style="left:408px;top:104px">
      <span class="bcn-hall-icon"><img src="<?= $ico ?>home.svg" width="13" height="13" alt=""></span>
      Brgy. Hall
    </div>
    <?php foreach ($mapPins as $p): ?>
      <span class="bcn-pulse is-<?= e($p['type']) ?>" style="left:<?= (int) $p['x'] ?>px;top:<?= (int) $p['y'] - 18 ?>px"></span>
      <span class="bcn-pin is-static" style="left:<?= (int) $p['x'] ?>px;top:<?= (int) $p['y'] ?>px">
        <img src="<?= $ico ?>pin-<?= e($p['type']) ?>.svg" class="bcn-pin-shape" alt="">
        <img src="<?= $ico ?>pin-icon-<?= e($p['type']) ?>.svg" class="bcn-pin-icon" alt="">
      </span>
    <?php endforeach; ?>
    <?php if ($mapYou): ?>
      <span class="bcn-res-you" style="left:<?= (int) $mapYou[0] ?>px;top:<?= (int) $mapYou[1] ?>px" title="You are here"></span>
    <?php endif; ?>
  </div>
</div>
