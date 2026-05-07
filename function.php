<?php
/*
 * @package aide_duplicatepost
 */
/*
Plugin Name: Aide :: Duplicate Post
Plugin URI: https://aide247.com/
Description: Duplicate WordPress posts and pages from the admin list screen.
Version: 1.0.0
Requires at least: 5.8
Requires PHP: 7.4
Author: Aide247
Author URI: https://aide247.com/
Text Domain: aide-duplicatepost
Domain Path: /languages
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/


if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Aide_DuplicatePost' ) ) {
	class Aide_DuplicatePost {
		private const ACTION = 'aide_duplicate_post';
		private const NONCE_ACTION = 'aide_duplicate_post_nonce';
		private const QUERY_ARG_POST = 'post';

		public function register(): void {
			add_filter( 'post_row_actions', array( $this, 'add_row_action' ), 10, 2 );
			add_filter( 'page_row_actions', array( $this, 'add_row_action' ), 10, 2 );
			add_action( 'admin_action_' . self::ACTION, array( $this, 'handle_duplicate' ) );
		}

		/**
		 * Add "Duplicate" link to row actions.
		 *
		 * @param array<string, string> $actions
		 * @return array<string, string>
		 */
		public function add_row_action( array $actions, WP_Post $post ): array {
			if ( ! $this->is_supported_post( $post ) ) {
				return $actions;
			}

			$post_type_object = get_post_type_object( $post->post_type );
			if ( ! $post_type_object || ! current_user_can( $post_type_object->cap->edit_posts ) ) {
				return $actions;
			}

			$url = add_query_arg(
				array(
					'action' => self::ACTION,
					self::QUERY_ARG_POST => $post->ID,
				),
				admin_url( 'admin.php' )
			);

			$url = wp_nonce_url( $url, self::NONCE_ACTION );

			$actions[ self::ACTION ] = sprintf(
				'<a href="%s" aria-label="%s">%s</a>',
				esc_url( $url ),
				esc_attr( sprintf( __( 'Duplicate “%s”', 'aide-duplicatepost' ), $post->post_title ) ),
				esc_html__( 'Duplicate', 'aide-duplicatepost' )
			);

			return $actions;
		}

		/**
		 * Handle the duplication request.
		 */
		public function handle_duplicate(): void {
			if ( ! is_admin() ) {
				wp_die( esc_html__( 'Invalid request.', 'aide-duplicatepost' ) );
			}

			$post_id = isset( $_GET[ self::QUERY_ARG_POST ] ) ? absint( wp_unslash( $_GET[ self::QUERY_ARG_POST ] ) ) : 0;
			if ( ! $post_id ) {
				wp_die( esc_html__( 'Missing post ID.', 'aide-duplicatepost' ) );
			}

			check_admin_referer( self::NONCE_ACTION );

			$post = get_post( $post_id );
			if ( ! $post || ! $this->is_supported_post( $post ) ) {
				wp_die( esc_html__( 'Invalid post.', 'aide-duplicatepost' ) );
			}

			$post_type_object = get_post_type_object( $post->post_type );
			if ( ! $post_type_object || ! current_user_can( $post_type_object->cap->edit_posts ) ) {
				wp_die( esc_html__( 'You are not allowed to duplicate this item.', 'aide-duplicatepost' ) );
			}

			$new_post_id = $this->duplicate_post( $post );
			if ( is_wp_error( $new_post_id ) ) {
				wp_die( esc_html( $new_post_id->get_error_message() ) );
			}

			wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . absint( $new_post_id ) ) );
			exit;
		}

		private function is_supported_post( WP_Post $post ): bool {
			if ( 'revision' === $post->post_type ) {
				return false;
			}

			if ( 'auto-draft' === $post->post_status ) {
				return false;
			}

			$supported_types = array( 'post', 'page' );
			return in_array( $post->post_type, $supported_types, true );
		}

		/**
		 * @return int|\WP_Error
		 */
		private function duplicate_post( WP_Post $post ) {
			$current_user = wp_get_current_user();
			$new_post_data = array(
				'post_type'             => $post->post_type,
				'post_status'           => 'draft',
				'post_title'            => $post->post_title,
				'post_content'          => $post->post_content,
				'post_excerpt'          => $post->post_excerpt,
				'post_parent'           => $post->post_parent,
				'menu_order'            => $post->menu_order,
				'comment_status'        => $post->comment_status,
				'ping_status'           => $post->ping_status,
				'post_password'         => $post->post_password,
				'post_content_filtered' => $post->post_content_filtered,
				'post_author'           => $current_user ? $current_user->ID : get_current_user_id(),
			);

			$new_post_id = wp_insert_post( wp_slash( $new_post_data ), true );
			if ( is_wp_error( $new_post_id ) ) {
				return $new_post_id;
			}

			$this->copy_taxonomies( $post->ID, $new_post_id, $post->post_type );
			$this->copy_meta( $post->ID, $new_post_id );

			return $new_post_id;
		}

		private function copy_taxonomies( int $source_id, int $target_id, string $post_type ): void {
			$taxonomies = get_object_taxonomies( $post_type );
			if ( empty( $taxonomies ) ) {
				return;
			}

			foreach ( $taxonomies as $taxonomy ) {
				$terms = wp_get_object_terms( $source_id, $taxonomy, array( 'fields' => 'ids' ) );
				if ( is_wp_error( $terms ) ) {
					continue;
				}
				wp_set_object_terms( $target_id, $terms, $taxonomy, false );
			}
		}

		private function copy_meta( int $source_id, int $target_id ): void {
			$all_meta = get_post_meta( $source_id );
			if ( empty( $all_meta ) || ! is_array( $all_meta ) ) {
				return;
			}

			$skip_keys = array(
				'_edit_lock',
				'_edit_last',
				'_wp_old_slug',
			);

			foreach ( $all_meta as $meta_key => $values ) {
				if ( in_array( (string) $meta_key, $skip_keys, true ) ) {
					continue;
				}

				if ( ! is_array( $values ) ) {
					continue;
				}

				foreach ( $values as $value ) {
					add_post_meta( $target_id, (string) $meta_key, maybe_unserialize( $value ) );
				}
			}
		}
	}
}

add_action(
	'plugins_loaded',
	static function (): void {
		load_plugin_textdomain( 'aide-duplicatepost', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
		( new Aide_DuplicatePost() )->register();
	}
);