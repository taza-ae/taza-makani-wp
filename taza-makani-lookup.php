<?php
/**
 * Plugin Name:       Taza Makani Lookup & Dubai Rent Cheques
 * Plugin URI:        https://taza.ae/open-data/
 * Description:       Offline Dubai 10-digit Makani building entrance decoder (WGS 84 & MGRS 40R with Hatta collision detection) and Dubai rental cheque move-in cost calculator. Zero API keys, zero external requests.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      8.0
 * Author:            Taza
 * Author URI:        https://taza.ae/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       taza-makani-lookup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TAZA_MAKANI_VERSION', '1.0.0' );

/**
 * Offline Dubai Makani <-> WGS 84 / MGRS Zone 40R converter.
 *
 * Implements the Krueger Transverse Mercator series to order n^3 on WGS 84
 * (sub-millimetre projection error inside UTM zone 40R) with Dubai mainland
 * and Hatta enclave polygon disambiguation (~100 km square overlap).
 */
final class Taza_Makani_Converter {
	private const A_AXIS        = 6378137.0;
	private const F             = 1.0 / 298.257223563;
	private const K0            = 0.9996;
	private const FALSE_EASTING = 500000.0;
	private const LON0_RAD      = 0.9948376736367679; // deg2rad(57.0)
	private const COL_LETTERS   = 'ABCDEFGH';
	private const ROW_LETTERS   = 'ABCDEFGHJKLMNPQRSTUV';
	private const ROW_OFFSET    = 5;

	private const DUBAI_REGION = array(
		array( 54.76, 25.14 ), array( 54.84, 24.94 ), array( 54.88, 24.90 ),
		array( 55.20, 24.65 ), array( 55.335, 24.61 ), array( 55.53, 24.64 ),
		array( 55.75, 24.75 ), array( 55.64, 25.22 ), array( 55.26, 25.40 ),
		array( 55.20, 25.40 ), array( 54.89, 25.26 ),
	);

	private const HATTA_REGION = array(
		array( 56.05, 24.88 ), array( 56.07, 24.73 ), array( 56.115, 24.725 ),
		array( 56.215, 24.78 ), array( 56.22, 24.86 ),
	);

	/**
	 * Convert UTM zone 40N (easting, northing) in metres to WGS 84 (lat, lon).
	 *
	 * @param float $easting  UTM easting in metres.
	 * @param float $northing UTM northing in metres.
	 * @return array{0: float, 1: float}
	 */
	public static function from_utm( float $easting, float $northing ): array {
		$n     = self::F / ( 2.0 - self::F );
		$n2    = $n * $n;
		$n3    = $n2 * $n;
		$a     = ( self::A_AXIS / ( 1.0 + $n ) ) * ( 1.0 + $n2 / 4.0 + ( $n2 * $n2 ) / 64.0 );
		$beta  = array(
			$n / 2.0 - 2.0 * $n2 / 3.0 + 37.0 * $n3 / 96.0,
			$n2 / 48.0 + $n3 / 15.0,
			17.0 * $n3 / 480.0,
		);
		$delta = array(
			2.0 * $n - 2.0 * $n2 / 3.0 - 2.0 * $n3,
			7.0 * $n2 / 3.0 - 8.0 * $n3 / 5.0,
			56.0 * $n3 / 15.0,
		);

		$xi    = $northing / ( self::K0 * $a );
		$eta   = ( $easting - self::FALSE_EASTING ) / ( self::K0 * $a );
		$xi_p  = $xi;
		$eta_p = $eta;

		for ( $i = 0; $i < 3; $i++ ) {
			$j      = $i + 1;
			$xi_p  -= $beta[ $i ] * sin( 2 * $j * $xi ) * cosh( 2 * $j * $eta );
			$eta_p -= $beta[ $i ] * cos( 2 * $j * $xi ) * sinh( 2 * $j * $eta );
		}

		$chi = asin( sin( $xi_p ) / cosh( $eta_p ) );
		$phi = $chi;
		for ( $i = 0; $i < 3; $i++ ) {
			$j    = $i + 1;
			$phi += $delta[ $i ] * sin( 2 * $j * $chi );
		}
		$lam = atan2( sinh( $eta_p ), cos( $xi_p ) );

		return array( rad2deg( $phi ), rad2deg( $lam + self::LON0_RAD ) );
	}

	/**
	 * Convert WGS 84 (lat, lon) to UTM zone 40N (easting, northing) in metres.
	 *
	 * @param float $lat Latitude in degrees.
	 * @param float $lon Longitude in degrees.
	 * @return array{0: float, 1: float}
	 */
	public static function to_utm( float $lat, float $lon ): array {
		$n     = self::F / ( 2.0 - self::F );
		$n2    = $n * $n;
		$n3    = $n2 * $n;
		$e     = sqrt( self::F * ( 2.0 - self::F ) );
		$a     = ( self::A_AXIS / ( 1.0 + $n ) ) * ( 1.0 + $n2 / 4.0 + ( $n2 * $n2 ) / 64.0 );
		$alpha = array(
			$n / 2.0 - 2.0 * $n2 / 3.0 + 5.0 * $n3 / 16.0,
			13.0 * $n2 / 48.0 - 3.0 * $n3 / 5.0,
			61.0 * $n3 / 240.0,
		);

		$phi   = deg2rad( $lat );
		$lam   = deg2rad( $lon ) - self::LON0_RAD;
		$s     = sin( $phi );
		$t     = sinh( atanh( $s ) - $e * atanh( $e * $s ) );
		$xi_p  = atan2( $t, cos( $lam ) );
		$eta_p = atanh( sin( $lam ) / sqrt( 1.0 + $t * $t ) );
		$xi    = $xi_p;
		$eta   = $eta_p;

		for ( $i = 0; $i < 3; $i++ ) {
			$j    = $i + 1;
			$xi  += $alpha[ $i ] * sin( 2 * $j * $xi_p ) * cosh( 2 * $j * $eta_p );
			$eta += $alpha[ $i ] * cos( 2 * $j * $xi_p ) * sinh( 2 * $j * $eta_p );
		}

		return array( self::FALSE_EASTING + self::K0 * $a * $eta, self::K0 * $a * $xi );
	}

	private static function inside_polygon( array $poly, float $lon, float $lat ): bool {
		$hit = false;
		$len = count( $poly );
		$j   = $len - 1;
		for ( $i = 0; $i < $len; $i++ ) {
			$xi = $poly[ $i ][0];
			$yi = $poly[ $i ][1];
			$xj = $poly[ $j ][0];
			$yj = $poly[ $j ][1];
			if ( ( $yi > $lat ) !== ( $yj > $lat ) && $lon < ( $xj - $xi ) * ( $lat - $yi ) / ( $yj - $yi ) + $xi ) {
				$hit = ! $hit;
			}
			$j = $i;
		}
		return $hit;
	}

	private static function square_code( int $easting, int $northing ): string {
		$col = intdiv( $easting, 100000 );
		$row = intdiv( $northing, 100000 );
		return self::COL_LETTERS[ $col - 1 ] . self::ROW_LETTERS[ ( $row + self::ROW_OFFSET ) % 20 ];
	}

	/**
	 * Parse a Makani number (Western or Arabic-Indic digits) into (easting5, northing5).
	 *
	 * @param string $raw Raw user input.
	 * @return array{0: int, 1: int}|WP_Error
	 */
	public static function parse( string $raw ) {
		$arabic_digits = array( '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
		$ascii_digits  = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
		$clean         = trim( str_replace( $arabic_digits, $ascii_digits, $raw ) );
		$clean         = (string) preg_replace( '/^(makani|مكاني)\s*(no\.?|number|رقم)?\s*:?\s*/iu', '', $clean );
		$clean         = (string) preg_replace( '/[\s\x{00A0}\x{200F}\x{200E}\-_.,\/]+/u', '', $clean );

		if ( ! preg_match( '/^\d{10}$/', $clean ) ) {
			return new WP_Error(
				'invalid_makani',
				__( 'A Makani number must contain exactly 10 digits (for example 26132 87899).', 'taza-makani-lookup' )
			);
		}

		return array( (int) substr( $clean, 0, 5 ), (int) substr( $clean, 5, 5 ) );
	}

	/**
	 * Decode a 10-digit Makani number into mainland Dubai and/or Hatta coordinates.
	 *
	 * @param string $raw Makani number.
	 * @return array<string, mixed>|WP_Error
	 */
	public static function decode( string $raw ) {
		$parsed = self::parse( $raw );
		if ( is_wp_error( $parsed ) ) {
			return $parsed;
		}
		list( $ed, $nd ) = $parsed;
		$indexed         = array();
		$idx             = 0;

		foreach ( array( 27, 28 ) as $row ) {
			foreach ( array( 2, 3, 4 ) as $col ) {
				$e                 = $col * 100000 + $ed;
				$n                 = $row * 100000 + $nd;
				list( $lat, $lon ) = self::from_utm( (float) $e, (float) $n );
				$region            = null;
				if ( self::inside_polygon( self::DUBAI_REGION, $lon, $lat ) ) {
					$region = 'dubai';
				} elseif ( self::inside_polygon( self::HATTA_REGION, $lon, $lat ) ) {
					$region = 'hatta';
				}
				if ( null !== $region ) {
					$sq        = self::square_code( $e, $n );
					$indexed[] = array(
						'i' => $idx++,
						'c' => array(
							'makani'   => sprintf( '%05d %05d', $ed, $nd ),
							'lat'      => round( $lat, 7 ),
							'lon'      => round( $lon, 7 ),
							'square'   => $sq,
							'mgrs'     => sprintf( '40R %s %05d %05d', $sq, $ed, $nd ),
							'easting'  => $e,
							'northing' => $n,
							'region'   => $region,
						),
					);
				}
			}
		}

		if ( empty( $indexed ) ) {
			return new WP_Error(
				'outside_dubai',
				__( 'No grid reading for this Makani number falls inside Dubai or Hatta.', 'taza-makani-lookup' )
			);
		}

		$rank = array( 'dubai' => 0, 'hatta' => 1 );
		usort(
			$indexed,
			static function ( array $a, array $b ) use ( $rank ): int {
				$ca = $a['c'];
				$cb = $b['c'];
				$ra = $rank[ $ca['region'] ] ?? 2;
				$rb = $rank[ $cb['region'] ] ?? 2;
				if ( $ra !== $rb ) {
					return $ra <=> $rb;
				}
				$pa = intdiv( $ca['northing'], 100000 ) !== 27 ? 1 : 0;
				$pb = intdiv( $cb['northing'], 100000 ) !== 27 ? 1 : 0;
				if ( $pa !== $pb ) {
					return $pa <=> $pb;
				}
				$qa = intdiv( $ca['easting'], 100000 ) !== 3 ? 1 : 0;
				$qb = intdiv( $cb['easting'], 100000 ) !== 3 ? 1 : 0;
				if ( $qa !== $qb ) {
					return $qa <=> $qb;
				}
				return $a['i'] <=> $b['i'];
			}
		);

		$inside             = array_map( static fn( array $x ): array => $x['c'], $indexed );
		$best               = $inside[0];
		$best['ambiguous']  = count( $inside ) > 1;
		$best['candidates'] = $inside;
		return $best;
	}

	/**
	 * Encode WGS 84 (lat, lon) in UTM zone 40R to a 10-digit Makani grid code.
	 *
	 * @param float $lat Latitude.
	 * @param float $lon Longitude.
	 * @return string|WP_Error
	 */
	public static function encode( float $lat, float $lon ) {
		if ( $lon < 54.0 || $lon >= 60.0 || $lat < 24.0 || $lat >= 32.0 ) {
			return new WP_Error(
				'outside_zone',
				__( 'Coordinates lie outside UTM grid zone 40R (54-60 E, 24-32 N).', 'taza-makani-lookup' )
			);
		}
		list( $e, $n ) = self::to_utm( $lat, $lon );
		$er            = (int) floor( $e + 0.5 );
		$nr            = (int) floor( $n + 0.5 );
		return sprintf( '%05d %05d', $er % 100000, $nr % 100000 );
	}
}

/**
 * Calculate Dubai residential rent cheque schedule and upfront cash before keys.
 *
 * Uses official Dubai Land Department (Ejari), DEWA, and Dubai Municipality rules:
 * - Security deposit: 5% unfurnished or 10% furnished (refundable).
 * - Broker fee: 5% + 5% VAT = 5.25% when using an agent (0% direct from owner).
 * - Ejari: AED 177.75 online (Dubai REST) or AED 220 at a Trustee centre.
 * - DEWA: flat AED 2,000 deposit + AED 155 activation; villa AED 4,000 + AED 330.
 * - Dubai Municipality housing fee: 5% of annual rent / 12 monthly on DEWA bills.
 *
 * @param float  $annual_rent   Annual rent in AED.
 * @param int    $cheques       Number of cheques (1, 2, 4, 6, or 12).
 * @param bool   $furnished     True for furnished (10% deposit), false for unfurnished (5%).
 * @param string $property_type 'flat' or 'villa'.
 * @param bool   $use_broker    True to include 5% broker fee + 5% VAT.
 * @param string $ejari_channel 'online' (AED 177.75) or 'trustee' (AED 220).
 * @return array<string, float|int>
 */
function taza_makani_calculate_rent_cheques(
	float $annual_rent,
	int $cheques = 4,
	bool $furnished = false,
	string $property_type = 'flat',
	bool $use_broker = true,
	string $ejari_channel = 'online'
): array {
	$rent            = max( 0.0, $annual_rent );
	$allowed_cheques = array( 1, 2, 4, 6, 12 );
	$cheque_count    = in_array( $cheques, $allowed_cheques, true ) ? $cheques : 4;
	$per_cheque      = round( $rent / $cheque_count, 2 );
	$security_dep    = round( $rent * ( $furnished ? 0.10 : 0.05 ), 2 );
	$broker_fee      = $use_broker ? round( $rent * 0.0525, 2 ) : 0.0;
	$ejari_fee       = ( 'trustee' === $ejari_channel ) ? 220.00 : 177.75;
	$is_villa        = ( 'villa' === $property_type );
	$dewa_deposit    = $is_villa ? 4000.00 : 2000.00;
	$dewa_activation = $is_villa ? 330.00 : 155.00;
	$housing_monthly = round( ( $rent * 0.05 ) / 12.0, 2 );

	$refundable_total    = round( $security_dep + $dewa_deposit, 2 );
	$non_refundable_fees = round( $broker_fee + $ejari_fee + $dewa_activation, 2 );
	$upfront_cash        = round( $per_cheque + $refundable_total + $non_refundable_fees, 2 );

	return array(
		'annual_rent'          => $rent,
		'cheques'              => $cheque_count,
		'per_cheque'           => $per_cheque,
		'remaining_cheques'    => $cheque_count - 1,
		'security_deposit'     => $security_dep,
		'broker_fee_with_vat'  => $broker_fee,
		'ejari_fee'            => $ejari_fee,
		'dewa_deposit'         => $dewa_deposit,
		'dewa_activation'      => $dewa_activation,
		'refundable_total'     => $refundable_total,
		'non_refundable_fees'  => $non_refundable_fees,
		'upfront_cash'         => $upfront_cash,
		'monthly_housing_fee'  => $housing_monthly,
	);
}

/**
 * Register plugin styles and Gutenberg block editor script.
 */
function taza_makani_register_assets(): void {
	wp_register_style(
		'taza-makani-style',
		plugins_url( 'assets/style.css', __FILE__ ),
		array(),
		TAZA_MAKANI_VERSION
	);

	wp_register_script(
		'taza-makani-blocks',
		plugins_url( 'assets/block.js', __FILE__ ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
		TAZA_MAKANI_VERSION,
		true
	);

	register_block_type(
		'taza/makani-lookup',
		array(
			'editor_script'   => 'taza-makani-blocks',
			'style'           => 'taza-makani-style',
			'render_callback' => 'taza_makani_render_shortcode',
			'attributes'      => array(
				'number'      => array( 'type' => 'string', 'default' => '' ),
				'show_form'   => array( 'type' => 'string', 'default' => 'yes' ),
				'show_credit' => array( 'type' => 'string', 'default' => 'no' ),
			),
		)
	);

	register_block_type(
		'taza/dubai-rent-cheques',
		array(
			'editor_script'   => 'taza-makani-blocks',
			'style'           => 'taza-makani-style',
			'render_callback' => 'taza_makani_render_rent_cheques_shortcode',
			'attributes'      => array(
				'rent'          => array( 'type' => 'number', 'default' => 100000 ),
				'cheques'       => array( 'type' => 'number', 'default' => 4 ),
				'furnished'     => array( 'type' => 'string', 'default' => 'no' ),
				'property_type' => array( 'type' => 'string', 'default' => 'flat' ),
				'broker'        => array( 'type' => 'string', 'default' => 'yes' ),
				'ejari'         => array( 'type' => 'string', 'default' => 'online' ),
				'show_credit'   => array( 'type' => 'string', 'default' => 'no' ),
			),
		)
	);
}
add_action( 'init', 'taza_makani_register_assets' );

/**
 * Render [taza_makani_lookup] / [makani_lookup] shortcode and Gutenberg block.
 *
 * Credit link is strictly opt-in (show_credit="yes") and disabled by default
 * in compliance with WordPress.org Plugin Directory Guideline 10.
 *
 * @param array<string, mixed> $atts Shortcode or block attributes.
 * @return string
 */
function taza_makani_render_shortcode( $atts = array() ): string {
	wp_enqueue_style( 'taza-makani-style' );

	$atts = shortcode_atts(
		array(
			'number'      => '',
			'show_form'   => 'yes',
			'show_credit' => 'no',
		),
		(array) $atts,
		'taza_makani_lookup'
	);

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public stateless read-only GET lookup.
	$submitted = isset( $_GET['taza_makani'] )
		? sanitize_text_field( wp_unslash( $_GET['taza_makani'] ) )
		: (string) $atts['number'];

	ob_start();
	?>
	<div class="taza-makani-card">
		<h3 class="taza-makani-title"><?php esc_html_e( 'Dubai Makani Coordinate Lookup', 'taza-makani-lookup' ); ?></h3>
		<?php if ( 'yes' === $atts['show_form'] ) : ?>
			<form method="get" class="taza-makani-form">
				<label for="taza-makani-input" class="screen-reader-text"><?php esc_html_e( 'Dubai Makani number', 'taza-makani-lookup' ); ?></label>
				<input id="taza-makani-input" type="text" name="taza_makani" value="<?php echo esc_attr( $submitted ); ?>" placeholder="26132 87899" />
				<button type="submit"><?php esc_html_e( 'Decode', 'taza-makani-lookup' ); ?></button>
			</form>
		<?php endif; ?>
		<?php
		if ( '' !== $submitted ) {
			$result = Taza_Makani_Converter::decode( $submitted );
			if ( is_wp_error( $result ) ) {
				echo '<p class="taza-makani-error">' . esc_html( $result->get_error_message() ) . '</p>';
			} else {
				$osm_url = sprintf(
					'https://www.openstreetmap.org/?mlat=%.6f&mlon=%.6f#map=17/%.6f/%.6f',
					$result['lat'],
					$result['lon'],
					$result['lat'],
					$result['lon']
				);
				echo '<dl class="taza-makani-dl">';
				echo '<dt>' . esc_html__( 'Makani', 'taza-makani-lookup' ) . '</dt><dd>' . esc_html( $result['makani'] ) . '</dd>';
				echo '<dt>' . esc_html__( 'WGS 84', 'taza-makani-lookup' ) . '</dt><dd>' . esc_html( $result['lat'] . ', ' . $result['lon'] ) . '</dd>';
				echo '<dt>' . esc_html__( 'MGRS 40R', 'taza-makani-lookup' ) . '</dt><dd>' . esc_html( $result['mgrs'] ) . '</dd>';
				echo '<dt>' . esc_html__( 'Region', 'taza-makani-lookup' ) . '</dt><dd>' . esc_html( ucfirst( (string) $result['region'] ) ) . '</dd>';
				echo '</dl>';

				if ( ! empty( $result['ambiguous'] ) && count( $result['candidates'] ) > 1 ) {
					$alt = $result['candidates'][1];
					echo '<p class="taza-makani-note">' . esc_html(
						sprintf(
							/* translators: 1: MGRS string, 2: latitude, 3: longitude */
							__( 'Hatta 100 km overlap: also matches %1$s (%2$s, %3$s in Hatta).', 'taza-makani-lookup' ),
							$alt['mgrs'],
							$alt['lat'],
							$alt['lon']
						)
					) . '</p>';
				}

				echo '<p class="taza-makani-links"><a href="' . esc_url( $osm_url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View on OpenStreetMap', 'taza-makani-lookup' ) . '</a></p>';
			}
		}

		if ( 'yes' === $atts['show_credit'] ) {
			echo '<p class="taza-makani-credit"><a href="' . esc_url( 'https://taza.ae/open-data/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open data by Taza', 'taza-makani-lookup' ) . '</a></p>';
		}
		?>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'taza_makani_lookup', 'taza_makani_render_shortcode' );
add_shortcode( 'makani_lookup', 'taza_makani_render_shortcode' );

/**
 * Render [taza_dubai_rent_cheques] Dubai rental cheque & upfront move-in cost calculator.
 *
 * @param array<string, mixed> $atts Shortcode or block attributes.
 * @return string
 */
function taza_makani_render_rent_cheques_shortcode( $atts = array() ): string {
	wp_enqueue_style( 'taza-makani-style' );

	$atts = shortcode_atts(
		array(
			'rent'          => 100000,
			'cheques'       => 4,
			'furnished'     => 'no',
			'property_type' => 'flat',
			'broker'        => 'yes',
			'ejari'         => 'online',
			'show_credit'   => 'no',
		),
		(array) $atts,
		'taza_dubai_rent_cheques'
	);

	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Stateless public calculator form.
	$rent          = isset( $_GET['taza_rent'] ) ? (float) wp_unslash( $_GET['taza_rent'] ) : (float) $atts['rent'];
	$cheques       = isset( $_GET['taza_cheques'] ) ? (int) wp_unslash( $_GET['taza_cheques'] ) : (int) $atts['cheques'];
	$furnished     = isset( $_GET['taza_furnished'] ) ? ( 'yes' === sanitize_key( wp_unslash( $_GET['taza_furnished'] ) ) ) : ( 'yes' === $atts['furnished'] );
	$property_type = isset( $_GET['taza_type'] ) ? sanitize_key( wp_unslash( $_GET['taza_type'] ) ) : sanitize_key( (string) $atts['property_type'] );
	$use_broker    = isset( $_GET['taza_broker'] ) ? ( 'yes' === sanitize_key( wp_unslash( $_GET['taza_broker'] ) ) ) : ( 'yes' === $atts['broker'] );
	$ejari         = isset( $_GET['taza_ejari'] ) ? sanitize_key( wp_unslash( $_GET['taza_ejari'] ) ) : sanitize_key( (string) $atts['ejari'] );
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	$calc = taza_makani_calculate_rent_cheques( $rent, $cheques, $furnished, $property_type, $use_broker, $ejari );

	ob_start();
	?>
	<div class="taza-makani-card taza-rent-calc">
		<h3 class="taza-makani-title"><?php esc_html_e( 'Dubai Rent Cheques & Move-In Cash Calculator', 'taza-makani-lookup' ); ?></h3>
		<form method="get" class="taza-rent-form">
			<div class="taza-rent-grid">
				<label>
					<span><?php esc_html_e( 'Annual Rent (AED)', 'taza-makani-lookup' ); ?></span>
					<input type="number" name="taza_rent" min="10000" step="1000" value="<?php echo esc_attr( (string) (int) $calc['annual_rent'] ); ?>" />
				</label>
				<label>
					<span><?php esc_html_e( 'Number of Cheques', 'taza-makani-lookup' ); ?></span>
					<select name="taza_cheques">
						<?php foreach ( array( 1, 2, 4, 6, 12 ) as $opt ) : ?>
							<option value="<?php echo esc_attr( (string) $opt ); ?>" <?php selected( (int) $calc['cheques'], $opt ); ?>>
								<?php echo esc_html( (string) $opt ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>
				<label>
					<span><?php esc_html_e( 'Furnishing', 'taza-makani-lookup' ); ?></span>
					<select name="taza_furnished">
						<option value="no" <?php selected( ! $furnished ); ?>><?php esc_html_e( 'Unfurnished (5% deposit)', 'taza-makani-lookup' ); ?></option>
						<option value="yes" <?php selected( $furnished ); ?>><?php esc_html_e( 'Furnished (10% deposit)', 'taza-makani-lookup' ); ?></option>
					</select>
				</label>
				<label>
					<span><?php esc_html_e( 'Property Type', 'taza-makani-lookup' ); ?></span>
					<select name="taza_type">
						<option value="flat" <?php selected( 'flat' === $property_type ); ?>><?php esc_html_e( 'Apartment / Flat (DEWA 2,000)', 'taza-makani-lookup' ); ?></option>
						<option value="villa" <?php selected( 'villa' === $property_type ); ?>><?php esc_html_e( 'Villa (DEWA 4,000)', 'taza-makani-lookup' ); ?></option>
					</select>
				</label>
				<label>
					<span><?php esc_html_e( 'Brokerage Fee', 'taza-makani-lookup' ); ?></span>
					<select name="taza_broker">
						<option value="yes" <?php selected( $use_broker ); ?>><?php esc_html_e( '5% + 5% VAT (5.25%)', 'taza-makani-lookup' ); ?></option>
						<option value="no" <?php selected( ! $use_broker ); ?>><?php esc_html_e( 'Direct from owner (0%)', 'taza-makani-lookup' ); ?></option>
					</select>
				</label>
				<label>
					<span><?php esc_html_e( 'Ejari Channel', 'taza-makani-lookup' ); ?></span>
					<select name="taza_ejari">
						<option value="online" <?php selected( 'online' === $ejari ); ?>><?php esc_html_e( 'Dubai REST Online (AED 177.75)', 'taza-makani-lookup' ); ?></option>
						<option value="trustee" <?php selected( 'trustee' === $ejari ); ?>><?php esc_html_e( 'Trustee Centre (AED 220)', 'taza-makani-lookup' ); ?></option>
					</select>
				</label>
			</div>
			<button type="submit" class="taza-rent-submit"><?php esc_html_e( 'Calculate', 'taza-makani-lookup' ); ?></button>
		</form>
		<dl class="taza-makani-dl">
			<dt><?php esc_html_e( 'First Rent Cheque', 'taza-makani-lookup' ); ?></dt>
			<dd><?php echo esc_html( 'AED ' . number_format_i18n( $calc['per_cheque'], 2 ) ); ?></dd>
			<dt><?php esc_html_e( 'Remaining Cheques', 'taza-makani-lookup' ); ?></dt>
			<dd><?php echo esc_html( sprintf( '%d x AED %s', (int) $calc['remaining_cheques'], number_format_i18n( $calc['per_cheque'], 2 ) ) ); ?></dd>
			<dt><?php esc_html_e( 'Security Deposit (Refundable)', 'taza-makani-lookup' ); ?></dt>
			<dd><?php echo esc_html( 'AED ' . number_format_i18n( $calc['security_deposit'], 2 ) ); ?></dd>
			<dt><?php esc_html_e( 'DEWA Deposit (Refundable)', 'taza-makani-lookup' ); ?></dt>
			<dd><?php echo esc_html( 'AED ' . number_format_i18n( $calc['dewa_deposit'], 2 ) ); ?></dd>
			<dt><?php esc_html_e( 'Broker Commission + VAT', 'taza-makani-lookup' ); ?></dt>
			<dd><?php echo esc_html( 'AED ' . number_format_i18n( $calc['broker_fee_with_vat'], 2 ) ); ?></dd>
			<dt><?php esc_html_e( 'Ejari + DEWA Activation', 'taza-makani-lookup' ); ?></dt>
			<dd><?php echo esc_html( 'AED ' . number_format_i18n( $calc['ejari_fee'] + $calc['dewa_activation'], 2 ) ); ?></dd>
			<dt><strong><?php esc_html_e( 'Total Cash Before Keys', 'taza-makani-lookup' ); ?></strong></dt>
			<dd><strong><?php echo esc_html( 'AED ' . number_format_i18n( $calc['upfront_cash'], 2 ) ); ?></strong></dd>
			<dt><?php esc_html_e( 'Monthly Housing Fee (5% / 12)', 'taza-makani-lookup' ); ?></dt>
			<dd><?php echo esc_html( 'AED ' . number_format_i18n( $calc['monthly_housing_fee'], 2 ) . ' / mo' ); ?></dd>
		</dl>
		<?php if ( 'yes' === $atts['show_credit'] ) : ?>
			<p class="taza-makani-credit"><a href="<?php echo esc_url( 'https://taza.ae/open-data/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open data by Taza', 'taza-makani-lookup' ); ?></a></p>
		<?php endif; ?>
	</div>
	<?php
	return (string) ob_get_clean();
}
add_shortcode( 'taza_dubai_rent_cheques', 'taza_makani_render_rent_cheques_shortcode' );

/**
 * Register stateless offline REST API endpoints under /wp-json/taza-makani/v1/.
 */
function taza_makani_register_rest_routes(): void {
	register_rest_route(
		'taza-makani/v1',
		'/decode',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'args'                => array(
				'number' => array(
					'required'          => true,
					'sanitize_callback' => 'sanitize_text_field',
				),
			),
			'callback'            => static function ( WP_REST_Request $request ) {
				$decoded = Taza_Makani_Converter::decode( (string) $request->get_param( 'number' ) );
				if ( is_wp_error( $decoded ) ) {
					return new WP_REST_Response( array( 'error' => $decoded->get_error_message() ), 400 );
				}
				return new WP_REST_Response( $decoded, 200 );
			},
		)
	);

	register_rest_route(
		'taza-makani/v1',
		'/encode',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'args'                => array(
				'lat' => array( 'required' => true ),
				'lon' => array( 'required' => true ),
			),
			'callback'            => static function ( WP_REST_Request $request ) {
				$lat = (float) $request->get_param( 'lat' );
				$lon = (float) $request->get_param( 'lon' );
				$res = Taza_Makani_Converter::encode( $lat, $lon );
				if ( is_wp_error( $res ) ) {
					return new WP_REST_Response( array( 'error' => $res->get_error_message() ), 400 );
				}
				return new WP_REST_Response(
					array(
						'makani' => $res,
						'lat'    => $lat,
						'lon'    => $lon,
					),
					200
				);
			},
		)
	);
}
add_action( 'rest_api_init', 'taza_makani_register_rest_routes' );
