<?php
/**
 * Reusable optional QRIS donation card and accessible `<dialog>` modal.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$penalis_event_settings = Penalis_Event_Schema::settings();
if ( empty( $penalis_event_settings['donation_enabled'] ) ) {
	return;
}

$penalis_qris_url = Penalis_Event_Schema::qris_image_url();
$penalis_heading  = (string) ( $penalis_event_settings['donation_heading'] ?? 'Dukung Sesuka Hati' );
$penalis_desc     = (string) ( $penalis_event_settings['donation_description'] ?? '' );
?>
<section class="pe-card pe-donation-card" aria-labelledby="pe-donation-title">
	<div class="pe-donation-card__body">
		<span class="pe-eyebrow">Dukungan Komunitas</span>
		<h2 id="pe-donation-title" class="pe-donation-card__title"><?php echo esc_html( $penalis_heading ); ?></h2>
		<?php if ( '' !== $penalis_desc ) : ?>
			<p class="pe-muted"><?php echo esc_html( $penalis_desc ); ?></p>
		<?php endif; ?>
	</div>
	<div class="pe-donation-card__actions">
		<button type="button" class="pe-btn pe-btn--secondary" data-pe-open-qris>
			Tampilkan QRIS
		</button>
	</div>
</section>

<dialog class="pe-dialog" id="pe-qris-dialog" aria-labelledby="pe-qris-dialog-title">
	<div class="pe-dialog__panel">
		<div class="pe-dialog__header">
			<h3 id="pe-qris-dialog-title"><?php echo esc_html( $penalis_heading ); ?></h3>
			<button type="button" class="pe-dialog__close" data-pe-close-qris aria-label="Tutup dialog">&times;</button>
		</div>
		<p class="pe-muted pe-dialog__lead">
			Scan QRIS di bawah ini menggunakan aplikasi e-wallet atau mobile banking pilihanmu. Terima kasih sudah ikut merawat ruang temu Penalis!
		</p>
		<div class="pe-qris-frame">
			<img src="<?php echo esc_url( $penalis_qris_url ); ?>" alt="QRIS Donasi Komunitas Penalis" loading="lazy">
		</div>
		<div class="pe-dialog__footer">
			<a class="pe-btn pe-btn--secondary" href="<?php echo esc_url( $penalis_qris_url ); ?>" download="qris-penalis.webp">
				Unduh Gambar QRIS
			</a>
			<button type="button" class="pe-btn pe-btn--primary" data-pe-close-qris>Selesai</button>
		</div>
	</div>
</dialog>
