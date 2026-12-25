<?php
/**
 * 单个 Product Type 的产品列表页。
 *
 * 结构：头图（通栏）→ 标题 + 简介 → 产品列表 → 富文本详情 → CTA
 *
 * @package GMProductCore
 */

defined( 'ABSPATH' ) || exit;

$gm_type_key = (string) get_query_var( 'gm_product_type' );
$gm          = \GMProductCore\Frontend\TemplateContext::for_product_type( $gm_type_key );

if ( null === $gm ) {
	global $wp_query;

	if ( $wp_query instanceof WP_Query ) {
		$wp_query->set_404();
	}

	status_header( 404 );
	get_header();
	echo '<div class="container section"><h1>' . esc_html__( 'Product type not found', 'gm-product-core' ) . '</h1></div>';
	get_footer();

	return;
}

get_header();
?>
<div class="breadcrumb">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'gm-product-core' ); ?></a> /
	<a href="<?php echo esc_url( \GMProductCore\Services\URLService::product_types_link() ); ?>"><?php esc_html_e( 'Product Types', 'gm-product-core' ); ?></a> /
	<?php echo esc_html( (string) $gm['label'] ); ?>
</div>

<?php if ( '' !== (string) $gm['hero_url'] ) : ?>
	<div class="gm-hero-image">
		<img src="<?php echo esc_url( (string) $gm['hero_url'] ); ?>" alt="<?php echo esc_attr( (string) $gm['label'] ); ?>" loading="eager" />
	</div>
<?php endif; ?>

<section class="hero">
	<div class="container">
		<h1><?php echo esc_html( (string) $gm['label'] ); ?></h1>
		<?php if ( '' !== (string) $gm['intro'] ) : ?>
			<p><?php echo esc_html( (string) $gm['intro'] ); ?></p>
		<?php endif; ?>
	</div>
</section>

<div class="container section">
	<?php
	$gm['empty_text'] = __( 'No products of this type yet.', 'gm-product-core' );
	\GMProductCore\Frontend\TemplateLoader::part( 'parts/cards.php', $gm );
	?>
</div>

<?php if ( '' !== trim( (string) $gm['description'] ) ) : ?>
	<section class="container section">
		<div class="content-copy">
			<?php
			// 只跑短代码与自动分段，不走 the_content 全链。
			// 原因：部分主题/插件（如 Elementor 的 Post Content）会忽略传入值、
			// 直接输出"当前全局文章"，导致此处莫名出现一篇无关文章。
			echo wp_kses_post( wpautop( strip_shortcodes( do_shortcode( (string) $gm['description'] ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 已转义
			?>
		</div>
	</section>
<?php endif; ?>

<?php if ( ! empty( $gm['knowledge'] ) ) : ?>
	<section class="container section knowledge-section">
		<h2 class="section-title"><?php echo esc_html( (string) $gm['knowledge_title'] ); ?></h2>
		<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/knowledge.php', $gm ); ?>
	</section>
<?php endif; ?>

<?php if ( ! empty( $gm['faqs'] ) ) : ?>
	<section class="container section">
		<h2 class="section-title"><?php echo esc_html( (string) $gm['label'] . ' ' . __( 'FAQ', 'gm-product-core' ) ); ?></h2>
		<div class="accordion">
			<?php foreach ( $gm['faqs'] as $gm_faq ) : ?>
				<details>
					<summary><?php echo esc_html( (string) $gm_faq['title'] ); ?></summary>
					<div class="answer">
						<?php echo \GMProductCore\Frontend\TemplateContext::faq_answer( $gm_faq ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 已内部转义 ?>
					</div>
				</details>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>

<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/cta.php', array() ); ?>

<?php
get_footer();
