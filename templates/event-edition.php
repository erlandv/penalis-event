<?php
/**
 * Public Event Edition & Registration template (`/event/<series-slug>/<edition-slug>/`).
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ctx       = Penalis_Event_Frontend::context();
$not_found = ! empty( $ctx['not_found'] );
$edition   = isset( $ctx['edition'] ) && is_array( $ctx['edition'] ) ? $ctx['edition'] : null;
$stats     = isset( $ctx['stats'] ) && is_array( $ctx['stats'] ) ? $ctx['stats'] : array();
$settings  = Penalis_Event_Schema::settings();

get_header();
?>
<div class="penalis-event-root">
	<main id="primary" class="pe-container">
		<nav class="pe-breadcrumb" aria-label="Navigasi">
			<a href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">Event Penalis</a>
			<?php if ( $edition ) : ?>
				<span aria-hidden="true">/</span>
				<a href="<?php echo esc_url( Penalis_Event_Frontend::series_url( (string) $edition['series_slug'] ) ); ?>">
					<?php echo esc_html( (string) $edition['series_name'] ); ?>
				</a>
			<?php endif; ?>
		</nav>

		<?php if ( $not_found || ! $edition ) : ?>
			<div class="pe-empty-card">
				<h1>Acara Tidak Ditemukan</h1>
				<p class="pe-muted">Tautan acara yang kamu buka tidak tersedia atau belum dipublikasikan.</p>
				<a class="pe-btn pe-btn--primary" href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">Lihat Semua Event</a>
			</div>
		<?php else : ?>
			<?php
			$status      = (string) $edition['status'];
			$is_open     = Penalis_Event_Policy::STATUS_OPEN === $status && (int) ( $stats['available'] ?? 0 ) > 0;
			$date_label  = Penalis_Event_Policy::format_indonesian_date( (string) ( $edition['event_date'] ?? '' ) );
			$time_label  = Penalis_Event_Policy::format_time_range( (string) ( $edition['start_time'] ?? '' ), (string) ( $edition['end_time'] ?? '' ) );
			$capacity    = max( 1, (int) ( $stats['capacity'] ?? $edition['capacity'] ) );
			$registered  = min( $capacity, (int) ( $stats['registered'] ?? $edition['registration_count'] ) );
			$available   = max( 0, (int) ( $stats['available'] ?? ( $capacity - $registered ) ) );
			$pct         = (int) round( ( $registered / $capacity ) * 100 );
			$categories  = is_array( $edition['attendance_categories'] ) ? $edition['attendance_categories'] : Penalis_Event_Policy::default_attendance_categories();
			$privacy_url = ! empty( $settings['privacy_url'] ) ? (string) $settings['privacy_url'] : '/kebijakan-privasi/';
			?>

			<?php if ( Penalis_Event_Policy::STATUS_DRAFT === $status ) : ?>
				<div class="pe-alert pe-alert--warning" role="status">
					<strong>Pratinjau Draft:</strong> Halaman ini hanya terlihat oleh panitia yang sedang login. Ubah status menjadi <em>Pendaftaran Dibuka</em> atau <em>Segera Dibuka</em> di WP Admin agar dapat diakses publik.
				</div>
			<?php endif; ?>

			<div class="pe-edition-layout">
				<div class="pe-edition-main">
					<article class="pe-card pe-edition-hero">
						<div class="pe-edition-hero__badges">
							<span class="pe-badge pe-badge--<?php echo esc_attr( $status ); ?>">
								<?php echo esc_html( Penalis_Event_Policy::edition_status_label( $status ) ); ?>
							</span>
							<span class="pe-badge pe-badge--neutral">Gratis</span>
						</div>

						<p class="pe-eyebrow"><?php echo esc_html( (string) $edition['series_name'] ); ?></p>
						<h1 class="pe-edition-hero__title"><?php echo esc_html( (string) $edition['name'] ); ?></h1>

						<dl class="pe-info-grid">
							<?php if ( '' !== $date_label ) : ?>
								<div class="pe-info-tile">
									<dt>Tanggal</dt>
									<dd><?php echo esc_html( $date_label ); ?></dd>
								</div>
							<?php endif; ?>
							<?php if ( '' !== $time_label ) : ?>
								<div class="pe-info-tile">
									<dt>Waktu</dt>
									<dd><?php echo esc_html( $time_label ); ?></dd>
								</div>
							<?php endif; ?>
							<?php if ( ! empty( $edition['venue'] ) ) : ?>
								<div class="pe-info-tile pe-info-tile--wide">
									<dt>Lokasi</dt>
									<dd><?php echo esc_html( (string) $edition['venue'] ); ?></dd>
								</div>
							<?php endif; ?>
						</dl>

						<div class="pe-capacity pe-capacity--large">
							<div class="pe-capacity__row">
								<span>Kuota Peserta</span>
								<strong>
									<?php echo esc_html( $registered . ' / ' . $capacity . ' terisi' ); ?>
									<?php if ( $is_open ) : ?>
										<span class="pe-capacity__left">(sisa <?php echo esc_html( (string) $available ); ?> kursi)</span>
									<?php endif; ?>
								</strong>
							</div>
							<div class="pe-progress" role="progressbar" aria-valuenow="<?php echo esc_attr( (string) $pct ); ?>" aria-valuemin="0" aria-valuemax="100">
								<div class="pe-progress__bar" style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></div>
							</div>
						</div>

						<?php if ( ! empty( $edition['description'] ) ) : ?>
							<div class="pe-prose">
								<?php echo wp_kses_post( wpautop( (string) $edition['description'] ) ); ?>
							</div>
						<?php endif; ?>
					</article>

					<?php if ( Penalis_Event_Policy::STATUS_FINISHED === $status && ( ! empty( $edition['documentation_url'] ) || ! empty( $edition['review_url'] ) ) ) : ?>
						<?php
						$ed_rev_url      = trim( (string) ( $edition['review_url'] ?? '' ) );
						$ed_doc_url      = trim( (string) ( $edition['documentation_url'] ?? '' ) );
						$ed_site_host    = (string) wp_parse_url( home_url(), PHP_URL_HOST );
						$ed_rev_host     = '' !== $ed_rev_url ? (string) wp_parse_url( $ed_rev_url, PHP_URL_HOST ) : '';
						$ed_rev_external = '' !== $ed_rev_host && strtolower( $ed_rev_host ) !== strtolower( $ed_site_host );
						?>
						<section class="pe-card pe-followup-card" aria-labelledby="pe-followup-title">
							<span class="pe-eyebrow">Pasca-Acara</span>
							<h2 id="pe-followup-title">Ulasan &amp; Dokumentasi</h2>
							<p class="pe-muted">Terima kasih untuk semua peserta yang telah hadir. Baca kembali liputan acara di Penalis atau lihat dokumentasi momen kebersamaan kami di Instagram.</p>
							<div class="pe-button-row">
								<?php if ( '' !== $ed_rev_url ) : ?>
									<a
										class="pe-btn pe-btn--primary"
										href="<?php echo esc_url( $ed_rev_url ); ?>"
										<?php echo $ed_rev_external ? 'target="_blank" rel="noopener noreferrer"' : ''; ?>
									>
										Baca Ulasan
									</a>
								<?php endif; ?>
								<?php if ( '' !== $ed_doc_url ) : ?>
									<a class="pe-btn pe-btn--secondary" href="<?php echo esc_url( $ed_doc_url ); ?>" target="_blank" rel="noopener noreferrer">
										Dokumentasi (IG Highlights)
									</a>
								<?php endif; ?>
							</div>
						</section>
					<?php endif; ?>

					<?php require PENALIS_EVENT_DIR . 'templates/partials/donation-modal.php'; ?>
				</div>

				<aside class="pe-edition-aside">
					<section class="pe-card pe-register-card" aria-labelledby="pe-register-heading">
						<h2 id="pe-register-heading" class="pe-register-card__title">Registrasi Peserta</h2>

						<?php if ( ! $is_open ) : ?>
							<?php
							$notice_map = array(
								Penalis_Event_Policy::STATUS_UPCOMING  => array( 'Segera Dibuka', 'Pendaftaran untuk acara ini belum dibuka. Pantau terus pengumuman resmi Penalis.' ),
								Penalis_Event_Policy::STATUS_FULL      => array( 'Kuota Sudah Penuh', 'Seluruh kursi untuk acara ini telah terisi. Sampai jumpa di agenda Penalis berikutnya!' ),
								Penalis_Event_Policy::STATUS_CLOSED    => array( 'Pendaftaran Ditutup', 'Pendaftaran online untuk acara ini telah ditutup oleh panitia.' ),
								Penalis_Event_Policy::STATUS_FINISHED  => array( 'Acara Telah Selesai', 'Acara ini sudah terlaksana. Cek dokumentasi atau agenda terbaru kami lainnya.' ),
								Penalis_Event_Policy::STATUS_CANCELLED => array( 'Acara Dibatalkan', 'Mohon maaf, acara ini dibatalkan. Pantau informasi terbaru dari panitia.' ),
							);
							$state_copy = $notice_map[ $status ] ?? array( 'Pendaftaran Tidak Tersedia', 'Saat ini pendaftaran untuk acara ini sedang tidak aktif.' );
							?>
							<div class="pe-status-box pe-status-box--<?php echo esc_attr( $status ); ?>">
								<p class="pe-status-box__title"><?php echo esc_html( $state_copy[0] ); ?></p>
								<p class="pe-muted"><?php echo esc_html( $state_copy[1] ); ?></p>
							</div>
							<a class="pe-btn pe-btn--secondary pe-btn--full" href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">
								Lihat Event Lainnya
							</a>
						<?php else : ?>
							<p class="pe-muted pe-register-card__lead">
								Isi data singkat di bawah ini. Setelah daftar, tiket QR digitalmu langsung muncul — tanpa perlu buat akun.
							</p>

							<form
								id="pe-register-form"
								class="pe-form"
								novalidate
								data-endpoint="<?php echo esc_url( rest_url( Penalis_Event_Rest_Api::NAMESPACE . '/register' ) ); ?>"
								data-edition-id="<?php echo esc_attr( (string) $edition['id'] ); ?>"
							>
								<div id="pe-form-alert" class="pe-alert pe-alert--danger" role="alert" hidden></div>

								<div class="pe-field">
									<label for="pe-name">Nama Lengkap <span class="pe-req" aria-hidden="true">*</span></label>
									<input id="pe-name" name="name" type="text" required autocomplete="name" maxlength="120" placeholder="Contoh: Raka Pratama">
									<p class="pe-field-error" id="pe-error-name" hidden></p>
								</div>

								<div class="pe-field">
									<label for="pe-instagram">Username Instagram <span class="pe-req" aria-hidden="true">*</span></label>
									<input id="pe-instagram" name="instagram" type="text" required autocomplete="username" maxlength="80" placeholder="@username">
									<p class="pe-field-error" id="pe-error-instagram" hidden></p>
								</div>

								<div class="pe-field">
									<label for="pe-phone">Nomor HP / WhatsApp <span class="pe-req" aria-hidden="true">*</span></label>
									<input id="pe-phone" name="phone" type="tel" required autocomplete="tel" maxlength="25" placeholder="081234567890">
									<p class="pe-field-help">Digunakan panitia untuk verifikasi kehadiran di lokasi.</p>
									<p class="pe-field-error" id="pe-error-phone" hidden></p>
								</div>

								<div class="pe-field">
									<label for="pe-category">Hadir Sebagai <span class="pe-req" aria-hidden="true">*</span></label>
									<select id="pe-category" name="attendance_category" required>
										<?php foreach ( $categories as $cat ) : ?>
											<option value="<?php echo esc_attr( $cat ); ?>"><?php echo esc_html( $cat ); ?></option>
										<?php endforeach; ?>
									</select>
									<p class="pe-field-error" id="pe-error-attendance_category" hidden></p>
								</div>

								<div class="pe-field">
									<label for="pe-email">Email <span class="pe-opt">(Opsional)</span></label>
									<input id="pe-email" name="email" type="email" autocomplete="email" maxlength="160" placeholder="nama@email.com">
									<p class="pe-field-error" id="pe-error-email" hidden></p>
								</div>

								<div class="pe-field">
									<label for="pe-notes">Catatan Tambahan <span class="pe-opt">(Opsional)</span></label>
									<textarea id="pe-notes" name="notes" rows="2" maxlength="300" placeholder="Pesan atau kebutuhan khusus untuk panitia..."></textarea>
								</div>

								<div class="pe-hp" aria-hidden="true">
									<label for="pe-website">Website</label>
									<input id="pe-website" name="website" type="text" tabindex="-1" autocomplete="off">
								</div>

								<div class="pe-checkbox">
									<input id="pe-consent" name="privacy_consent" type="checkbox" value="1" required>
									<label for="pe-consent">
										Saya menyetujui <a href="<?php echo esc_url( $privacy_url ); ?>" target="_blank" rel="noopener noreferrer">Kebijakan Privasi</a> Penalis untuk keperluan penyelenggaraan acara ini.
									</label>
								</div>
								<p class="pe-field-error" id="pe-error-privacy_consent" hidden></p>

								<button type="submit" class="pe-btn pe-btn--primary pe-btn--full pe-btn--lg" id="pe-submit-btn">
									Daftar &amp; Dapatkan Tiket QR
								</button>
							</form>
						<?php endif; ?>
					</section>
				</aside>
			</div>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer();
