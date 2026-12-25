<?php
/**
 * 卸载清理。
 *
 * 默认**不删除任何数据**（业务内容、媒体、设置全部保留）。
 * 只有站点在 wp-config.php 里显式定义 `GM_CORE_REMOVE_DATA` 为 true 时才清理。
 *
 * @package GMProductCore
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! defined( 'GM_CORE_REMOVE_DATA' ) || ! GM_CORE_REMOVE_DATA ) {
	// 默认路径：什么都不做，彻底保证数据安全。
	return;
}

global $wpdb;

$gm_core_options = array(
	'gm_core_settings',
	'gm_core_schema_version',
	'gm_core_migration_log',
	'gm_core_product_types',
	'gm_core_field_definitions',
	'gm_core_log',
	'gm_core_installed_at',
	'gm_core_installed_version',
	'gm_core_frontend_cache_version',
	'gm_core_caps_version',
	'gm_core_rewrite_stamp',
	'gm_core_htaccess_attempted',
	'gm_core_upgrade_error',
	'gm_homepage_settings',
	'gm_homepage_schema_version',
	'gm_homepage_updated_at',
	'gm_homepage_cache_version',
	// Inquiry & Forms。
	'gm_inquiry_settings',
	'gm_inquiry_email_settings',
	'gm_inquiry_notifications',
	'gm_inquiry_type_forms',
	'gm_inquiry_standard_form_id',
	'gm_inquiry_db_version',
);

foreach ( $gm_core_options as $gm_core_option ) {
	delete_option( $gm_core_option );

	if ( is_multisite() ) {
		delete_site_option( $gm_core_option );
	}
}

/*
 * 清理插件前缀的选项与瞬态（包括询盘限速 transient），避免残留。
 * 表名与选项前缀均为插件常量，不来自用户输入。
 */
$gm_core_prefixes = array( 'gm_core_', 'gm_inquiry_', 'gm_homepage_', 'gm_inq_' );

foreach ( $gm_core_prefixes as $gm_core_prefix ) {
	$gm_core_like          = $wpdb->esc_like( $gm_core_prefix ) . '%';
	$gm_core_transient     = $wpdb->esc_like( '_transient_' ) . $gm_core_like;
	$gm_core_timeout       = $wpdb->esc_like( '_transient_timeout_' ) . $gm_core_like;
	$gm_core_option_names  = $wpdb->get_col( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$gm_core_like,
			$gm_core_transient,
			$gm_core_timeout
		)
	);

	foreach ( (array) $gm_core_option_names as $gm_core_option_name ) {
		delete_option( $gm_core_option_name );
	}
}

/*
 * 删除询盘/追踪数据表（含客户 PII、IP 与邮件队列内容）。
 * 只在站长显式开启 GM_CORE_REMOVE_DATA 时执行。
 */
$gm_core_tables = array(
	'gm_forms',
	'gm_form_submissions',
	'gm_form_submission_meta',
	'gm_submission_products',
	'gm_visitors',
	'gm_visitor_sessions',
	'gm_visitor_events',
	'gm_inquiry_notes',
	'gm_inquiry_email_logs',
	'gm_email_queue',
);

foreach ( $gm_core_tables as $gm_core_table ) {
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$gm_core_table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange
}

/*
 * 回收插件授予的所有自定义权限（含 administrator 与自定义角色）。
 */
$gm_core_cap_config = require __DIR__ . '/config/capabilities.php';
$gm_core_caps       = array_values( (array) ( $gm_core_cap_config['global'] ?? array() ) );

foreach ( (array) ( $gm_core_cap_config['content'] ?? array() ) as $gm_core_cap_set ) {
	$gm_core_caps = array_merge( $gm_core_caps, array_values( (array) $gm_core_cap_set ) );
}

$gm_core_caps = array_unique( $gm_core_caps );

if ( function_exists( 'wp_roles' ) ) {
	foreach ( array_keys( wp_roles()->roles ) as $gm_core_role_name ) {
		$gm_core_role = get_role( (string) $gm_core_role_name );

		if ( ! $gm_core_role ) {
			continue;
		}

		foreach ( $gm_core_caps as $gm_core_cap ) {
			if ( $gm_core_role->has_cap( $gm_core_cap ) ) {
				$gm_core_role->remove_cap( $gm_core_cap );
			}
		}
	}
}

/*
 * 注意：产品/证书/应用/服务/FAQ 的 CPT 内容、postmeta、termmeta 与媒体附件
 * 一律不删除——即使显式开启清理，也只清插件配置、询盘/追踪数据与权限。
 * 内容删除必须由站长通过后台自行完成，避免误删不可恢复的业务数据。
 */
