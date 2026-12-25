<?php
/**
 * 客户自动回复邮件模板（参考 Your Brand 品牌邮件视觉）。
 *
 * @package GMProductCore
 *
 * @var array<string,mixed> $gm_email 模板变量。
 */

defined( 'ABSPATH' ) || exit;

$gm_email = wp_parse_args(
	(array) $gm_email,
	array(
		'brand'         => 'Your Brand',
		'tagline'       => 'POWERING YOUR WORLD',
		'title'         => __( 'Thank You for Your Inquiry!', 'gm-product-core' ),
		'greeting'      => '',
		'intro_html'    => '',
		'rows'          => array(),
		'button_text'   => __( 'Visit Website', 'gm-product-core' ),
		'button_url'    => home_url( '/' ),
		'signature_html' => '',
		'footer_line'   => __( 'Professional Battery Manufacturer | OEM & ODM Solutions', 'gm-product-core' ),
		'website'       => home_url( '/' ),
	)
);
?>
<!doctype html>
<html lang="en">
<body style="margin:0;padding:0;background:#eef3f8;">
	<div style="background:#eef3f8;padding:26px 12px;">
		<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #dfe7ef;border-radius:10px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;color:#243342;">
			<tr>
				<td style="padding:28px 30px 18px;text-align:center;border-bottom:1px solid #e6edf4;">
					<div style="font-size:28px;line-height:1.2;font-weight:bold;letter-spacing:1px;color:#0b4a7a;"><?php echo esc_html( (string) $gm_email['brand'] ); ?></div>
					<div style="margin-top:8px;font-size:11px;letter-spacing:3px;color:#7b8b99;text-transform:uppercase;"><?php echo esc_html( (string) $gm_email['tagline'] ); ?></div>
				</td>
			</tr>
			<tr>
				<td style="padding:28px 30px 10px;">
					<h1 style="margin:0 0 18px;font-size:24px;line-height:1.3;color:#0b3d66;font-weight:bold;"><?php echo esc_html( (string) $gm_email['title'] ); ?></h1>
					<?php if ( '' !== (string) $gm_email['greeting'] ) : ?>
						<p style="margin:0 0 10px;font-size:14px;line-height:1.7;color:#243342;"><?php echo esc_html( (string) $gm_email['greeting'] ); ?></p>
					<?php endif; ?>
					<div style="font-size:14px;line-height:1.7;color:#3a4c5c;"><?php echo wp_kses_post( (string) $gm_email['intro_html'] ); ?></div>
				</td>
			</tr>
			<?php if ( ! empty( $gm_email['rows'] ) ) : ?>
				<tr>
					<td style="padding:18px 30px 0;">
						<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background:#eef5fb;border:1px solid #d9e8f4;border-radius:8px;">
							<tr>
								<td style="padding:16px 18px 6px;" colspan="2">
									<div style="font-size:13px;font-weight:bold;letter-spacing:1.5px;color:#0b3d66;text-transform:uppercase;"><?php esc_html_e( 'Inquiry Summary', 'gm-product-core' ); ?></div>
								</td>
							</tr>
							<?php foreach ( (array) $gm_email['rows'] as $gm_label => $gm_value ) : ?>
								<tr>
									<td style="padding:10px 18px;border-top:1px solid #d9e8f4;font-size:13px;line-height:1.6;color:#6b7b89;width:38%;"><?php echo esc_html( (string) $gm_label ); ?></td>
									<td style="padding:10px 18px;border-top:1px solid #d9e8f4;font-size:13px;line-height:1.6;color:#0b3d66;font-weight:bold;text-align:right;word-break:break-word;"><?php echo nl2br( esc_html( (string) $gm_value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nl2br 包装已转义文本 ?></td>
								</tr>
							<?php endforeach; ?>
						</table>
					</td>
				</tr>
			<?php endif; ?>
			<tr>
				<td style="padding:22px 30px 4px;">
					<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
						<tr>
							<td align="center" style="background:#185a92;border-radius:6px;">
								<a href="<?php echo esc_url( (string) $gm_email['button_url'] ); ?>" style="display:block;padding:14px 18px;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none;"><?php echo esc_html( (string) $gm_email['button_text'] ); ?></a>
							</td>
						</tr>
					</table>
				</td>
			</tr>
			<tr>
				<td style="padding:20px 30px 8px;">
					<div style="font-size:14px;line-height:1.7;color:#243342;"><?php echo wp_kses_post( (string) $gm_email['signature_html'] ); ?></div>
				</td>
			</tr>
			<tr>
				<td style="padding:16px 30px 24px;border-top:1px solid #e6edf4;text-align:center;">
					<div style="font-size:11px;line-height:1.7;color:#7b8b99;"><?php echo esc_html( (string) $gm_email['footer_line'] ); ?></div>
					<div style="font-size:11px;line-height:1.7;color:#7b8b99;">
						<a href="<?php echo esc_url( (string) $gm_email['website'] ); ?>" style="color:#276b9a;text-decoration:none;"><?php echo esc_html( (string) wp_parse_url( (string) $gm_email['website'], PHP_URL_HOST ) ); ?></a>
					</div>
				</td>
			</tr>
		</table>
	</div>
</body>
</html>
