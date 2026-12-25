<?php
/**
 * Homepage CTA。
 *
 * 询盘模块接入：只保留原有 CTA 按钮；按钮唤起弹窗，页面不再追加可见表单区块。
 *
 * @var array<string,mixed> $gm
 */

defined( 'ABSPATH' ) || exit;

$gm_cta = (array) ( $gm['cta'] ?? array() );

if ( empty( $gm_cta['status'] ) || '' === trim( (string) $gm_cta['heading'] ) ) {
	return;
}

$gm_button_url = (string) $gm_cta['button_url'];

// CTA 的 no-JS 回退统一到联系页：历史设置里的 mailto 不再直接作为链接输出。
if ( preg_match( '#^mailto:#i', $gm_button_url ) ) {
	$gm_button_url = \GMProductCore\Services\URLService::contact_link();
}

$gm_has_button = '' !== (string) $gm_cta['button_text'] && '' !== $gm_button_url;

$gm_inquiry_href = \GMProductCore\Inquiry\Services\Renderer::cta_href( $gm_button_url );
$gm_inquiry_attr = \GMProductCore\Inquiry\Services\Renderer::trigger_attr();
?>
<section class="cta gm-home-cta" id="contact">
	<div class="container cta-inner">
		<div>
			<h2><?php echo esc_html( (string) $gm_cta['heading'] ); ?></h2>
			<?php if ( '' !== (string) $gm_cta['description'] ) : ?>
				<p><?php echo esc_html( (string) $gm_cta['description'] ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $gm_has_button ) : ?>
			<a class="btn" href="<?php echo esc_url( $gm_inquiry_href ); ?>"<?php echo $gm_inquiry_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
				<?php echo esc_html( (string) $gm_cta['button_text'] ); ?> <span aria-hidden="true">→</span>
			</a>
		<?php endif; ?>
	</div>
</section>

<?php
echo \GMProductCore\Inquiry\Services\Renderer::modal(
	0,
	array( 'title' => __( 'Contact our Team', 'gm-product-core' ) )
); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Renderer 内部已转义
?>

<?php if ( $gm_has_button ) : ?>
	<div class="mobile-cta">
		<a class="btn" href="<?php echo esc_url( $gm_inquiry_href ); ?>"<?php echo $gm_inquiry_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<?php echo esc_html( (string) $gm_cta['button_text'] ); ?> <span aria-hidden="true">→</span>
		</a>
	</div>
<?php endif; ?>
