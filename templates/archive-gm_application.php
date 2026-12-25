<?php
/**
 * 应用归档页。
 *
 * @package GMProductCore
 */

defined( 'ABSPATH' ) || exit;

$gm_query = $GLOBALS['wp_query'] ?? null;
$gm_posts = $gm_query instanceof WP_Query ? (array) $gm_query->posts : array();

$gm = \GMProductCore\Frontend\TemplateContext::for_archive(
	$gm_posts,
	array(
		'title'       => __( 'Battery Applications', 'gm-product-core' ),
		'description' => __( 'Find the battery solution for your application, with recommended battery types and voltages.', 'gm-product-core' ),
		'empty_text'  => __( 'No applications found.', 'gm-product-core' ),
	)
);

// 每页 100 条；排序字段由 Frontend::sort_archives_by_order() 统一处理。
$gm['paging'] = \GMProductCore\Frontend\TemplateContext::paginate_items( (array) $gm['items'], 100, (int) get_query_var( 'paged' ) );
$gm['items']  = $gm['paging']['items'];

$gm['banner']      = \GMProductCore\Homepage\ArchiveBanner::get( 'applications', (string) $gm['title'], (string) $gm['description'] );
$gm['title']       = $gm['banner']['title'];
$gm['description'] = $gm['banner']['description'];

if ( (int) get_query_var( 'paged' ) > (int) $gm['paging']['max_pages'] ) {
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
}

get_header();
\GMProductCore\Frontend\TemplateLoader::part( 'parts/archive-view.php', $gm );
get_footer();
