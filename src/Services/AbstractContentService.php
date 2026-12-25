<?php
/**
 * 内容对象服务基类。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Services;

use GMProductCore\Security\Sanitizer;
use GMProductCore\Services\Concerns\SyncsProductTargets;
use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * Certificate / Application / Service / FAQ 四个内容对象的公共保存逻辑。
 *
 * 它们结构相似但不相同，所以「相同的部分」放这里：
 * 对象类型守卫、SEO、语言、图标、关联产品同步；
 * 「不同的部分」（各自的字段）留在子类。
 */
abstract class AbstractContentService {

	use SyncsProductTargets;

	/**
	 * 本服务负责的 post type。
	 */
	abstract protected function post_type(): string;

	/**
	 * 排序字段的 Meta Key（`_gm_<content>_sort_order`）。
	 *
	 * 四类内容对象（证书 / 应用 / 服务 / FAQ）统一用插件自己的排序字段，
	 * 不再依赖 WordPress 的 menu_order —— 后者仍保留给列表页的 Order 列显示。
	 */
	protected function sort_meta_key(): string {
		return '_gm_' . substr( $this->post_type(), 3 ) . '_sort_order';
	}

	/**
	 * 本服务对应的关系类型。
	 */
	abstract protected function relation_type(): string;

	/**
	 * 保存时允许的字段键。
	 *
	 * @return string[]
	 */
	abstract protected function allowed_keys(): array;

	/**
	 * 校验并返回文章对象。
	 *
	 * @param int $post_id 文章 ID。
	 */
	protected function guard_post( int $post_id ): ?\WP_Post {
		$post = get_post( $post_id );

		if ( ! $post instanceof \WP_Post || $this->post_type() !== $post->post_type ) {
			Logger::warning(
				'内容保存时 post type 不匹配',
				array(
					'service'  => static::class,
					'post_id'  => $post_id,
					'expected' => $this->post_type(),
					'got'      => $post instanceof \WP_Post ? $post->post_type : 'null',
				)
			);

			return null;
		}

		return $post;
	}

	/**
	 * 保存一个标量 Meta。
	 *
	 * @param int    $post_id 文章 ID。
	 * @param string $key     Meta Key。
	 * @param mixed  $value   值。
	 */
	protected function save_scalar( int $post_id, string $key, mixed $value ): void {
		update_post_meta( $post_id, $key, $value );
	}

	/**
	 * 保存图标类附件 ID。
	 *
	 * @param int                 $post_id 文章 ID。
	 * @param string              $key     Meta Key。
	 * @param array<string,mixed> $data    数据。
	 * @param string              $field   字段名。
	 */
	protected function save_attachment_id( int $post_id, string $key, array $data, string $field ): void {
		if ( array_key_exists( $field, $data ) ) {
			$this->save_scalar( $post_id, $key, Sanitizer::id( $data[ $field ] ) );
		}
	}

	/**
	 * 保存 SEO。
	 *
	 * @param int                 $post_id 文章 ID。
	 * @param array<string,mixed> $data    数据。
	 */
	protected function save_seo( int $post_id, array $data ): void {
		if ( ! isset( $data['seo'] ) || ! is_array( $data['seo'] ) ) {
			return;
		}

		$seo = $data['seo'];

		$this->save_scalar( $post_id, '_gm_seo_title', Sanitizer::text( $seo['title'] ?? '' ) );
		$this->save_scalar( $post_id, '_gm_seo_description', Sanitizer::textarea( $seo['description'] ?? '' ) );
		$this->save_scalar( $post_id, '_gm_seo_canonical', Sanitizer::url( $seo['canonical'] ?? '' ) );
		$this->save_scalar( $post_id, '_gm_seo_robots', Sanitizer::seo_robots( $seo['robots'] ?? array() ) );
	}

	/**
	 * 保存语言。
	 *
	 * @param int                 $post_id 文章 ID。
	 * @param array<string,mixed> $data    数据。
	 */
	protected function save_language( int $post_id, array $data ): void {
		if ( array_key_exists( 'language', $data ) ) {
			$this->save_scalar( $post_id, '_gm_language', Sanitizer::language( (string) $data['language'] ) );
		}
	}

	/**
	 * 同步关联产品（只有支持"关联产品"的对象会用到）。
	 *
	 * @param int                 $post_id 文章 ID。
	 * @param array<string,mixed> $data    数据。
	 */
	protected function save_product_targets( int $post_id, array $data ): void {
		if ( ! array_key_exists( 'product_targets', $data ) ) {
			return;
		}

		$this->sync_product_targets( $post_id, $this->relation_type(), (array) $data['product_targets'] );
	}

	/**
	 * 读取公共表单数据。
	 *
	 * @param int $post_id 文章 ID。
	 * @return array<string,mixed>
	 */
	public function get_common_form_data( int $post_id ): array {
		return array(
			'language'        => (string) get_post_meta( $post_id, '_gm_language', true ),
			'sort_order'      => (int) get_post_meta( $post_id, $this->sort_meta_key(), true ),
			'product_targets' => $this->get_product_targets( $post_id, $this->relation_type() ),
			'seo'             => array(
				'title'       => (string) get_post_meta( $post_id, '_gm_seo_title', true ),
				'description' => (string) get_post_meta( $post_id, '_gm_seo_description', true ),
				'canonical'   => (string) get_post_meta( $post_id, '_gm_seo_canonical', true ),
				'robots'      => Sanitizer::seo_robots( (array) get_post_meta( $post_id, '_gm_seo_robots', true ) ),
			),
		);
	}

	/**
	 * 保存入口：先校验，再逐块落库。
	 *
	 * @param int                 $post_id 文章 ID。
	 * @param array<string,mixed> $data    提交数据。
	 * @return true|\WP_Error
	 */
	public function save( int $post_id, array $data ) {
		if ( null === $this->guard_post( $post_id ) ) {
			return new \WP_Error( 'invalid_post', __( '内容对象不存在或类型不匹配。', 'gm-product-core' ) );
		}

		$errors = $this->validate( $data );

		if ( $errors ) {
			return new \WP_Error( 'validation_failed', __( '校验未通过。', 'gm-product-core' ), $errors );
		}

		$this->save_fields( $post_id, $data );

		// 排序字段对四类内容对象统一处理（子类的 allowed_keys 不必重复声明）。
		if ( array_key_exists( 'sort_order', $data ) ) {
			$this->save_scalar( $post_id, $this->sort_meta_key(), Sanitizer::int( $data['sort_order'] ) );
		}

		$this->save_seo( $post_id, $data );
		$this->save_language( $post_id, $data );
		$this->save_product_targets( $post_id, $data );

		/**
		 * 内容对象已保存。
		 *
		 * @param int   $post_id       文章 ID。
		 * @param array $data          提交数据。
		 * @param string $post_type    内容类型。
		 */
		do_action( 'gm_core_content_saved', $post_id, $data, $this->post_type() );

		return true;
	}

	/**
	 * 子类校验。
	 *
	 * @param array<string,mixed> $data 数据。
	 * @return array<string,string> 错误信息。
	 */
	protected function validate( array $data ): array {
		unset( $data );

		return array();
	}

	/**
	 * 子类落库。
	 *
	 * @param int                 $post_id 文章 ID。
	 * @param array<string,mixed> $data    数据。
	 */
	abstract protected function save_fields( int $post_id, array $data ): void;
}
