<?php
/**
 * WP-CLI commands.
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	class Snipr_Affiliate_Links_CLI {
		/** wp snipr sync */
		public function sync(): void {
			$r = Snipr_Affiliate_Links_Sync_Service::resync_all();
			WP_CLI::success( $r['message'] );
		}

		/** wp snipr stats */
		public function stats(): void {
			Snipr_Affiliate_Links_Stats_Sync::run();
			WP_CLI::success( 'Snipr click stats refreshed.' );
		}

		/**
		 * wp snipr list [--limit=<n>]
		 *
		 * @param array<int,string> $args
		 * @param array<string,mixed> $assoc_args
		 */
		public function list( array $args, array $assoc_args ): void {
			$limit = max( 1, (int) ( $assoc_args['limit'] ?? 20 ) );
			$links = Snipr_Affiliate_Links_Link_Repository::query( array( 'per_page' => $limit ) );
			foreach ( $links as $link ) {
				WP_CLI::log( sprintf( '%d  %s  %s  wp:%d snipr:%d', (int) $link->id, $link->slug, $link->sync_status, (int) $link->wp_clicks, (int) $link->snipr_clicks ) );
			}
		}

		/**
		 * wp snipr import <file> [--pretty]
		 *
		 * @param array<int,string> $args
		 * @param array<string,mixed> $assoc_args
		 */
		public function import( array $args, array $assoc_args ): void {
			$file = $args[0] ?? '';
			if ( ! $file || ! is_readable( $file ) ) {
				WP_CLI::error( 'Readable CSV file path required.' );
			}
			if ( ! empty( $assoc_args['pretty'] ) ) {
				$r = Snipr_Affiliate_Links_Pretty_Links_Import::import_csv( $file );
				WP_CLI::success( sprintf( 'Pretty Links: %d imported, %d skipped.', $r['imported'], $r['skipped'] ) );
				return;
			}
			$r = Snipr_Affiliate_Links_Bulk_Import::import_csv( $file );
			if ( ! ( $r['ok'] ?? false ) ) {
				WP_CLI::error( $r['message'] ?? 'Import failed.' );
			}
			WP_CLI::success( $r['message'] ?? 'Import complete.' );
		}

		/** wp snipr folders pull */
		public function folders( array $args, array $assoc_args ): void {
			$sub = $args[0] ?? 'pull';
			if ( 'pull' === $sub ) {
				$n = Snipr_Affiliate_Links_Folder_Sync::pull_from_snipr();
				WP_CLI::success( "Pulled {$n} folders from Snipr." );
				return;
			}
			if ( 'push' === $sub ) {
				$n = Snipr_Affiliate_Links_Folder_Sync::sync_all();
				WP_CLI::success( "Pushed {$n} folders to Snipr." );
				return;
			}
			WP_CLI::error( 'Usage: wp snipr folders pull|push' );
		}

		/**
		 * wp snipr health [--id=<link_id>]
		 *
		 * @param array<int,string> $args
		 * @param array<string,mixed> $assoc_args
		 */
		public function health( array $args, array $assoc_args ): void {
			$id = isset( $assoc_args['id'] ) ? (int) $assoc_args['id'] : 0;
			if ( $id ) {
				$link = Snipr_Affiliate_Links_Link_Repository::get( $id );
				if ( ! $link ) {
					WP_CLI::error( 'Link not found.' );
				}
				$status = Snipr_Affiliate_Links_Link_Health::check_link( $id, (string) $link->destination );
				WP_CLI::success( "Link {$id}: {$status}" );
				return;
			}
			Snipr_Affiliate_Links_Link_Health::scan_all();
			WP_CLI::success( 'Health check batch completed.' );
		}
	}
	WP_CLI::add_command( 'snipr', 'Snipr_Affiliate_Links_CLI' );
}
