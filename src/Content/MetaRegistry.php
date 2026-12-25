<?php
/**
 * Meta 注册。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Content;

use GMProductCore\Core\ModuleInterface;
use GMProductCore\Security\Sanitizer;

defined( 'ABSPATH' ) || exit;

/**
 * 把 ContentSchema 里的 Meta 字典注册成 WordPress 认识的 Meta。
 *
 * 注册的意义：
 * - 写入时强制走 sanitize_callback（后台表单、REST、WP-CLI 全都生效）；
 * - 读取时走 auth_callback，避免未授权用户读到内部字段；
 * - 声明类型，REST 才有正确的 schema。
 *
 * 注意：注册不等于"只能这样写"。仍必须在 Repository / Service 层做业务校验
 * （例如 Product Type 必须存在、关联对象必须属于允许的类型）。
 */
final class MetaRegistry implements ModuleInterface {

	/**
	 * 注册 hook。
	 *
	 * 必须晚于 CPT / Taxonomy 注册。
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_meta' ), 20 );
	}

	/**
	 * 注册全部 Meta。
	 */
	public function register_meta(): void {
		foreach ( ContentSchema::post_type_names() as $post_type ) {
			$this->register_post_type_meta( $post_type );
		}

		foreach ( array_keys( ContentSchema::taxonomies() ) as $taxonomy ) {
			$this->register_taxonomy_meta( $taxonomy );
		}
	}

	/**
	 * 注册某个 post type 的 Meta。
	 *
	 * @param string $post_type post type。
	 */
	private function register_post_type_meta( string $post_type ): void {
		foreach ( ContentSchema::meta_for( $post_type ) as $meta_key => $spec ) {
			register_post_meta(
				$post_type,
				$meta_key,
				array(
					'type'              => $spec[0],
					'single'            => true,
					'sanitize_callback' => Sanitizer::get( $spec[1] ),
					'auth_callback'     => static function ( $allowed, $meta_key, $object_id ) {
						unset( $allowed, $meta_key );

						return current_user_can( 'edit_post', $object_id );
					},
					'show_in_rest'      => $this->rest_schema( $spec[0], $spec[1] ),
				)
			);
		}
	}

	/**
	 * 注册某个 taxonomy 的 Term Meta。
	 *
	 * @param string $taxonomy taxonomy。
	 */
	private function register_taxonomy_meta( string $taxonomy ): void {
		$own = 'gm_certificate_group' === $taxonomy ? ContentSchema::CERT_GROUP_TERM_META : ContentSchema::GROUP_TERM_META;

		foreach ( array_merge( $own, ContentSchema::LANGUAGE_META, ContentSchema::SEO_META ) as $meta_key => $spec ) {
			register_term_meta(
				$taxonomy,
				$meta_key,
				array(
					'type'              => $spec[0],
					'single'            => true,
					'sanitize_callback' => Sanitizer::get( $spec[1] ),
					'auth_callback'     => static function ( $allowed ) {
						unset( $allowed );

						return current_user_can( 'manage_gm_settings' ) || current_user_can( 'manage_options' );
					},
					'show_in_rest'      => $this->rest_schema( $spec[0], $spec[1] ),
				)
			);
		}
	}

	/**
	 * 生成 REST schema；null 表示不暴露在 REST。
	 *
	 * @param string $type      注册类型。
	 * @param string $sanitizer 清洗器名。
	 * @return array<string,mixed>|false
	 */
	private function rest_schema( string $type, string $sanitizer ): array|false {
		return match ( $type ) {
			'string'  => array( 'type' => 'string' ),
			'integer' => array( 'type' => 'integer' ),
			'number'  => array( 'type' => 'number' ),
			'boolean' => array( 'type' => 'boolean' ),
			'array'   => array(
				'type'  => 'array',
				'items' => array( 'type' => $this->array_item_type( $sanitizer ) ),
			),
			'object'  => array(
				'type'                 => 'object',
				'additionalProperties' => true,
			),
			default   => false,
		};
	}

	/**
	 * 数组项的 JSON 类型。
	 *
	 * @param string $sanitizer 清洗器名。
	 */
	private function array_item_type( string $sanitizer ): string {
		return in_array( $sanitizer, array( 'id_list' ), true ) ? 'integer' : 'string';
	}
}
