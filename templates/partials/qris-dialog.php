<?php
/**
 * Accessible QRIS donation `<dialog>` modal.
 *
 * Shared by `donation-modal.php` (E-Ticket page) and `support-section.php`
 * (Event Fragment detail page).
 *
 * Expects `$penalis_qris_url` and `$penalis_heading` to be defined by the caller.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$penalis_qris_url    = isset( $penalis_qris_url ) ? (string) $penalis_qris_url : Penalis_Event_Schema::qris_image_url();
$penalis_heading     = isset( $penalis_heading ) ? (string) $penalis_heading : 'Donasi Sesuka Hati';
$penalis_dialog_lead = isset( $penalis_dialog_lead ) && '' !== trim( (string) $penalis_dialog_lead )
	? trim( (string) $penalis_dialog_lead )
	: "Terima kasih telah mendukung kegiatan Penalis.\nDukungan sesuka hati dapat dikirim melalui QRIS berikut.";

$penalis_qris_ext = strtolower( (string) pathinfo( (string) wp_parse_url( $penalis_qris_url, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
if ( ! in_array( $penalis_qris_ext, array( 'webp', 'png', 'jpg', 'jpeg' ), true ) ) {
	$penalis_qris_ext = 'webp';
}
?>
<dialog class="pe-dialog" id="pe-qris-dialog" aria-labelledby="pe-qris-dialog-title">
	<div class="pe-dialog__panel">
		<div class="pe-dialog__header">
			<h3 id="pe-qris-dialog-title"><?php echo esc_html( $penalis_heading ); ?></h3>
		</div>
		<p class="pe-muted pe-dialog__lead">
			<?php echo nl2br( esc_html( $penalis_dialog_lead ), false ); ?>
		</p>
		<div class="pe-qris-frame">
			<img src="<?php echo esc_url( $penalis_qris_url ); ?>" alt="QRIS Donasi Komunitas Penalis" loading="lazy">
		</div>
		<p class="pe-dialog__hint">
			Scan lewat aplikasi e-wallet atau mobile banking pilihanmu.
		</p>
		<div class="pe-dialog__footer">
			<a class="pe-btn pe-btn--secondary" href="<?php echo esc_url( $penalis_qris_url ); ?>" download="<?php echo esc_attr( 'qris-penalis.' . $penalis_qris_ext ); ?>">
				Unduh QRIS
			</a>
			<button type="button" class="pe-btn pe-btn--primary" data-pe-close-qris>Selesai</button>
		</div>
	</div>
</dialog>
