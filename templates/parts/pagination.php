<?php
/**
 * 通用分页部件。
 *
 * 楼层页面的分页是「按楼层切」的（每页 10 个楼层），
 * 与 WordPress 的 posts_per_page 无关，所以页码由上下文算好后传进来。
 *
 * @package GMProductCore
 *
 * @var array $gm
 */

defined( 'ABSPATH' ) || exit;

$gm_paging = (array) ( $gm['paging'] ?? array() );
$gm_max    = (int) ( $gm_paging['max_pages'] ?? 1 );
$gm_paged  = (int) ( $gm_paging['paged'] ?? 1 );

if ( $gm_max <= 1 ) {
	return;
}

$gm_links = paginate_links(
	array(
		'total'     => $gm_max,
		'current'   => $gm_paged,
		'type'      => 'array',
		'mid_size'  => 2,
		'prev_text' => '&lsaquo;',
		'next_text' => '&rsaquo;',
	)
);

if ( ! is_array( $gm_links ) || ! $gm_links ) {
	return;
}
?>
<nav class="gm-pagination" aria-label="<?php esc_attr_e( 'Pagination', 'gm-product-core' ); ?>">
	<?php foreach ( $gm_links as $gm_link ) : ?>
		<?php echo wp_kses_post( $gm_link ); ?>
	<?php endforeach; ?>
</nav>
