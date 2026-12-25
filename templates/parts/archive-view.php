<?php
/**
 * 归档页通用外壳：hero + breadcrumb + 卡片 + CTA。
 *
 * @package GMProductCore
 *
 * @var array $gm
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="breadcrumb">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'gm-product-core' ); ?></a>
	/ <?php echo esc_html( (string) $gm['title'] ); ?>
</div>

<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/archive-hero.php', $gm ); ?>

<div class="container section">
	<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/cards.php', $gm ); ?>
	<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/pagination.php', $gm ); ?>
</div>

<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/cta.php', $gm ); ?>
