<?php
/**
 * 产品归档页（按原型 products.html）。
 *
 * 楼层 = 产品分组；每层最多 10 件、每页最多 10 个楼层（第 11 个楼层分页）。
 * 分组顺序取「产品分组管理」里的排序字段（从低到高）。
 *
 * @package GMProductCore
 */

defined( 'ABSPATH' ) || exit;

$gm_query = $GLOBALS['wp_query'] ?? null;
$gm_posts = $gm_query instanceof WP_Query ? (array) $gm_query->posts : array();

$gm = \GMProductCore\Frontend\TemplateContext::for_archive(
	$gm_posts,
	array(
		'title'       => __( 'Battery Products', 'gm-product-core' ),
		'description' => __( 'Browse our battery products by specification. Each product page lists its technical data, datasheets and certifications.', 'gm-product-core' ),
		'empty_text'  => __( 'No products found.', 'gm-product-core' ),
	)
);

$gm['floors'] = \GMProductCore\Frontend\TemplateContext::floors( (array) $gm['items'], 'group', 10 );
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
	<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'gm-product-core' ); ?></a>
	/ <?php echo esc_html( (string) $gm['title'] ); ?>
</div>

<section class="hero">
	<div class="container">
		<h1><?php echo esc_html( (string) $gm['title'] ); ?></h1>
		<p><?php echo esc_html( (string) $gm['description'] ); ?></p>
	</div>
</section>

<div class="container section">
	<?php
	// 顶部：所有分组按钮，供快速筛选。按分组排序字段（从低到高）排列。
	$gm_groups = get_terms(
		array(
			'taxonomy'   => 'gm_product_group',
			'hide_empty' => false,
		)
	);

	if ( is_array( $gm_groups ) && $gm_groups ) :
		usort(
			$gm_groups,
			static function ( $a, $b ) {
				$sa = (int) get_term_meta( (int) $a->term_id, '_gm_group_sort_order', true );
				$sb = (int) get_term_meta( (int) $b->term_id, '_gm_group_sort_order', true );

				if ( $sa !== $sb ) {
					return $sa <=> $sb;
				}

				return strcasecmp( (string) $a->name, (string) $b->name );
			}
		);
		?>
		<div class="pills" style="margin-bottom:22px">
			<?php foreach ( $gm_groups as $gm_group ) : ?>
				<?php if ( ! $gm_group instanceof WP_Term ) : ?>
					<?php continue; ?>
				<?php endif; ?>
				<a class="pill" href="<?php echo esc_url( (string) get_term_link( $gm_group ) ); ?>">
					<?php echo esc_html( (string) $gm_group->name ); ?>
					<?php echo '<span style="opacity:.6">(' . (int) $gm_group->count . ')</span>'; ?>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<div class="filter-bar">
		<span>
			<?php
			/* translators: %d: 产品数量 */
			echo esc_html( sprintf( __( '%d products', 'gm-product-core' ), count( (array) $gm['items'] ) ) );
			?>
		</span>
		<a class="link-more" href="<?php echo esc_url( \GMProductCore\Services\URLService::product_types_link() ); ?>">
			<?php esc_html_e( 'Browse by Product Type →', 'gm-product-core' ); ?>
		</a>
	</div>

	<?php
	\GMProductCore\Frontend\TemplateLoader::part( 'parts/floors.php', $gm );
	\GMProductCore\Frontend\TemplateLoader::part( 'parts/pagination.php', $gm );
	?>
</div>

<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/cta.php', $gm ); ?>

<?php
get_footer();
