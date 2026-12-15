<?php
/**
 * Product loop start — Tailwind responsive grid.
 *
 * Used by the stock related / up-sells / cross-sells sections. The
 * archive (shop) template hardcodes the same grid in archive-product.php.
  * @version 0.0.0-dev (unaudited against a specific WooCommerce release; bump after checking)
*/
if ( ! defined( 'ABSPATH' ) ) exit;
?>
<ul class="products grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6" role="list">
