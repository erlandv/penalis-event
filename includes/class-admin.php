<?php
/**
 * WordPress Admin management console for Penalis Event.
 *
 * Menu structure:
 * - Penalis Event (Semua Event + Fragmen detail/peserta + form)
 * - Seri Event
 * - Scanner Check-in
 * - Pengaturan (administrators only)
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders and handles all `wp-admin` screens for Penalis Event.
 */
final class Penalis_Event_Admin {

	public const MENU_SLUG     = 'penalis-event';
	public const SERIES_SLUG   = 'penalis-event-series';
	public const SCANNER_SLUG  = 'penalis-event-scanner';
	public const SETTINGS_SLUG = 'penalis-event-settings';

	/**
	 * Register WordPress admin hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

		add_action( 'admin_post_penalis_event_save_series', array( __CLASS__, 'handle_save_series' ) );
		add_action( 'admin_post_penalis_event_save_edition', array( __CLASS__, 'handle_save_edition' ) );
		add_action( 'admin_post_penalis_event_set_status', array( __CLASS__, 'handle_set_status' ) );
		add_action( 'admin_post_penalis_event_manual_checkin', array( __CLASS__, 'handle_manual_checkin' ) );
		add_action( 'admin_post_penalis_event_cancel_registration', array( __CLASS__, 'handle_cancel_registration' ) );
		add_action( 'admin_post_penalis_event_export_csv', array( __CLASS__, 'handle_export_csv' ) );
		add_action( 'admin_post_penalis_event_save_settings', array( __CLASS__, 'handle_save_settings' ) );
	}

	/**
	 * Register top-level menu and submenus.
	 *
	 * @return void
	 */
	public static function register_menus() {
		add_menu_page(
			'Penalis Event',
			'Penalis Event',
			'edit_others_posts',
			self::MENU_SLUG,
			array( __CLASS__, 'render_events_page' ),
			'dashicons-tickets-alt',
			27
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Semua Event — Penalis Event',
			'Semua Event',
			'edit_others_posts',
			self::MENU_SLUG,
			array( __CLASS__, 'render_events_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Segmen Event — Penalis Event',
			'Segmen Event',
			'edit_others_posts',
			self::SERIES_SLUG,
			array( __CLASS__, 'render_series_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Scanner Check-in — Penalis Event',
			'Scanner Check-in',
			'edit_others_posts',
			self::SCANNER_SLUG,
			array( __CLASS__, 'render_scanner_page' )
		);

		add_submenu_page(
			self::MENU_SLUG,
			'Pengaturan — Penalis Event',
			'Pengaturan',
			'manage_options',
			self::SETTINGS_SLUG,
			array( __CLASS__, 'render_settings_page' )
		);
	}

	/**
	 * Enqueue admin CSS/JS only on Penalis Event pages.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'penalis-event' ) ) {
			return;
		}

		$css_path = PENALIS_EVENT_DIR . 'assets/css/admin.css';
		wp_enqueue_style(
			'penalis-event-admin',
			PENALIS_EVENT_URL . 'assets/css/admin.css',
			array(),
			is_readable( $css_path ) ? (string) filemtime( $css_path ) : PENALIS_EVENT_VERSION
		);

		if (
			false !== strpos( (string) $hook, self::SETTINGS_SLUG )
			|| false !== strpos( (string) $hook, self::MENU_SLUG )
			|| false !== strpos( (string) $hook, self::SERIES_SLUG )
		) {
			wp_enqueue_media();
		}

		$js_path = PENALIS_EVENT_DIR . 'assets/js/admin.js';
		wp_enqueue_script(
			'penalis-event-admin',
			PENALIS_EVENT_URL . 'assets/js/admin.js',
			array(),
			is_readable( $js_path ) ? (string) filemtime( $js_path ) : PENALIS_EVENT_VERSION,
			true
		);
	}

	// -------------------------------------------------------------------------
	// Admin Page Renderers
	// -------------------------------------------------------------------------

	/**
	 * Router for `penalis-event` main page (list, edition form, or edition detail).
	 *
	 * @return void
	 */
	public static function render_events_page() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Kamu tidak memiliki izin untuk mengakses halaman ini.' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'list';

		if ( 'edition-form' === $view ) {
			self::render_edition_form();
			return;
		}

		if ( 'edition' === $view ) {
			self::render_edition_detail();
			return;
		}

		self::render_editions_list();
	}

	/**
	 * Render overview & list of all event editions.
	 *
	 * @return void
	 */
	private static function render_editions_list() {
		$series_list = Penalis_Event_Repository::list_series();
		$editions    = Penalis_Event_Repository::list_editions();

		$open_count = 0;
		$total_regs = 0;
		foreach ( $editions as $ed ) {
			if ( Penalis_Event_Policy::STATUS_OPEN === (string) ( $ed['effective_status'] ?? $ed['status'] ) ) {
				++$open_count;
			}
			$total_regs += (int) $ed['registration_count'];
		}
		?>
		<div class="wrap pe-admin-wrap">
			<div class="pe-admin-header">
				<div>
					<h1>Penalis Event</h1>
					<p class="pe-admin-subtitle">Kelola segmen acara luring, fragmen, kuota pendaftaran, tiket QR, dan kehadiran peserta langsung dari WordPress.</p>
				</div>
				<div class="pe-admin-actions">
					<a class="button" href="<?php echo esc_url( Penalis_Event_Frontend::events_home_url() ); ?>" target="_blank" rel="noopener noreferrer">Lihat Halaman Publik</a>
					<a class="button" href="<?php echo esc_url( Penalis_Event_Frontend::checkin_url() ); ?>" target="_blank" rel="noopener noreferrer">Buka Scanner Check-in</a>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition-form' ) ); ?>">+ Buat Fragmen Baru</a>
				</div>
			</div>

			<?php self::render_notices(); ?>

			<div class="pe-stat-grid">
				<div class="pe-stat-card">
					<span class="pe-stat-card__label">Segmen Event</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) count( $series_list ) ); ?></strong>
				</div>
				<div class="pe-stat-card">
					<span class="pe-stat-card__label">Total Fragmen</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) count( $editions ) ); ?></strong>
				</div>
				<div class="pe-stat-card">
					<span class="pe-stat-card__label">Sedang Dibuka</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) $open_count ); ?></strong>
				</div>
				<div class="pe-stat-card">
					<span class="pe-stat-card__label">Total Peserta Terdaftar</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) $total_regs ); ?></strong>
				</div>
			</div>

			<?php if ( empty( $series_list ) ) : ?>
				<div class="pe-admin-card pe-admin-empty">
					<h2>Mulai dengan Membuat Segmen Event</h2>
					<p>Segmen Event adalah nama acara rutin Penalis seperti <em>Hari Raya Tulisan</em>, <em>Bahas Karya</em>, atau <em>Tahoe Isi</em>. Setelah membuat segmen, kamu dapat menambahkan Fragmen di dalamnya.</p>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SERIES_SLUG ) ); ?>">Buat Segmen Event Pertama</a>
				</div>
			<?php elseif ( empty( $editions ) ) : ?>
				<div class="pe-admin-card pe-admin-empty">
					<h2>Belum Ada Fragmen Event</h2>
					<p>Segmen event sudah siap. Buat Fragmen pertama agar formulir pendaftaran publik mulai tersedia.</p>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition-form' ) ); ?>">+ Buat Fragmen Pertama</a>
				</div>
			<?php else : ?>
				<div class="pe-admin-card pe-admin-card--flush">
					<table class="wp-list-table widefat fixed striped pe-admin-table">
						<thead>
							<tr>
								<th style="width: 28%;">Acara / Fragmen</th>
								<th style="width: 24%;">Jadwal &amp; Lokasi</th>
								<th style="width: 16%;">Kuota</th>
								<th style="width: 14%;">Status</th>
								<th style="width: 18%;">Tindakan</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $editions as $edition ) : ?>
								<?php
								$detail_url = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition&id=' . (int) $edition['id'] );
								$edit_url   = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition-form&id=' . (int) $edition['id'] );
								$public_url = Penalis_Event_Frontend::edition_url( (string) $edition['series_slug'], (string) $edition['slug'] );
								$date_label = Penalis_Event_Policy::format_indonesian_date( (string) ( $edition['event_date'] ?? '' ) );
								$time_label = Penalis_Event_Policy::format_time_range( (string) ( $edition['start_time'] ?? '' ), (string) ( $edition['end_time'] ?? '' ) );
								$cap        = max( 1, (int) $edition['capacity'] );
								$reg        = (int) $edition['registration_count'];
								$pct        = min( 100, (int) round( ( $reg / $cap ) * 100 ) );
								?>
								<tr>
									<td>
										<span class="pe-admin-series-tag"><?php echo esc_html( (string) $edition['series_name'] ); ?></span>
										<strong><a href="<?php echo esc_url( $detail_url ); ?>"><?php echo esc_html( (string) $edition['name'] ); ?></a></strong>
										<div class="pe-admin-slug">/event/<?php echo esc_html( (string) $edition['series_slug'] . '/' . (string) $edition['slug'] ); ?>/</div>
									</td>
									<td>
										<div><?php echo '' !== $date_label ? esc_html( $date_label ) : '<span class="pe-admin-muted">Tanggal belum diatur</span>'; ?></div>
										<?php if ( '' !== $time_label ) : ?>
											<div class="pe-admin-muted"><?php echo esc_html( $time_label ); ?></div>
										<?php endif; ?>
										<?php if ( ! empty( $edition['venue'] ) ) : ?>
											<div class="pe-admin-muted"><?php echo esc_html( (string) $edition['venue'] ); ?></div>
										<?php endif; ?>
									</td>
									<td>
										<strong><?php echo esc_html( $reg . ' / ' . $cap ); ?></strong>
										<div class="pe-admin-bar"><span style="width: <?php echo esc_attr( (string) $pct ); ?>%;"></span></div>
									</td>
									<td>
										<?php $eff_status = (string) ( $edition['effective_status'] ?? $edition['status'] ); ?>
										<span class="pe-pill pe-pill--<?php echo esc_attr( $eff_status ); ?>">
											<?php echo esc_html( Penalis_Event_Policy::edition_status_label( $eff_status ) ); ?>
										</span>
									</td>
									<td>
										<div class="pe-row-actions">
											<a class="button button-small button-primary" href="<?php echo esc_url( $detail_url ); ?>">Peserta</a>
											<a class="button button-small" href="<?php echo esc_url( $edit_url ); ?>">Edit</a>
											<a class="button button-small" href="<?php echo esc_url( $public_url ); ?>" target="_blank" rel="noopener noreferrer">Publik</a>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render Create / Edit Edition form.
	 *
	 * @return void
	 */
	private static function render_edition_form() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id          = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$edition     = $id > 0 ? Penalis_Event_Repository::get_edition( $id ) : null;
		$series_list = Penalis_Event_Repository::list_series();
		$settings    = Penalis_Event_Schema::settings();

		$default_cats = $edition
			? (array) $edition['attendance_categories']
			: (array) $settings['default_categories'];

		$ed_thumb_id  = (int) ( $edition['thumbnail_id'] ?? 0 );
		$ed_thumb_url = ( $ed_thumb_id > 0 && wp_attachment_is_image( $ed_thumb_id ) )
			? (string) wp_get_attachment_image_url( $ed_thumb_id, 'medium' )
			: '';
		if ( '' === $ed_thumb_url ) {
			$ed_thumb_id = 0;
		}

		$inv_tpl_id  = (int) ( $edition['invitation_template_id'] ?? 0 );
		$inv_tpl_url = ( $inv_tpl_id > 0 && wp_attachment_is_image( $inv_tpl_id ) )
			? (string) wp_get_attachment_image_url( $inv_tpl_id, 'full' )
			: '';
		if ( '' === $inv_tpl_url ) {
			$inv_tpl_id = 0;
		}
		$inv_cfg = isset( $edition['invitation_config'] ) && is_array( $edition['invitation_config'] )
			? $edition['invitation_config']
			: Penalis_Event_Policy::default_invitation_config();
		?>
		<div class="wrap pe-admin-wrap">
			<div class="pe-admin-header">
				<div>
					<p class="pe-admin-back"><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ); ?>">&larr; Kembali ke Semua Event</a></p>
					<h1><?php echo $edition ? 'Edit Fragmen Event' : 'Buat Fragmen Event Baru'; ?></h1>
				</div>
			</div>

			<?php self::render_notices(); ?>

			<?php if ( empty( $series_list ) ) : ?>
				<div class="pe-admin-card pe-admin-empty">
					<p>Kamu perlu membuat minimal satu <strong>Segmen Event</strong> terlebih dahulu sebelum membuat Fragmen.</p>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SERIES_SLUG ) ); ?>">Buka Segmen Event</a>
				</div>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pe-admin-card pe-admin-form">
					<input type="hidden" name="action" value="penalis_event_save_edition">
					<input type="hidden" name="id" value="<?php echo esc_attr( (string) ( $edition['id'] ?? 0 ) ); ?>">
					<?php wp_nonce_field( 'penalis_event_save_edition' ); ?>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><label for="pe-ed-series">Segmen Event *</label></th>
							<td>
								<select id="pe-ed-series" name="series_id" required class="regular-text">
									<?php foreach ( $series_list as $series ) : ?>
										<option value="<?php echo esc_attr( (string) $series['id'] ); ?>" <?php selected( (int) ( $edition['series_id'] ?? 0 ), (int) $series['id'] ); ?>>
											<?php echo esc_html( (string) $series['name'] ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-name">Nama Fragmen *</label></th>
							<td>
								<input id="pe-ed-name" name="name" type="text" required class="regular-text" value="<?php echo esc_attr( (string) ( $edition['name'] ?? '' ) ); ?>" placeholder="Contoh: Fragmen 2" data-pe-slug-source="#pe-ed-slug">
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-slug">Slug URL *</label></th>
							<td>
								<input id="pe-ed-slug" name="slug" type="text" required class="regular-text" value="<?php echo esc_attr( (string) ( $edition['slug'] ?? '' ) ); ?>" placeholder="fragmen-2" <?php echo $edition ? 'data-pe-slug-locked="1"' : ''; ?>>
								<p class="description">Menjadi bagian URL: <code>/event/&lt;segmen&gt;/&lt;slug&gt;/</code></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-status">Status Acara</label></th>
							<td>
								<?php $selected_status = Penalis_Event_Policy::normalize_manual_status( (string) ( $edition['status'] ?? Penalis_Event_Policy::STATUS_DRAFT ) ); ?>
								<select id="pe-ed-status" name="status">
									<?php foreach ( Penalis_Event_Policy::admin_edition_statuses() as $st ) : ?>
										<option value="<?php echo esc_attr( $st ); ?>" <?php selected( $selected_status, $st ); ?>>
											<?php echo esc_html( Penalis_Event_Policy::edition_status_label( $st ) ); ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="description">Pilih <strong>Coming Soon</strong> jika jadwal/lokasi masih TBA. Saat dipilih <strong>Pendaftaran Dibuka</strong>, sistem otomatis beralih ke <em>Segera Dibuka</em>, <em>Kuota Penuh</em>, atau <em>Pendaftaran Ditutup</em> sesuai jadwal pendaftaran &amp; kuota.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-reg-open">Jadwal Pendaftaran (WIB)</label></th>
							<td>
								<div class="pe-inline-fields">
									<label for="pe-ed-reg-open">Dibuka:</label>
									<input id="pe-ed-reg-open" name="registration_open_at" type="datetime-local" value="<?php echo esc_attr( Penalis_Event_Policy::utc_to_wib_input( $edition['registration_open_at'] ?? null ) ); ?>">
									<label for="pe-ed-reg-close">Ditutup:</label>
									<input id="pe-ed-reg-close" name="registration_close_at" type="datetime-local" value="<?php echo esc_attr( Penalis_Event_Policy::utc_to_wib_input( $edition['registration_close_at'] ?? null ) ); ?>">
								</div>
								<p class="description">Opsional (zona WIB). Pendaftaran otomatis dibuka pada waktu buka dan ditutup saat batas waktu habis atau kuota penuh — mana saja yang lebih dulu. Kosongkan jika ingin buka/tutup secara manual.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-date">Tanggal &amp; Waktu</label></th>
							<td>
								<div class="pe-inline-fields">
									<input id="pe-ed-date" name="event_date" type="date" value="<?php echo esc_attr( (string) ( $edition['event_date'] ?? '' ) ); ?>">
									<input name="start_time" type="time" value="<?php echo esc_attr( (string) ( $edition['start_time'] ?? '' ) ); ?>" aria-label="Jam mulai">
									<span>s/d</span>
									<input name="end_time" type="time" value="<?php echo esc_attr( (string) ( $edition['end_time'] ?? '' ) ); ?>" aria-label="Jam selesai">
								</div>
								<p class="description">Waktu ditampilkan dalam zona WIB.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-venue">Lokasi / Venue</label></th>
							<td>
								<input id="pe-ed-venue" name="venue" type="text" class="large-text" value="<?php echo esc_attr( (string) ( $edition['venue'] ?? '' ) ); ?>" placeholder="Contoh: Kedai Buku Penalis, Jl. Braga No. 12, Bandung">
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-capacity">Kapasitas Peserta *</label></th>
							<td>
								<input id="pe-ed-capacity" name="capacity" type="number" min="<?php echo esc_attr( (string) max( 1, (int) ( $edition['registration_count'] ?? 1 ) ) ); ?>" max="5000" required class="small-text" value="<?php echo esc_attr( (string) ( $edition['capacity'] ?? 50 ) ); ?>">
								<?php if ( $edition ) : ?>
									<p class="description">Saat ini terdaftar <?php echo esc_html( (string) (int) $edition['registration_count'] ); ?> peserta.</p>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-desc">Deskripsi Acara</label></th>
							<td>
								<textarea id="pe-ed-desc" name="description" rows="6" class="large-text" placeholder="Jelaskan tema acara, narasumber, susunan kegiatan, atau catatan kehadiran..."><?php echo esc_textarea( (string) ( $edition['description'] ?? '' ) ); ?></textarea>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-cats">Opsi "Hadir Sebagai"</label></th>
							<td>
								<textarea id="pe-ed-cats" name="attendance_categories" rows="5" class="regular-text"><?php echo esc_textarea( implode( "\n", $default_cats ) ); ?></textarea>
								<p class="description">Tulis satu kategori per baris. Akan muncul di dropdown formulir registrasi peserta.</p>
							</td>
						</tr>
						<tr>
							<th scope="row">Thumbnail Fragmen</th>
							<td>
								<input type="hidden" id="pe-ed-thumb-id" name="thumbnail_id" value="<?php echo esc_attr( (string) $ed_thumb_id ); ?>">
								<div class="pe-series-thumb-preview" id="pe-ed-thumb-preview" <?php echo '' === $ed_thumb_url ? 'hidden' : ''; ?>>
									<img id="pe-ed-thumb-img" src="<?php echo esc_url( $ed_thumb_url ); ?>" alt="Pratinjau thumbnail fragmen">
								</div>
								<div class="pe-row-actions">
									<button type="button" class="button" id="pe-pick-ed-thumb-btn">
										<?php echo '' !== $ed_thumb_url ? 'Ganti Thumbnail' : 'Pilih Thumbnail'; ?>
									</button>
									<button type="button" class="button button-link-delete" id="pe-clear-ed-thumb-btn" <?php echo '' === $ed_thumb_url ? 'hidden' : ''; ?>>
										Hapus
									</button>
								</div>
								<p class="description">Opsional. Rasio disarankan 16:10 (poster acara saat pendaftaran dibuka, atau foto bersama peserta setelah acara selesai). Jika kosong, memakai thumbnail Segmen atau tampilan brand Penalis.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-doc">Tautan Dokumentasi (IG Story Highlights)</label></th>
							<td>
								<input id="pe-ed-doc" name="documentation_url" type="url" class="large-text" value="<?php echo esc_attr( (string) ( $edition['documentation_url'] ?? '' ) ); ?>" placeholder="https://www.instagram.com/stories/highlights/...">
								<p class="description">Opsional. Ditampilkan sebagai tombol <strong>Dokumentasi</strong> saat status acara diubah menjadi <strong>Selesai</strong>.</p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="pe-ed-rev">Tautan Artikel Ulasan (Post Penalis)</label></th>
							<td>
								<input id="pe-ed-rev" name="review_url" type="url" class="large-text" value="<?php echo esc_attr( (string) ( $edition['review_url'] ?? '' ) ); ?>" placeholder="https://penalis.com/...">
								<p class="description">Opsional. Arahkan ke artikel liputan acara di Penalis agar ditampilkan sebagai tombol <strong>Baca Ulasan</strong> setelah acara selesai.</p>
							</td>
						</tr>
					</table>

					<div class="pe-tpl-section" id="pe-tpl-editor" data-initial-url="<?php echo esc_url( $inv_tpl_url ); ?>">
						<div class="pe-tpl-section__head">
							<h2>Template Undangan Kustom (Canva &middot; Story 9:16)</h2>
							<p class="description">Opsional. Unggah 1 gambar desain polos dari Canva ukuran <strong>1080&times;1920 (Story 9:16)</strong> dengan ruang kosong untuk Nama Peserta. Jika kosong, peserta tetap mendapatkan kartu undangan bawaan Penalis (Kertas, Senja, Malam).</p>
						</div>

						<input type="hidden" id="pe-tpl-attachment-id" name="invitation_template_id" value="<?php echo esc_attr( (string) $inv_tpl_id ); ?>">

						<div class="pe-tpl-editor">
							<div class="pe-tpl-controls">
								<div class="pe-tpl-upload-row">
									<button type="button" class="button button-secondary" id="pe-pick-tpl-btn">
										<?php echo '' !== $inv_tpl_url ? 'Ganti Gambar Template' : 'Pilih Gambar dari Media Library'; ?>
									</button>
									<button type="button" class="button button-link-delete" id="pe-clear-tpl-btn" <?php echo '' === $inv_tpl_url ? 'hidden' : ''; ?>>
										Hapus Template
									</button>
								</div>

								<div id="pe-tpl-fields" class="pe-tpl-fields" <?php echo '' === $inv_tpl_url ? 'hidden' : ''; ?>>
									<div class="pe-tpl-field">
										<label for="pe-tpl-sample-name">Uji Nama Peserta (pratinjau saja)</label>
										<input id="pe-tpl-sample-name" type="text" class="regular-text" value="Erland Ramdhani" placeholder="Ketik nama panjang untuk uji tata letak">
									</div>

									<div class="pe-tpl-grid-2">
										<div class="pe-tpl-field">
											<label for="pe-tpl-y">
												Posisi Vertikal (Y): <strong id="pe-tpl-y-val"><?php echo esc_html( (string) $inv_cfg['y_percent'] ); ?>%</strong>
											</label>
											<input id="pe-tpl-y" name="invitation_y_percent" type="range" min="5" max="95" value="<?php echo esc_attr( (string) $inv_cfg['y_percent'] ); ?>">
										</div>
										<div class="pe-tpl-field">
											<label for="pe-tpl-x">
												Posisi Horizontal (X): <strong id="pe-tpl-x-val"><?php echo esc_html( (string) $inv_cfg['x_percent'] ); ?>%</strong>
												<button type="button" class="button-link pe-tpl-center-btn" id="pe-tpl-center-x">Tengah</button>
											</label>
											<input id="pe-tpl-x" name="invitation_x_percent" type="range" min="5" max="95" value="<?php echo esc_attr( (string) $inv_cfg['x_percent'] ); ?>">
										</div>
									</div>

									<div class="pe-tpl-grid-2">
										<div class="pe-tpl-field">
											<label for="pe-tpl-size">
												Ukuran Huruf: <strong id="pe-tpl-size-val"><?php echo esc_html( (string) $inv_cfg['font_size'] ); ?>px</strong>
											</label>
											<input id="pe-tpl-size" name="invitation_font_size" type="range" min="28" max="100" value="<?php echo esc_attr( (string) $inv_cfg['font_size'] ); ?>">
										</div>
										<div class="pe-tpl-field">
											<label for="pe-tpl-width">
												Lebar Area Nama: <strong id="pe-tpl-width-val"><?php echo esc_html( (string) $inv_cfg['max_width_percent'] ); ?>%</strong>
											</label>
											<input id="pe-tpl-width" name="invitation_max_width_percent" type="range" min="30" max="96" value="<?php echo esc_attr( (string) $inv_cfg['max_width_percent'] ); ?>">
										</div>
									</div>

									<div class="pe-tpl-grid-2">
										<div class="pe-tpl-field">
											<label for="pe-tpl-align">Perataan Teks</label>
											<select id="pe-tpl-align" name="invitation_align">
												<option value="center" <?php selected( (string) $inv_cfg['align'], 'center' ); ?>>Tengah</option>
												<option value="left" <?php selected( (string) $inv_cfg['align'], 'left' ); ?>>Kiri</option>
												<option value="right" <?php selected( (string) $inv_cfg['align'], 'right' ); ?>>Kanan</option>
											</select>
										</div>
										<div class="pe-tpl-field">
											<label for="pe-tpl-font">Gaya Huruf</label>
											<select id="pe-tpl-font" name="invitation_font_family">
												<option value="sans" <?php selected( (string) $inv_cfg['font_family'], 'sans' ); ?>>Sans-serif (Modern)</option>
												<option value="serif" <?php selected( (string) $inv_cfg['font_family'], 'serif' ); ?>>Serif (Editorial)</option>
											</select>
										</div>
									</div>

									<div class="pe-tpl-field">
										<label for="pe-tpl-color">Warna Teks Nama</label>
										<div class="pe-tpl-color-row">
											<input id="pe-tpl-color" name="invitation_text_color" type="color" value="<?php echo esc_attr( (string) $inv_cfg['text_color'] ); ?>">
											<div class="pe-tpl-swatches" role="group" aria-label="Preset warna teks">
												<button type="button" class="pe-tpl-swatch" data-pe-color-target="#pe-tpl-color" data-pe-color="#18181B" style="background:#18181B" title="Hitam (#18181B)"></button>
												<button type="button" class="pe-tpl-swatch" data-pe-color-target="#pe-tpl-color" data-pe-color="#FFFFFF" style="background:#FFFFFF" title="Putih (#FFFFFF)"></button>
												<button type="button" class="pe-tpl-swatch" data-pe-color-target="#pe-tpl-color" data-pe-color="#7C3AED" style="background:#7C3AED" title="Ungu Penalis (#7C3AED)"></button>
												<button type="button" class="pe-tpl-swatch" data-pe-color-target="#pe-tpl-color" data-pe-color="#44403C" style="background:#44403C" title="Cokelat Tua (#44403C)"></button>
											</div>
										</div>
									</div>

									<div class="pe-tpl-field pe-tpl-ig-row">
										<label class="pe-tpl-checkbox">
											<input id="pe-tpl-show-ig" name="invitation_show_instagram" type="checkbox" value="1" <?php checked( ! empty( $inv_cfg['show_instagram'] ) ); ?>>
											<span>Tampilkan <code>@instagram</code> di bawah nama</span>
										</label>
										<input id="pe-tpl-ig-color" name="invitation_instagram_color" type="color" value="<?php echo esc_attr( (string) $inv_cfg['instagram_color'] ); ?>" title="Warna teks @instagram" aria-label="Warna teks Instagram">
									</div>

									<p class="description">Tip: kamu juga bisa <strong>klik atau geser langsung</strong> di pratinjau sebelah kanan untuk memosisikan nama peserta.</p>
								</div>
							</div>

							<div class="pe-tpl-preview-col">
								<div class="pe-tpl-preview-frame" id="pe-tpl-preview-frame">
									<div class="pe-tpl-preview-empty" id="pe-tpl-preview-empty" <?php echo '' !== $inv_tpl_url ? 'hidden' : ''; ?>>
										<strong>Belum ada template kustom</strong>
										<p>Peserta akan memakai tema bawaan Penalis (Kertas, Senja, Malam).</p>
									</div>
									<canvas id="pe-tpl-preview-canvas" width="540" height="960" <?php echo '' === $inv_tpl_url ? 'hidden' : ''; ?> aria-label="Pratinjau posisi nama pada template undangan Story 9:16"></canvas>
								</div>
							</div>
						</div>
					</div>

					<p class="submit">
						<button type="submit" class="button button-primary button-large">
							<?php echo $edition ? 'Simpan Perubahan' : 'Buat Fragmen Event'; ?>
						</button>
						<a class="button button-large" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ); ?>">Batal</a>
					</p>
				</form>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render Edition Detail + Live Stats + Participant Management Table.
	 *
	 * @return void
	 */
	private static function render_edition_detail() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id      = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$edition = Penalis_Event_Repository::get_edition( $id );

		if ( ! $edition ) {
			echo '<div class="wrap pe-admin-wrap"><h1>Acara tidak ditemukan</h1><p><a href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ) . '">&larr; Kembali ke Semua Event</a></p></div>';
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status_filter = isset( $_GET['reg_status'] ) ? sanitize_key( wp_unslash( $_GET['reg_status'] ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$cat_filter = isset( $_GET['cat'] ) ? sanitize_text_field( wp_unslash( $_GET['cat'] ) ) : '';

		$stats        = Penalis_Event_Repository::edition_stats( $edition );
		$participants = Penalis_Event_Repository::list_registrations(
			(int) $edition['id'],
			array(
				'search'   => $search,
				'status'   => $status_filter,
				'category' => $cat_filter,
			)
		);

		$public_url = Penalis_Event_Frontend::edition_url( (string) $edition['series_slug'], (string) $edition['slug'] );
		$edit_url   = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition-form&id=' . (int) $edition['id'] );
		$export_url = wp_nonce_url(
			admin_url( 'admin-post.php?action=penalis_event_export_csv&edition_id=' . (int) $edition['id'] ),
			'penalis_event_export_csv_' . (int) $edition['id']
		);

		$date_label = Penalis_Event_Policy::format_indonesian_date( (string) ( $edition['event_date'] ?? '' ) );
		$time_label = Penalis_Event_Policy::format_time_range( (string) ( $edition['start_time'] ?? '' ), (string) ( $edition['end_time'] ?? '' ) );
		?>
		<div class="wrap pe-admin-wrap">
			<div class="pe-admin-header">
				<div>
					<p class="pe-admin-back"><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ); ?>">&larr; Semua Event</a></p>
					<?php $detail_eff_status = (string) ( $edition['effective_status'] ?? $edition['status'] ); ?>
					<h1>
						<?php echo esc_html( (string) $edition['series_name'] . ' ' . (string) $edition['name'] ); ?>
						<span class="pe-pill pe-pill--<?php echo esc_attr( $detail_eff_status ); ?>">
							<?php echo esc_html( Penalis_Event_Policy::edition_status_label( $detail_eff_status ) ); ?>
						</span>
					</h1>
					<p class="pe-admin-subtitle">
						<?php
						$parts = array_filter( array( $date_label, $time_label, (string) ( $edition['venue'] ?? '' ) ) );
						echo esc_html( implode( ' · ', $parts ) );
						?>
					</p>
				</div>
				<div class="pe-admin-actions">
					<a class="button" href="<?php echo esc_url( $public_url ); ?>" target="_blank" rel="noopener noreferrer">Halaman Publik</a>
					<a class="button" href="<?php echo esc_url( Penalis_Event_Frontend::checkin_url() ); ?>" target="_blank" rel="noopener noreferrer">Scanner Check-in</a>
					<a class="button" href="<?php echo esc_url( $edit_url ); ?>">Edit Fragmen</a>
					<a class="button button-primary" href="<?php echo esc_url( $export_url ); ?>">Ekspor CSV</a>
				</div>
			</div>

			<?php self::render_notices(); ?>

			<div class="pe-stat-grid">
				<div class="pe-stat-card">
					<span class="pe-stat-card__label">Kapasitas</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) $stats['capacity'] ); ?></strong>
				</div>
				<div class="pe-stat-card">
					<span class="pe-stat-card__label">Peserta Terdaftar</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) $stats['registered'] ); ?></strong>
				</div>
				<div class="pe-stat-card pe-stat-card--accent">
					<span class="pe-stat-card__label">Sudah Check-in</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) $stats['checked_in'] ); ?></strong>
				</div>
				<div class="pe-stat-card">
					<span class="pe-stat-card__label">Sisa Kuota</span>
					<strong class="pe-stat-card__value"><?php echo esc_html( (string) $stats['available'] ); ?></strong>
				</div>
			</div>

			<div class="pe-admin-card pe-status-bar">
				<span class="pe-status-bar__label">Ubah Status Cepat:</span>
				<div class="pe-status-bar__buttons">
					<?php
					$quick_statuses = array(
						Penalis_Event_Policy::STATUS_COMING_SOON => 'Coming Soon',
						Penalis_Event_Policy::STATUS_OPEN        => 'Buka Pendaftaran',
						Penalis_Event_Policy::STATUS_CLOSED      => 'Tutup Pendaftaran',
						Penalis_Event_Policy::STATUS_FINISHED    => 'Tandai Selesai',
						Penalis_Event_Policy::STATUS_CANCELLED   => 'Batalkan Acara',
					);
					foreach ( $quick_statuses as $target => $label ) :
						$is_current = $target === (string) $edition['status'];
						?>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
							<input type="hidden" name="action" value="penalis_event_set_status">
							<input type="hidden" name="edition_id" value="<?php echo esc_attr( (string) $edition['id'] ); ?>">
							<input type="hidden" name="status" value="<?php echo esc_attr( $target ); ?>">
							<?php wp_nonce_field( 'penalis_event_set_status_' . (int) $edition['id'] ); ?>
							<button type="submit" class="button <?php echo $is_current ? 'button-primary' : ''; ?>" <?php disabled( $is_current ); ?>>
								<?php echo esc_html( $label ); ?>
							</button>
						</form>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="pe-admin-card">
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="pe-filter-bar">
					<input type="hidden" name="page" value="<?php echo esc_attr( self::MENU_SLUG ); ?>">
					<input type="hidden" name="view" value="edition">
					<input type="hidden" name="id" value="<?php echo esc_attr( (string) $edition['id'] ); ?>">

					<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="Cari nama, @instagram, no HP, atau kode tiket..." class="pe-filter-search">

					<select name="reg_status">
						<option value="">Semua Status</option>
						<option value="confirmed" <?php selected( $status_filter, 'confirmed' ); ?>>Terkonfirmasi</option>
						<option value="checked_in" <?php selected( $status_filter, 'checked_in' ); ?>>Hadir (Check-in)</option>
						<option value="cancelled" <?php selected( $status_filter, 'cancelled' ); ?>>Dibatalkan</option>
					</select>

					<select name="cat">
						<option value="">Semua Kategori</option>
						<?php foreach ( (array) $edition['attendance_categories'] as $cat ) : ?>
							<option value="<?php echo esc_attr( $cat ); ?>" <?php selected( $cat_filter, $cat ); ?>><?php echo esc_html( $cat ); ?></option>
						<?php endforeach; ?>
					</select>

					<button type="submit" class="button">Filter</button>
					<?php if ( '' !== $search || '' !== $status_filter || '' !== $cat_filter ) : ?>
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition&id=' . (int) $edition['id'] ) ); ?>">Reset</a>
					<?php endif; ?>
					<span class="pe-filter-count"><?php echo esc_html( count( $participants ) . ' peserta' ); ?></span>
				</form>

				<?php if ( empty( $participants ) ) : ?>
					<p class="pe-admin-muted" style="margin: 1rem 0 0;">Belum ada peserta yang cocok dengan filter ini.</p>
				<?php else : ?>
					<table class="wp-list-table widefat fixed striped pe-admin-table" style="margin-top: 1rem;">
						<thead>
							<tr>
								<th style="width: 14%;">Kode Tiket</th>
								<th style="width: 20%;">Peserta</th>
								<th style="width: 22%;">Kontak &amp; Catatan</th>
								<th style="width: 14%;">Hadir Sebagai</th>
								<th style="width: 14%;">Status</th>
								<th style="width: 16%;">Tindakan</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $participants as $p ) : ?>
								<?php
								$reg_id   = (int) $p['id'];
								$p_status = (string) $p['status'];
								?>
								<tr>
									<td>
										<code><?php echo esc_html( (string) $p['ticket_code'] ); ?></code>
										<div class="pe-admin-muted"><?php echo esc_html( get_date_from_gmt( (string) $p['registered_at'], 'd M Y H:i' ) ); ?></div>
									</td>
									<td>
										<strong><?php echo esc_html( (string) $p['name'] ); ?></strong>
										<div class="pe-admin-muted"><?php echo esc_html( (string) $p['instagram'] ); ?></div>
									</td>
									<td>
										<div><?php echo esc_html( (string) $p['phone'] ); ?></div>
										<?php if ( ! empty( $p['email'] ) ) : ?>
											<div class="pe-admin-muted"><?php echo esc_html( (string) $p['email'] ); ?></div>
										<?php endif; ?>
										<?php if ( ! empty( $p['notes'] ) ) : ?>
											<div class="pe-admin-note">&ldquo;<?php echo esc_html( (string) $p['notes'] ); ?>&rdquo;</div>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( (string) $p['attendance_category'] ); ?></td>
									<td>
										<span class="pe-pill pe-pill--reg-<?php echo esc_attr( $p_status ); ?>">
											<?php echo esc_html( Penalis_Event_Policy::registration_status_label( $p_status ) ); ?>
										</span>
										<?php if ( ! empty( $p['checked_in_at'] ) ) : ?>
											<div class="pe-admin-muted"><?php echo esc_html( get_date_from_gmt( (string) $p['checked_in_at'], 'd M H:i' ) ); ?></div>
										<?php endif; ?>
									</td>
									<td>
										<div class="pe-row-actions">
											<?php if ( Penalis_Event_Policy::REG_CONFIRMED === $p_status ) : ?>
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
													<input type="hidden" name="action" value="penalis_event_manual_checkin">
													<input type="hidden" name="edition_id" value="<?php echo esc_attr( (string) $edition['id'] ); ?>">
													<input type="hidden" name="registration_id" value="<?php echo esc_attr( (string) $reg_id ); ?>">
													<?php wp_nonce_field( 'penalis_event_manual_checkin_' . $reg_id ); ?>
													<button type="submit" class="button button-small button-primary">Check-in</button>
												</form>
											<?php endif; ?>

											<?php if ( in_array( $p_status, array( Penalis_Event_Policy::REG_CONFIRMED, Penalis_Event_Policy::REG_CHECKED_IN ), true ) ) : ?>
												<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;" data-pe-confirm="Batalkan registrasi atas nama <?php echo esc_attr( (string) $p['name'] ); ?>? Kuota akan kembali bertambah 1.">
													<input type="hidden" name="action" value="penalis_event_cancel_registration">
													<input type="hidden" name="edition_id" value="<?php echo esc_attr( (string) $edition['id'] ); ?>">
													<input type="hidden" name="registration_id" value="<?php echo esc_attr( (string) $reg_id ); ?>">
													<?php wp_nonce_field( 'penalis_event_cancel_registration_' . $reg_id ); ?>
													<button type="submit" class="button button-small button-link-delete">Batalkan</button>
												</form>
											<?php endif; ?>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Series Management screen (`penalis-event-series`).
	 *
	 * @return void
	 */
	public static function render_series_page() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Kamu tidak memiliki izin untuk mengakses halaman ini.' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edit_id     = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
		$editing     = $edit_id > 0 ? Penalis_Event_Repository::get_series( $edit_id ) : null;
		$series_list = Penalis_Event_Repository::list_series();
		$editions    = Penalis_Event_Repository::list_editions();

		$counts = array();
		foreach ( $editions as $ed ) {
			$sid            = (int) $ed['series_id'];
			$counts[ $sid ] = ( $counts[ $sid ] ?? 0 ) + 1;
		}
		$edit_thumb_id  = (int) ( $editing['thumbnail_id'] ?? 0 );
		$edit_thumb_url = ( $edit_thumb_id > 0 && wp_attachment_is_image( $edit_thumb_id ) )
			? (string) wp_get_attachment_image_url( $edit_thumb_id, 'medium' )
			: '';
		if ( '' === $edit_thumb_url ) {
			$edit_thumb_id = 0;
		}
		?>
		<div class="wrap pe-admin-wrap">
			<div class="pe-admin-header">
				<div>
					<h1>Segmen Event</h1>
					<p class="pe-admin-subtitle">Kelola nama segmen acara Penalis (contoh: Hari Raya Tulisan, Bahas Karya, Tahoe Isi) yang tampil di halaman <code>/event/</code>.</p>
				</div>
			</div>

			<?php self::render_notices(); ?>

			<div class="pe-two-col">
				<div class="pe-admin-card">
					<h2><?php echo $editing ? 'Edit Segmen Event' : 'Tambah Segmen Event Baru'; ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pe-stack-form">
						<input type="hidden" name="action" value="penalis_event_save_series">
						<input type="hidden" name="id" value="<?php echo esc_attr( (string) ( $editing['id'] ?? 0 ) ); ?>">
						<?php wp_nonce_field( 'penalis_event_save_series' ); ?>

						<div class="pe-admin-field">
							<label for="pe-s-name">Nama Segmen *</label>
							<input id="pe-s-name" name="name" type="text" required class="widefat" value="<?php echo esc_attr( (string) ( $editing['name'] ?? '' ) ); ?>" placeholder="Contoh: Hari Raya Tulisan" data-pe-slug-source="#pe-s-slug">
						</div>

						<div class="pe-admin-field">
							<label for="pe-s-slug">Slug URL *</label>
							<input id="pe-s-slug" name="slug" type="text" required class="widefat" value="<?php echo esc_attr( (string) ( $editing['slug'] ?? '' ) ); ?>" placeholder="hari-raya-tulisan" <?php echo $editing ? 'data-pe-slug-locked="1"' : ''; ?>>
							<p class="description">URL publik: <code>/event/&lt;slug&gt;/</code></p>
						</div>

						<div class="pe-admin-field">
							<label for="pe-s-desc">Deskripsi Singkat</label>
							<textarea id="pe-s-desc" name="description" rows="4" class="widefat" placeholder="Gambaran umum tentang segmen acara ini..."><?php echo esc_textarea( (string) ( $editing['description'] ?? '' ) ); ?></textarea>
						</div>

						<div class="pe-admin-field">
							<label>Thumbnail Segmen (Opsional)</label>
							<input type="hidden" id="pe-series-thumb-id" name="thumbnail_id" value="<?php echo esc_attr( (string) $edit_thumb_id ); ?>">
							<div class="pe-series-thumb-preview" id="pe-series-thumb-preview" <?php echo '' === $edit_thumb_url ? 'hidden' : ''; ?>>
								<img id="pe-series-thumb-img" src="<?php echo esc_url( $edit_thumb_url ); ?>" alt="Pratinjau thumbnail segmen">
							</div>
							<div class="pe-row-actions">
								<button type="button" class="button" id="pe-pick-series-thumb-btn">
									<?php echo '' !== $edit_thumb_url ? 'Ganti Thumbnail' : 'Pilih Thumbnail'; ?>
								</button>
								<button type="button" class="button button-link-delete" id="pe-clear-series-thumb-btn" <?php echo '' === $edit_thumb_url ? 'hidden' : ''; ?>>
									Hapus
								</button>
							</div>
							<p class="description">Rasio disarankan 16:10 (mis. 1200&times;750px). Jika kosong, otomatis menampilkan tampilan brand Penalis.</p>
						</div>

						<div class="pe-row-actions">
							<button type="submit" class="button button-primary"><?php echo $editing ? 'Simpan Segmen' : 'Tambah Segmen'; ?></button>
							<?php if ( $editing ) : ?>
								<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SERIES_SLUG ) ); ?>">Batal Edit</a>
							<?php endif; ?>
						</div>
					</form>
				</div>

				<div class="pe-admin-card pe-admin-card--flush">
					<table class="wp-list-table widefat fixed striped pe-admin-table">
						<thead>
							<tr>
								<th>Nama Segmen</th>
								<th style="width: 24%;">Slug</th>
								<th style="width: 14%;">Fragmen</th>
								<th style="width: 24%;">Tindakan</th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $series_list ) ) : ?>
								<tr><td colspan="4">Belum ada segmen event. Tambahkan segmen pertama di sebelah kiri.</td></tr>
							<?php else : ?>
								<?php foreach ( $series_list as $series ) : ?>
									<?php
									$row_thumb_id  = (int) ( $series['thumbnail_id'] ?? 0 );
									$row_thumb_url = ( $row_thumb_id > 0 && wp_attachment_is_image( $row_thumb_id ) )
										? (string) wp_get_attachment_image_url( $row_thumb_id, 'thumbnail' )
										: '';
									?>
									<tr>
										<td>
											<div class="pe-series-row-title">
												<?php if ( '' !== $row_thumb_url ) : ?>
													<img src="<?php echo esc_url( $row_thumb_url ); ?>" alt="" class="pe-series-row-thumb">
												<?php endif; ?>
												<div>
													<strong><?php echo esc_html( (string) $series['name'] ); ?></strong>
													<?php if ( ! empty( $series['description'] ) ) : ?>
														<div class="pe-admin-muted"><?php echo esc_html( wp_trim_words( (string) $series['description'], 18 ) ); ?></div>
													<?php endif; ?>
												</div>
											</div>
										</td>
										<td><code><?php echo esc_html( (string) $series['slug'] ); ?></code></td>
										<td><?php echo esc_html( (string) ( $counts[ (int) $series['id'] ] ?? 0 ) ); ?></td>
										<td>
											<div class="pe-row-actions">
												<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::SERIES_SLUG . '&edit=' . (int) $series['id'] ) ); ?>">Edit</a>
												<a class="button button-small" href="<?php echo esc_url( Penalis_Event_Frontend::series_url( (string) $series['slug'] ) ); ?>" target="_blank" rel="noopener noreferrer">Publik</a>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Scanner Check-in launcher screen (`penalis-event-scanner`).
	 *
	 * @return void
	 */
	public static function render_scanner_page() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Kamu tidak memiliki izin untuk mengakses halaman ini.' ) );
		}

		$checkin_url = Penalis_Event_Frontend::checkin_url();
		?>
		<div class="wrap pe-admin-wrap">
			<div class="pe-admin-header">
				<div>
					<h1>Scanner Check-in</h1>
					<p class="pe-admin-subtitle">Gunakan ponsel atau laptop panitia yang sudah login di WordPress untuk memindai QR Code tiket peserta di lokasi.</p>
				</div>
			</div>

			<div class="pe-admin-card" style="max-width: 680px;">
				<h2>Buka Halaman Scanner di Browser</h2>
				<p>Halaman scanner check-in hanya dapat diakses oleh akun <strong>Editor</strong> atau <strong>Administrator</strong> Penalis yang sedang login. Pastikan akses kamera diizinkan oleh browser (dan situs berjalan di HTTPS saat produksi).</p>
				<p>
					<code><?php echo esc_html( $checkin_url ); ?></code>
				</p>
				<p style="margin-top: 1.25rem;">
					<a class="button button-primary button-hero" href="<?php echo esc_url( $checkin_url ); ?>" target="_blank" rel="noopener noreferrer">Buka Scanner Check-in</a>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Settings screen (`penalis-event-settings`, administrators only).
	 *
	 * @return void
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( 'Hanya Administrator yang dapat mengubah pengaturan Penalis Event.' ) );
		}

		$settings    = Penalis_Event_Schema::settings();
		$qris_url    = Penalis_Event_Schema::qris_image_url();
		$remove_data = '1' === (string) get_option( Penalis_Event_Schema::OPTION_REMOVE_DATA, '0' );
		?>
		<div class="wrap pe-admin-wrap">
			<div class="pe-admin-header">
				<div>
					<h1>Pengaturan Penalis Event</h1>
					<p class="pe-admin-subtitle">Konfigurasi halaman utama event, QRIS donasi, rekrutmen volunteer, kebijakan privasi, kategori kehadiran default, dan opsi pembersihan data.</p>
				</div>
			</div>

			<?php self::render_notices(); ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="pe-admin-card pe-admin-form">
				<input type="hidden" name="action" value="penalis_event_save_settings">
				<?php wp_nonce_field( 'penalis_event_save_settings' ); ?>

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="pe-set-home-head">Judul Halaman Event</label></th>
						<td>
							<input id="pe-set-home-head" name="home_heading" type="text" class="regular-text" value="<?php echo esc_attr( (string) $settings['home_heading'] ); ?>" placeholder="Event Penalis">
							<p class="description">Ditampilkan sebagai judul utama di halaman publik <code>/event/</code>.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="pe-set-home-desc">Deskripsi Halaman Event</label></th>
						<td>
							<textarea id="pe-set-home-desc" name="home_description" rows="3" class="large-text" placeholder="Teks pengantar singkat di bawah judul Event Penalis..."><?php echo esc_textarea( (string) $settings['home_description'] ); ?></textarea>
							<p class="description">Tampil di bawah judul halaman <code>/event/</code> sekaligus digunakan sebagai meta deskripsi saat tautan dibagikan.</p>
						</td>
					</tr>
					<tr>
						<th scope="row">Donasi QRIS</th>
						<td>
							<label>
								<input type="checkbox" name="donation_enabled" value="1" <?php checked( ! empty( $settings['donation_enabled'] ) ); ?>>
								Tampilkan blok dukungan donasi QRIS di halaman acara dan tiket digital
							</label>
						</td>
					</tr>
					<tr>
						<th scope="row">Gambar QRIS</th>
						<td>
							<input type="hidden" id="pe-qris-attachment-id" name="qris_attachment_id" value="<?php echo esc_attr( (string) (int) $settings['qris_attachment_id'] ); ?>">
							<div class="pe-qris-preview">
								<img id="pe-qris-preview-img" src="<?php echo esc_url( $qris_url ); ?>" data-default-src="<?php echo esc_url( PENALIS_EVENT_URL . 'assets/images/qris-penalis.webp' ); ?>" alt="Preview QRIS">
							</div>
							<div class="pe-row-actions" style="margin-top: 0.75rem;">
								<button type="button" class="button" id="pe-pick-qris-btn">Pilih dari Media Library</button>
								<button type="button" class="button" id="pe-reset-qris-btn">Gunakan Default Plugin</button>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="pe-set-don-head">Judul Blok Donasi</label></th>
						<td>
							<input id="pe-set-don-head" name="donation_heading" type="text" class="regular-text" value="<?php echo esc_attr( (string) $settings['donation_heading'] ); ?>">
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="pe-set-don-desc">Deskripsi Donasi</label></th>
						<td>
							<textarea id="pe-set-don-desc" name="donation_description" rows="3" class="large-text"><?php echo esc_textarea( (string) $settings['donation_description'] ); ?></textarea>
						</td>
					</tr>
					<tr>
						<th scope="row">Rekrutmen Volunteer</th>
						<td>
							<label>
								<input type="checkbox" name="volunteer_enabled" value="1" <?php checked( ! empty( $settings['volunteer_enabled'] ) ); ?>>
								Tampilkan kartu ajakan bergabung sebagai volunteer di bawah deskripsi halaman detail acara
							</label>
							<p class="description">Kartu hanya muncul di halaman <code>/event/&lt;segmen&gt;/&lt;fragmen&gt;/</code> (tidak tampil di E-Ticket) apabila aktif dan tautan pendaftaran sudah diisi.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="pe-set-vol-head">Judul Blok Volunteer</label></th>
						<td>
							<input id="pe-set-vol-head" name="volunteer_heading" type="text" class="regular-text" value="<?php echo esc_attr( (string) $settings['volunteer_heading'] ); ?>" placeholder="Gabung Jadi Volunteer">
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="pe-set-vol-desc">Deskripsi Volunteer</label></th>
						<td>
							<textarea id="pe-set-vol-desc" name="volunteer_description" rows="3" class="large-text" placeholder="Ajakan singkat bergabung menjadi volunteer acara Penalis..."><?php echo esc_textarea( (string) $settings['volunteer_description'] ); ?></textarea>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="pe-set-vol-url">Tautan Join Volunteer</label></th>
						<td>
							<input id="pe-set-vol-url" name="volunteer_url" type="url" class="large-text" value="<?php echo esc_attr( (string) $settings['volunteer_url'] ); ?>" placeholder="https://forms.gle/... atau https://penalis.com/...">
							<p class="description">Berlaku global untuk seluruh halaman acara Penalis.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="pe-set-privacy">Tautan Kebijakan Privasi</label></th>
						<td>
							<input id="pe-set-privacy" name="privacy_url" type="text" class="regular-text" value="<?php echo esc_attr( (string) $settings['privacy_url'] ); ?>" placeholder="/kebijakan-privasi/">
							<p class="description">Tautan yang dibuka peserta saat mengeklik checkbox persetujuan di formulir registrasi.</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="pe-set-cats">Kategori Kehadiran Default</label></th>
						<td>
							<textarea id="pe-set-cats" name="default_categories" rows="6" class="regular-text"><?php echo esc_textarea( implode( "\n", (array) $settings['default_categories'] ) ); ?></textarea>
							<p class="description">Satu kategori per baris. Digunakan sebagai nilai awal setiap kali membuat Fragmen baru.</p>
						</td>
					</tr>
					<tr>
						<th scope="row">Pembersihan Uninstall</th>
						<td>
							<label>
								<input type="checkbox" name="remove_data_on_uninstall" value="1" <?php checked( $remove_data ); ?>>
								Hapus seluruh tabel database (seri, Fragmen, data peserta) dan pengaturan saat plugin di-uninstall
							</label>
							<p class="description">Biarkan nonaktif agar data peserta dan riwayat acara tetap aman jika plugin dihapus sementara.</p>
						</td>
					</tr>
				</table>

				<p class="submit">
					<button type="submit" class="button button-primary button-large">Simpan Pengaturan</button>
				</p>
			</form>
		</div>
		<?php
	}

	// -------------------------------------------------------------------------
	// Admin POST Handlers
	// -------------------------------------------------------------------------

	/**
	 * Save event series.
	 *
	 * @return void
	 */
	public static function handle_save_series() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}
		check_admin_referer( 'penalis_event_save_series' );

		$result = Penalis_Event_Repository::save_series(
			array(
				'id'           => isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0,
				'name'         => isset( $_POST['name'] ) ? wp_unslash( $_POST['name'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'slug'         => isset( $_POST['slug'] ) ? wp_unslash( $_POST['slug'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'description'  => isset( $_POST['description'] ) ? wp_unslash( $_POST['description'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'thumbnail_id' => isset( $_POST['thumbnail_id'] ) ? absint( $_POST['thumbnail_id'] ) : 0,
			)
		);

		$base = admin_url( 'admin.php?page=' . self::SERIES_SLUG );
		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( add_query_arg( 'pe_error', rawurlencode( $result->get_error_message() ), $base ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'pe_notice', 'series_saved', $base ) );
		exit;
	}

	/**
	 * Save event edition.
	 *
	 * @return void
	 */
	public static function handle_save_edition() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}
		check_admin_referer( 'penalis_event_save_edition' );

		$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$result = Penalis_Event_Repository::save_edition(
			array(
				'id'                    => $id,
				'series_id'             => isset( $_POST['series_id'] ) ? absint( $_POST['series_id'] ) : 0,
				'name'                  => isset( $_POST['name'] ) ? wp_unslash( $_POST['name'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'slug'                  => isset( $_POST['slug'] ) ? wp_unslash( $_POST['slug'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'description'           => isset( $_POST['description'] ) ? wp_unslash( $_POST['description'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'event_date'            => isset( $_POST['event_date'] ) ? wp_unslash( $_POST['event_date'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'start_time'            => isset( $_POST['start_time'] ) ? wp_unslash( $_POST['start_time'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'end_time'              => isset( $_POST['end_time'] ) ? wp_unslash( $_POST['end_time'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'venue'                 => isset( $_POST['venue'] ) ? wp_unslash( $_POST['venue'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'capacity'               => isset( $_POST['capacity'] ) ? absint( $_POST['capacity'] ) : 50,
				'status'                 => isset( $_POST['status'] ) ? wp_unslash( $_POST['status'] ) : 'draft', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'registration_open_at'   => isset( $_POST['registration_open_at'] ) ? wp_unslash( $_POST['registration_open_at'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'registration_close_at'  => isset( $_POST['registration_close_at'] ) ? wp_unslash( $_POST['registration_close_at'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'attendance_categories'  => isset( $_POST['attendance_categories'] ) ? wp_unslash( $_POST['attendance_categories'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'documentation_url'      => isset( $_POST['documentation_url'] ) ? wp_unslash( $_POST['documentation_url'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'review_url'             => isset( $_POST['review_url'] ) ? wp_unslash( $_POST['review_url'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'thumbnail_id'           => isset( $_POST['thumbnail_id'] ) ? absint( $_POST['thumbnail_id'] ) : 0,
				'invitation_template_id' => isset( $_POST['invitation_template_id'] ) ? absint( $_POST['invitation_template_id'] ) : 0,
				'invitation_config'      => array(
					'x_percent'         => isset( $_POST['invitation_x_percent'] ) ? wp_unslash( $_POST['invitation_x_percent'] ) : 50, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'y_percent'         => isset( $_POST['invitation_y_percent'] ) ? wp_unslash( $_POST['invitation_y_percent'] ) : 22, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'max_width_percent' => isset( $_POST['invitation_max_width_percent'] ) ? wp_unslash( $_POST['invitation_max_width_percent'] ) : 82, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'align'             => isset( $_POST['invitation_align'] ) ? wp_unslash( $_POST['invitation_align'] ) : 'center', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'font_size'         => isset( $_POST['invitation_font_size'] ) ? wp_unslash( $_POST['invitation_font_size'] ) : 58, // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'font_family'       => isset( $_POST['invitation_font_family'] ) ? wp_unslash( $_POST['invitation_font_family'] ) : 'sans', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'text_color'        => isset( $_POST['invitation_text_color'] ) ? wp_unslash( $_POST['invitation_text_color'] ) : '#18181B', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					'show_instagram'    => ! empty( $_POST['invitation_show_instagram'] ),
					'instagram_color'   => isset( $_POST['invitation_instagram_color'] ) ? wp_unslash( $_POST['invitation_instagram_color'] ) : '#5E6670', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				),
			)
		);

		if ( is_wp_error( $result ) ) {
			$back = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition-form' . ( $id > 0 ? '&id=' . $id : '' ) );
			wp_safe_redirect( add_query_arg( 'pe_error', rawurlencode( $result->get_error_message() ), $back ) );
			exit;
		}

		$target = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition&id=' . (int) $result );
		wp_safe_redirect( add_query_arg( 'pe_notice', 'edition_saved', $target ) );
		exit;
	}

	/**
	 * Quick-change edition lifecycle status.
	 *
	 * @return void
	 */
	public static function handle_set_status() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}
		$edition_id = isset( $_POST['edition_id'] ) ? absint( $_POST['edition_id'] ) : 0;
		check_admin_referer( 'penalis_event_set_status_' . $edition_id );

		$status = isset( $_POST['status'] ) ? sanitize_key( wp_unslash( $_POST['status'] ) ) : '';
		$result = Penalis_Event_Repository::set_edition_status( $edition_id, $status );
		$target = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition&id=' . $edition_id );

		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( add_query_arg( 'pe_error', rawurlencode( $result->get_error_message() ), $target ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'pe_notice', 'status_updated', $target ) );
		exit;
	}

	/**
	 * Manual participant check-in from wp-admin table.
	 *
	 * @return void
	 */
	public static function handle_manual_checkin() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}
		$edition_id = isset( $_POST['edition_id'] ) ? absint( $_POST['edition_id'] ) : 0;
		$reg_id     = isset( $_POST['registration_id'] ) ? absint( $_POST['registration_id'] ) : 0;
		check_admin_referer( 'penalis_event_manual_checkin_' . $reg_id );

		$result = Penalis_Event_Repository::manual_checkin( $reg_id, get_current_user_id() );
		$target = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition&id=' . $edition_id );

		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( add_query_arg( 'pe_error', rawurlencode( $result->get_error_message() ), $target ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'pe_notice', 'checked_in', $target ) );
		exit;
	}

	/**
	 * Cancel a registration and free up a seat.
	 *
	 * @return void
	 */
	public static function handle_cancel_registration() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}
		$edition_id = isset( $_POST['edition_id'] ) ? absint( $_POST['edition_id'] ) : 0;
		$reg_id     = isset( $_POST['registration_id'] ) ? absint( $_POST['registration_id'] ) : 0;
		check_admin_referer( 'penalis_event_cancel_registration_' . $reg_id );

		$result = Penalis_Event_Repository::cancel_registration( $reg_id );
		$target = admin_url( 'admin.php?page=' . self::MENU_SLUG . '&view=edition&id=' . $edition_id );

		if ( is_wp_error( $result ) ) {
			wp_safe_redirect( add_query_arg( 'pe_error', rawurlencode( $result->get_error_message() ), $target ) );
			exit;
		}

		wp_safe_redirect( add_query_arg( 'pe_notice', 'cancelled', $target ) );
		exit;
	}

	/**
	 * Export participant list for an edition as UTF-8 CSV with formula neutralization.
	 *
	 * @return void
	 */
	public static function handle_export_csv() {
		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$edition_id = isset( $_GET['edition_id'] ) ? absint( $_GET['edition_id'] ) : 0;
		check_admin_referer( 'penalis_event_export_csv_' . $edition_id );

		$edition = Penalis_Event_Repository::get_edition( $edition_id );
		if ( ! $edition ) {
			wp_die( esc_html( 'Acara tidak ditemukan.' ) );
		}

		$rows     = Penalis_Event_Repository::list_registrations( $edition_id );
		$filename = sprintf(
			'peserta-%s-%s-%s.csv',
			sanitize_file_name( (string) $edition['series_slug'] ),
			sanitize_file_name( (string) $edition['slug'] ),
			gmdate( 'Ymd' )
		);

		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );

		$out = fopen( 'php://output', 'w' );
		if ( false === $out ) {
			exit;
		}

		// UTF-8 BOM so Microsoft Excel opens Indonesian characters cleanly.
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

		fputcsv(
			$out,
			array(
				'Kode Tiket',
				'Nama Lengkap',
				'Instagram',
				'Nomor HP',
				'Email',
				'Hadir Sebagai',
				'Status',
				'Waktu Daftar (WIB)',
				'Waktu Check-in (WIB)',
				'Catatan',
			)
		);

		foreach ( $rows as $row ) {
			$cells = array(
				(string) $row['ticket_code'],
				(string) $row['name'],
				(string) $row['instagram'],
				(string) $row['phone'],
				(string) ( $row['email'] ?? '' ),
				(string) $row['attendance_category'],
				Penalis_Event_Policy::registration_status_label( (string) $row['status'] ),
				get_date_from_gmt( (string) $row['registered_at'], 'Y-m-d H:i:s' ),
				! empty( $row['checked_in_at'] ) ? get_date_from_gmt( (string) $row['checked_in_at'], 'Y-m-d H:i:s' ) : '',
				(string) ( $row['notes'] ?? '' ),
			);

			fputcsv( $out, array_map( array( 'Penalis_Event_Policy', 'sanitize_csv_cell' ), $cells ) );
		}

		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Save plugin settings (administrators only).
	 *
	 * @return void
	 */
	public static function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html( 'Akses ditolak.' ) );
		}
		check_admin_referer( 'penalis_event_save_settings' );

		$settings = array(
			'home_heading'          => isset( $_POST['home_heading'] ) ? sanitize_text_field( wp_unslash( $_POST['home_heading'] ) ) : 'Event Penalis',
			'home_description'      => isset( $_POST['home_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['home_description'] ) ) : '',
			'qris_attachment_id'    => isset( $_POST['qris_attachment_id'] ) ? absint( $_POST['qris_attachment_id'] ) : 0,
			'privacy_url'           => isset( $_POST['privacy_url'] ) ? sanitize_text_field( wp_unslash( $_POST['privacy_url'] ) ) : '/kebijakan-privasi/',
			'default_categories'    => Penalis_Event_Policy::parse_categories( isset( $_POST['default_categories'] ) ? wp_unslash( $_POST['default_categories'] ) : '' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			'donation_enabled'      => ! empty( $_POST['donation_enabled'] ),
			'donation_heading'      => isset( $_POST['donation_heading'] ) ? sanitize_text_field( wp_unslash( $_POST['donation_heading'] ) ) : 'Dukung Sesuka Hati',
			'donation_description'  => isset( $_POST['donation_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['donation_description'] ) ) : '',
			'volunteer_enabled'     => ! empty( $_POST['volunteer_enabled'] ),
			'volunteer_heading'     => isset( $_POST['volunteer_heading'] ) ? sanitize_text_field( wp_unslash( $_POST['volunteer_heading'] ) ) : 'Gabung Jadi Volunteer',
			'volunteer_description' => isset( $_POST['volunteer_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['volunteer_description'] ) ) : '',
			'volunteer_url'         => isset( $_POST['volunteer_url'] ) ? esc_url_raw( trim( (string) wp_unslash( $_POST['volunteer_url'] ) ) ) : '',
		);

		update_option( Penalis_Event_Schema::OPTION_SETTINGS, $settings, false );
		update_option(
			Penalis_Event_Schema::OPTION_REMOVE_DATA,
			! empty( $_POST['remove_data_on_uninstall'] ) ? '1' : '0',
			false
		);

		wp_safe_redirect( add_query_arg( 'pe_notice', 'settings_saved', admin_url( 'admin.php?page=' . self::SETTINGS_SLUG ) ) );
		exit;
	}

	/**
	 * Render admin success/error notice banners from query parameters.
	 *
	 * @return void
	 */
	private static function render_notices() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$error = isset( $_GET['pe_error'] ) ? sanitize_text_field( wp_unslash( $_GET['pe_error'] ) ) : '';
		if ( '' !== $error ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $error ) . '</p></div>';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$notice = isset( $_GET['pe_notice'] ) ? sanitize_key( wp_unslash( $_GET['pe_notice'] ) ) : '';
		$map    = array(
			'series_saved'   => 'Segmen event berhasil disimpan.',
			'edition_saved'  => 'Fragmen event berhasil disimpan.',
			'status_updated' => 'Status acara berhasil diperbarui.',
			'checked_in'     => 'Peserta berhasil ditandai hadir (check-in).',
			'cancelled'      => 'Registrasi peserta telah dibatalkan dan kuota diperbarui.',
			'settings_saved' => 'Pengaturan Penalis Event berhasil disimpan.',
		);

		if ( '' !== $notice && isset( $map[ $notice ] ) ) {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $map[ $notice ] ) . '</p></div>';
		}
	}
}
