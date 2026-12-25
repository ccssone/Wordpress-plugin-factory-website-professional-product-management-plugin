<?php
/**
 * 邮件模板渲染。
 *
 * 变量白名单化；客户邮件永远不包含内部备注、负责人、IP、访客轨迹。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Email;

use GMProductCore\Inquiry\Repositories\SubmissionRepository;
use GMProductCore\Inquiry\Services\Countries;
use GMProductCore\Inquiry\Services\ProductCatalog;
use GMProductCore\Inquiry\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * 变量替换与 HTML 包装。
 */
final class EmailTemplateRenderer {

	/**
	 * 允许的变量。
	 *
	 * @return string[]
	 */
	public static function variables(): array {
		return array(
			'inquiry_id',
			'customer_name',
			'customer_email',
			'company_name',
			'phone',
			'products',
			'product_type',
			'purchase_quantity',
			'destination_country',
			'postal_code',
			'requirements',
			'source_page',
			'inquiry_summary',
			'admin_inquiry_url',
			'company_contact',
		);
	}

	/**
	 * 提交数据 → 变量。
	 *
	 * @param array<string,mixed> $submission 提交。
	 * @return array<string,string>
	 */
	public function variables_map( array $submission ): array {
		$id       = (int) $submission['id'];
		$products = ( new SubmissionRepository() )->products( $id );
		$config   = MailSettings::config();

		$names = array();

		foreach ( $products as $product ) {
			$label = (string) $product['name'];

			if ( '' !== (string) $product['model'] ) {
				$label .= ' (' . (string) $product['model'] . ')';
			}

			$names[] = $label;
		}

		$type_label = (string) $submission['product_type'];

		if ( '' !== $type_label ) {
			$type_label = ProductCatalog::type_label( $type_label );
		}

		$quantity = (string) $submission['purchase_quantity'];
		$country  = (string) $submission['destination_country'];

		$summary = array_filter(
			array(
				$names ? implode( ', ', $names ) : '',
				'' !== $type_label ? $type_label : '',
				'' !== $quantity ? $quantity : '',
				'' !== $country ? $country : '',
			)
		);

		$contact = trim( (string) $config['from_name'] . ' <' . (string) $config['from_email'] . '>' );

		return array(
			'inquiry_id'          => (string) $submission['reference'],
			'customer_name'       => (string) $submission['customer_name'],
			'customer_email'      => (string) $submission['customer_email'],
			'company_name'        => (string) ( $submission['company_name'] ?? '' ),
			'phone'               => (string) ( $submission['phone'] ?? '' ),
			'products'            => $names ? implode( ', ', $names ) : '—',
			'product_type'        => $type_label ? $type_label : '—',
			'purchase_quantity'   => '' !== $quantity ? $quantity : '—',
			'destination_country' => '' !== $country ? $country : '—',
			'postal_code'         => (string) $submission['postal_code'],
			'requirements'        => (string) $submission['requirements'],
			'source_page'         => trim( (string) $submission['source_page_title'] . ' — ' . (string) $submission['source_page_url'] ),
			'inquiry_summary'     => $summary ? implode( ' · ', $summary ) : '—',
			'admin_inquiry_url'   => admin_url( 'admin.php?page=gm-inquiry-detail&id=' . $id ),
			'company_contact'     => $contact,
		);
	}

	/**
	 * 替换变量（HTML 安全）。
	 *
	 * @param string              $template 模板。
	 * @param array<string,string> $vars    变量。
	 */
	public function render( string $template, array $vars ): string {
		$replace = array();

		foreach ( self::variables() as $key ) {
			$replace[ '{{' . $key . '}}' ] = (string) ( $vars[ $key ] ?? '' );
		}

		return (string) strtr( $template, $replace );
	}

	/**
	 * 渲染为 HTML 正文。
	 *
	 * @param string              $template 纯文本模板（保留换行）。
	 * @param array<string,string> $vars    变量。
	 */
	public function to_html( string $template, array $vars ): string {
		$escaped = array();

		foreach ( $vars as $key => $value ) {
			$escaped[ $key ] = esc_html( (string) $value );
		}

		return nl2br( $this->render( $template, $escaped ) );
	}

	/**
	 * 客户自动回复的品牌 HTML。
	 *
	 * @param array<string,mixed>  $submission 提交。
	 * @param array<string,string> $vars       变量。
	 * @param array<string,mixed>  $config     邮件配置。
	 * @param string               $body       客户通知正文模板。
	 */
	public function customer_email_html( array $submission, array $vars, array $config, string $body ): string {
		$rows = array(
			__( 'Inquiry No.', 'gm-product-core' ) => (string) $submission['reference'],
			__( 'Product', 'gm-product-core' )       => (string) ( $vars['products'] ?? '' ),
			__( 'Quantity', 'gm-product-core' )      => (string) ( $vars['purchase_quantity'] ?? '' ),
		);

		if ( '' !== trim( (string) ( $submission['requirements'] ?? '' ) ) ) {
			$rows[ __( 'Requirements', 'gm-product-core' ) ] = (string) $submission['requirements'];
		}

		$signature = trim( (string) ( $config['signature_html'] ?? '' ) );

		if ( '' === $signature ) {
			$signature = "<p style=\"margin:0;\"><strong>Best regards,</strong><br>Sales Team</p>";
		} elseif ( false === strpos( $signature, '<' ) ) {
			$signature = nl2br( esc_html( $signature ) );
		}

		$display_vars = $vars;

		if ( '' === trim( (string) ( $display_vars['customer_name'] ?? '' ) ) ) {
			$display_vars['customer_name'] = __( 'Customer', 'gm-product-core' );
		}

		$website = trim( (string) ( $config['website_url'] ?? '' ) );

		if ( '' === $website ) {
			$website = home_url( '/' );
		}

		$gm_email = array(
			'brand'          => (string) ( $config['brand_name'] ?? '' ) ?: (string) ( $config['from_name'] ?? 'Your Brand' ),
			'tagline'        => 'POWERING YOUR WORLD',
			'title'          => __( 'Thank You for Your Inquiry!', 'gm-product-core' ),
			'greeting'       => '',
			'intro_html'     => $this->to_html( $body, $display_vars ),
			'rows'           => $rows,
			'button_text'    => __( 'Visit Website', 'gm-product-core' ),
			'button_url'     => $website,
			'signature_html' => $signature,
			'footer_line'    => __( 'Professional Battery Manufacturer | OEM & ODM Solutions', 'gm-product-core' ),
			'website'        => $website,
		);

		$template = GM_CORE_PATH . 'templates/inquiry/email/customer.php';

		if ( ! is_readable( $template ) ) {
			return $this->wrap( $gm_email['intro_html'], $gm_email['title'] );
		}

		ob_start();
		include $template;

		return (string) ob_get_clean();
	}

	/**
	 * 邮件外层 HTML。
	 *
	 * @param string $inner 正文。
	 * @param string $title 标题。
	 */
	public function wrap( string $inner, string $title ): string {
		$site = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );

		return '<!doctype html><html><body style="margin:0;padding:0;background:#f3f6f8;">'
			. '<div style="max-width:640px;margin:0 auto;padding:24px 16px;font-family:Arial,Helvetica,sans-serif;color:#243342;font-size:14px;line-height:1.6;">'
			. '<div style="background:#173b5e;color:#ffffff;padding:18px 22px;border-radius:8px 8px 0 0;font-size:18px;font-weight:bold;">' . esc_html( $site ) . '</div>'
			. '<div style="background:#ffffff;border:1px solid #dce3e9;border-top:0;border-radius:0 0 8px 8px;padding:22px;">'
			. '<h2 style="margin:0 0 14px;font-size:16px;color:#173b5e;">' . esc_html( $title ) . '</h2>'
			. $inner // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inner 已转义
			. '</div>'
			. '<p style="color:#687785;font-size:11px;margin:12px 4px;">' . esc_html__( 'Sent by Inquiry & Forms', 'gm-product-core' ) . '</p>'
			. '</div></body></html>';
	}

	/**
	 * 管理端邮件变量说明。
	 *
	 * @return array<string,string>
	 */
	public static function variable_help(): array {
		return array(
			'{{inquiry_id}}'          => __( 'Inquiry reference number', 'gm-product-core' ),
			'{{customer_name}}'       => __( 'Customer name', 'gm-product-core' ),
			'{{customer_email}}'      => __( 'Customer email', 'gm-product-core' ),
			'{{company_name}}'        => __( 'Company name', 'gm-product-core' ),
			'{{phone}}'               => __( 'Phone / WhatsApp', 'gm-product-core' ),
			'{{products}}'            => __( 'Selected products', 'gm-product-core' ),
			'{{product_type}}'        => __( 'Product Type', 'gm-product-core' ),
			'{{purchase_quantity}}'   => __( 'Purchase quantity', 'gm-product-core' ),
			'{{destination_country}}' => __( 'Destination country', 'gm-product-core' ),
			'{{source_page}}'         => __( 'Source page', 'gm-product-core' ),
			'{{inquiry_summary}}'     => __( 'Short inquiry summary', 'gm-product-core' ),
			'{{admin_inquiry_url}}'   => __( 'Backend inquiry link (admin email only)', 'gm-product-core' ),
			'{{company_contact}}'     => __( 'company contact identity', 'gm-product-core' ),
		);
	}
}
