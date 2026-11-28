<?php
/**
 * Public Event Directory template (`/event/`).
 *
 * Displays the catalog of Penalis Event Segments (e.g. Hari Raya Tulisan, Bahas Karya)
 * inside the shared 1280px Penalis surface shell.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ctx              = Penalis_Event_Frontend::context();
$segments         = isset( $ctx['segments'] ) && is_array( $ctx['segments'] ) ? $ctx['segments'] : array();
$home_heading     = isset( $ctx['home_heading'] ) && '' !== trim( (string) $ctx['home_heading'] ) ? (string) $ctx['home_heading'] : 'Event Penalis';
$home_description = isset( $ctx['home_description'] ) ? trim( (string) $ctx['home_description'] ) : '';
$logo_url         = PENALIS_EVENT_URL . 'assets/images/logo.png';
$icon_url         = PENALIS_EVENT_URL . 'assets/images/icon.png';

get_header();
?>
<div class="penalis-event-root">
	<main id="primary" class="pe-container">
		<header class="pe-home-header">
			<h1 class="pe-hero__title"><?php echo esc_html( $home_heading ); ?></h1>
			<?php if ( '' !== $home_description ) : ?>
				<p class="pe-hero__subtitle"><?php echo nl2br( esc_html( $home_description ) ); ?></p>
			<?php endif; ?>
			<?php if ( current_user_can( 'edit_others_posts' ) ) : ?>
				<div class="pe-staff-bar">
					<span class="pe-staff-bar__label">Mode Panitia</span>
					<a class="pe-btn pe-btn--sm pe-btn--senator" href="<?php echo esc_url( Penalis_Event_Frontend::checkin_url() ); ?>">Buka Scanner Check-in</a>
					<a class="pe-btn pe-btn--sm pe-btn--secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=penalis-event' ) ); ?>">Kelola di WP Admin</a>
				</div>
			<?php endif; ?>
		</header>

		<section class="pe-segments-section" aria-label="Daftar Segmen Event Penalis">
			<?php if ( empty( $segments ) ) : ?>
				<div class="pe-empty-card">
					<p class="pe-empty-card__title">Belum ada segmen acara yang dipublikasikan.</p>
					<p class="pe-muted">Pantau terus pengumuman agenda terbaru di <?php echo Penalis_Event_Frontend::instagram_link_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> atau kembali ke halaman ini dalam waktu dekat.</p>
				</div>
			<?php else : ?>
				<div class="pe-grid pe-segment-grid">
					<?php foreach ( $segments as $segment ) : ?>
						<?php
						$seg_url         = Penalis_Event_Frontend::series_url( (string) $segment['slug'] );
						$thumb_url       = (string) ( $segment['thumbnail_url'] ?? '' );
						$description     = trim( (string) ( $segment['description'] ?? '' ) );
						$total_fragments = (int) ( $segment['total_fragments'] ?? 0 );
						?>
						<article class="pe-segment-card">
							<a class="pe-segment-card__media" href="<?php echo esc_url( $seg_url ); ?>" tabindex="-1" aria-hidden="true">
								<?php if ( '' !== $thumb_url ) : ?>
									<img
										src="<?php echo esc_url( $thumb_url ); ?>"
										alt="<?php echo esc_attr( (string) $segment['name'] ); ?>"
										class="pe-segment-card__img"
										loading="lazy"
									>
								<?php else : ?>
									<div class="pe-segment-card__placeholder">
										<img src="<?php echo esc_url( $icon_url ); ?>" alt="" class="pe-segment-card__watermark" loading="lazy">
										<img src="<?php echo esc_url( $logo_url ); ?>" alt="" class="pe-segment-card__brand-logo" loading="lazy">
									</div>
								<?php endif; ?>
							</a>

							<div class="pe-segment-card__body">
								<h2 class="pe-segment-card__title">
									<a href="<?php echo esc_url( $seg_url ); ?>"><?php echo esc_html( (string) $segment['name'] ); ?></a>
								</h2>

								<?php if ( '' !== $description ) : ?>
									<p class="pe-segment-card__desc"><?php echo esc_html( $description ); ?></p>
								<?php else : ?>
									<p class="pe-segment-card__desc">Agenda luring Komunitas Penalis. Lihat daftar fragmen, jadwal terbaru, dan pendaftaran peserta.</p>
								<?php endif; ?>

								<div class="pe-segment-card__footer">
									<a class="pe-btn pe-btn--primary pe-btn--sm" href="<?php echo esc_url( $seg_url ); ?>">
										<span>Detail Event</span>
										<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
											<line x1="5" y1="12" x2="19" y2="12" />
											<polyline points="12 5 19 12 12 19" />
										</svg>
									</a>
									<?php if ( $total_fragments > 0 ) : ?>
										<span class="pe-segment-card__count">
											<?php echo esc_html( $total_fragments . ' Fragmen' ); ?>
										</span>
									<?php endif; ?>
								</div>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>
	</main>
</div>
<?php
get_footer();
