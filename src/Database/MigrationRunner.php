<?php
/**
 * 迁移执行器。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Database;

use GMProductCore\Support\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * 扫描 Migrations 目录并按编号顺序执行。
 *
 * 文件命名：src/Database/Migrations/Migration_100.php
 * 类命名：  GMProductCore\Database\Migrations\Migration_100
 */
final class MigrationRunner {

	/**
	 * 迁移日志 Option。
	 */
	public const LOG_OPTION = 'gm_core_migration_log';

	/**
	 * 执行所有编号大于 $from 的迁移。
	 *
	 * @param string $from 当前 Schema 版本（'' 表示全新安装）。
	 */
	public function run( string $from ): void {
		$migrations = $this->discover();
		$from_num   = $this->to_number( $from );

		foreach ( $migrations as $migration ) {
			if ( $this->to_number( $migration->id() ) <= $from_num ) {
				continue;
			}

			$started = microtime( true );

			try {
				$migration->up();
				$this->record( $migration, $from, 'success', '', $started );
			} catch ( \Throwable $e ) {
				$this->record( $migration, $from, 'failed', $e->getMessage(), $started );

				Logger::error(
					'迁移执行失败',
					array(
						'migration' => $migration->id(),
						'error'     => $e->getMessage(),
					)
				);

				// 失败即中止，避免在结构不一致的状态下继续后续迁移。
				return;
			}
		}
	}

	/**
	 * 发现所有迁移类，按编号升序返回。
	 *
	 * @return MigrationInterface[]
	 */
	private function discover(): array {
		$dir = GM_CORE_PATH . 'src/Database/Migrations/';

		if ( ! is_dir( $dir ) ) {
			return array();
		}

		$files = glob( $dir . 'Migration_*.php' );

		if ( ! $files ) {
			return array();
		}

		sort( $files, SORT_NATURAL );

		$migrations = array();

		foreach ( $files as $file ) {
			$class = 'GMProductCore\\Database\\Migrations\\' . basename( $file, '.php' );

			\GMProductCore\Core\Autoloader::load( $class );

			if ( ! class_exists( $class ) ) {
				Logger::warning( '迁移类无法加载', array( 'class' => $class ) );
				continue;
			}

			$instance = new $class();

			if ( ! $instance instanceof MigrationInterface ) {
				Logger::warning( '迁移类未实现 MigrationInterface', array( 'class' => $class ) );
				continue;
			}

			$migrations[] = $instance;
		}

		usort(
			$migrations,
			static fn ( MigrationInterface $a, MigrationInterface $b ): int => (int) $a->id() <=> (int) $b->id()
		);

		return $migrations;
	}

	/**
	 * 记录一条迁移日志。
	 *
	 * @param MigrationInterface $migration 迁移。
	 * @param string             $from      起始版本。
	 * @param string             $status    success|failed。
	 * @param string             $error     错误信息。
	 * @param float              $started   起始时间戳。
	 */
	private function record( MigrationInterface $migration, string $from, string $status, string $error, float $started ): void {
		$log = get_option( self::LOG_OPTION, array() );

		if ( ! is_array( $log ) ) {
			$log = array();
		}

		$log[] = array(
			'id'             => $migration->id(),
			'description'    => $migration->description(),
			'from_version'   => $from,
			'target_version' => GM_CORE_SCHEMA_VERSION,
			'plugin_version' => GM_CORE_VERSION,
			'status'         => $status,
			'error'          => $error,
			'started_at'     => current_time( 'mysql' ),
			'duration_ms'    => (int) round( ( microtime( true ) - $started ) * 1000 ),
		);

		// 只保留最近 100 条。
		$log = array_slice( $log, -100 );

		update_option( self::LOG_OPTION, $log, false );
	}

	/**
	 * 版本号转数字。
	 *
	 * 约定：迁移编号 = 主版本 × 100 + 次版本 × 10 + 修订号
	 *   1.0.0 -> 100    1.0.1 -> 101    1.1.0 -> 110    2.0.0 -> 200
	 * 新增迁移时按这个公式取文件名与类名，保证顺序与 Schema 版本一致。
	 *
	 * @param string $version 版本号或纯数字编号。
	 */
	private function to_number( string $version ): int {
		if ( '' === $version ) {
			return 0;
		}

		// 迁移编号本身（如 '100'）直接使用。
		if ( ctype_digit( $version ) ) {
			return (int) $version;
		}

		$parts = array_pad( array_map( 'intval', explode( '.', $version ) ), 3, 0 );

		return $parts[0] * 100 + $parts[1] * 10 + $parts[2];
	}
}
