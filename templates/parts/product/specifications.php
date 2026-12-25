<?php
/**
 * 产品技术参数。
 *
 * @package GMProductCore
 *
 * @var array $gm 模板上下文。
 */

defined( 'ABSPATH' ) || exit;

// 没有可用参数时整块不输出（空模块自动隐藏）。
if ( empty( $gm['specs'] ) ) {
	return;
}
?>
<section class="gm-section">
	<h2 class="gm-section__title"><?php esc_html_e( 'Technical specifications', 'gm-product-core' ); ?></h2>
	<table class="gm-specs">
		<tbody>
			<?php foreach ( $gm['specs'] as $gm_spec ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( (string) $gm_spec['label'] ); ?></th>
					<td>
						<?php echo esc_html( (string) $gm_spec['value'] ); ?>
						<?php if ( '' !== (string) $gm_spec['unit'] ) : ?>
							<span class="gm-specs__unit"><?php echo esc_html( (string) $gm_spec['unit'] ); ?></span>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</section>
