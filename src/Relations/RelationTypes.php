<?php
/**
 * 关系类型定义。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Relations;

defined( 'ABSPATH' ) || exit;

/**
 * 全部关系类型的唯一定义处。
 *
 * 每种关系说明三件事：
 * - `cpt`          目标对象是哪种内容（datasheet 的目标是 attachment）；
 * - `target_meta`  目标对象上缓存"哪些产品关联了我"的 Meta（**空字符串表示只单侧存**）；
 * - `dynamic`      是否支持按 Product Type 动态匹配（只有 certificate / faq 支持）。
 *
 * 约束：`target_meta` 一栏是双向双写（D1）的落点；没有它就无法"从目标侧编辑关联"。
 */
final class RelationTypes {

	/**
	 * 认证。
	 */
	public const CERTIFICATE = 'certificate';

	/**
	 * 应用。
	 */
	public const APPLICATION = 'application';

	/**
	 * 定制服务。
	 */
	public const SERVICE = 'service';

	/**
	 * FAQ。
	 */
	public const FAQ = 'faq';

	/**
	 * 规格书。
	 */
	public const DATASHEET = 'datasheet';

	/**
	 * 定义表。
	 *
	 * @return array<string,array{cpt:string,target_meta:string,type_targets_meta:string,dynamic:bool,label:string}>
	 */
	public static function specs(): array {
		return array(
			self::CERTIFICATE => array(
				'cpt'               => 'gm_certificate',
				'target_meta'       => '_gm_certificate_product_targets',
				'type_targets_meta' => '_gm_certificate_type_targets',
				'dynamic'           => true,
				'label'             => __( 'Certificate', 'gm-product-core' ),
			),
			self::APPLICATION => array(
				'cpt'               => 'gm_application',
				'target_meta'       => '_gm_application_product_targets',
				'type_targets_meta' => '',
				'dynamic'           => false,
				'label'             => __( 'Application', 'gm-product-core' ),
			),
			self::SERVICE     => array(
				'cpt'               => 'gm_service',
				'target_meta'       => '_gm_service_product_targets',
				'type_targets_meta' => '',
				'dynamic'           => false,
				'label'             => __( 'Service', 'gm-product-core' ),
			),
			self::FAQ         => array(
				'cpt'               => 'gm_faq',
				'target_meta'       => '_gm_faq_product_targets',
				'type_targets_meta' => '_gm_faq_type_targets',
				'dynamic'           => true,
				'label'             => __( 'FAQ', 'gm-product-core' ),
			),
			self::DATASHEET   => array(
				'cpt'               => 'attachment',
				'target_meta'       => '',
				'type_targets_meta' => '',
				'dynamic'           => false,
				'label'             => __( 'Datasheet', 'gm-product-core' ),
			),
		);
	}

	/**
	 * 全部类型 Key。
	 *
	 * @return string[]
	 */
	public static function keys(): array {
		return array_keys( self::specs() );
	}

	/**
	 * 类型是否存在。
	 *
	 * @param string $relation_type 关系类型。
	 */
	public static function exists( string $relation_type ): bool {
		return isset( self::specs()[ $relation_type ] );
	}

	/**
	 * 取定义。
	 *
	 * @param string $relation_type 关系类型。
	 * @return array<string,mixed>|null
	 */
	public static function spec( string $relation_type ): ?array {
		return self::specs()[ $relation_type ] ?? null;
	}

	/**
	 * 目标对象的内容类型。
	 *
	 * @param string $relation_type 关系类型。
	 */
	public static function cpt( string $relation_type ): string {
		return (string) ( self::spec( $relation_type )['cpt'] ?? '' );
	}

	/**
	 * 目标侧的关联产品 Meta Key；空串表示只单侧存储。
	 *
	 * @param string $relation_type 关系类型。
	 */
	public static function target_meta( string $relation_type ): string {
		return (string) ( self::spec( $relation_type )['target_meta'] ?? '' );
	}

	/**
	 * 是否支持按 Product Type 动态匹配。
	 *
	 * @param string $relation_type 关系类型。
	 */
	public static function supports_dynamic( string $relation_type ): bool {
		return ! empty( self::spec( $relation_type )['dynamic'] );
	}

	/**
	 * 目标侧的 Product Type 关联 Meta Key。
	 *
	 * @param string $relation_type 关系类型。
	 */
	public static function type_targets_meta( string $relation_type ): string {
		return (string) ( self::spec( $relation_type )['type_targets_meta'] ?? '' );
	}

	/**
	 * 显示名。
	 *
	 * @param string $relation_type 关系类型。
	 */
	public static function label( string $relation_type ): string {
		return (string) ( self::spec( $relation_type )['label'] ?? $relation_type );
	}
}
