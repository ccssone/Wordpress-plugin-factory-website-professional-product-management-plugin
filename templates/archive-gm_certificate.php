<?php
/**
 * 认证归档页：按电池类型自动分组 + 自定义 Certificate Groups 分楼层。
 *
 * 证书按 `_gm_certificate_type_targets` 自动进入对应电池类型组，
 * 同时保留手动 `gm_certificate_group` 分组；两者都没有的归入 Other。
 * 每页最多 100 张证书，每层默认展示 10 张。
 *
 * @package GMProductCore
 */

defined( 'ABSPATH' ) || exit;

$gm_query = $GLOBALS['wp_query'] ?? null;
$gm_posts = $gm_query instanceof WP_Query ? (array) $gm_query->posts : array();

$gm = \GMProductCore\Frontend\TemplateContext::for_archive(
	$gm_posts,
	array(
		'title'       => __( 'Certifications', 'gm-product-core' ),
		'description' => __( 'Certifications and compliance documents that apply to our battery products.', 'gm-product-core' ),
		'empty_text'  => __( 'No certifications found.', 'gm-product-core' ),
	)
);

$gm['paging'] = \GMProductCore\Frontend\TemplateContext::paginate_items( (array) $gm['items'], 100, (int) get_query_var( 'paged' ) );
$gm['items']  = $gm['paging']['items'];
$gm['floors'] = \GMProductCore\Frontend\TemplateContext::certificate_floors( (array) $gm['items'], 10 );

$gm['banner']      = \GMProductCore\Homepage\ArchiveBanner::get( 'certificates', (string) $gm['title'], (string) $gm['description'] );
$gm['title']       = $gm['banner']['title'];
$gm['description'] = $gm['banner']['description'];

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

<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/archive-hero.php', $gm ); ?>

<div class="container section">
	<?php
	\GMProductCore\Frontend\TemplateLoader::part( 'parts/floors.php', $gm );
	\GMProductCore\Frontend\TemplateLoader::part( 'parts/pagination.php', $gm );
	?>
</div>

<?php \GMProductCore\Frontend\TemplateLoader::part( 'parts/cta.php', $gm ); ?>

<?php
get_footer();
