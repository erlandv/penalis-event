<?php
/**
 * Staff-only Venue QR Check-in Scanner template (`/event/check-in/`).
 *
 * Uses the full-width 1280px Penalis container with a Senator/Panitia header
 * and a 2-column workspace (camera scanner + live verification on the left;
 * manual fallback + session scan history on the right).
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$ctx       = Penalis_Event_Frontend::context();
$forbidden = ! empty( $ctx['forbidden'] );
$user      = wp_get_current_user();

get_header();
?>
<div class="penalis-event-root pe-root--senator">
	<main id="primary" class="pe-container">
		<?php if ( $forbidden ) : ?>
			<div class="pe-narrow">
				<div class="pe-empty-card">
					<h1>Akses Khusus Panitia</h1>
					<p class="pe-muted">Halaman scanner check-in hanya dapat digunakan oleh akun Editor atau Administrator Penalis.</p>
					<a class="pe-btn pe-btn--secondary" href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">Kembali ke Event Penalis</a>
				</div>
			</div>
		<?php else : ?>
			<?php
			$checkin_payload = array(
				'endpoint' => rest_url( Penalis_Event_Rest_Api::NAMESPACE . '/checkin' ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
			);
			?>
			<header class="pe-home-header pe-checkin-header">
				<div class="pe-checkin-header__main">
					<div class="pe-checkin-title-row">
						<h1 class="pe-hero__title">Scanner Check-in</h1>
						<span class="pe-role-chip">
							<span class="pe-role-chip__dot" aria-hidden="true"></span>
							<span>Panitia &middot; <?php echo esc_html( $user->display_name ); ?></span>
						</span>
					</div>
					<p class="pe-hero__subtitle">Arahkan kamera ke QR Code tiket peserta untuk mencatat kehadiran secara otomatis.</p>
				</div>

				<div class="pe-checkin-header__actions">
					<a class="pe-btn pe-btn--secondary pe-btn--sm" href="<?php echo esc_url( admin_url( 'admin.php?page=penalis-event' ) ); ?>">
						<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
							<rect x="3" y="3" width="7" height="7" />
							<rect x="14" y="3" width="7" height="7" />
							<rect x="14" y="14" width="7" height="7" />
							<rect x="3" y="14" width="7" height="7" />
						</svg>
						<span>Kelola di WP Admin</span>
					</a>
				</div>
			</header>

			<div class="pe-checkin-layout">
				<div class="pe-checkin-main">
					<section class="pe-card pe-scanner-card" aria-label="Pemindai QR">
						<div class="pe-scanner-viewport">
							<video id="pe-scanner-video" class="pe-scanner-video" playsinline muted></video>
							<div class="pe-scanner-frame" aria-hidden="true"></div>
						</div>

						<p class="pe-scanner-status" id="pe-scanner-status" role="status" aria-live="polite">
							Menyiapkan kamera...
						</p>

						<div class="pe-scanner-controls">
							<button type="button" class="pe-btn pe-btn--senator" id="pe-scanner-toggle-btn">
								Aktifkan Kamera
							</button>
							<select id="pe-camera-select" class="pe-select-inline" aria-label="Pilih kamera" hidden></select>
						</div>

						<div id="pe-checkin-result" class="pe-checkin-result" role="status" aria-live="assertive" hidden></div>
					</section>
				</div>

				<aside class="pe-checkin-aside">
					<section class="pe-card pe-manual-card" aria-labelledby="pe-manual-heading">
						<h2 id="pe-manual-heading" class="pe-manual-card__title">Input Manual (Cadangan)</h2>
						<p class="pe-muted pe-manual-card__lead">Tempel tautan tiket atau token QR jika kamera tidak dapat memindai. Jika peserta lupa membawa tiket, gunakan tombol <strong>Check-in</strong> di daftar peserta WP Admin.</p>
						<form id="pe-manual-checkin-form" class="pe-manual-form">
							<label for="pe-manual-token" class="pe-sr-only">Token atau URL tiket</label>
							<input id="pe-manual-token" name="token" type="text" required placeholder="https://penalis.com/event/t/... atau token tiket">
							<button type="submit" class="pe-btn pe-btn--senator" id="pe-manual-submit-btn">Check-in</button>
						</form>
					</section>

					<section class="pe-card pe-history-card" aria-labelledby="pe-history-heading">
						<div class="pe-history-card__header">
							<h2 id="pe-history-heading" class="pe-manual-card__title">Riwayat Scan Sesi Ini</h2>
							<span class="pe-badge pe-badge--neutral" id="pe-history-count">0 scan</span>
						</div>
						<ul id="pe-history-list" class="pe-history-list">
							<li class="pe-history-empty">Belum ada tiket yang dipindai pada sesi ini.</li>
						</ul>
					</section>
				</aside>
			</div>

			<script type="application/json" id="penalis-event-checkin-data"><?php echo wp_json_encode( $checkin_payload ); ?></script>
		<?php endif; ?>
	</main>
</div>
<?php
get_footer();
