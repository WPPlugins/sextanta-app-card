<?php
/**
 * Plugin Name:       Sextanta App Reviews Card for the App Store
 * Description:       Show your iOS app's App Store rating, latest version, release notes and recent reviews. Shortcode [sextanta_app id="…"] and a block.
 * Version:           1.2.0
 * Requires at least: 6.1
 * Requires PHP:      7.4
 * Author:            Sextanta
 * Author URI:        https://sextanta.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sextanta-app-card
 *
 * The card is rendered on your server from Apple's public iTunes Lookup API and the App Store reviews RSS feed and is
 * cached for 6 hours; the app search in the admin uses Apple's iTunes Search API. Nothing about your visitors is sent
 * anywhere. The "Made with Sextanta" credit link is off by default (Settings → Sextanta App Card).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SEXTANTA_APP_CARD_VERSION', '1.2.0' );
define( 'SEXTANTA_APP_CARD_TTL', 6 * HOUR_IN_SECONDS );
// After a failed request (Apple unreachable, limit reached) the same card isn't requested again for 15 minutes,
// so a busy page doesn't wait for Apple on every view.
define( 'SEXTANTA_APP_CARD_ERR_TTL', 15 * MINUTE_IN_SECONDS );
// Google Play cards are not part of this plugin: one line under the settings form (and the note on old Google Play cards) points to this page instead.
define( 'SEXTANTA_APP_CARD_WIDGET_URL', 'https://sextanta.com/tools/app-store-reviews-widget/?ref=wordpress-play' );

/**
 * Built-in defaults for a card.
 *
 * @return array<string, mixed>
 */
function sextanta_app_card_builtin() {
	return array(
		'id'         => '',
		'country'    => 'us',
		'show'       => array( 'rating', 'version', 'notes', 'reviews' ),
		'reviews'    => 3,
		'min_rating' => 4,
		'theme'      => 'auto',
	);
}

/**
 * Site-wide display settings (Settings → Sextanta App Card), filled up with built-in defaults.
 *
 * @return array<string, mixed>
 */
function sextanta_app_card_display() {
	$builtin = sextanta_app_card_builtin();
	$saved   = get_option( 'sextanta_app_card_display' );
	// Only the known keys: settings saved by 1.0.x may still hold "store" and "play" (Google Play), which are ignored.
	return is_array( $saved ) ? array_merge( $builtin, array_intersect_key( $saved, $builtin ) ) : $builtin;
}

/**
 * App Store countries (storefronts), code => name. Names follow the admin's language when PHP has the intl extension.
 *
 * @return array<string, string>
 */
function sextanta_app_card_countries() {
	static $list = null;
	if ( null !== $list ) {
		return $list;
	}
	$list = array(
		'af' => 'Afghanistan', 'al' => 'Albania', 'dz' => 'Algeria', 'ao' => 'Angola',
		'ai' => 'Anguilla', 'ag' => 'Antigua & Barbuda', 'ar' => 'Argentina', 'am' => 'Armenia',
		'au' => 'Australia', 'at' => 'Austria', 'az' => 'Azerbaijan', 'bs' => 'Bahamas',
		'bh' => 'Bahrain', 'bb' => 'Barbados', 'by' => 'Belarus', 'be' => 'Belgium',
		'bz' => 'Belize', 'bj' => 'Benin', 'bm' => 'Bermuda', 'bt' => 'Bhutan',
		'bo' => 'Bolivia', 'ba' => 'Bosnia & Herzegovina', 'bw' => 'Botswana', 'br' => 'Brazil',
		'vg' => 'British Virgin Islands', 'bn' => 'Brunei', 'bg' => 'Bulgaria', 'bf' => 'Burkina Faso',
		'kh' => 'Cambodia', 'cm' => 'Cameroon', 'ca' => 'Canada', 'cv' => 'Cape Verde',
		'ky' => 'Cayman Islands', 'td' => 'Chad', 'cl' => 'Chile', 'cn' => 'China',
		'co' => 'Colombia', 'cg' => 'Congo - Brazzaville', 'cd' => 'Congo - Kinshasa', 'cr' => 'Costa Rica',
		'ci' => 'Côte d’Ivoire', 'hr' => 'Croatia', 'cy' => 'Cyprus', 'cz' => 'Czechia',
		'dk' => 'Denmark', 'dm' => 'Dominica', 'do' => 'Dominican Republic', 'ec' => 'Ecuador',
		'eg' => 'Egypt', 'sv' => 'El Salvador', 'ee' => 'Estonia', 'sz' => 'Eswatini',
		'fj' => 'Fiji', 'fi' => 'Finland', 'fr' => 'France', 'ga' => 'Gabon',
		'gm' => 'Gambia', 'ge' => 'Georgia', 'de' => 'Germany', 'gh' => 'Ghana',
		'gr' => 'Greece', 'gd' => 'Grenada', 'gt' => 'Guatemala', 'gw' => 'Guinea-Bissau',
		'gy' => 'Guyana', 'hn' => 'Honduras', 'hk' => 'Hong Kong SAR China', 'hu' => 'Hungary',
		'is' => 'Iceland', 'in' => 'India', 'id' => 'Indonesia', 'iq' => 'Iraq',
		'ie' => 'Ireland', 'il' => 'Israel', 'it' => 'Italy', 'jm' => 'Jamaica',
		'jp' => 'Japan', 'jo' => 'Jordan', 'kz' => 'Kazakhstan', 'ke' => 'Kenya',
		'xk' => 'Kosovo', 'kw' => 'Kuwait', 'kg' => 'Kyrgyzstan', 'la' => 'Laos',
		'lv' => 'Latvia', 'lb' => 'Lebanon', 'lr' => 'Liberia', 'ly' => 'Libya',
		'lt' => 'Lithuania', 'lu' => 'Luxembourg', 'mo' => 'Macao SAR China', 'mg' => 'Madagascar',
		'mw' => 'Malawi', 'my' => 'Malaysia', 'mv' => 'Maldives', 'ml' => 'Mali',
		'mt' => 'Malta', 'mr' => 'Mauritania', 'mu' => 'Mauritius', 'mx' => 'Mexico',
		'fm' => 'Micronesia', 'md' => 'Moldova', 'mn' => 'Mongolia', 'me' => 'Montenegro',
		'ms' => 'Montserrat', 'ma' => 'Morocco', 'mz' => 'Mozambique', 'mm' => 'Myanmar (Burma)',
		'na' => 'Namibia', 'nr' => 'Nauru', 'np' => 'Nepal', 'nl' => 'Netherlands',
		'nz' => 'New Zealand', 'ni' => 'Nicaragua', 'ne' => 'Niger', 'ng' => 'Nigeria',
		'mk' => 'North Macedonia', 'no' => 'Norway', 'om' => 'Oman', 'pk' => 'Pakistan',
		'pw' => 'Palau', 'pa' => 'Panama', 'pg' => 'Papua New Guinea', 'py' => 'Paraguay',
		'pe' => 'Peru', 'ph' => 'Philippines', 'pl' => 'Poland', 'pt' => 'Portugal',
		'qa' => 'Qatar', 'ro' => 'Romania', 'ru' => 'Russia', 'rw' => 'Rwanda',
		'st' => 'São Tomé & Príncipe', 'sa' => 'Saudi Arabia', 'sn' => 'Senegal', 'rs' => 'Serbia',
		'sc' => 'Seychelles', 'sl' => 'Sierra Leone', 'sg' => 'Singapore', 'sk' => 'Slovakia',
		'si' => 'Slovenia', 'sb' => 'Solomon Islands', 'za' => 'South Africa', 'kr' => 'South Korea',
		'es' => 'Spain', 'lk' => 'Sri Lanka', 'kn' => 'St. Kitts & Nevis', 'lc' => 'St. Lucia',
		'vc' => 'St. Vincent & Grenadines', 'sr' => 'Suriname', 'se' => 'Sweden', 'ch' => 'Switzerland',
		'tw' => 'Taiwan', 'tj' => 'Tajikistan', 'tz' => 'Tanzania', 'th' => 'Thailand',
		'to' => 'Tonga', 'tt' => 'Trinidad & Tobago', 'tn' => 'Tunisia', 'tr' => 'Türkiye',
		'tm' => 'Turkmenistan', 'tc' => 'Turks & Caicos Islands', 'ug' => 'Uganda', 'ua' => 'Ukraine',
		'ae' => 'United Arab Emirates', 'gb' => 'United Kingdom', 'us' => 'United States', 'uy' => 'Uruguay',
		'uz' => 'Uzbekistan', 'vu' => 'Vanuatu', 've' => 'Venezuela', 'vn' => 'Vietnam',
		'ye' => 'Yemen', 'zm' => 'Zambia', 'zw' => 'Zimbabwe',
	);
	if ( class_exists( 'Locale' ) ) {
		$locale = function_exists( 'get_user_locale' ) ? get_user_locale() : get_locale();
		foreach ( $list as $code => $name ) {
			$local = Locale::getDisplayRegion( 'und-' . strtoupper( $code ), $locale );
			if ( is_string( $local ) && '' !== $local && strtoupper( $code ) !== $local ) {
				$list[ $code ] = $local;
			}
		}
		if ( class_exists( 'Collator' ) ) {
			$coll = new Collator( $locale );
			uasort( $list, array( $coll, 'compare' ) );
		} else {
			asort( $list );
		}
	}
	return $list;
}

/**
 * Attributes shared by the shortcode and the block, with the site's defaults: a block or shortcode overrides any of them.
 *
 * @return array<string, mixed>
 */
function sextanta_app_card_defaults() {
	$d         = sextanta_app_card_display();
	$d['show'] = implode( ',', (array) $d['show'] );
	return $d;
}

/**
 * Clean user-supplied attributes.
 *
 * @param array<string, mixed> $atts Raw attributes.
 * @return array<string, mixed>
 */
function sextanta_app_card_clean( $atts ) {
	$a       = shortcode_atts( sextanta_app_card_defaults(), is_array( $atts ) ? $atts : array(), 'sextanta_app' );
	$id      = preg_replace( '/\D/', '', (string) $a['id'] );
	$country = strtolower( (string) $a['country'] );
	$show    = array_intersect( array_map( 'trim', explode( ',', strtolower( (string) $a['show'] ) ) ), array( 'rating', 'version', 'notes', 'reviews' ) );
	$theme   = in_array( $a['theme'], array( 'auto', 'light', 'dark' ), true ) ? $a['theme'] : 'auto';
	return array(
		'id'         => ( '' !== $id && strlen( $id ) <= 11 ) ? $id : '',
		'country'    => preg_match( '/^[a-z]{2}$/', $country ) ? $country : 'us',
		'show'       => array_values( $show ),
		'reviews'    => max( 0, min( 10, (int) $a['reviews'] ) ),
		'min_rating' => max( 1, min( 5, (int) $a['min_rating'] ) ),
		'theme'      => $theme,
	);
}

/**
 * A Google Play card left from version 1.0.x: [sextanta_app play="…"], or a block or shortcode with store="play".
 * Google Play is no longer supported, so such a card shows nothing to visitors.
 *
 * @param mixed $atts Raw shortcode or block attributes.
 * @return bool
 */
function sextanta_app_card_is_play( $atts ) {
	$raw   = is_array( $atts ) ? $atts : array();
	$store = isset( $raw['store'] ) ? (string) $raw['store'] : '';
	return 'play' === $store || ( '' === $store && ! empty( $raw['play'] ) && empty( $raw['id'] ) );
}

/**
 * Link to the Sextanta widget, for Google Play apps: opens in a new tab. Only in the admin, the block editor and the
 * note that only editors see.
 *
 * @return string HTML.
 */
function sextanta_app_card_widget_link() {
	return '<a href="' . esc_url( SEXTANTA_APP_CARD_WIDGET_URL ) . '" target="_blank" rel="noopener">' . esc_html__( 'Sextanta widget', 'sextanta-app-card' )
		. '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'sextanta-app-card' ) . '</span></a>';
}

/**
 * GET a JSON document from Apple.
 *
 * @param string $url Address.
 * @return array<string, mixed>|null Decoded body or null.
 */
function sextanta_app_card_get_json( $url ) {
	$res = wp_remote_get(
		$url,
		array(
			'timeout' => 8,
			'headers' => array( 'Accept' => 'application/json' ),
		)
	);
	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return null;
	}
	$data = json_decode( wp_remote_retrieve_body( $res ), true );
	return is_array( $data ) ? $data : null;
}

/**
 * Apple's locale for the app texts (name, What's New) in a storefront: its main language, for example uk_ua for Ukraine.
 * Apple falls back to the app's primary language when the app has no such localization. Empty: Apple's default.
 *
 * @param string $country Two-letter storefront.
 * @return string Locale such as uk_ua, or ''.
 */
function sextanta_app_card_lang( $country ) {
	$main = array(
		'de' => 'de', 'at' => 'de', 'ch' => 'de', 'fr' => 'fr', 'be' => 'fr', 'lu' => 'fr', 'es' => 'es', 'mx' => 'es', 'ar' => 'es',
		'cl' => 'es', 'co' => 'es', 'pe' => 'es', 'bo' => 'es', 'cr' => 'es', 'do' => 'es', 'ec' => 'es', 'sv' => 'es', 'gt' => 'es',
		'hn' => 'es', 'ni' => 'es', 'pa' => 'es', 'py' => 'es', 'uy' => 'es', 've' => 'es', 'it' => 'it', 'nl' => 'nl', 'pl' => 'pl',
		'cz' => 'cs', 'tr' => 'tr', 'br' => 'pt', 'pt' => 'pt', 'ao' => 'pt', 'mz' => 'pt', 'jp' => 'ja', 'kr' => 'ko', 'ua' => 'uk',
		'ru' => 'ru', 'kz' => 'ru', 'by' => 'ru', 'kg' => 'ru', 'uz' => 'uz', 'ge' => 'ka', 'md' => 'ro', 'ro' => 'ro', 'hu' => 'hu',
		'sk' => 'sk', 'si' => 'sl', 'bg' => 'bg', 'hr' => 'hr', 'rs' => 'sr', 'lt' => 'lt', 'lv' => 'lv', 'ee' => 'et', 'gr' => 'el',
		'cy' => 'el', 'se' => 'sv', 'no' => 'nb', 'dk' => 'da', 'fi' => 'fi', 'is' => 'is', 'il' => 'he', 'sa' => 'ar', 'eg' => 'ar',
		'hk' => 'zh', 'tw' => 'zh', 'mo' => 'zh', 'cn' => 'zh', 'id' => 'id', 'th' => 'th', 'vn' => 'vi',
	);
	return isset( $main[ $country ] ) ? $main[ $country ] . '_' . $country : '';
}

/**
 * App data from Apple's iTunes Lookup API and the App Store reviews RSS feed, cached for 6 hours.
 *
 * @param string $id      App Store app ID.
 * @param string $country Two-letter storefront.
 * @return array<string, mixed>|null Null when Apple could not be reached; array with 'card' => null when the app is not sold there.
 */
function sextanta_app_card_data( $id, $country ) {
	$key  = 'sextanta_app2_' . $id . '_' . $country;
	$hit  = get_transient( $key );
	if ( is_array( $hit ) ) {
		return $hit;
	}
	if ( get_transient( $key . '_err' ) ) {
		return null;
	}
	$lang   = sextanta_app_card_lang( $country );
	$lookup = sextanta_app_card_get_json( 'https://itunes.apple.com/lookup?id=' . rawurlencode( $id ) . '&country=' . rawurlencode( $country ) . '&entity=software' . ( $lang ? '&lang=' . $lang : '' ) );
	if ( null === $lookup ) {
		set_transient( $key . '_err', 1, SEXTANTA_APP_CARD_ERR_TTL );
		return null;
	}
	$card = null;
	foreach ( (array) ( $lookup['results'] ?? array() ) as $r ) {
		if ( isset( $r['trackId'] ) && (string) $r['trackId'] === $id ) {
			$avg  = (float) ( $r['averageUserRating'] ?? 0 );
			$icon = (string) ( $r['artworkUrl100'] ?? '' );
			$card = array(
				'name'      => (string) ( $r['trackName'] ?? '' ),
				'developer' => (string) ( $r['sellerName'] ?? ( $r['artistName'] ?? '' ) ),
				'icon'      => preg_replace( '#/\d+x\d+bb\.#', '/160x160bb.', $icon ),
				'url'       => preg_replace( '/[?&]uo=\d+$/', '', (string) ( $r['trackViewUrl'] ?? '' ) ),
				'rating'    => $avg >= 1 ? $avg : null,
				'ratings'   => (int) ( $r['userRatingCount'] ?? 0 ),
				'version'   => (string) ( $r['version'] ?? '' ),
				'released'  => (string) ( $r['currentVersionReleaseDate'] ?? '' ),
				'notes'     => (string) ( $r['releaseNotes'] ?? '' ),
			);
			break;
		}
	}
	$reviews = array();
	$rss     = null;
	if ( $card ) {
		$rss     = sextanta_app_card_get_json( 'https://itunes.apple.com/' . rawurlencode( $country ) . '/rss/customerreviews/page=1/id=' . rawurlencode( $id ) . '/sortby=mostrecent/json' );
		$entries = $rss['feed']['entry'] ?? array();
		if ( isset( $entries['im:rating'] ) ) {
			$entries = array( $entries );
		}
		foreach ( (array) $entries as $e ) {
			$rating = (int) ( $e['im:rating']['label'] ?? 0 );
			if ( $rating < 1 || $rating > 5 ) {
				continue;
			}
			$reviews[] = array(
				'rating' => $rating,
				'title'  => (string) ( $e['title']['label'] ?? '' ),
				'body'   => (string) ( $e['content']['label'] ?? '' ),
				'author' => (string) ( $e['author']['name']['label'] ?? '' ),
				'date'   => (string) ( $e['updated']['label'] ?? '' ),
			);
			if ( count( $reviews ) >= 10 ) {
				break;
			}
		}
	}
	$data = array(
		'card'    => $card,
		'reviews' => $reviews,
	);
	// The reviews feed failed while the card loaded: show the card without reviews, but try the feed again soon.
	set_transient( $key, $data, ( $card && null === $rss ) ? SEXTANTA_APP_CARD_ERR_TTL : SEXTANTA_APP_CARD_TTL );
	return $data;
}

/**
 * Five stars with a partial fill.
 *
 * @param float $value Rating 0–5.
 * @return string HTML.
 */
function sextanta_app_card_stars( $value ) {
	$pct = max( 0, min( 5, (float) $value ) ) / 5 * 100;
	return '<span class="sxac-stars" aria-hidden="true">★★★★★<i style="width:' . esc_attr( round( $pct, 1 ) ) . '%">★★★★★</i></span>';
}

/**
 * Render the card.
 *
 * @param array<string, mixed> $atts Shortcode or block attributes.
 * @return string HTML.
 */
function sextanta_app_card_render( $atts ) {
	if ( sextanta_app_card_is_play( $atts ) ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}
		wp_enqueue_style( 'sextanta-app-card' );
		return '<p class="sxac-note">' . esc_html__( 'Sextanta App Card: Google Play cards are no longer supported by this plugin, so visitors see nothing here.', 'sextanta-app-card' )
			. ' ' . esc_html__( 'For a Google Play app, use the free Sextanta widget on any website instead:', 'sextanta-app-card' ) . ' ' . sextanta_app_card_widget_link() . '</p>';
	}
	$a = sextanta_app_card_clean( $atts );
	if ( '' === $a['id'] ) {
		return current_user_can( 'edit_posts' ) ? '<p class="sxac-note">' . esc_html__( 'Sextanta App Card: add the App Store ID of your app, for example id="1234567890".', 'sextanta-app-card' ) . '</p>' : '';
	}
	wp_enqueue_style( 'sextanta-app-card' );
	$data = sextanta_app_card_data( $a['id'], $a['country'] );
	$cls  = 'sxac sxac-' . $a['theme'];
	if ( null === $data ) {
		return '<div class="' . esc_attr( $cls ) . '"><p class="sxac-err">' . esc_html__( "Couldn't load App Store data. Try again later.", 'sextanta-app-card' ) . '</p></div>';
	}
	$c = $data['card'];
	if ( ! $c ) {
		return '<div class="' . esc_attr( $cls ) . '"><p class="sxac-err">' . esc_html__( "This app isn't available in this country's App Store.", 'sextanta-app-card' ) . '</p></div>';
	}
	$show = array_flip( $a['show'] );
	$date = function ( $s ) {
		$t = strtotime( (string) $s );
		return $t ? date_i18n( get_option( 'date_format' ), $t ) : '';
	};

	$out  = '<div class="' . esc_attr( $cls ) . '">';
	$out .= '<div class="sxac-head">';
	if ( $c['icon'] ) {
		$out .= '<img class="sxac-icon" src="' . esc_url( $c['icon'] ) . '" alt="" width="72" height="72" loading="lazy" decoding="async">';
	}
	$out .= '<div><p class="sxac-name">' . esc_html( $c['name'] ) . '</p><p class="sxac-dev">' . esc_html( $c['developer'] ) . '</p></div></div>';

	if ( isset( $show['rating'] ) ) {
		$out .= '<div class="sxac-rate">';
		if ( $c['rating'] ) {
			/* translators: %s: number of ratings. */
			$count = sprintf( esc_html__( 'Ratings: %s', 'sextanta-app-card' ), esc_html( number_format_i18n( $c['ratings'] ) ) );
			$out  .= '<b>' . esc_html( number_format_i18n( $c['rating'], 1 ) ) . '</b>' . sextanta_app_card_stars( $c['rating'] ) . '<span>' . $count . '</span>';
		} else {
			$out .= '<span>' . esc_html__( 'No ratings yet', 'sextanta-app-card' ) . '</span>';
		}
		$out .= '</div>';
	}

	// Version line only with "version"; "notes" alone shows What's New without it.
	if ( isset( $show['version'] ) || ( isset( $show['notes'] ) && $c['notes'] ) ) {
		$meta = array();
		if ( isset( $show['version'] ) && $c['version'] ) {
			/* translators: %s: version number. */
			$meta[] = sprintf( __( 'Version %s', 'sextanta-app-card' ), $c['version'] );
		}
		if ( isset( $show['version'] ) && $c['released'] ) {
			/* translators: %s: date. */
			$meta[] = sprintf( __( 'Updated %s', 'sextanta-app-card' ), $date( $c['released'] ) );
		}
		$out .= '<div class="sxac-sec">';
		if ( isset( $show['notes'] ) && $c['notes'] ) {
			$out .= '<h3>' . esc_html__( "What's New", 'sextanta-app-card' ) . '</h3>';
		}
		if ( $meta ) {
			$out .= '<p class="sxac-meta">' . esc_html( implode( ' · ', $meta ) ) . '</p>';
		}
		if ( isset( $show['notes'] ) && $c['notes'] ) {
			$out .= '<p class="sxac-notes">' . nl2br( esc_html( $c['notes'] ) ) . '</p>';
		}
		$out .= '</div>';
	}

	if ( isset( $show['reviews'] ) && $a['reviews'] > 0 ) {
		$picked = array();
		foreach ( $data['reviews'] as $r ) {
			if ( $r['rating'] >= $a['min_rating'] ) {
				$picked[] = $r;
			}
			if ( count( $picked ) >= $a['reviews'] ) {
				break;
			}
		}
		if ( $picked ) {
			$out .= '<div class="sxac-sec"><h3>' . esc_html__( 'Reviews', 'sextanta-app-card' ) . '</h3>';
			foreach ( $picked as $r ) {
				$body  = function_exists( 'mb_strlen' ) && mb_strlen( $r['body'] ) > 280 ? rtrim( mb_substr( $r['body'], 0, 277 ) ) . '…' : $r['body'];
				$out  .= '<div class="sxac-rev">';
				/* translators: %d: star rating from 1 to 5. */
				$out  .= '<span class="screen-reader-text">' . esc_html( sprintf( __( '%d out of 5 stars', 'sextanta-app-card' ), $r['rating'] ) ) . '</span>' . sextanta_app_card_stars( $r['rating'] );
				if ( $r['title'] ) {
					$out .= '<p class="sxac-t">' . esc_html( $r['title'] ) . '</p>';
				}
				$out .= '<p>' . esc_html( $body ) . '</p>';
				$out .= '<p class="sxac-a">' . esc_html( implode( ' · ', array_filter( array( $r['author'], $date( $r['date'] ) ) ) ) ) . '</p>';
				$out .= '</div>';
			}
			$out .= '</div>';
		}
	}

	if ( $c['url'] ) {
		$out .= '<a class="sxac-open" href="' . esc_url( $c['url'] ) . '" target="_blank" rel="noopener">' . sextanta_app_card_store_icon() . esc_html__( 'View on the App Store', 'sextanta-app-card' ) . '</a>';
	}
	// The credit link is opt-in (WordPress.org guideline 10): off until the site owner says yes in the notice or in Settings.
	if ( get_option( 'sextanta_app_card_credit' ) ) {
		$out .= '<a class="sxac-by" href="' . esc_url( 'https://sextanta.com/?ref=wordpress' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Made with Sextanta', 'sextanta-app-card' ) . '</a>';
	}
	$out .= '</div>';
	return $out;
}

/**
 * App Store mark for the "View on the App Store" button (shape from Simple Icons, CC0).
 *
 * @return string Inline SVG, hidden from screen readers (the button text says the store).
 */
function sextanta_app_card_store_icon() {
	$d = 'M8.8086 14.9194l6.1107-11.0368c.0837-.1513.1682-.302.2437-.4584.0685-.142.1267-.2854.1646-.4403.0803-.3259.0588-.6656-.066-.9767-.1238-.3095-.3417-.5678-.6201-.7355a1.4175 1.4175 0 0 0-.921-.1924c-.3207.043-.6135.1935-.8443.4288-.1094.1118-.1996.2361-.2832.369-.092.1463-.175.2979-.259.4492l-.3864.6979-.3865-.6979c-.0837-.1515-.1667-.303-.2587-.4492-.0837-.1329-.1739-.2572-.2835-.369-.2305-.2353-.5233-.3857-.844-.429a1.4181 1.4181 0 0 0-.921.1926c-.2784.1677-.4964.426-.6203.7355-.1246.311-.1461.6508-.066.9767.038.155.0962.2984.1648.4403.0753.1564.1598.307.2437.4584l1.248 2.2543-4.8625 8.7825H2.0295c-.1676 0-.3351-.0007-.5026.0092-.1522.009-.3004.0284-.448.0714-.3108.0906-.5822.2798-.7783.548-.195.2665-.3006.5929-.3006.9279 0 .3352.1057.6612.3006.9277.196.2683.4675.4575.7782.548.1477.043.296.0623.4481.0715.1675.01.335.009.5026.009h13.0974c.0171-.0357.059-.1294.1-.2697.415-1.4151-.6156-2.843-2.0347-2.843zM3.113 18.5418l-.7922 1.5008c-.0818.1553-.1644.31-.2384.4705-.067.1458-.124.293-.1611.452-.0785.3346-.0576.6834.0645 1.0029.1212.3175.3346.583.607.7549.2727.172.5891.2416.9013.1975.3139-.044.6005-.1986.8263-.4402.1072-.1148.1954-.2424.2772-.3787.0902-.1503.1714-.3059.2535-.4612L6 19.4636c-.0896-.149-.9473-1.4704-2.887-.9218m20.5861-3.0056a1.4707 1.4707 0 0 0-.779-.5407c-.1476-.0425-.2961-.0616-.4483-.0705-.1678-.0099-.3352-.0091-.503-.0091H18.648l-4.3891-7.817c-.6655.7005-.9632 1.485-1.0773 2.1976-.1655 1.0333.0367 2.0934.546 3.0004l5.2741 9.3933c.084.1494.167.299.2591.4435.0837.131.1739.2537.2836.364.231.2323.5238.3809.8449.4232.3192.0424.643-.0244.9217-.1899.2784-.1653.4968-.4204.621-.7257.1246-.3072.146-.6425.0658-.9641-.0381-.1529-.0962-.2945-.165-.4346-.0753-.1543-.1598-.303-.2438-.4524l-1.216-2.1662h1.596c.1677 0 .3351.0009.5029-.009.1522-.009.3007-.028.4483-.0705a1.4707 1.4707 0 0 0 .779-.5407A1.5386 1.5386 0 0 0 24 16.452a1.539 1.539 0 0 0-.3009-.9158Z';
	return '<svg class="sxac-si" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path fill="currentColor" d="' . $d . '"/></svg>';
}

add_action(
	'init',
	function () {
		wp_register_style( 'sextanta-app-card', plugins_url( 'style.css', __FILE__ ), array(), SEXTANTA_APP_CARD_VERSION );
		add_shortcode(
			'sextanta_app',
			function ( $atts ) {
				// A plain wrapper, like the block's: block themes stretch and centre direct children of the content, and the card keeps its own width inside.
				$card = sextanta_app_card_render( $atts );
				return '' === $card ? '' : '<div class="sxac-wrap">' . $card . '</div>';
			}
		);
		register_block_type(
			__DIR__ . '/block',
			array(
				'render_callback' => function ( $attributes ) {
					// Attributes the editor didn't set come from the site's display settings. "store" and "play" are only read
					// to recognise a Google Play block saved by 1.0.x (see sextanta_app_card_is_play()).
					$map  = array( 'store' => 'store', 'appId' => 'id', 'play' => 'play', 'country' => 'country', 'show' => 'show', 'reviews' => 'reviews', 'minRating' => 'min_rating', 'theme' => 'theme' );
					$atts = array();
					foreach ( $map as $from => $to ) {
						if ( isset( $attributes[ $from ] ) && '' !== $attributes[ $from ] ) {
							$atts[ $to ] = 'show' === $from ? implode( ',', (array) $attributes[ $from ] ) : $attributes[ $from ];
						}
					}
					return '<div ' . get_block_wrapper_attributes() . '>' . sextanta_app_card_render( $atts ) . '</div>';
				},
			)
		);
	}
);

// The editor shows the site's defaults in empty block settings, and gets the App Store search, the countries and the
// address of the Sextanta widget for the Google Play option.
add_action(
	'enqueue_block_editor_assets',
	function () {
		$d = sextanta_app_card_display();
		wp_add_inline_script(
			generate_block_asset_handle( 'sextanta/app-card', 'editorScript' ),
			'window.sextantaAppCardDefaults = ' . wp_json_encode(
				array(
					'appId'     => $d['id'],
					'country'   => $d['country'],
					'show'      => array_values( (array) $d['show'] ),
					'reviews'   => (int) $d['reviews'],
					'minRating' => (int) $d['min_rating'],
					'theme'     => $d['theme'],
					'widget'    => SEXTANTA_APP_CARD_WIDGET_URL,
				) + sextanta_app_card_search_config()
			) . ';',
			'before'
		);
	}
);

// Settings → Sextanta App Card: display settings (defaults for every card) and additional settings (the credit link).
add_action(
	'admin_init',
	function () {
		register_setting(
			'sextanta_app_card',
			'sextanta_app_card_display',
			array(
				'type'              => 'array',
				'default'           => sextanta_app_card_builtin(),
				'sanitize_callback' => 'sextanta_app_card_sanitize_display',
			)
		);
		register_setting(
			'sextanta_app_card',
			'sextanta_app_card_credit',
			array(
				'type'              => 'boolean',
				'default'           => false,
				'sanitize_callback' => function ( $v ) {
					// Saving the settings answers the credit question too: the notice stops showing.
					update_option( 'sextanta_app_card_credit_asked', 1 );
					return rest_sanitize_boolean( $v );
				},
			)
		);

		$page = 'sextanta-app-card';
		add_settings_section(
			'sxac_display',
			__( 'Display settings', 'sextanta-app-card' ),
			function () {
				echo '<p>' . esc_html__( 'Defaults for every card on the site. A block or a shortcode can change any of them for one card.', 'sextanta-app-card' ) . '</p>';
			},
			$page
		);
		$d     = sextanta_app_card_display();
		$name  = 'sextanta_app_card_display';
		$field = function ( $key, $label, $render ) use ( $page ) {
			// The checkboxes are a group: no single control for the row label.
			add_settings_field( 'sxac_' . $key, $label, $render, $page, 'sxac_display', 'show' === $key ? array() : array( 'label_for' => 'sxac_' . $key ) );
		};
		$field(
			'find',
			__( 'App', 'sextanta-app-card' ),
			function () use ( $d, $name ) {
				// The search needs JavaScript (admin.js): without it the row is just the ID field.
				echo '<div class="sxac-find" hidden>';
				echo '<input type="search" id="sxac_find" class="regular-text" autocomplete="off" aria-controls="sxac_found" placeholder="' . esc_attr__( 'Name of your app', 'sextanta-app-card' ) . '">';
				echo '<p class="description">' . esc_html__( 'Type the name and choose your app. The search uses the country below.', 'sextanta-app-card' ) . '</p>';
				echo '<div id="sxac_found" class="sxac-found" aria-live="polite"></div>';
				echo '</div>';
				echo '<div id="sxac_picked" class="sxac-picked" hidden></div>';
				echo '<p class="sxac-idrow"><label for="sxac_id">' . esc_html__( 'App Store ID', 'sextanta-app-card' ) . '</label><br>';
				printf( '<input type="text" id="sxac_id" name="%s[id]" value="%s" class="regular-text" inputmode="numeric" placeholder="1234567890"></p>', esc_attr( $name ), esc_attr( $d['id'] ) );
				echo '<p class="description">' . esc_html__( 'Filled in when you choose an app, or paste the number after "id" in the App Store link. Used when a block or shortcode has no ID of its own.', 'sextanta-app-card' ) . '</p>';
			}
		);
		$field(
			'country',
			__( 'Country', 'sextanta-app-card' ),
			function () use ( $d, $name ) {
				$list = sextanta_app_card_countries();
				if ( ! isset( $list[ $d['country'] ] ) ) {
					$list = array( $d['country'] => strtoupper( $d['country'] ) ) + $list;
				}
				printf( '<select id="sxac_country" name="%s[country]">', esc_attr( $name ) );
				foreach ( $list as $code => $label ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $code ), selected( $d['country'], $code, false ), esc_html( $label ) );
				}
				echo '</select>';
				echo '<p class="description">' . esc_html__( 'The country whose store the card reads its rating and reviews from.', 'sextanta-app-card' ) . '</p>';
			}
		);
		$field(
			'show',
			__( 'What to show', 'sextanta-app-card' ),
			function () use ( $d, $name ) {
				$parts = array(
					'rating'  => __( 'Rating', 'sextanta-app-card' ),
					'version' => __( 'Version', 'sextanta-app-card' ),
					'notes'   => __( "What's New", 'sextanta-app-card' ),
					'reviews' => __( 'Reviews', 'sextanta-app-card' ),
				);
				echo '<fieldset id="sxac_show"><legend class="screen-reader-text">' . esc_html__( 'What to show', 'sextanta-app-card' ) . '</legend>';
				foreach ( $parts as $k => $label ) {
					printf( '<label><input type="checkbox" name="%s[show][]" value="%s" %s> %s</label><br>', esc_attr( $name ), esc_attr( $k ), checked( in_array( $k, (array) $d['show'], true ), true, false ), esc_html( $label ) );
				}
				echo '<input type="hidden" name="' . esc_attr( $name ) . '[show][]" value="">';
				echo '</fieldset>';
			}
		);
		$field(
			'reviews',
			__( 'Reviews to show', 'sextanta-app-card' ),
			function () use ( $d, $name ) {
				printf( '<input type="number" id="sxac_reviews" name="%s[reviews]" value="%d" min="0" max="10" class="small-text">', esc_attr( $name ), (int) $d['reviews'] );
			}
		);
		$field(
			'min_rating',
			__( 'Lowest star rating of a review', 'sextanta-app-card' ),
			function () use ( $d, $name ) {
				printf( '<select id="sxac_min_rating" name="%s[min_rating]">', esc_attr( $name ) );
				for ( $i = 1; $i <= 5; $i++ ) {
					printf( '<option value="%d" %s>%s</option>', (int) $i, selected( (int) $d['min_rating'], $i, false ), esc_html( str_repeat( '★', $i ) ) );
				}
				echo '</select>';
			}
		);
		$field(
			'theme',
			__( 'Colours', 'sextanta-app-card' ),
			function () use ( $d, $name ) {
				$opts = array(
					'auto'  => __( 'Follow the system', 'sextanta-app-card' ),
					'light' => __( 'Light', 'sextanta-app-card' ),
					'dark'  => __( 'Dark', 'sextanta-app-card' ),
				);
				printf( '<select id="sxac_theme" name="%s[theme]">', esc_attr( $name ) );
				foreach ( $opts as $k => $label ) {
					printf( '<option value="%s" %s>%s</option>', esc_attr( $k ), selected( $d['theme'], $k, false ), esc_html( $label ) );
				}
				echo '</select>';
			}
		);

		add_settings_section( 'sxac_more', __( 'Additional settings', 'sextanta-app-card' ), '__return_false', $page );
		add_settings_field(
			'sxac_credit',
			__( 'Credit link', 'sextanta-app-card' ),
			function () {
				printf( '<label><input type="checkbox" id="sxac_credit" name="sextanta_app_card_credit" value="1" %s> %s</label>', checked( (bool) get_option( 'sextanta_app_card_credit' ), true, false ), esc_html__( 'Show a small "Made with Sextanta" link under the card', 'sextanta-app-card' ) );
			},
			$page,
			'sxac_more',
			array( 'label_for' => 'sxac_credit' )
		);
	}
);

/**
 * Sanitize the display settings.
 *
 * @param mixed $input Submitted values.
 * @return array<string, mixed>
 */
function sextanta_app_card_sanitize_display( $input ) {
	$in         = is_array( $input ) ? $input : array();
	$in['show'] = implode( ',', array_filter( (array) ( $in['show'] ?? array() ) ) );
	return sextanta_app_card_clean( array_merge( sextanta_app_card_defaults(), $in ) );
}

/**
 * Search the App Store for the settings page and the block: by name, or one app by ID (to show the chosen app).
 * Runs on the site's server through Apple's public iTunes Search API, so the admin's browser talks only to WordPress.
 */
function sextanta_app_card_ajax_search() {
	check_ajax_referer( 'sextanta_app_card_search' );
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( null, 403 );
	}
	$country = isset( $_POST['country'] ) ? strtolower( sanitize_key( wp_unslash( $_POST['country'] ) ) ) : 'us';
	$country = preg_match( '/^[a-z]{2}$/', $country ) ? $country : 'us';
	$id      = isset( $_POST['id'] ) ? preg_replace( '/\D/', '', sanitize_text_field( wp_unslash( $_POST['id'] ) ) ) : '';
	$term    = isset( $_POST['term'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['term'] ) ) ) : '';
	if ( '' !== $id && strlen( $id ) <= 11 ) {
		$url = 'https://itunes.apple.com/lookup?id=' . rawurlencode( $id ) . '&country=' . rawurlencode( $country ) . '&entity=software';
	} elseif ( function_exists( 'mb_strlen' ) ? mb_strlen( $term ) >= 2 : strlen( $term ) >= 2 ) {
		$url = 'https://itunes.apple.com/search?term=' . rawurlencode( $term ) . '&country=' . rawurlencode( $country ) . '&entity=software&limit=8';
	} else {
		wp_send_json_success( array() );
	}
	$lang = sextanta_app_card_lang( $country );
	if ( $lang ) {
		$url .= '&lang=' . $lang;
	}
	$key = 'sextanta_app_s_' . md5( $url );
	$out = get_transient( $key );
	if ( ! is_array( $out ) ) {
		$data = sextanta_app_card_get_json( $url );
		if ( null === $data ) {
			wp_send_json_error( null, 502 );
		}
		$out = array();
		foreach ( (array) ( $data['results'] ?? array() ) as $r ) {
			if ( empty( $r['trackId'] ) || ( isset( $r['kind'] ) && 'software' !== $r['kind'] ) ) {
				continue;
			}
			$out[] = array(
				'id'        => (string) $r['trackId'],
				'name'      => (string) ( $r['trackName'] ?? '' ),
				'developer' => (string) ( $r['sellerName'] ?? ( $r['artistName'] ?? '' ) ),
				'icon'      => esc_url_raw( (string) ( $r['artworkUrl60'] ?? '' ) ),
			);
		}
		set_transient( $key, $out, HOUR_IN_SECONDS );
	}
	wp_send_json_success( $out );
}
add_action( 'wp_ajax_sextanta_app_card_search', 'sextanta_app_card_ajax_search' );

/**
 * The card for the settings preview; without an app, a hint instead of the shortcode message.
 *
 * @param array<string, mixed> $atts Attributes.
 * @return string HTML.
 */
function sextanta_app_card_preview_html( $atts ) {
	$a = sextanta_app_card_clean( $atts );
	if ( '' === $a['id'] ) {
		return '<p class="sxac-empty">' . esc_html__( 'Choose your app to see the card.', 'sextanta-app-card' ) . '</p>';
	}
	return sextanta_app_card_render( $atts );
}

/** Preview on the settings page: the card with the values in the form, before they are saved. */
function sextanta_app_card_ajax_preview() {
	check_ajax_referer( 'sextanta_app_card_search' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( null, 403 );
	}
	$in = isset( $_POST['sextanta_app_card_display'] ) && is_array( $_POST['sextanta_app_card_display'] )
		? map_deep( wp_unslash( $_POST['sextanta_app_card_display'] ), 'sanitize_text_field' )
		: array();
	$in['show'] = implode( ',', array_filter( (array) ( $in['show'] ?? array() ) ) );
	$credit     = ! empty( $_POST['sextanta_app_card_credit'] );
	// The credit checkbox as it is in the form, not as saved.
	$filter = function () use ( $credit ) {
		return $credit ? 1 : 0;
	};
	add_filter( 'pre_option_sextanta_app_card_credit', $filter );
	$html = sextanta_app_card_preview_html( array_merge( sextanta_app_card_defaults(), $in ) );
	remove_filter( 'pre_option_sextanta_app_card_credit', $filter );
	wp_send_json_success( $html );
}
add_action( 'wp_ajax_sextanta_app_card_preview', 'sextanta_app_card_ajax_preview' );

/**
 * What the search needs in the browser: the address, a nonce and the countries.
 *
 * @return array<string, mixed>
 */
function sextanta_app_card_search_config() {
	$countries = array();
	foreach ( sextanta_app_card_countries() as $code => $label ) {
		$countries[] = array( $code, $label );
	}
	return array(
		'ajax'      => admin_url( 'admin-ajax.php' ),
		'nonce'     => wp_create_nonce( 'sextanta_app_card_search' ),
		'countries' => $countries,
	);
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'settings_page_sextanta-app-card' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'sextanta-app-card-admin', plugins_url( 'admin.css', __FILE__ ), array(), SEXTANTA_APP_CARD_VERSION );
		wp_enqueue_style( 'sextanta-app-card' );
		wp_enqueue_script( 'sextanta-app-card-admin', plugins_url( 'admin.js', __FILE__ ), array(), SEXTANTA_APP_CARD_VERSION, true );
		$cfg = sextanta_app_card_search_config();
		unset( $cfg['countries'] );
		$cfg['text'] = array(
			'searching' => __( 'Searching…', 'sextanta-app-card' ),
			'none'      => __( 'Nothing found. Check the name or the country.', 'sextanta-app-card' ),
			'error'     => __( "Couldn't reach the App Store. Try again or paste the ID.", 'sextanta-app-card' ),
			'change'    => __( 'Change', 'sextanta-app-card' ),
		);
		wp_add_inline_script( 'sextanta-app-card-admin', 'window.sextantaAppCardAdmin = ' . wp_json_encode( $cfg ) . ';', 'before' );
	}
);

add_action(
	'admin_menu',
	function () {
		add_options_page(
			__( 'Sextanta App Card', 'sextanta-app-card' ),
			__( 'Sextanta App Card', 'sextanta-app-card' ),
			'manage_options',
			'sextanta-app-card',
			'sextanta_app_card_settings_page'
		);
	}
);

/** Settings page. */
function sextanta_app_card_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Sextanta App Card', 'sextanta-app-card' ); ?></h1>
		<div class="sxac-layout">
			<form method="post" action="options.php" id="sxac_form">
				<?php
				settings_fields( 'sextanta_app_card' );
				do_settings_sections( 'sextanta-app-card' );
				submit_button();
				// One line under the form (owner 19.12): the plugin is App Store only; a Google Play app goes to the Sextanta widget.
				echo '<p class="description">' . esc_html__( 'This plugin shows App Store apps only. For a Google Play app, use the free Sextanta widget on any website instead:', 'sextanta-app-card' ) . ' ' . wp_kses_post( sextanta_app_card_widget_link() ) . '</p>';
				?>
			</form>
			<?php // Live preview, rendered with the saved settings first; admin.js asks sextanta_app_card_ajax_preview() to render the card with the values in the form, saved or not. ?>
			<aside class="sxac-preview" aria-labelledby="sxac_preview_h">
				<h2 id="sxac_preview_h"><?php esc_html_e( 'Preview', 'sextanta-app-card' ); ?></h2>
				<p class="description"><?php esc_html_e( 'How the card looks with these settings. Click "Save Changes" to use them on the site.', 'sextanta-app-card' ); ?></p>
				<div id="sxac_preview"><?php echo sextanta_app_card_preview_html( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></div>
				<?php // Sextanta itself, only here on the plugin's own settings page (no notices, nothing on the public site). ?>
				<div class="sxac-promo">
					<p class="sxac-promo-t">
						<?php
						/* translators: %s: app name, or "your app" until an app is chosen. */
						printf( esc_html__( 'Help more people find %s in the App Store', 'sextanta-app-card' ), '<span id="sxac_promo_app">' . esc_html__( 'your app', 'sextanta-app-card' ) . '</span>' );
						?>
					</p>
					<p><?php esc_html_e( 'Sextanta for Mac shows which searches find your app and which ones your competitors take, and suggests what to change in the name, subtitle and keywords. Free plan, and Pro free for 3 days without a card.', 'sextanta-app-card' ); ?></p>
					<a class="sxac-promo-b" href="<?php echo esc_url( 'https://sextanta.com/?ref=wordpress-settings' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Sextanta for Mac', 'sextanta-app-card' ); ?></a>
				</div>
			</aside>
		</div>
		<h2><?php esc_html_e( 'How to add a card', 'sextanta-app-card' ); ?></h2>
		<p><?php esc_html_e( 'Use the "Sextanta App Card" block or the shortcode. With the settings above, the shortcode needs nothing else:', 'sextanta-app-card' ); ?></p>
		<p><code>[sextanta_app]</code></p>
		<p><?php esc_html_e( 'Any setting can be changed for one card, for example another app or the dark theme:', 'sextanta-app-card' ); ?></p>
		<p><code>[sextanta_app id="1234567890" country="gb" show="rating,reviews" reviews="5" min_rating="5" theme="dark"]</code></p>
		<p><?php esc_html_e( "Data comes from Apple's public iTunes Lookup API and the App Store reviews feed and is cached for 6 hours.", 'sextanta-app-card' ); ?></p>
	</div>
	<?php
}

// One question after activation: the credit link is shown only if the site owner says yes (WordPress.org guideline 10).
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) || get_option( 'sextanta_app_card_credit_asked' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && ! in_array( $screen->id, array( 'plugins', 'settings_page_sextanta-app-card' ), true ) ) {
			return;
		}
		$url = function ( $answer ) {
			return wp_nonce_url( admin_url( 'admin-post.php?action=sextanta_app_card_credit&answer=' . $answer ), 'sextanta_app_card_credit' );
		};
		echo '<div class="notice notice-info"><p>' . esc_html__( 'Sextanta App Card: show a small "Made with Sextanta" link under your App Store cards? It helps other developers find the free card. You can change this any time in Settings → Sextanta App Card.', 'sextanta-app-card' ) . '</p><p>';
		echo '<a class="button button-primary" href="' . esc_url( $url( 'yes' ) ) . '">' . esc_html__( 'Yes, show the link', 'sextanta-app-card' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( $url( 'no' ) ) . '">' . esc_html__( 'No, thanks', 'sextanta-app-card' ) . '</a>';
		echo '</p></div>';
	}
);

add_action(
	'admin_post_sextanta_app_card_credit',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to change this setting.', 'sextanta-app-card' ) );
		}
		check_admin_referer( 'sextanta_app_card_credit' );
		$answer = isset( $_GET['answer'] ) ? sanitize_key( wp_unslash( $_GET['answer'] ) ) : 'no';
		update_option( 'sextanta_app_card_credit', 'yes' === $answer );
		update_option( 'sextanta_app_card_credit_asked', 1 );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'options-general.php?page=sextanta-app-card' ) );
		exit;
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=sextanta-app-card' ) ) . '">' . esc_html__( 'Settings', 'sextanta-app-card' ) . '</a>' );
		return $links;
	}
);
