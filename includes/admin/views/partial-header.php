<?php
/**
 * Shared admin page header.
 *
 * @package AIActionGuard
 *
 * @var string $aag_page_title   Page title.
 * @var string $aag_page_lead    Supporting sentence.
 * @var int    $aag_pending      Pending count (optional).
 * @var string $aag_header_action Optional HTML for right-side action.
 */

defined( 'ABSPATH' ) || exit;

if ( ! isset( $aag_pending ) ) {
	$aag_pending = 0;
}
if ( ! isset( $aag_header_action ) ) {
	$aag_header_action = '';
}
?>
<header class="aag-hero">
	<div class="aag-hero__glow" aria-hidden="true"></div>
	<div class="aag-hero__inner">
		<div class="aag-hero__brand">
			<span class="aag-hero__mark" aria-hidden="true">
				<svg width="28" height="28" viewBox="0 0 28 28" fill="none" xmlns="http://www.w3.org/2000/svg">
					<path d="M14 3.5L23 8v7.2c0 5.1-3.7 9.8-9 11.3-5.3-1.5-9-6.2-9-11.3V8l9-4.5z" stroke="currentColor" stroke-width="1.75" fill="rgba(255,255,255,0.08)"/>
					<path d="M10.2 14.2l2.5 2.5 5.2-5.5" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
				</svg>
			</span>
			<div>
				<p class="aag-hero__product"><?php echo esc_html__( 'AI Action Guard', 'ai-action-guard' ); ?></p>
				<h1 class="aag-hero__title"><?php echo esc_html( $aag_page_title ); ?></h1>
				<p class="aag-hero__lead"><?php echo esc_html( $aag_page_lead ); ?></p>
			</div>
		</div>
		<div class="aag-hero__meta">
			<?php if ( $aag_pending > 0 ) : ?>
				<span class="aag-pill aag-pill--warn aag-pill--pulse">
					<?php
					printf(
						/* translators: %d: pending count */
						esc_html( _n( '%d pending', '%d pending', $aag_pending, 'ai-action-guard' ) ),
						(int) $aag_pending
					);
					?>
				</span>
			<?php else : ?>
				<span class="aag-pill aag-pill--ok"><?php echo esc_html__( 'All clear', 'ai-action-guard' ); ?></span>
			<?php endif; ?>
			<?php
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built in view with escaped URLs.
			echo $aag_header_action;
			?>
		</div>
	</div>
	<nav class="aag-tabs" aria-label="<?php echo esc_attr__( 'AI Action Guard sections', 'ai-action-guard' ); ?>">
		<?php
		$aag_current = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : 'ai-action-guard'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$aag_tabs    = array(
			'ai-action-guard'          => __( 'Queue', 'ai-action-guard' ),
			'ai-action-guard-audit'    => __( 'Audit', 'ai-action-guard' ),
			'ai-action-guard-settings' => __( 'Settings', 'ai-action-guard' ),
		);
		foreach ( $aag_tabs as $aag_slug => $aag_label ) :
			if ( 'ai-action-guard-settings' === $aag_slug && ! current_user_can( 'manage_options' ) ) {
				continue;
			}
			$aag_active = ( $aag_current === $aag_slug ) ? ' is-active' : '';
			?>
			<a class="aag-tabs__link<?php echo esc_attr( $aag_active ); ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $aag_slug ) ); ?>">
				<?php echo esc_html( $aag_label ); ?>
			</a>
		<?php endforeach; ?>
	</nav>
</header>
