<?php
/**
 * FAQ 归档页（按原型 faqs.html：左侧分类导航 + 右侧折叠面板；无单条详情页）。
 *
 * @package GMProductCore
 */

defined( 'ABSPATH' ) || exit;

$gm = \GMProductCore\Frontend\TemplateContext::for_faq_archive();
$gm['banner']      = \GMProductCore\Homepage\ArchiveBanner::get( 'faqs', (string) $gm['title'], (string) $gm['description'] );
$gm['title']       = $gm['banner']['title'];
$gm['description'] = $gm['banner']['description'];

get_header();
?>
<div class="breadcrumb">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'gm-product-core' ); ?></a>
	/ <?php echo esc_html( (string) $gm['title'] ); ?>
</div>

<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/archive-hero.php', $gm ); ?>

<div class="container section">
	<?php if ( empty( $gm['groups'] ) ) : ?>
		<p class="empty-note"><?php echo esc_html( (string) $gm['empty_text'] ); ?></p>
	<?php else : ?>
		<div class="category-layout">
			<nav class="side-nav" aria-label="<?php esc_attr_e( 'FAQ categories', 'gm-product-core' ); ?>">
				<?php foreach ( $gm['groups'] as $gm_group ) : ?>
					<a href="#faq-<?php echo esc_attr( (string) $gm_group['slug'] ); ?>"><?php echo esc_html( (string) $gm_group['name'] ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div>
				<?php foreach ( $gm['groups'] as $gm_group ) : ?>
					<section class="faq-category" id="faq-<?php echo esc_attr( (string) $gm_group['slug'] ); ?>">
						<h2><?php echo esc_html( (string) $gm_group['name'] ); ?></h2>
						<div class="accordion">
							<?php foreach ( $gm_group['items'] as $gm_item ) : ?>
								<details>
									<summary><?php echo esc_html( (string) $gm_item['title'] ); ?></summary>
									<div class="answer">
										<?php echo \GMProductCore\Frontend\TemplateContext::faq_answer( $gm_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 已内部转义 ?>
									</div>
								</details>
							<?php endforeach; ?>
						</div>
					</section>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>
</div>

<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/cta.php', $gm ); ?>

<?php
get_footer();
