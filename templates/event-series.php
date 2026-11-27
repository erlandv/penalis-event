<?php
/**
 * Public Series Overview template (`/event/<series-slug>/`).
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ctx       = Penalis_Event_Frontend::context();
$not_found = ! empty( $ctx['not_found'] );
$series    = isset( $ctx['series'] ) && is_array( $ctx['series'] ) ? $ctx['series'] : null;
$editions  = isset( $ctx['editions'] ) && is_array( $ctx['editions'] ) ? $ctx['editions'] : array();

get_header();
?>
<div class="penalis-event-root">
	<main id="primary" class="pe-container">
		<nav class="pe-breadcrumb" aria-label="Navigasi">
			<a href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">&larr; Semua Event Penalis</a>
		</nav>

		<?php if ( $not_found || ! $series ) : ?>
			<div class="pe-empty-card">
				<h1>Segmen Event Tidak Ditemukan</h1>
				<p class="pe-muted">Tautan segmen event yang kamu buka tidak tersedia atau sudah berpindah.</p>
				<a class="pe-btn pe-btn--primary" href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">Lihat Semua Event</a>
			</div>
		<?php else : ?>
			<header class="pe-hero pe-hero--compact">
				<span class="pe-eyebrow">Segmen Event Penalis</span>
				<h1 class="pe-hero__title"><?php echo esc_html( (string) $series['name'] ); ?></h1>
				<?php if ( ! empty( $series['description'] ) ) : ?>
					<p class="pe-hero__subtitle"><?php echo esc_html( (string) $series['description'] ); ?></p>
				<?php endif; ?>
			</header>

			<?php if ( empty( $editions ) ) : ?>
				<div class="pe-empty-card">
					<p class="pe-empty-card__title">Belum ada Fragmen yang dipublikasikan untuk segmen ini.</p>
					<a class="pe-btn pe-btn--secondary" href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">Kembali ke Daftar Event</a>
				</div>
			<?php else : ?>
				<div class="pe-grid">
					<?php foreach ( $editions as $edition ) : ?>
						<?php
						$url        = Penalis_Event_Frontend::edition_url( (string) $series['slug'], (string) $edition['slug'] );
						$date_label = Penalis_Event_Policy::format_indonesian_date( (string) ( $edition['event_date'] ?? '' ) );
						$time_label = Penalis_Event_Policy::format_time_range( (string) ( $edition['start_time'] ?? '' ), (string) ( $edition['end_time'] ?? '' ) );
						$status     = (string) $edition['status'];
						?>
						<article class="pe-card pe-event-card">
							<div class="pe-event-card__top">
								<span class="pe-badge pe-badge--<?php echo esc_attr( $status ); ?>">
									<?php echo esc_html( Penalis_Event_Policy::edition_status_label( $status ) ); ?>
								</span>
							</div>
							<h2 class="pe-event-card__title">
								<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( (string) $edition['name'] ); ?></a>
							</h2>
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
							<div class="pe-event-card__footer">
								<a class="pe-btn <?php echo Penalis_Event_Policy::STATUS_OPEN === $status ? 'pe-btn--primary' : 'pe-btn--secondary'; ?> pe-btn--full" href="<?php echo esc_url( $url ); ?>">
									<?php echo Penalis_Event_Policy::STATUS_OPEN === $status ? 'Daftar Sekarang' : 'Lihat Detail'; ?>
								</a>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer();
