<?php
/**
 * 产品分组归档页：头图（通栏）→ 标题 + 简介 → 产品列表 → 富文本详情 → CTA
 *
 * @package GMProductCore
 */

defined( 'ABSPATH' ) || exit;

$gm_term = get_queried_object();

if ( ! $gm_term instanceof WP_Term ) {
	return;
}

$gm_query = $GLOBALS['wp_query'] ?? null;
$gm_posts = $gm_query instanceof WP_Query ? (array) $gm_query->posts : array();

// 兜底：主查询为空时，按 term 自己查一次，避免"分组有产品但页面是空的"。
if ( ! $gm_posts ) {
	$gm_posts = get_posts(
		array(
			'post_type'      => 'gm_product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
			'tax_query'      => array(
				array(
					'taxonomy'         => 'gm_product_group',
					'field'            => 'term_id',
					'terms'            => array( (int) $gm_term->term_id ),
					'include_children' => false,
				),
			),
		)
	);
}

$gm_intro  = (string) get_term_meta( (int) $gm_term->term_id, '_gm_group_intro', true );
$gm_hero   = (int) get_term_meta( (int) $gm_term->term_id, '_gm_group_hero_id', true );
$gm_hero   = $gm_hero > 0 ? (string) wp_get_attachment_image_url( $gm_hero, 'full' ) : '';

$gm = \GMProductCore\Frontend\TemplateContext::for_archive(
	$gm_posts,
	array(
		'title'       => (string) $gm_term->name,
		'description' => '' !== $gm_intro ? $gm_intro : wp_strip_all_tags( strip_shortcodes( (string) $gm_term->description ) ),
		'empty_text'  => __( 'No products in this group yet.', 'gm-product-core' ),
	)
);

// 知识科普：该分组关联的文章（WordPress 自带 post），在下方区块展示。
$gm['knowledge']       = \GMProductCore\Frontend\TemplateContext::knowledge_for_group( (int) $gm_term->term_id );
$gm['knowledge_title'] = \GMProductCore\Frontend\TemplateContext::knowledge_heading( (string) $gm_term->name );

$gm_children = ( new \GMProductCore\Repositories\ProductGroupRepository() )->children( (int) $gm_term->term_id );

// 该分组下实际存在的 Product Type（用于顶部快速筛选）。
$gm_active_type = isset( $_GET['gm_type'] ) ? sanitize_key( wp_unslash( (string) $_GET['gm_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$gm_type_terms  = array();

foreach ( (array) $gm_posts as $gm_row ) {
	if ( ! $gm_row instanceof WP_Post ) {
		continue;
	}

	$gm_key = (string) get_post_meta( (int) $gm_row->ID, '_gm_product_type', true );

	if ( '' !== $gm_key ) {
		$gm_type_terms[ $gm_key ] = (string) ( \GMProductCore\Fields\ProductTypeRegistry::get( $gm_key )['label'] ?? $gm_key );
	}
}

// 应用类型筛选（只影响列表，不影响上方标签的完整性）。
if ( '' !== $gm_active_type ) {
	$gm['items'] = array_values(
		array_filter(
			(array) $gm['items'],
			static function ( $item ) use ( $gm_active_type ) {
				return (string) get_post_meta( (int) ( $item['id'] ?? 0 ), '_gm_product_type', true ) === $gm_active_type;
			}
		)
	);

	$gm['empty_text'] = __( 'No products of this type in this group yet.', 'gm-product-core' );
}

/*
 * 楼层：每层最多 10 件产品（第 11 件起折叠，仍输出到 DOM）；
 * 每页最多 10 个楼层（类型），第 11 个楼层起进入第 2 页。
 * 分页是按楼层切的，必须在 get_header() 之前算，越界页才能干净地走 404。
 */
$gm['floors'] = \GMProductCore\Frontend\TemplateContext::floors( (array) $gm['items'], 'type', 10 );
$gm['paging'] = \GMProductCore\Frontend\TemplateContext::paginate_floors( $gm['floors'], 10, (int) get_query_var( 'paged' ) );
$gm['floors'] = $gm['paging']['floors'];

if ( (int) get_query_var( 'paged' ) > (int) $gm['paging']['max_pages'] ) {
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
}

get_header();
?>
<div class="breadcrumb">
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'gm-product-core' ); ?></a> /
	<a href="<?php echo esc_url( \GMProductCore\Services\URLService::archive_link( 'gm_product' ) ); ?>"><?php esc_html_e( 'Products', 'gm-product-core' ); ?></a> /
	<?php echo esc_html( (string) $gm_term->name ); ?>
</div>

<?php if ( '' !== $gm_hero ) : ?>
	<div class="gm-hero-image">
		<img src="<?php echo esc_url( $gm_hero ); ?>" alt="<?php echo esc_attr( (string) $gm_term->name ); ?>" loading="eager" />
	</div>
<?php endif; ?>

<section class="hero">
	<div class="container">
		<h1><?php echo esc_html( (string) $gm['title'] ); ?></h1>
		<?php if ( '' !== (string) $gm['description'] ) : ?>
			<p><?php echo esc_html( (string) $gm['description'] ); ?></p>
		<?php endif; ?>
		<?php if ( $gm_children ) : ?>
			<div class="pills" style="justify-content:center">
				<?php foreach ( $gm_children as $gm_child ) : ?>
					<?php if ( ! $gm_child instanceof WP_Term ) : ?>
						<?php continue; ?>
					<?php endif; ?>
					<a class="pill" href="<?php echo esc_url( \GMProductCore\Services\URLService::term_link( $gm_child ) ); ?>">
						<?php echo esc_html( (string) $gm_child->name ); ?>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</section>

<div class="container section">
	<?php if ( $gm_type_terms ) : ?>
		<div class="pills" style="margin:0 0 22px">
			<?php foreach ( $gm_type_terms as $gm_tkey => $gm_tlabel ) : ?>
				<?php $gm_is_active = $gm_active_type === $gm_tkey; ?>
				<a class="pill" style="<?php echo $gm_is_active ? 'background:#1769aa;color:#fff' : ''; ?>"
					href="<?php echo esc_url( $gm_is_active ? (string) get_term_link( $gm_term ) : add_query_arg( 'gm_type', $gm_tkey, (string) get_term_link( $gm_term ) ) ); ?>">
					<?php echo esc_html( $gm_tlabel ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php
	// 若已按类型筛选，$gm['items'] 里只剩该类型，楼层自然只剩一层。
	\GMProductCore\Frontend\TemplateLoader::part( 'parts/floors.php', $gm );
	\GMProductCore\Frontend\TemplateLoader::part( 'parts/pagination.php', $gm );
	?>
</div>

<?php if ( '' !== trim( (string) $gm_term->description ) ) : ?>
	<section class="container section">
		<div class="content-copy">
			<?php
			// 同上：不用 the_content 全链，避免被主题/插件替换成"当前文章"。
			echo wp_kses_post( wpautop( strip_shortcodes( do_shortcode( (string) $gm_term->description ) ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 已转义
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

<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/cta.php', $gm ); ?>

<?php
get_footer();
