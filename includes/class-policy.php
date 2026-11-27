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

	public const STATUS_DRAFT     = 'draft';
	public const STATUS_UPCOMING  = 'upcoming';
	public const STATUS_OPEN      = 'open';
	public const STATUS_FULL      = 'full';
	public const STATUS_CLOSED    = 'closed';
	public const STATUS_FINISHED  = 'finished';
	public const STATUS_CANCELLED = 'cancelled';

	public const REG_CONFIRMED  = 'confirmed';
	public const REG_DUPLICATE  = 'duplicate';
	public const REG_CANCELLED  = 'cancelled';
	public const REG_CHECKED_IN = 'checked_in';

	/**
	 * Allowed edition lifecycle statuses.
	 *
	 * @return string[]
	 */
	public static function edition_statuses() {
		return array(
			self::STATUS_DRAFT,
			self::STATUS_UPCOMING,
			self::STATUS_OPEN,
			self::STATUS_FULL,
			self::STATUS_CLOSED,
			self::STATUS_FINISHED,
			self::STATUS_CANCELLED,
		);
	}

	/**
	 * Indonesian display label for an edition status.
	 *
	 * @param string $status Status slug.
	 * @return string
	 */
	public static function edition_status_label( $status ) {
		$labels = array(
			self::STATUS_DRAFT     => 'Draft',
			self::STATUS_UPCOMING  => 'Segera Dibuka',
			self::STATUS_OPEN      => 'Pendaftaran Dibuka',
			self::STATUS_FULL      => 'Kuota Penuh',
			self::STATUS_CLOSED    => 'Pendaftaran Ditutup',
			self::STATUS_FINISHED  => 'Selesai',
			self::STATUS_CANCELLED => 'Dibatalkan',
		);

		return isset( $labels[ $status ] ) ? $labels[ $status ] : (string) $status;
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
