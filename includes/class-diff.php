<?php
/**
 * Human-readable summaries of queued payloads.
 *
 * @package AIActionGuard
 */

namespace AIActionGuard;

defined( 'ABSPATH' ) || exit;

/**
 * Diff / summary helper for admin queue UI.
 */
final class Diff {

	/**
	 * Build a short human summary + optional field rows.
	 *
	 * @param object               $item    Queue row.
	 * @param array<string, mixed> $decoded Decoded payload/before_state.
	 * @return array{summary:string,rows:list<array{label:string,before:string,after:string}>}
	 */
	public static function summarize( object $item, array $decoded ): array {
		$payload = isset( $decoded['payload'] ) && is_array( $decoded['payload'] ) ? $decoded['payload'] : array();
		$before  = isset( $decoded['before_state'] ) && is_array( $decoded['before_state'] ) ? $decoded['before_state'] : array();
		$type    = (string) $item->action_type;
		$rows    = array();

		switch ( $type ) {
			case 'post_publish':
			case 'post_publish_blocked':
			case 'post_update_blocked':
				$post_data = isset( $payload['post_data'] ) && is_array( $payload['post_data'] ) ? $payload['post_data'] : array();
				$rows[]    = array(
					'label'  => __( 'Title', 'ai-action-guard' ),
					'before' => (string) ( $before['post_title'] ?? '—' ),
					'after'  => (string) ( $post_data['post_title'] ?? '—' ),
				);
				$rows[]    = array(
					'label'  => __( 'Status', 'ai-action-guard' ),
					'before' => (string) ( $before['post_status'] ?? '—' ),
					'after'  => (string) ( $post_data['post_status'] ?? '—' ),
				);
				$excerpt_b = self::clip( wp_strip_all_tags( (string) ( $before['post_content'] ?? '' ) ) );
				$excerpt_a = self::clip( wp_strip_all_tags( (string) ( $post_data['post_content'] ?? '' ) ) );
				if ( $excerpt_b || $excerpt_a ) {
					$rows[] = array(
						'label'  => __( 'Content', 'ai-action-guard' ),
						'before' => $excerpt_b ?: '—',
						'after'  => $excerpt_a ?: '—',
					);
				}
				return array(
					'summary' => __( 'Publish / update post content', 'ai-action-guard' ),
					'rows'    => $rows,
				);

			case 'post_trash':
			case 'post_delete':
			case 'media_delete':
				return array(
					'summary' => sprintf(
						/* translators: %s: action type */
						__( 'Destructive action (%s)', 'ai-action-guard' ),
						$type
					),
					'rows'    => array(
						array(
							'label'  => __( 'Object', 'ai-action-guard' ),
							'before' => (string) ( $before['post_title'] ?? ( '#' . (int) $item->object_id ) ),
							'after'  => __( '(would be removed)', 'ai-action-guard' ),
						),
					),
				);

			case 'option_update':
				$option = (string) ( $payload['option'] ?? '' );
				return array(
					'summary' => sprintf(
						/* translators: %s: option name */
						__( 'Change setting “%s”', 'ai-action-guard' ),
						$option
					),
					'rows'    => array(
						array(
							'label'  => $option,
							'before' => self::stringify( $before['value'] ?? null ),
							'after'  => self::stringify( $payload['value'] ?? null ),
						),
					),
				);

			case 'user_role_change':
				return array(
					'summary' => __( 'Change user role', 'ai-action-guard' ),
					'rows'    => array(
						array(
							'label'  => __( 'Roles', 'ai-action-guard' ),
							'before' => implode( ', ', array_map( 'strval', (array) ( $before['roles'] ?? array() ) ) ) ?: '—',
							'after'  => (string) ( $payload['role'] ?? '—' ),
						),
					),
				);
		}

		return array(
			'summary' => __( 'Queued change', 'ai-action-guard' ),
			'rows'    => array(),
		);
	}

	/**
	 * @param mixed $value Value.
	 */
	private static function stringify( $value ): string {
		if ( is_bool( $value ) ) {
			return $value ? 'true' : 'false';
		}
		if ( is_array( $value ) || is_object( $value ) ) {
			$json = wp_json_encode( $value );
			return self::clip( is_string( $json ) ? $json : '' );
		}
		return self::clip( (string) $value );
	}

	private static function clip( string $text, int $len = 160 ): string {
		$text = trim( preg_replace( '/\s+/', ' ', $text ) ?? '' );
		if ( strlen( $text ) <= $len ) {
			return $text;
		}
		return substr( $text, 0, $len - 1 ) . '…';
	}
}
