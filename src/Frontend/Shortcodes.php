<?php
/**
 * 短代码。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Frontend;

use GMProductCore\Core\ModuleInterface;

defined( 'ABSPATH' ) || exit;

/**
 * 把 插件数据暴露成短代码。
 *
 * 为什么先做短代码而不是 Elementor Widget：
 * 短代码在 **Elementor Free / Pro / 古腾堡 / 经典编辑器 / 任意页面构建器** 里都能用，
 * 而且不引入任何对 Elementor 的依赖。Widget 是锦上添花，短代码是能用。
 */
final class Shortcodes implements ModuleInterface {

	/**
	 * 注册。
	 */
	public function register(): void {
		add_shortcode( 'gm_product_title', array( $this, 'product_title' ) );
		add_shortcode( 'gm_product_field', array( $this, 'product_field' ) );
		add_shortcode( 'gm_product_specs', array( $this, 'product_specs' ) );
		add_shortcode( 'gm_product_features', array( $this, 'product_features' ) );
		add_shortcode( 'gm_product_datasheets', array( $this, 'product_datasheets' ) );
		add_shortcode( 'gm_product_relations', array( $this, 'product_relations' ) );
		add_shortcode( 'gm_products', array( $this, 'product_list' ) );
	}

	/**
	 * 解析当前上下文的产品。
	 *
	 * @param array<string,mixed> $atts 短代码属性。
	 */
	private function resolve_product( array $atts ): ?\WP_Post {
		$id = isset( $atts['id'] ) ? absint( $atts['id'] ) : 0;

		if ( $id <= 0 ) {
			$current = get_queried_object();

			if ( $current instanceof \WP_Post ) {
				$id = (int) $current->ID;
			} elseif ( function_exists( 'get_the_ID' ) ) {
				$id = (int) get_the_ID();
			}
		}

		$post = $id > 0 ? get_post( $id ) : null;

		return ( $post instanceof \WP_Post && 'gm_product' === $post->post_type ) ? $post : null;
	}

	/**
	 * 产品标题。
	 *
	 * @param array<string,mixed> $atts 属性。
	 */
	public function product_title( $atts ): string {
		$product = $this->resolve_product( (array) $atts );

		if ( null === $product ) {
			return '';
		}

		return esc_html( (string) $product->post_title );
	}

	/**
	 * 单个字段（型号 / 价格 / 动态参数）。
	 *
	 * @param array<string,mixed> $atts 属性：key=model|price|currency|short_desc|<field_key>。
	 */
	public function product_field( $atts ): string {
		// 注意：shortcode_atts 只保留声明过的键，`id` 必须一起声明，
		// 否则传了 id 也会被过滤掉，resolve_product 就退回到"当前文章"。
		$atts    = shortcode_atts(
			array(
				'key' => 'model',
				'id'  => 0,
			),
			(array) $atts,
			'gm_product_field'
		);
		$product = $this->resolve_product( (array) $atts );

		if ( null === $product ) {
			return '';
		}

		$key      = (string) $atts['key'];
		$post_id  = (int) $product->ID;
		$value    = '';
		$suffix   = '';

		switch ( $key ) {
			case 'title':
				$value = (string) $product->post_title;
				break;

			case 'short_desc':
				$value = (string) $product->post_excerpt;
				break;

			case 'model':
				$value = (string) get_post_meta( $post_id, '_gm_product_model', true );
				break;

			case 'price':
				$price = (string) get_post_meta( $post_id, '_gm_product_price', true );

				if ( (bool) get_post_meta( $post_id, '_gm_product_price_visible', true ) && '' !== $price ) {
					$value  = $price;
					$suffix = ' ' . (string) get_post_meta( $post_id, '_gm_product_currency', true );
				}
				break;

			default:
				$fields = ( new \GMProductCore\Services\DynamicFieldService() )->get_field_values( $post_id );

				if ( isset( $fields[ $key ] ) ) {
					$value  = $fields[ $key ]['value'];
					$suffix = '' !== $fields[ $key ]['unit'] ? ' ' . $fields[ $key ]['unit'] : '';
				}
				break;
		}

		if ( '' === $value ) {
			return '';
		}

		return esc_html( $value . $suffix );
	}

	/**
	 * 技术参数表。
	 *
	 * @param array<string,mixed> $atts 属性。
	 */
	public function product_specs( $atts ): string {
		$product = $this->resolve_product( (array) $atts );

		if ( null === $product ) {
			return '';
		}

		$gm = TemplateContext::for_product( $product );

		return $this->render( 'parts/product/specifications.php', $gm );
	}

	/**
	 * 卖点。
	 *
	 * @param array<string,mixed> $atts 属性。
	 */
	public function product_features( $atts ): string {
		$product = $this->resolve_product( (array) $atts );

		if ( null === $product ) {
			return '';
		}

		$gm = TemplateContext::for_product( $product );

		if ( empty( $gm['features'] ) ) {
			return '';
		}

		$out = '<ul class="gm-features">';

		foreach ( $gm['features'] as $feature ) {
			$out .= '<li>' . esc_html( (string) $feature ) . '</li>';
		}

		return $out . '</ul>';
	}

	/**
	 * 规格书下载。
	 *
	 * @param array<string,mixed> $atts 属性。
	 */
	public function product_datasheets( $atts ): string {
		$product = $this->resolve_product( (array) $atts );

		if ( null === $product ) {
			return '';
		}

		$gm = TemplateContext::for_product( $product );

		if ( empty( $gm['datasheets'] ) ) {
			return '';
		}

		$out = '<ul class="gm-datasheet-list">';

		foreach ( $gm['datasheets'] as $sheet ) {
			$out .= sprintf(
				'<li><a class="gm-btn" href="%1$s" target="_blank" rel="noopener">%2$s</a><span class="gm-datasheet-list__meta">%3$s %4$s</span></li>',
				esc_url( (string) $sheet['url'] ),
				esc_html( (string) $sheet['title'] ),
				esc_html( (string) $sheet['version'] ),
				esc_html( (string) $sheet['language'] )
			);
		}

		return $out . '</ul>';
	}

	/**
	 * 关联内容（认证 / 应用 / 服务 / FAQ）。
	 *
	 * @param array<string,mixed> $atts 属性：type=certificate|application|service|faq|all。
	 */
	public function product_relations( $atts ): string {
		$atts    = shortcode_atts(
			array(
				'type' => 'all',
				'id'   => 0,
			),
			(array) $atts,
			'gm_product_relations'
		);
		$product = $this->resolve_product( (array) $atts );

		if ( null === $product ) {
			return '';
		}

		$gm   = TemplateContext::for_product( $product );
		$type = (string) $atts['type'];

		if ( 'all' !== $type ) {
			// 只保留指定类型，复用同一个模板部件。
			foreach ( array( 'certificates', 'applications', 'services', 'faqs' ) as $key ) {
				if ( $key !== $type . 's' && $key !== $type ) {
					$gm[ $key ] = array();
				}
			}
		}

		return $this->render( 'parts/product/relations.php', $gm );
	}

	/**
	 * 产品列表。
	 *
	 * @param array<string,mixed> $atts 属性：limit / group（slug）。
	 */
	public function product_list( $atts ): string {
		$atts = shortcode_atts(
			array(
				'limit' => 12,
				'group' => '',
			),
			( array ) $atts,
			'gm_products'
		);
		$args = array(
			'post_type'      => 'gm_product',
			'post_status'    => 'publish',
			'posts_per_page' => max( 1, (int) $atts['limit'] ),
		);

		if ( '' !== $atts['group'] ) {
			$args['tax_query'] = array(
				array(
					'taxonomy'         => 'gm_product_group',
					'field'            => 'slug',
					'terms'            => array( sanitize_title( (string) $atts['group'] ) ),
					// 短代码同样遵守"不自动继承父级"。
					'include_children' => false,
				),
			);
		}

		$posts = get_posts( $args );
		$gm    = TemplateContext::for_archive( is_array( $posts ) ? $posts : array(), array( 'title' => '', 'empty_text' => __( 'No products found.', 'gm-product-core' ) ) );

		// 列表场景不需要大标题。
		return $this->render( 'parts/content/archive.php', $gm );
	}

	/**
	 * 渲染模板部件并返回字符串。
	 *
	 * @param string              $relative 相对路径。
	 * @param array<string,mixed> $gm       上下文。
	 */
	private function render( string $relative, array $gm ): string {
		ob_start();
		TemplateLoader::part( $relative, $gm );

		return (string) ob_get_clean();
	}
}
