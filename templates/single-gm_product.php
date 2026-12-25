<?php
/**
 * 产品详情页（按 frontend-prototype/product-single.html）。
 *
 * 2026-12 改版：两列信息模块（左规格 / 右资料与关联内容）、模块标题前缀、
 * 顶部快速导航、移动端吸底操作条。
 *
 * @package GMProductCore
 */

defined( 'ABSPATH' ) || exit;

$gm_post = get_queried_object();

if ( ! $gm_post instanceof WP_Post ) {
	return;
}

$gm = \GMProductCore\Frontend\TemplateContext::for_product( $gm_post );

// SEO：各区块标题前缀优先用产品自己的 Product Key，空则回退品牌 + 类型 + 型号。
$gm_brand = (string) \GMProductCore\Support\Settings::get( 'frontend.brand_name', '' );

if ( '' === $gm_brand ) {
	$gm_brand = (string) get_bloginfo( 'name' );
}

$gm_model_prefix = trim( $gm_brand . ' ' . (string) $gm['type_label'] . ' ' . (string) $gm['model'] );
$gm_model_prefix = '' !== $gm_model_prefix ? $gm_model_prefix . ' ' : '';

$gm_product_key  = trim( (string) ( $gm['product_key'] ?? '' ) );
$gm_section_text = '' !== $gm_product_key
	? $gm_product_key
	: trim( $gm_brand . ' ' . (string) $gm['type_label'] . ' ' . (string) $gm['model'] );

// 询价按钮固定显示：价格可见时用折扣文案，否则用通用询价文案。
$gm_price_visible = ! empty( $gm['price']['visible'] ) && '' !== (string) $gm['price']['value'];
$gm_inquiry_label = $gm_price_visible
	? __( 'Request Discounts', 'gm-product-core' )
	: __( 'Request a Quote', 'gm-product-core' );

$gm_datasheet_url  = (string) ( $gm['datasheets'][0]['url'] ?? '' );
$gm_show_datasheet = isset( $gm['cta']['datasheet'] ) && '' !== $gm_datasheet_url;
$gm_datasheet_text = isset( $gm['cta']['datasheet'] )
	? (string) $gm['cta']['datasheet']['label']
	: __( 'Download Datasheet', 'gm-product-core' );

$gm_inquiry_href = \GMProductCore\Inquiry\Services\Renderer::cta_href(
	\GMProductCore\Services\URLService::contact_link()
);
$gm_inquiry_attr = \GMProductCore\Inquiry\Services\Renderer::trigger_attr();

$gm_sticky_enabled = '0' !== (string) \GMProductCore\Support\Settings::get( 'frontend.mobile_sticky_actions', '1' );
$gm_has_side       = $gm['datasheets'] || $gm['certificates'] || $gm['applications'] || $gm['services'];
$gm_has_grid       = $gm['specs'] || $gm_has_side;
$gm_single_col     = ! $gm['specs'] || ! $gm_has_side;

// 顶部快速导航：只列出实际有内容的区块（内容全部留在页面里，SEO 无损失）。
$gm_nav = array();

if ( $gm['specs'] ) {
	$gm_nav['specifications'] = __( 'Specifications', 'gm-product-core' );
}

if ( $gm['datasheets'] ) {
	$gm_nav['datasheet'] = __( 'Datasheet', 'gm-product-core' );
}

if ( $gm['certificates'] ) {
	$gm_nav['certificates'] = __( 'Certificates', 'gm-product-core' );
}

if ( $gm['applications'] ) {
	$gm_nav['applications'] = __( 'Applications', 'gm-product-core' );
}

if ( $gm['services'] ) {
	$gm_nav['services'] = __( 'Customization', 'gm-product-core' );
}

if ( '' !== trim( (string) $gm['content'] ) ) {
	$gm_nav['overview'] = __( 'Overview', 'gm-product-core' );
}

if ( $gm['faqs'] ) {
	$gm_nav['faq'] = __( 'FAQ', 'gm-product-core' );
}

get_header();
?>
<div class="breadcrumb">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'gm-product-core' ); ?></a> /
	<a href="<?php echo esc_url( \GMProductCore\Services\URLService::archive_link( 'gm_product' ) ); ?>"><?php esc_html_e( 'Products', 'gm-product-core' ); ?></a>
	<?php foreach ( $gm['groups'] as $gm_group ) : ?>
		/ <a href="<?php echo esc_url( (string) $gm_group['permalink'] ); ?>"><?php echo esc_html( (string) $gm_group['name'] ); ?></a>
	<?php endforeach; ?>
	/ <?php echo esc_html( (string) $gm['title'] ); ?>
</div>

<main class="gm-product-main<?php echo $gm_sticky_enabled ? ' has-sticky-actions' : ''; ?>">
	<section class="container section gm-product-hero">
		<div class="two-col">
			<div>
				<div class="gallery-main">
					<?php if ( '' !== (string) ( $gm['gallery'][0]['url'] ?? '' ) ) : ?>
						<img src="<?php echo esc_url( (string) $gm['gallery'][0]['url'] ); ?>" alt="<?php echo esc_attr( (string) ( $gm['gallery'][0]['alt'] ?? $gm['title'] ) ); ?>" />
					<?php else : ?>
						<span><?php esc_html_e( 'No image', 'gm-product-core' ); ?></span>
					<?php endif; ?>
				</div>
				<?php if ( count( $gm['gallery'] ) > 1 ) : ?>
					<div class="thumbs">
						<?php foreach ( array_slice( $gm['gallery'], 1, 6 ) as $gm_img ) : ?>
							<img class="thumb" src="<?php echo esc_url( (string) $gm_img['url'] ); ?>" alt="<?php echo esc_attr( (string) $gm_img['alt'] ); ?>" loading="lazy" />
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<div class="product-summary">
				<h1><?php echo esc_html( (string) $gm['title'] ); ?></h1>

				<?php if ( '' !== (string) $gm['short_desc'] ) : ?>
					<p><?php echo esc_html( (string) $gm['short_desc'] ); ?></p>
				<?php endif; ?>

				<?php if ( $gm['features'] ) : ?>
					<ul class="product-features">
						<?php foreach ( $gm['features'] as $gm_feature ) : ?>
							<li><?php echo esc_html( (string) $gm_feature ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<div class="pills">
					<?php if ( '' !== (string) $gm['type_label'] && '' !== (string) $gm['type_link'] ) : ?>
						<a class="pill" href="<?php echo esc_url( (string) $gm['type_link'] ); ?>"><?php echo esc_html( (string) $gm['type_label'] ); ?></a>
					<?php endif; ?>
					<?php foreach ( $gm['groups'] as $gm_group ) : ?>
						<a class="pill" href="<?php echo esc_url( (string) $gm_group['permalink'] ); ?>"><?php echo esc_html( (string) $gm_group['name'] ); ?></a>
					<?php endforeach; ?>
					<?php if ( '' !== (string) $gm['model'] ) : ?>
						<span class="pill"><?php echo esc_html( (string) $gm['model'] ); ?></span>
					<?php endif; ?>
				</div>

				<?php if ( $gm_price_visible ) : ?>
					<p class="product-price">
						<span class="product-price__label"><?php esc_html_e( 'Sample Price', 'gm-product-core' ); ?></span>
						<strong class="product-price__value">
							<?php echo esc_html( trim( (string) $gm['price']['value'] . ' ' . (string) $gm['price']['currency'] ) ); ?>
						</strong>
						<span class="product-stock"><?php esc_html_e( 'In Stock.', 'gm-product-core' ); ?></span>
					</p>
				<?php endif; ?>

				<div class="product-actions">
					<a class="btn btn--primary" href="<?php echo esc_url( $gm_inquiry_href ); ?>"<?php echo $gm_inquiry_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
						<span><?php echo esc_html( $gm_inquiry_label ); ?></span>
						<span class="btn__arrow" aria-hidden="true">&rarr;</span>
					</a>
					<?php if ( $gm_show_datasheet ) : ?>
						<a class="btn btn--outline" href="<?php echo esc_url( $gm_datasheet_url ); ?>" target="_blank" rel="noopener">
							<span><?php echo esc_html( $gm_datasheet_text ); ?></span>
							<span class="btn__arrow" aria-hidden="true">&darr;</span>
						</a>
					<?php endif; ?>
				</div>

				<?php if ( isset( $gm['cta']['technical_consultation'] ) ) : ?>
					<a class="product-support-link" href="<?php echo esc_url( \GMProductCore\Services\URLService::resolve_link( (string) $gm['cta']['technical_consultation']['url'] ) ); ?>">
						<?php echo esc_html( (string) $gm['cta']['technical_consultation']['label'] ); ?> &rarr;
					</a>
				<?php endif; ?>
			</div>
		</div>
	</section>

	<?php if ( $gm_nav ) : ?>
		<nav class="gm-product-nav" aria-label="<?php esc_attr_e( 'Product sections', 'gm-product-core' ); ?>">
			<div class="gm-product-nav__inner container">
				<?php foreach ( $gm_nav as $gm_anchor => $gm_label ) : ?>
					<a href="#<?php echo esc_attr( (string) $gm_anchor ); ?>"><?php echo esc_html( (string) $gm_label ); ?></a>
				<?php endforeach; ?>
			</div>
		</nav>
	<?php endif; ?>

	<?php if ( $gm_has_grid ) : ?>
		<section class="container section gm-product-details">
			<div class="gm-product-grid<?php echo $gm_single_col ? ' is-single' : ''; ?>">
				<?php if ( $gm['specs'] ) : ?>
					<div class="gm-panel gm-panel--specs" id="specifications">
						<div class="gm-panel__head">
							<h2 class="gm-panel__title">
								<?php if ( '' !== $gm_section_text ) : ?>
									<span class="gm-panel__prefix"><?php echo esc_html( $gm_section_text ); ?></span>
								<?php endif; ?>
								<?php esc_html_e( 'Technical Specifications', 'gm-product-core' ); ?>
							</h2>
						</div>
						<div class="gm-table-wrap">
							<table class="spec-table">
								<tr>
									<th><?php esc_html_e( 'Parameter', 'gm-product-core' ); ?></th>
									<th><?php esc_html_e( 'Specification', 'gm-product-core' ); ?></th>
								</tr>
								<?php foreach ( $gm['specs'] as $gm_spec ) : ?>
									<tr>
										<td><?php echo esc_html( (string) $gm_spec['label'] ); ?></td>
										<td>
											<?php echo esc_html( (string) $gm_spec['value'] ); ?>
											<?php if ( '' !== (string) $gm_spec['unit'] ) : ?>
												<?php echo esc_html( (string) $gm_spec['unit'] ); ?>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</table>
						</div>
					</div>
				<?php endif; ?>

				<?php if ( $gm_has_side ) : ?>
					<div class="gm-product-side">
						<?php if ( $gm['datasheets'] ) : ?>
							<section class="gm-panel gm-panel--mini" id="datasheet">
								<div class="gm-panel__head">
									<h2 class="gm-panel__title gm-panel__title--mini">
										<?php if ( '' !== $gm_section_text ) : ?>
											<span class="gm-panel__prefix"><?php echo esc_html( $gm_section_text ); ?></span>
										<?php endif; ?>
										<?php esc_html_e( 'Datasheet', 'gm-product-core' ); ?>
									</h2>
									<span class="gm-panel__count"><?php echo esc_html( (string) count( $gm['datasheets'] ) ); ?></span>
								</div>
								<div class="gm-datasheet-list">
									<?php foreach ( $gm['datasheets'] as $gm_sheet ) : ?>
										<?php
										$gm_meta = array_filter( array( (string) $gm_sheet['version'], (string) $gm_sheet['language'] ) );
										?>
										<a class="gm-datasheet-row" href="<?php echo esc_url( (string) $gm_sheet['url'] ); ?>" target="_blank" rel="noopener">
											<span class="gm-datasheet-row__icon" aria-hidden="true">PDF</span>
											<span class="gm-datasheet-row__text">
												<strong><?php echo esc_html( (string) $gm_sheet['title'] ); ?></strong>
												<?php if ( $gm_meta ) : ?>
													<small><?php echo esc_html( implode( ' · ', $gm_meta ) ); ?></small>
												<?php endif; ?>
											</span>
											<span class="gm-datasheet-row__arrow" aria-hidden="true">&darr;</span>
										</a>
									<?php endforeach; ?>
								</div>
							</section>
						<?php endif; ?>

						<?php
						$gm_mini_panels = array(
							'certificates' => array(
								'id'    => 'certificates',
								'label' => __( 'Certificates', 'gm-product-core' ),
								'items' => $gm['certificates'],
								'icon'  => '&#10003;',
							),
							'applications' => array(
								'id'    => 'applications',
								'label' => __( 'Applications', 'gm-product-core' ),
								'items' => $gm['applications'],
								'icon'  => '&#9670;',
							),
							'services'     => array(
								'id'    => 'services',
								'label' => __( 'Customization Services', 'gm-product-core' ),
								'items' => $gm['services'],
								'icon'  => '&#9881;',
							),
						);
						?>
						<?php foreach ( $gm_mini_panels as $gm_panel ) : ?>
							<?php if ( empty( $gm_panel['items'] ) ) : ?>
								<?php continue; ?>
							<?php endif; ?>
							<section class="gm-panel gm-panel--mini" id="<?php echo esc_attr( (string) $gm_panel['id'] ); ?>">
								<div class="gm-panel__head">
									<h2 class="gm-panel__title gm-panel__title--mini">
										<?php if ( '' !== $gm_section_text && 'services' !== (string) $gm_panel['id'] ) : ?>
											<span class="gm-panel__prefix"><?php echo esc_html( $gm_section_text ); ?></span>
										<?php endif; ?>
										<?php echo esc_html( (string) $gm_panel['label'] ); ?>
									</h2>
									<span class="gm-panel__count"><?php echo esc_html( (string) count( (array) $gm_panel['items'] ) ); ?></span>
								</div>
								<div class="gm-mini-grid">
									<?php foreach ( (array) $gm_panel['items'] as $gm_item ) : ?>
										<a class="gm-mini-item" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>">
											<span class="gm-mini-item__icon">
												<?php if ( '' !== (string) $gm_item['icon_url'] ) : ?>
													<img src="<?php echo esc_url( (string) $gm_item['icon_url'] ); ?>" alt="" loading="lazy" />
												<?php else : ?>
													<?php echo $gm_panel['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 固定字符实体 ?>
												<?php endif; ?>
											</span>
											<span class="gm-mini-item__label"><?php echo esc_html( (string) $gm_item['title'] ); ?></span>
										</a>
									<?php endforeach; ?>
								</div>
							</section>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( '' !== trim( (string) $gm['content'] ) ) : ?>
		<section id="overview" class="container section">
			<h2 class="section-title"><?php echo esc_html( ( '' !== $gm_section_text ? $gm_section_text . ' ' : '' ) . __( 'Product Overview', 'gm-product-core' ) ); ?></h2>
			<div class="content-copy">
				<?php
				// 不用 the_content 全链：某些主题/插件会忽略传入值或把它清空。
				echo wp_kses_post( wpautop( strip_shortcodes( do_shortcode( (string) $gm['content'] ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 已转义
				?>
			</div>
		</section>
	<?php endif; ?>

	<?php if ( $gm['faqs'] ) : ?>
		<section id="faq" class="container section">
			<div class="section-head">
				<h2 class="section-title"><?php esc_html_e( 'Hot FAQ', 'gm-product-core' ); ?></h2>
				<a class="link-more" href="<?php echo esc_url( \GMProductCore\Services\URLService::archive_link( 'gm_faq' ) ); ?>">
					<?php esc_html_e( 'More FAQs >>', 'gm-product-core' ); ?>
				</a>
			</div>
			<?php foreach ( (array) $gm['faq_groups'] as $gm_group ) : ?>
				<h3 class="faq-group-title"><?php echo esc_html( (string) $gm_group['name'] ); ?></h3>
				<div class="accordion">
					<?php foreach ( (array) $gm_group['items'] as $gm_item ) : ?>
						<details>
							<summary><?php echo esc_html( (string) $gm_item['title'] ); ?></summary>
							<div class="answer">
								<?php echo \GMProductCore\Frontend\TemplateContext::faq_answer( $gm_item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 已内部转义 ?>
							</div>
						</details>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>
		</section>
	<?php endif; ?>

	<?php if ( $gm['related'] ) : ?>
		<section class="container section">
			<h2 class="section-title"><?php esc_html_e( 'Related Products', 'gm-product-core' ); ?></h2>
			<div class="grid">
				<?php foreach ( $gm['related'] as $gm_item ) : ?>
					<article class="card card--product">
						<?php if ( '' !== (string) $gm_item['thumb_url'] ) : ?>
							<div class="card-media"><img src="<?php echo esc_url( (string) $gm_item['thumb_url'] ); ?>" alt="" loading="lazy" /></div>
						<?php endif; ?>
						<div class="card-body">
							<h3><a href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>"><?php echo esc_html( (string) $gm_item['title'] ); ?></a></h3>
							<b><a class="link-more" href="<?php echo esc_url( (string) $gm_item['permalink'] ); ?>"><?php esc_html_e( 'View Product →', 'gm-product-core' ); ?></a></b>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>
</main>

<?php if ( $gm_sticky_enabled && ( $gm_show_datasheet || '' !== $gm_inquiry_href ) ) : ?>
	<div class="product-sticky-actions" aria-label="<?php esc_attr_e( 'Product actions', 'gm-product-core' ); ?>">
		<a class="btn btn--primary" href="<?php echo esc_url( $gm_inquiry_href ); ?>"<?php echo $gm_inquiry_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<span><?php echo esc_html( $gm_inquiry_label ); ?></span>
		</a>
		<?php if ( $gm_show_datasheet ) : ?>
			<a class="btn btn--outline" href="<?php echo esc_url( $gm_datasheet_url ); ?>" target="_blank" rel="noopener">
				<span><?php echo esc_html( $gm_datasheet_text ); ?></span>
			</a>
		<?php endif; ?>
	</div>
<?php endif; ?>

<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/cta.php', $gm ); ?>

<?php
get_footer();
