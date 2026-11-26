<?php
/**
 * Public Digital QR Ticket template (`/event/t/<token>/`).
 *
 * Security invariant: only renders minimal ticket info (never phone, email, or notes).
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ctx       = Penalis_Event_Frontend::context();
$not_found = ! empty( $ctx['not_found'] );
$ticket    = isset( $ctx['ticket'] ) && is_array( $ctx['ticket'] ) ? $ctx['ticket'] : null;

get_header();
?>
<div class="penalis-event-root">
	<main id="primary" class="pe-container">
		<div class="pe-narrow">
		<nav class="pe-breadcrumb" aria-label="Navigasi">
			<a href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">&larr; Semua Event Penalis</a>
		</nav>

		<?php if ( $not_found || ! $ticket ) : ?>
			<div class="pe-empty-card">
				<h1>Tiket Tidak Ditemukan</h1>
				<p class="pe-muted">Tautan tiket tidak valid atau sudah tidak tersedia. Jika kamu sudah mendaftar, cukup sebutkan nama dan nomor HP ke panitia saat hadir di lokasi.</p>
				<a class="pe-btn pe-btn--primary" href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">Lihat Daftar Event</a>
			</div>
		<?php else : ?>
			<?php
			$reg_status  = (string) $ticket['registration_status'];
			$is_checked  = Penalis_Event_Policy::REG_CHECKED_IN === $reg_status;
			$is_cancel   = Penalis_Event_Policy::REG_CANCELLED === $reg_status;
			$date_label  = Penalis_Event_Policy::format_indonesian_date( (string) ( $ticket['event_date'] ?? '' ) );
			$time_label  = Penalis_Event_Policy::format_time_range( (string) ( $ticket['start_time'] ?? '' ), (string) ( $ticket['end_time'] ?? '' ) );
			$ticket_url  = (string) ( $ctx['ticket_url'] ?? '' );
			$edition_url = Penalis_Event_Frontend::edition_url( (string) $ticket['series_slug'], (string) $ticket['edition_slug'] );

			$ticket_payload = array(
				'ticketUrl'          => $ticket_url,
				'ticketCode'         => (string) $ticket['ticket_code'],
				'seriesName'         => (string) $ticket['series_name'],
				'editionName'        => (string) $ticket['edition_name'],
				'participantName'    => (string) $ticket['name'],
				'instagram'          => (string) $ticket['instagram'],
				'attendanceCategory' => (string) $ticket['attendance_category'],
				'dateLabel'          => $date_label,
				'timeLabel'          => $time_label,
				'venue'              => (string) ( $ticket['venue'] ?? '' ),
				'status'             => $reg_status,
				'logoUrl'            => PENALIS_EVENT_URL . 'assets/images/logo.png',
			);
			?>

			<?php if ( $is_cancel ) : ?>
				<div class="pe-alert pe-alert--danger" role="status">
					<strong>Tiket Dibatalkan:</strong> Registrasi ini telah dibatalkan oleh panitia dan tidak lagi berlaku untuk check-in.
				</div>
			<?php elseif ( $is_checked ) : ?>
				<div class="pe-alert pe-alert--success" role="status">
					<strong>Sudah Check-in:</strong> Kehadiran kamu telah tercatat oleh panitia. Selamat menikmati acara!
				</div>
			<?php else : ?>
				<div class="pe-alert pe-alert--info" role="status">
					<strong>Pendaftaran Berhasil!</strong> Simpan halaman ini atau unduh gambar tiketmu agar mudah ditunjukkan ke panitia saat registrasi ulang di lokasi.
				</div>
			<?php endif; ?>

			<article class="pe-ticket-card <?php echo $is_cancel ? 'pe-ticket-card--cancelled' : ''; ?>">
				<div class="pe-ticket-card__header">
					<div class="pe-ticket-card__brand">
						<img src="<?php echo esc_url( PENALIS_EVENT_URL . 'assets/images/logo.png' ); ?>" alt="Penalis" class="pe-ticket-card__logo">
						<span class="pe-badge pe-badge--reg-<?php echo esc_attr( $reg_status ); ?>">
							<?php echo esc_html( Penalis_Event_Policy::registration_status_label( $reg_status ) ); ?>
						</span>
					</div>
					<p class="pe-eyebrow pe-ticket-card__series"><?php echo esc_html( (string) $ticket['series_name'] ); ?></p>
					<h1 class="pe-ticket-card__title"><?php echo esc_html( (string) $ticket['edition_name'] ); ?></h1>
				</div>

				<div class="pe-ticket-card__tear" aria-hidden="true"></div>

				<div class="pe-ticket-card__body">
					<div class="pe-ticket-qr">
						<canvas id="pe-ticket-qr-canvas" width="220" height="220" aria-label="QR Code Tiket <?php echo esc_attr( (string) $ticket['ticket_code'] ); ?>"></canvas>
						<p class="pe-ticket-code"><?php echo esc_html( (string) $ticket['ticket_code'] ); ?></p>
					</div>

					<dl class="pe-ticket-details">
						<div class="pe-ticket-details__row">
							<dt>Nama Peserta</dt>
							<dd><strong><?php echo esc_html( (string) $ticket['name'] ); ?></strong></dd>
						</div>
						<div class="pe-ticket-details__row">
							<dt>Instagram</dt>
							<dd><?php echo esc_html( (string) $ticket['instagram'] ); ?></dd>
						</div>
						<div class="pe-ticket-details__row">
							<dt>Hadir Sebagai</dt>
							<dd><?php echo esc_html( (string) $ticket['attendance_category'] ); ?></dd>
						</div>
						<?php if ( '' !== $date_label ) : ?>
							<div class="pe-ticket-details__row">
								<dt>Tanggal</dt>
								<dd><?php echo esc_html( $date_label ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( '' !== $time_label ) : ?>
							<div class="pe-ticket-details__row">
								<dt>Waktu</dt>
								<dd><?php echo esc_html( $time_label ); ?></dd>
							</div>
						<?php endif; ?>
						<?php if ( ! empty( $ticket['venue'] ) ) : ?>
							<div class="pe-ticket-details__row">
								<dt>Lokasi</dt>
								<dd><?php echo esc_html( (string) $ticket['venue'] ); ?></dd>
							</div>
						<?php endif; ?>
					</dl>
				</div>

				<div class="pe-ticket-card__actions">
					<button type="button" class="pe-btn pe-btn--primary" id="pe-download-ticket-btn" <?php disabled( $is_cancel ); ?>>
						Unduh Tiket (PNG)
					</button>
					<button type="button" class="pe-btn pe-btn--secondary" id="pe-share-ticket-btn">
						Bagikan / Salin Link
					</button>
					<a class="pe-btn pe-btn--ghost" href="<?php echo esc_url( $edition_url ); ?>">
						Detail Acara
					</a>
				</div>
				<p class="pe-ticket-feedback" id="pe-ticket-feedback" aria-live="polite"></p>
			</article>

			<script type="application/json" id="penalis-event-ticket-data"><?php echo wp_json_encode( $ticket_payload ); ?></script>

			<?php require PENALIS_EVENT_DIR . 'templates/partials/donation-modal.php'; ?>
		<?php endif; ?>
		</div>
	</main>
</div>
<?php
get_footer();
