<?php
/**
 * Staff-only Venue QR Check-in Scanner template (`/event/check-in/`).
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
		<div class="pe-narrow">
		<nav class="pe-breadcrumb" aria-label="Navigasi">
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=penalis-event' ) ); ?>">&larr; Kelola Event di WP Admin</a>
			<span aria-hidden="true">&middot;</span>
			<a href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">Halaman Publik</a>
		</nav>

		<?php if ( $forbidden ) : ?>
			<div class="pe-empty-card">
				<h1>Akses Khusus Panitia</h1>
				<p class="pe-muted">Halaman scanner check-in hanya dapat digunakan oleh akun Editor atau Administrator Penalis.</p>
				<a class="pe-btn pe-btn--secondary" href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>">Kembali ke Event Penalis</a>
			</div>
		<?php else : ?>
			<?php
			$checkin_payload = array(
				'endpoint' => rest_url( Penalis_Event_Rest_Api::NAMESPACE . '/checkin' ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
			);
			?>
			<header class="pe-hero pe-hero--compact">
				<span class="pe-eyebrow">Panitia &middot; <?php echo esc_html( $user->display_name ); ?></span>
				<h1 class="pe-hero__title">Scanner Check-in</h1>
				<p class="pe-hero__subtitle">Arahkan kamera ke QR Code tiket peserta untuk mencatat kehadiran secara otomatis.</p>
			</header>

			<section class="pe-card pe-scanner-card" aria-label="Pemindai QR">
				<div class="pe-scanner-viewport">
					<video id="pe-scanner-video" class="pe-scanner-video" playsinline muted></video>
					<div class="pe-scanner-frame" aria-hidden="true"></div>
					<div class="pe-scanner-overlay" id="pe-scanner-status">
						Menyiapkan kamera...
					</div>
				</div>

				<div class="pe-scanner-controls">
					<button type="button" class="pe-btn pe-btn--senator" id="pe-scanner-toggle-btn">
						Aktifkan Kamera
					</button>
					<select id="pe-camera-select" class="pe-select-inline" aria-label="Pilih kamera" hidden></select>
				</div>

				<div id="pe-checkin-result" class="pe-checkin-result" role="status" aria-live="assertive" hidden></div>
			</section>

			<section class="pe-card pe-manual-card" aria-labelledby="pe-manual-heading">
				<h2 id="pe-manual-heading" class="pe-manual-card__title">Input Manual (Cadangan)</h2>
				<p class="pe-muted">Tempel tautan tiket atau token QR jika kamera tidak dapat memindai. Jika peserta lupa membawa tiket, gunakan tombol <strong>Check-in Manual</strong> di halaman peserta WP Admin.</p>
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

			<script type="application/json" id="penalis-event-checkin-data"><?php echo wp_json_encode( $checkin_payload ); ?></script>
		<?php endif; ?>
		</div>
	</main>
</div>
<?php
get_footer();
