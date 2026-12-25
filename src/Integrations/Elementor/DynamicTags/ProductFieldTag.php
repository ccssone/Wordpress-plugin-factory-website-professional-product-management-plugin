<?php
/**
 * Elementor 动态标签：GM 产品字段。
 *
 * @package GMProductCore
 *
 * 本文件只在 Elementor 已加载时被 require，不要单独引用。
 */

namespace GMProductCore\Integrations\Elementor\DynamicTags;

use Elementor\Core\DynamicTags\Tag;
use Elementor\Modules\DynamicTags\Module as DynamicTagsModule;
use GMProductCore\Services\DynamicFieldService;

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( '\Elementor\Core\DynamicTags\Tag' ) ) {
	return;
}

/**
 * 让 Elementor（尤其 Pro 的 Theme Builder）能读取 GM 产品字段。
 *
 * 同一个标签覆盖三类来源：文章字段（标题/摘要/正文）、GM 标量字段（型号/价格）、
 * GM 动态参数（按 Field Key）。这样后台只需要一个标签，不必为每个参数建一个。
 */
final class ProductFieldTag extends Tag {

	/**
	 * 标签名。
	 */
	public function get_name() {
		return 'gm-product-field';
	}

	/**
	 * 显示名。
	 */
	public function get_title() {
		return __( 'Product Field', 'gm-product-core' );
	}

	/**
	 * 所属分组。
	 */
	public function get_group() {
		return 'gm-product';
	}

	/**
	 * 可用分类。
	 */
	public function get_categories() {
		return array(
			DynamicTagsModule::TEXT_CATEGORY,
			DynamicTagsModule::POST_META_CATEGORY,
		);
	}

	/**
	 * 控件。
	 */
	protected function register_controls() {
		$this->add_control(
			'gm_field',
			array(
				'label'       => __( 'Field', 'gm-product-core' ),
				'type'        => \Elementor\Controls_Manager::TEXT,
				'default'     => 'model',
				'description' => __( 'model, title, short_desc, price or any specification field key (e.g. nominal_voltage).', 'gm-product-core' ),
			)
		);

		$this->add_control(
			'gm_append_unit',
			array(
				'label'        => __( 'Append unit', 'gm-product-core' ),
				'type'         => \Elementor\Controls_Manager::SWITCHER,
				'return_value' => 'yes',
				'default'      => 'yes',
			)
		);
	}

	/**
	 * 输出。
	 */
	public function render() {
		echo esc_html( (string) $this->get_value() );
	}

	/**
	 * 取值。
	 *
	 * @param array<string,mixed> $options 选项。
	 * @return string
	 */
	public function get_value( array $options = array() ) {
		unset( $options );

		$product = $this->resolve_product();

		if ( null === $product ) {
			return '';
		}

		$field = (string) $this->get_settings( 'gm_field' );

		if ( '' === $field ) {
			$field = 'model';
		}

		$post_id = (int) $product->ID;

		switch ( $field ) {
			case 'title':
				return (string) $product->post_title;

			case 'short_desc':
				return (string) $product->post_excerpt;

			case 'content':
				return (string) $product->post_content;

			case 'model':
				return (string) get_post_meta( $post_id, '_gm_product_model', true );

			case 'price':
				$price = (string) get_post_meta( $post_id, '_gm_product_price', true );

				if ( ! (bool) get_post_meta( $post_id, '_gm_product_price_visible', true ) || '' === $price ) {
					return '';
				}

				return trim( $price . ' ' . (string) get_post_meta( $post_id, '_gm_product_currency', true ) );

			default:
				$values = ( new DynamicFieldService() )->get_field_values( $post_id );

				if ( ! isset( $values[ $field ] ) ) {
					return '';
				}

				$unit = 'yes' === (string) $this->get_settings( 'gm_append_unit' ) ? (string) $values[ $field ]['unit'] : '';

				return trim( $values[ $field ]['value'] . ( '' !== $unit ? ' ' . $unit : '' ) );
		}
	}

	/**
	 * 解析当前产品。
	 */
	private function resolve_product(): ?\WP_Post {
		$post = get_queried_object();

		if ( ! $post instanceof \WP_Post && function_exists( 'get_the_ID' ) ) {
			$post = get_post( (int) get_the_ID() );
		}

		if ( ! $post instanceof \WP_Post ) {
			return null;
		}

		return 'gm_product' === $post->post_type ? $post : null;
	}
}
