<?php
/**
 * Public Event Directory template (`/event/`).
 *
 * Renders inside the active WordPress theme header & footer.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ctx             = Penalis_Event_Frontend::context();
$active_editions = isset( $ctx['active_editions'] ) && is_array( $ctx['active_editions'] ) ? $ctx['active_editions'] : array();
$past_editions   = isset( $ctx['past_editions'] ) && is_array( $ctx['past_editions'] ) ? $ctx['past_editions'] : array();
$series_list     = isset( $ctx['series_list'] ) && is_array( $ctx['series_list'] ) ? $ctx['series_list'] : array();

get_header();
?>
<div class="penalis-event-root">
	<main id="primary" class="pe-container">
		<header class="pe-hero">
			<span class="pe-eyebrow">Agenda Luring Komunitas Penalis</span>
			<h1 class="pe-hero__title">Event Penalis</h1>
			<p class="pe-hero__subtitle">
				Ruang temu, bahas karya, dan perayaan sastra luring bersama Komunitas Penalis. Semua acara gratis dan terbuka untuk publik — cukup daftar singkat untuk mengamankan kursi dan menerima tiket QR.
			</p>
			<?php if ( current_user_can( 'edit_others_posts' ) ) : ?>
				<div class="pe-staff-bar">
					<span class="pe-staff-bar__label">Mode Panitia</span>
					<a class="pe-btn pe-btn--sm pe-btn--senator" href="<?php echo esc_url( Penalis_Event_Frontend::checkin_url() ); ?>">Buka Scanner Check-in</a>
					<a class="pe-btn pe-btn--sm pe-btn--secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=penalis-event' ) ); ?>">Kelola di WP Admin</a>
				</div>
			<?php endif; ?>
		</header>

		<?php if ( ! empty( $series_list ) ) : ?>
			<nav class="pe-series-pills" aria-label="Seri Event Penalis">
				<span class="pe-series-pills__label">Seri:</span>
				<?php foreach ( $series_list as $series ) : ?>
					<a class="pe-pill-link" href="<?php echo esc_url( Penalis_Event_Frontend::series_url( (string) $series['slug'] ) ); ?>">
						<?php echo esc_html( (string) $series['name'] ); ?>
					</a>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<section class="pe-section" aria-labelledby="pe-active-heading">
			<div class="pe-section__header">
				<h2 id="pe-active-heading" class="pe-section__title">Agenda Mendatang &amp; Dibuka</h2>
			</div>

			<?php if ( empty( $active_editions ) ) : ?>
				<div class="pe-empty-card">
					<p class="pe-empty-card__title">Belum ada acara yang sedang dibuka saat ini.</p>
					<p class="pe-muted">Pantau terus pengumuman agenda terbaru di Instagram @penalis atau kembali ke halaman ini dalam waktu dekat.</p>
				</div>
			<?php else : ?>
				<div class="pe-grid">
					<?php foreach ( $active_editions as $edition ) : ?>
						<?php
						$url        = Penalis_Event_Frontend::edition_url( (string) $edition['series_slug'], (string) $edition['slug'] );
						$date_label = Penalis_Event_Policy::format_indonesian_date( (string) ( $edition['event_date'] ?? '' ) );
						$time_label = Penalis_Event_Policy::format_time_range( (string) ( $edition['start_time'] ?? '' ), (string) ( $edition['end_time'] ?? '' ) );
						$cap        = max( 1, (int) $edition['capacity'] );
						$reg        = min( $cap, (int) $edition['registration_count'] );
						$pct        = (int) round( ( $reg / $cap ) * 100 );
						$status     = (string) $edition['status'];
						?>
						<article class="pe-card pe-event-card">
							<div class="pe-event-card__top">
								<span class="pe-badge pe-badge--<?php echo esc_attr( $status ); ?>">
									<?php echo esc_html( Penalis_Event_Policy::edition_status_label( $status ) ); ?>
								</span>
								<a class="pe-event-card__series" href="<?php echo esc_url( Penalis_Event_Frontend::series_url( (string) $edition['series_slug'] ) ); ?>">
									<?php echo esc_html( (string) $edition['series_name'] ); ?>
								</a>
							</div>

							<h3 class="pe-event-card__title">
								<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( (string) $edition['name'] ); ?></a>
							</h3>

							<dl class="pe-meta-list">
								<?php if ( '' !== $date_label ) : ?>
									<div class="pe-meta-list__row">
										<dt>Tanggal</dt>
										<dd><?php echo esc_html( $date_label ); ?></dd>
									</div>
								<?php endif; ?>
								<?php if ( '' !== $time_label ) : ?>
									<div class="pe-meta-list__row">
										<dt>Waktu</dt>
										<dd><?php echo esc_html( $time_label ); ?></dd>
									</div>
								<?php endif; ?>
								<?php if ( ! empty( $edition['venue'] ) ) : ?>
									<div class="pe-meta-list__row">
										<dt>Lokasi</dt>
										<dd><?php echo esc_html( (string) $edition['venue'] ); ?></dd>
									</div>
								<?php endif; ?>
							</dl>

							<div class="pe-capacity">
								<div class="pe-capacity__row">
									<span>Kuota terisi</span>
									<strong><?php echo esc_html( $reg . ' / ' . $cap ); ?></strong>
								</div>
								<div class="pe-progress" role="progressbar" aria-valuenow="<?php echo esc_attr( (string) $pct ); ?>" aria-valuemin="0" aria-valuemax="100">
									<div class="pe-progress__bar" style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></div>
								</div>
							</div>

							<div class="pe-event-card__footer">
								<a class="pe-btn <?php echo Penalis_Event_Policy::STATUS_OPEN === $status ? 'pe-btn--primary' : 'pe-btn--secondary'; ?> pe-btn--full" href="<?php echo esc_url( $url ); ?>">
									<?php echo Penalis_Event_Policy::STATUS_OPEN === $status ? 'Daftar Sekarang' : 'Lihat Detail Acara'; ?>
								</a>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>

		<?php if ( ! empty( $past_editions ) ) : ?>
			<section class="pe-section" aria-labelledby="pe-past-heading">
				<div class="pe-section__header">
					<h2 id="pe-past-heading" class="pe-section__title">Arsip Acara Sebelumnya</h2>
				</div>
				<div class="pe-past-list">
					<?php foreach ( $past_editions as $edition ) : ?>
						<?php
						$url        = Penalis_Event_Frontend::edition_url( (string) $edition['series_slug'], (string) $edition['slug'] );
						$date_label = Penalis_Event_Policy::format_indonesian_date( (string) ( $edition['event_date'] ?? '' ) );
						$status     = (string) $edition['status'];
						?>
						<article class="pe-card pe-past-item">
							<div>
								<div class="pe-past-item__meta">
									<span class="pe-badge pe-badge--<?php echo esc_attr( $status ); ?>">
										<?php echo esc_html( Penalis_Event_Policy::edition_status_label( $status ) ); ?>
									</span>
									<span><?php echo esc_html( (string) $edition['series_name'] ); ?></span>
									<?php if ( '' !== $date_label ) : ?>
										<span>&middot; <?php echo esc_html( $date_label ); ?></span>
									<?php endif; ?>
								</div>
								<h3 class="pe-past-item__title">
									<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( (string) $edition['name'] ); ?></a>
								</h3>
							</div>
							<div class="pe-past-item__actions">
								<?php if ( ! empty( $edition['documentation_url'] ) ) : ?>
									<a class="pe-btn pe-btn--sm pe-btn--secondary" href="<?php echo esc_url( (string) $edition['documentation_url'] ); ?>" target="_blank" rel="noopener noreferrer">Dokumentasi</a>
								<?php endif; ?>
								<a class="pe-btn pe-btn--sm pe-btn--ghost" href="<?php echo esc_url( $url ); ?>">Detail</a>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer();
