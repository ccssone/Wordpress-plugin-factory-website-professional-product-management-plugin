<?php
/**
 * 询盘数据表结构。
 *
 * 与产品核心一样：Schema Version 与插件版本分离，由 Migration 调用。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Database;

defined( 'ABSPATH' ) || exit;

/**
 * 表结构安装。
 */
final class InquirySchema {

	/**
	 * 表名（不带前缀）。
	 *
	 * @return string[]
	 */
	public static function tables(): array {
		return array(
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
	}

	/**
	 * 完整表名。
	 *
	 * @param string $table 短表名。
	 */
	public static function table( string $table ): string {
		global $wpdb;

		return $wpdb->prefix . $table;
	}

	/**
	 * 安装 / 升级全部表。
	 */
	public static function install(): void {
		global $wpdb;

		if ( ! function_exists( 'dbDelta' ) ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		}

		$charset = $wpdb->get_charset_collate();

		$sql = array();

		$sql[] = "CREATE TABLE " . self::table( 'gm_forms' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(190) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'draft',
			display_mode varchar(20) NOT NULL DEFAULT 'inline',
			after_submit varchar(20) NOT NULL DEFAULT 'success_message',
			success_message text NULL,
			redirect_url varchar(255) NOT NULL DEFAULT '',
			form_version int(10) unsigned NOT NULL DEFAULT 1,
			fields longtext NULL,
			settings longtext NULL,
			created_by bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NULL DEFAULT NULL,
			updated_at datetime NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY status (status)
		) $charset;";

		$sql[] = "CREATE TABLE " . self::table( 'gm_form_submissions' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			form_id bigint(20) unsigned NOT NULL DEFAULT 0,
			form_version int(10) unsigned NOT NULL DEFAULT 1,
			reference varchar(40) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'new',
			assignee_id bigint(20) unsigned NOT NULL DEFAULT 0,
			customer_name varchar(190) NOT NULL DEFAULT '',
			customer_email varchar(190) NOT NULL DEFAULT '',
			company_name varchar(190) NOT NULL DEFAULT '',
			phone varchar(60) NOT NULL DEFAULT '',
			product_type varchar(100) NOT NULL DEFAULT '',
			purchase_quantity varchar(120) NOT NULL DEFAULT '',
			destination_country varchar(100) NOT NULL DEFAULT '',
			postal_code varchar(40) NOT NULL DEFAULT '',
			requirements longtext NULL,
			attribution longtext NULL,
			source_page_url varchar(500) NOT NULL DEFAULT '',
			source_page_title varchar(255) NOT NULL DEFAULT '',
			inquiry_page_url varchar(500) NOT NULL DEFAULT '',
			inquiry_page_title varchar(255) NOT NULL DEFAULT '',
			referrer_url varchar(500) NOT NULL DEFAULT '',
			form_instance_id varchar(64) NOT NULL DEFAULT '',
			field_snapshot longtext NULL,
			product_snapshot longtext NULL,
			visitor_id varchar(64) NOT NULL DEFAULT '',
			session_id varchar(64) NOT NULL DEFAULT '',
			ip varchar(45) NOT NULL DEFAULT '',
			consent tinyint(1) NOT NULL DEFAULT 0,
			created_at datetime NULL DEFAULT NULL,
			updated_at datetime NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY reference (reference),
			KEY form_id (form_id),
			KEY status (status),
			KEY created_at (created_at),
			KEY customer_email (customer_email),
			KEY product_type (product_type),
			KEY destination_country (destination_country)
		) $charset;";

		$sql[] = "CREATE TABLE " . self::table( 'gm_form_submission_meta' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			submission_id bigint(20) unsigned NOT NULL DEFAULT 0,
			field_key varchar(100) NOT NULL DEFAULT '',
			field_label varchar(190) NOT NULL DEFAULT '',
			field_type varchar(40) NOT NULL DEFAULT '',
			value longtext NULL,
			PRIMARY KEY  (id),
			KEY submission_id (submission_id),
			KEY field_key (field_key)
		) $charset;";

		$sql[] = "CREATE TABLE " . self::table( 'gm_submission_products' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			submission_id bigint(20) unsigned NOT NULL DEFAULT 0,
			product_id bigint(20) unsigned NOT NULL DEFAULT 0,
			product_name varchar(190) NOT NULL DEFAULT '',
			product_model varchar(100) NOT NULL DEFAULT '',
			product_type varchar(100) NOT NULL DEFAULT '',
			permalink varchar(500) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			KEY submission_id (submission_id),
			KEY product_id (product_id)
		) $charset;";

		$sql[] = "CREATE TABLE " . self::table( 'gm_visitors' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			visitor_id varchar(64) NOT NULL DEFAULT '',
			first_seen datetime NULL DEFAULT NULL,
			last_seen datetime NULL DEFAULT NULL,
			country varchar(100) NOT NULL DEFAULT '',
			device_type varchar(20) NOT NULL DEFAULT '',
			os varchar(50) NOT NULL DEFAULT '',
			browser varchar(50) NOT NULL DEFAULT '',
			browser_version varchar(30) NOT NULL DEFAULT '',
			language varchar(20) NOT NULL DEFAULT '',
			screen varchar(20) NOT NULL DEFAULT '',
			consent tinyint(1) NOT NULL DEFAULT 0,
			ip varchar(45) NOT NULL DEFAULT '',
			PRIMARY KEY  (id),
			UNIQUE KEY visitor_id (visitor_id),
			KEY last_seen (last_seen)
		) $charset;";

		$sql[] = "CREATE TABLE " . self::table( 'gm_visitor_sessions' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			session_id varchar(64) NOT NULL DEFAULT '',
			visitor_id varchar(64) NOT NULL DEFAULT '',
			started_at datetime NULL DEFAULT NULL,
			last_activity datetime NULL DEFAULT NULL,
			landing_url varchar(500) NOT NULL DEFAULT '',
			referrer varchar(500) NOT NULL DEFAULT '',
			utm longtext NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY session_id (session_id),
			KEY visitor_id (visitor_id),
			KEY last_activity (last_activity)
		) $charset;";

		$sql[] = "CREATE TABLE " . self::table( 'gm_visitor_events' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			event_id varchar(64) NOT NULL DEFAULT '',
			visitor_id varchar(64) NOT NULL DEFAULT '',
			session_id varchar(64) NOT NULL DEFAULT '',
			event_type varchar(40) NOT NULL DEFAULT '',
			url varchar(500) NOT NULL DEFAULT '',
			page_title varchar(255) NOT NULL DEFAULT '',
			page_type varchar(60) NOT NULL DEFAULT '',
			referrer varchar(500) NOT NULL DEFAULT '',
			event_order bigint(20) unsigned NOT NULL DEFAULT 0,
			utm longtext NULL,
			created_at datetime NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY event_id (event_id),
			KEY visitor_id (visitor_id),
			KEY session_id (session_id),
			KEY event_type (event_type),
			KEY created_at (created_at)
		) $charset;";

		$sql[] = "CREATE TABLE " . self::table( 'gm_inquiry_notes' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			submission_id bigint(20) unsigned NOT NULL DEFAULT 0,
			author_id bigint(20) unsigned NOT NULL DEFAULT 0,
			type varchar(20) NOT NULL DEFAULT 'note',
			note longtext NULL,
			is_internal tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY submission_id (submission_id),
			KEY created_at (created_at)
		) $charset;";

		$sql[] = "CREATE TABLE " . self::table( 'gm_inquiry_email_logs' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			submission_id bigint(20) unsigned NOT NULL DEFAULT 0,
			email_type varchar(20) NOT NULL DEFAULT 'admin',
			recipient varchar(190) NOT NULL DEFAULT '',
			subject varchar(255) NOT NULL DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'pending',
			queued_at datetime NULL DEFAULT NULL,
			sent_at datetime NULL DEFAULT NULL,
			retry_count int(10) unsigned NOT NULL DEFAULT 0,
			last_error varchar(500) NOT NULL DEFAULT '',
			provider_message_id varchar(190) NOT NULL DEFAULT '',
			body_hash varchar(64) NOT NULL DEFAULT '',
			resend_of bigint(20) unsigned NOT NULL DEFAULT 0,
			created_at datetime NULL DEFAULT NULL,
			updated_at datetime NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY submission_id (submission_id),
			KEY status (status),
			KEY email_type (email_type),
			KEY queued_at (queued_at)
		) $charset;";

		$sql[] = "CREATE TABLE " . self::table( 'gm_email_queue' ) . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			log_id bigint(20) unsigned NOT NULL DEFAULT 0,
			submission_id bigint(20) unsigned NOT NULL DEFAULT 0,
			email_type varchar(20) NOT NULL DEFAULT 'admin',
			payload longtext NULL,
			status varchar(20) NOT NULL DEFAULT 'queued',
			attempts int(10) unsigned NOT NULL DEFAULT 0,
			available_at datetime NULL DEFAULT NULL,
			locked_at datetime NULL DEFAULT NULL,
			lock_token varchar(64) NOT NULL DEFAULT '',
			created_at datetime NULL DEFAULT NULL,
			updated_at datetime NULL DEFAULT NULL,
			PRIMARY KEY  (id),
			KEY log_id (log_id),
			KEY status (status),
			KEY available_at (available_at)
		) $charset;";

		foreach ( $sql as $statement ) {
			dbDelta( $statement );
		}

		update_option( 'gm_inquiry_db_version', \GMProductCore\Inquiry\InquiryModule::VERSION, false );
	}

	/**
	 * 数据库是否已安装。
	 */
	public static function installed(): bool {
		global $wpdb;

		$table = self::table( 'gm_forms' );

		$found = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		return (string) $found === $table;
	}
}
