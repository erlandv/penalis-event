<?php
/**
 * Unified "Dukung Penalis" community support section (QRIS Donation + Volunteer)
 * for the Event Fragment detail page (`/event/<segment>/<fragment>/`).
 *
 * Renders side-by-side cards (Opsi 1A) when both are active, gracefully expands
 * to a single clean card when only one is active, and hides entirely when neither
 * is enabled.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pe_support_settings = Penalis_Event_Schema::settings();
$pe_show_donation    = ! empty( $pe_support_settings['donation_enabled'] );
$pe_vol_url          = trim( (string) ( $pe_support_settings['volunteer_url'] ?? '' ) );
$pe_show_volunteer   = ! empty( $pe_support_settings['volunteer_enabled'] ) && '' !== $pe_vol_url;

if ( ! $pe_show_donation && ! $pe_show_volunteer ) {
	return;
}

$penalis_qris_url    = Penalis_Event_Schema::qris_image_url();
$penalis_heading     = (string) ( $pe_support_settings['donation_heading'] ?? 'Dukung Sesuka Hati' );
$penalis_dialog_lead = (string) ( $pe_support_settings['donation_dialog_lead'] ?? '' );
$pe_section_heading  = (string) ( $pe_support_settings['support_section_heading'] ?? 'Dukung Penalis' );
$pe_don_desc         = trim( (string) ( $pe_support_settings['donation_description'] ?? '' ) );
$pe_vol_heading      = (string) ( $pe_support_settings['volunteer_heading'] ?? 'Gabung Jadi Volunteer' );
$pe_vol_desc         = trim( (string) ( $pe_support_settings['volunteer_description'] ?? '' ) );
$pe_vol_btn_label    = (string) ( $pe_support_settings['volunteer_button_label'] ?? 'Join Volunteer' );

$pe_site_host    = (string) wp_parse_url( home_url(), PHP_URL_HOST );
$pe_vol_host     = (string) wp_parse_url( $pe_vol_url, PHP_URL_HOST );
$pe_vol_external = '' !== $pe_vol_host && strtolower( $pe_vol_host ) !== strtolower( $pe_site_host );
$pe_is_single    = ! ( $pe_show_donation && $pe_show_volunteer );
?>
<section class="pe-support-section" aria-labelledby="pe-support-heading">
	<h2 id="pe-support-heading" class="pe-edition-section-title"><?php echo esc_html( $pe_section_heading ); ?></h2>

	<div class="pe-support-grid <?php echo $pe_is_single ? 'pe-support-grid--single' : ''; ?>">
		<?php if ( $pe_show_donation ) : ?>
			<article class="pe-support-card pe-support-card--donation">
				<div class="pe-support-card__head">
					<span class="pe-support-card__icon" aria-hidden="true">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">
							<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z" />
						</svg>
					</span>
					<h3 class="pe-support-card__title"><?php echo esc_html( $penalis_heading ); ?></h3>
				</div>
				<?php if ( '' !== $pe_don_desc ) : ?>
					<p class="pe-support-card__desc"><?php echo esc_html( $pe_don_desc ); ?></p>
				<?php endif; ?>
				<div class="pe-support-card__footer">
					<button type="button" class="pe-btn pe-btn--secondary pe-btn--sm" data-pe-open-qris>
						<span>Tampilkan QRIS</span>
					</button>
				</div>
			</article>
		<?php endif; ?>

		<?php if ( $pe_show_volunteer ) : ?>
			<article class="pe-support-card pe-support-card--volunteer">
				<div class="pe-support-card__head">
					<span class="pe-support-card__icon pe-support-card__icon--senator" aria-hidden="true">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">
							<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
							<circle cx="9" cy="7" r="4" />
							<path d="M23 21v-2a4 4 0 0 0-3-3.87" />
							<path d="M16 3.13a4 4 0 0 1 0 7.75" />
						</svg>
					</span>
					<h3 class="pe-support-card__title"><?php echo esc_html( $pe_vol_heading ); ?></h3>
				</div>
				<?php if ( '' !== $pe_vol_desc ) : ?>
					<p class="pe-support-card__desc"><?php echo esc_html( $pe_vol_desc ); ?></p>
				<?php endif; ?>
				<div class="pe-support-card__footer">
					<a
						class="pe-btn pe-btn--secondary pe-btn--sm"
						href="<?php echo esc_url( $pe_vol_url ); ?>"
						<?php echo $pe_vol_external ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>
					>
						<span><?php echo esc_html( $pe_vol_btn_label ); ?></span>
						<?php if ( $pe_vol_external ) : ?>
							<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
								<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6" />
								<polyline points="15 3 21 3 21 9" />
								<line x1="10" y1="14" x2="21" y2="3" />
							</svg>
						<?php else : ?>
							<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
								<line x1="5" y1="12" x2="19" y2="12" />
								<polyline points="12 5 19 12 12 19" />
							</svg>
						<?php endif; ?>
					</a>
				</div>
			</article>
		<?php endif; ?>
	</div>
</section>

<?php
if ( $pe_show_donation ) {
	require PENALIS_EVENT_DIR . 'templates/partials/qris-dialog.php';
}
