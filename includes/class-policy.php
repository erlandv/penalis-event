<?php
/**
 * Pure policy, validation, normalization, and formatting rules for Penalis Event.
 *
 * Kept free of WordPress runtime dependencies so every business invariant can
 * be unit tested cleanly in plain PHP.
 *
 * @package Penalis_Event
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Central domain rules for Penalis Event.
 */
final class Penalis_Event_Policy {

	public const STATUS_DRAFT       = 'draft';
	public const STATUS_COMING_SOON = 'coming_soon';
	public const STATUS_UPCOMING    = 'upcoming';
	public const STATUS_SCHEDULED   = 'scheduled';
	public const STATUS_OPEN        = 'open';
	public const STATUS_FULL        = 'full';
	public const STATUS_CLOSED      = 'closed';
	public const STATUS_FINISHED    = 'finished';
	public const STATUS_CANCELLED   = 'cancelled';

	public const REG_CONFIRMED  = 'confirmed';
	public const REG_DUPLICATE  = 'duplicate';
	public const REG_CANCELLED  = 'cancelled';
	public const REG_CHECKED_IN = 'checked_in';

	/**
	 * Allowed manual edition lifecycle statuses selectable by admins.
	 *
	 * Note: `scheduled` ("Segera Dibuka") and `full` ("Kuota Penuh") are computed
	 * dynamically by `effective_status()` from schedule windows and seat counts.
	 *
	 * @return string[]
	 */
	public static function admin_edition_statuses() {
		return array(
			self::STATUS_DRAFT,
			self::STATUS_COMING_SOON,
			self::STATUS_OPEN,
			self::STATUS_CLOSED,
			self::STATUS_FINISHED,
			self::STATUS_CANCELLED,
		);
	}

	/**
	 * Allowed stored edition lifecycle statuses (alias of admin_edition_statuses).
	 *
	 * @return string[]
	 */
	public static function edition_statuses() {
		return self::admin_edition_statuses();
	}

	/**
	 * Normalize a raw stored status into a canonical manual status.
	 *
	 * Maps legacy `upcoming` -> `coming_soon` and legacy `full` -> `open`.
	 *
	 * @param string $status Raw status slug.
	 * @return string
	 */
	public static function normalize_manual_status( $status ) {
		$status = strtolower( trim( (string) $status ) );
		if ( self::STATUS_UPCOMING === $status ) {
			return self::STATUS_COMING_SOON;
		}
		if ( self::STATUS_FULL === $status ) {
			return self::STATUS_OPEN;
		}

		return in_array( $status, self::admin_edition_statuses(), true )
			? $status
			: self::STATUS_DRAFT;
	}

	/**
	 * Indonesian display label for any manual or computed edition status.
	 *
	 * @param string $status Status slug.
	 * @return string
	 */
	public static function edition_status_label( $status ) {
		$labels = array(
			self::STATUS_DRAFT       => 'Draft',
			self::STATUS_COMING_SOON => 'Coming Soon',
			self::STATUS_UPCOMING    => 'Coming Soon',
			self::STATUS_SCHEDULED   => 'Segera Dibuka',
			self::STATUS_OPEN        => 'Pendaftaran Dibuka',
			self::STATUS_FULL        => 'Kuota Penuh',
			self::STATUS_CLOSED      => 'Pendaftaran Ditutup',
			self::STATUS_FINISHED    => 'Selesai',
			self::STATUS_CANCELLED   => 'Dibatalkan',
		);

		return isset( $labels[ $status ] ) ? $labels[ $status ] : (string) $status;
	}

	/**
	 * Parse a UTC MySQL datetime (`YYYY-MM-DD HH:MM:SS`) into a Unix timestamp.
	 *
	 * @param mixed $utc_datetime UTC datetime string or null.
	 * @return int|null
	 */
	public static function parse_utc_timestamp( $utc_datetime ) {
		$str = trim( (string) $utc_datetime );
		if ( '' === $str || '0000-00-00 00:00:00' === $str ) {
			return null;
		}

		$dt = DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $str, new DateTimeZone( 'UTC' ) );
		if ( ! $dt ) {
			return null;
		}

		return $dt->getTimestamp();
	}

	/**
	 * Convert a WIB (`Asia/Jakarta`, UTC+7) HTML `datetime-local` input into UTC MySQL datetime.
	 *
	 * Returns `''` when empty, `'YYYY-MM-DD HH:MM:SS'` when valid, or `null` when malformed.
	 *
	 * @param string $local_input Raw `YYYY-MM-DDTHH:MM` (or with seconds) in WIB.
	 * @return string|null
	 */
	public static function wib_local_to_utc( $local_input ) {
		$raw = trim( (string) $local_input );
		if ( '' === $raw ) {
			return '';
		}

		$normalized = str_replace( 'T', ' ', $raw );
		if ( 1 === preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $normalized ) ) {
			$normalized .= ':00';
		}

		if ( 1 !== preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $normalized ) ) {
			return null;
		}

		$wib = new DateTimeZone( 'Asia/Jakarta' );
		$dt  = DateTimeImmutable::createFromFormat( '!Y-m-d H:i:s', $normalized, $wib );
		if ( ! $dt || $dt->format( 'Y-m-d H:i:s' ) !== $normalized ) {
			return null;
		}

		return $dt->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
	}

	/**
	 * Convert a stored UTC MySQL datetime into WIB `YYYY-MM-DDTHH:MM` for `<input type="datetime-local">`.
	 *
	 * @param mixed $utc_datetime Stored UTC datetime string.
	 * @return string
	 */
	public static function utc_to_wib_input( $utc_datetime ) {
		$ts = self::parse_utc_timestamp( $utc_datetime );
		if ( null === $ts ) {
			return '';
		}

		return ( new DateTimeImmutable( '@' . $ts ) )
			->setTimezone( new DateTimeZone( 'Asia/Jakarta' ) )
			->format( 'Y-m-d\TH:i' );
	}

	/**
	 * Format a stored UTC MySQL datetime into readable Indonesian WIB copy.
	 *
	 * Example: `Selasa, 1 Desember 2026 pukul 10:00 WIB`
	 *
	 * @param mixed $utc_datetime Stored UTC datetime string.
	 * @return string
	 */
	public static function format_wib_datetime( $utc_datetime ) {
		$ts = self::parse_utc_timestamp( $utc_datetime );
		if ( null === $ts ) {
			return '';
		}

		$wib      = ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( new DateTimeZone( 'Asia/Jakarta' ) );
		$date_str = self::format_indonesian_date( $wib->format( 'Y-m-d' ) );
		$time_str = $wib->format( 'H:i' );

		return sprintf( '%s pukul %s WIB', $date_str, $time_str );
	}

	/**
	 * Compute the real-time effective status of an edition.
	 *
	 * Single source of truth for public display, wp-admin badges, and server-side
	 * registration enforcement.
	 *
	 * Priority when stored status is `open` (or legacy `full`):
	 * 1. Before `registration_open_at` -> `scheduled` ("Segera Dibuka")
	 * 2. At/after `registration_close_at` -> `closed` ("Pendaftaran Ditutup")
	 * 3. `registration_count >= capacity` -> `full` ("Kuota Penuh")
	 * 4. Otherwise -> `open` ("Pendaftaran Dibuka")
	 *
	 * @param array<string,mixed> $edition Edition row.
	 * @param int|null            $now_ts  Optional Unix timestamp (UTC) for deterministic testing.
	 * @return string
	 */
	public static function effective_status( array $edition, $now_ts = null ) {
		$now    = null === $now_ts ? time() : (int) $now_ts;
		$manual = self::normalize_manual_status( (string) ( $edition['status'] ?? self::STATUS_DRAFT ) );

		if ( self::STATUS_OPEN !== $manual ) {
			return $manual;
		}

		$open_ts  = self::parse_utc_timestamp( $edition['registration_open_at'] ?? null );
		$close_ts = self::parse_utc_timestamp( $edition['registration_close_at'] ?? null );
		$capacity = max( 1, (int) ( $edition['capacity'] ?? 1 ) );
		$reg      = max( 0, (int) ( $edition['registration_count'] ?? 0 ) );

		if ( null !== $open_ts && $now < $open_ts ) {
			return self::STATUS_SCHEDULED;
		}

		if ( null !== $close_ts && $now >= $close_ts ) {
			return self::STATUS_CLOSED;
		}

		if ( $reg >= $capacity ) {
			return self::STATUS_FULL;
		}

		return self::STATUS_OPEN;
	}

	/**
	 * Whether an edition's registration window has closed specifically due to `registration_close_at`.
	 *
	 * @param array<string,mixed> $edition Edition row.
	 * @param int|null            $now_ts  Optional Unix timestamp (UTC).
	 * @return bool
	 */
	public static function is_closed_by_deadline( array $edition, $now_ts = null ) {
		$now    = null === $now_ts ? time() : (int) $now_ts;
		$manual = self::normalize_manual_status( (string) ( $edition['status'] ?? self::STATUS_DRAFT ) );
		if ( self::STATUS_OPEN !== $manual ) {
			return false;
		}

		$close_ts = self::parse_utc_timestamp( $edition['registration_close_at'] ?? null );
		return null !== $close_ts && $now >= $close_ts;
	}

	/**
	 * Indonesian display label for a registration status.
	 *
	 * @param string $status Registration status.
	 * @return string
	 */
	public static function registration_status_label( $status ) {
		$labels = array(
			self::REG_CONFIRMED  => 'Terkonfirmasi',
			self::REG_CHECKED_IN => 'Hadir (Check-in)',
			self::REG_CANCELLED  => 'Dibatalkan',
			self::REG_DUPLICATE  => 'Duplikat',
		);

		return isset( $labels[ $status ] ) ? $labels[ $status ] : (string) $status;
	}

	/**
	 * Default attendance categories ("Hadir Sebagai").
	 *
	 * @return string[]
	 */
	public static function default_attendance_categories() {
		return array(
			'Umum',
			'Pemilik Karya',
			'Pembahas Karya',
			'Kontributor Penulis',
			'Komunitas Terundang',
			'Pihak Sponsor',
		);
	}

	/**
	 * Normalize an Indonesian phone number into canonical `628...` digits.
	 *
	 * Examples:
	 * - `0812-3456-7890` -> `6281234567890`
	 * - `+62 812 3456 7890` -> `6281234567890`
	 * - `6281234567890` -> `6281234567890`
	 *
	 * @param string $raw Raw phone number.
	 * @return string Normalized digits only.
	 */
	public static function normalize_phone( $raw ) {
		$digits = preg_replace( '/\D+/', '', trim( (string) $raw ) );
		$digits = is_string( $digits ) ? $digits : '';

		if ( '' === $digits ) {
			return '';
		}

		if ( 0 === strpos( $digits, '0' ) ) {
			$digits = '62' . substr( $digits, 1 );
		} elseif ( 0 === strpos( $digits, '8' ) ) {
			$digits = '62' . $digits;
		}

		return $digits;
	}

	/**
	 * Whether a normalized phone number is a valid Indonesian mobile/WhatsApp number.
	 *
	 * @param string $normalized Normalized digits.
	 * @return bool
	 */
	public static function is_valid_phone( $normalized ) {
		return 1 === preg_match( '/^62[0-9]{8,14}$/', (string) $normalized );
	}

	/**
	 * Normalize an Instagram handle to lowercase bare handle (without `@` or URL).
	 *
	 * @param string $raw Raw input.
	 * @return string
	 */
	public static function normalize_instagram( $raw ) {
		$value = trim( (string) $raw );
		if ( '' === $value ) {
			return '';
		}

		$value = (string) preg_replace( '~^https?://(www\.)?instagram\.com/~i', '', $value );
		$value = (string) preg_replace( '~[/?#].*$~', '', $value );
		$value = ltrim( $value, '@' );

		return strtolower( trim( $value ) );
	}

	/**
	 * Validate a normalized Instagram handle.
	 *
	 * @param string $normalized Normalized bare handle.
	 * @return bool
	 */
	public static function is_valid_instagram( $normalized ) {
		return 1 === preg_match( '/^[a-z0-9._]{1,30}$/', (string) $normalized );
	}

	/**
	 * Normalize a URL slug safely without requiring WordPress.
	 *
	 * @param string $value Raw slug or title.
	 * @return string
	 */
	public static function normalize_slug( $value ) {
		$slug = strtolower( trim( (string) $value ) );
		$slug = (string) preg_replace( '/[^a-z0-9]+/', '-', $slug );
		$slug = trim( $slug, '-' );

		return substr( $slug, 0, 120 );
	}

	/**
	 * Parse newline- or comma-separated attendance categories into a clean array.
	 *
	 * @param mixed $raw Raw array, JSON string, or newline-delimited string.
	 * @return string[]
	 */
	public static function parse_categories( $raw ) {
		if ( is_string( $raw ) ) {
			$decoded = json_decode( $raw, true );
			if ( is_array( $decoded ) ) {
				$raw = $decoded;
			} else {
				$raw = preg_split( '/\r\n|\r|\n/', $raw );
			}
		}

		$clean = array();
		foreach ( (array) $raw as $item ) {
			$label = trim( (string) preg_replace( '/\s+/u', ' ', strip_tags( (string) $item ) ) );
			if ( '' !== $label && ! in_array( $label, $clean, true ) ) {
				$clean[] = substr( $label, 0, 80 );
			}
			if ( count( $clean ) >= 20 ) {
				break;
			}
		}

		return ! empty( $clean ) ? $clean : self::default_attendance_categories();
	}

	/**
	 * Generate a cryptographically secure raw ticket token (48 hex chars = 192 bits).
	 *
	 * @return string
	 */
	public static function generate_ticket_token() {
		return bin2hex( random_bytes( 24 ) );
	}

	/**
	 * Hash a raw ticket token with SHA-256 for database storage and lookup.
	 *
	 * @param string $raw_token Raw bearer token.
	 * @return string 64-character lowercase hex digest.
	 */
	public static function hash_ticket_token( $raw_token ) {
		return hash( 'sha256', trim( (string) $raw_token ) );
	}

	/**
	 * Extract a raw ticket token from either a bare token or a full `/event/t/<token>` URL.
	 *
	 * @param string $input Raw scanner payload or manual input.
	 * @return string Extracted token, or empty string if malformed.
	 */
	public static function extract_token_from_input( $input ) {
		$value = trim( (string) $input );
		if ( '' === $value ) {
			return '';
		}

		if ( preg_match( '~/t/([a-fA-F0-9]{32,128})(?:[/?#]|$)~', $value, $matches ) ) {
			return strtolower( $matches[1] );
		}

		if ( 1 === preg_match( '/^[a-fA-F0-9]{32,128}$/', $value ) ) {
			return strtolower( $value );
		}

		return '';
	}

	/**
	 * Build a human-readable ticket code (e.g. `PEN-HRT2-0042`).
	 *
	 * @param string $series_name  Series name.
	 * @param string $edition_slug Edition slug or name.
	 * @param int    $sequence     Positive registration sequence number.
	 * @return string
	 */
	public static function format_ticket_code( $series_name, $edition_slug, $sequence ) {
		$words   = preg_split( '/[^a-zA-Z0-9]+/', trim( (string) $series_name ) );
		$acronym = '';
		foreach ( (array) $words as $word ) {
			if ( '' !== $word ) {
				$acronym .= strtoupper( $word[0] );
			}
			if ( strlen( $acronym ) >= 4 ) {
				break;
			}
		}
		if ( '' === $acronym ) {
			$acronym = 'EVT';
		}

		$num = '';
		if ( preg_match( '/(\d+)/', (string) $edition_slug, $m ) ) {
			$num = $m[1];
		}

		return sprintf( 'PEN-%s%s-%04d', $acronym, $num, max( 1, (int) $sequence ) );
	}

	/**
	 * Neutralize spreadsheet formula injection characters in CSV cells.
	 *
	 * @param string $value Cell value.
	 * @return string
	 */
	public static function sanitize_csv_cell( $value ) {
		$str = (string) $value;
		if ( '' !== $str && in_array( $str[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
			return "'" . $str;
		}

		return $str;
	}

	/**
	 * Format a `YYYY-MM-DD` date in Indonesian (e.g. `Sabtu, 14 Desember 2026`).
	 *
	 * @param string $date_ymd Date string.
	 * @return string
	 */
	public static function format_indonesian_date( $date_ymd ) {
		$date_ymd = trim( (string) $date_ymd );
		if ( 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date_ymd, $m ) ) {
			return '';
		}

		$ts = gmmktime( 12, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1] );
		if ( false === $ts ) {
			return $date_ymd;
		}

		$days   = array( 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu' );
		$months = array(
			1  => 'Januari',
			2  => 'Februari',
			3  => 'Maret',
			4  => 'April',
			5  => 'Mei',
			6  => 'Juni',
			7  => 'Juli',
			8  => 'Agustus',
			9  => 'September',
			10 => 'Oktober',
			11 => 'November',
			12 => 'Desember',
		);

		$day_name   = $days[ (int) gmdate( 'w', $ts ) ];
		$month_name = $months[ (int) $m[2] ];

		return sprintf( '%s, %d %s %d', $day_name, (int) $m[3], $month_name, (int) $m[1] );
	}

	/**
	 * Format a `YYYY-MM-DD` date in compact Indonesian with weekday (e.g. `Minggu, 27 Des 2026`).
	 *
	 * Ideal for space-constrained surfaces such as the E-Ticket meta grid.
	 *
	 * @param string $date_ymd Date string.
	 * @return string
	 */
	public static function format_short_indonesian_date( $date_ymd ) {
		$date_ymd = trim( (string) $date_ymd );
		if ( 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date_ymd, $m ) ) {
			return '';
		}

		$year  = (int) $m[1];
		$month = (int) $m[2];
		$day   = (int) $m[3];
		if ( ! checkdate( $month, $day, $year ) ) {
			return '';
		}

		$ts = gmmktime( 12, 0, 0, $month, $day, $year );
		if ( false === $ts ) {
			return $date_ymd;
		}

		$days   = array( 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu' );
		$months = array(
			1  => 'Jan',
			2  => 'Feb',
			3  => 'Mar',
			4  => 'Apr',
			5  => 'Mei',
			6  => 'Jun',
			7  => 'Jul',
			8  => 'Agu',
			9  => 'Sep',
			10 => 'Okt',
			11 => 'Nov',
			12 => 'Des',
		);

		$day_name = $days[ (int) gmdate( 'w', $ts ) ];

		return sprintf( '%s, %d %s %d', $day_name, $day, $months[ $month ], $year );
	}

	/**
	 * Format a time range (`14:00 – 17:00 WIB`).
	 *
	 * @param string $start Start time (`HH:MM`).
	 * @param string $end   End time (`HH:MM`).
	 * @return string
	 */
	public static function format_time_range( $start, $end ) {
		$start = substr( trim( (string) $start ), 0, 5 );
		$end   = substr( trim( (string) $end ), 0, 5 );

		if ( '' === $start && '' === $end ) {
			return '';
		}
		if ( '' !== $start && '' !== $end ) {
			return $start . ' – ' . $end . ' WIB';
		}

		return ( '' !== $start ? $start : $end ) . ' WIB';
	}

	/**
	 * Default overlay configuration for a custom Canva Story (9:16) invitation template.
	 *
	 * Coordinates are percentages of the 1080x1920 canvas so templates of any 9:16
	 * resolution align proportionally.
	 *
	 * @return array<string,mixed>
	 */
	public static function default_invitation_config() {
		return array(
			'x_percent'         => 50,
			'y_percent'         => 22,
			'max_width_percent' => 82,
			'align'             => 'center',
			'font_size'         => 58,
			'font_family'       => 'sans',
			'text_color'        => '#18181B',
			'show_instagram'    => false,
			'instagram_color'   => '#5E6670',
		);
	}

	/**
	 * Sanitize and clamp custom invitation overlay configuration.
	 *
	 * @param mixed $raw JSON string, associative array, or null.
	 * @return array<string,mixed>
	 */
	public static function sanitize_invitation_config( $raw ) {
		$defaults = self::default_invitation_config();
		$input    = array();

		if ( is_string( $raw ) && '' !== trim( $raw ) ) {
			$decoded = json_decode( $raw, true );
			if ( is_array( $decoded ) ) {
				$input = $decoded;
			}
		} elseif ( is_array( $raw ) ) {
			$input = $raw;
		}

		$clamp_int = static function ( $value, $min, $max, $fallback ) {
			if ( ! is_numeric( $value ) ) {
				return $fallback;
			}
			$int = (int) round( (float) $value );
			return max( $min, min( $max, $int ) );
		};

		$sanitize_hex = static function ( $value, $fallback ) {
			$str = strtoupper( trim( (string) $value ) );
			if ( 1 === preg_match( '/^#[0-9A-F]{6}$/', $str ) ) {
				return $str;
			}
			return $fallback;
		};

		$align = strtolower( trim( (string) ( $input['align'] ?? $defaults['align'] ) ) );
		if ( ! in_array( $align, array( 'left', 'center', 'right' ), true ) ) {
			$align = $defaults['align'];
		}

		$font_family = strtolower( trim( (string) ( $input['font_family'] ?? $defaults['font_family'] ) ) );
		if ( ! in_array( $font_family, array( 'sans', 'serif' ), true ) ) {
			$font_family = $defaults['font_family'];
		}

		$show_ig_raw = $input['show_instagram'] ?? $defaults['show_instagram'];
		$show_ig     = is_bool( $show_ig_raw )
			? $show_ig_raw
			: in_array( strtolower( (string) $show_ig_raw ), array( '1', 'true', 'yes', 'on' ), true );

		return array(
			'x_percent'         => $clamp_int( $input['x_percent'] ?? null, 5, 95, $defaults['x_percent'] ),
			'y_percent'         => $clamp_int( $input['y_percent'] ?? null, 5, 95, $defaults['y_percent'] ),
			'max_width_percent' => $clamp_int( $input['max_width_percent'] ?? null, 30, 96, $defaults['max_width_percent'] ),
			'align'             => $align,
			'font_size'         => $clamp_int( $input['font_size'] ?? null, 24, 110, $defaults['font_size'] ),
			'font_family'       => $font_family,
			'text_color'        => $sanitize_hex( $input['text_color'] ?? '', $defaults['text_color'] ),
			'show_instagram'    => $show_ig,
			'instagram_color'   => $sanitize_hex( $input['instagram_color'] ?? '', $defaults['instagram_color'] ),
		);
	}
}
