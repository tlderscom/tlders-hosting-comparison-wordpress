<?php
namespace TLDers\HostingCompare;

use TLDers\Core\Format;
use TLDers\Hosting\Provider;

defined( 'ABSPATH' ) || exit;

/**
 * Builds side-by-side comparisons of TLDers Hosting Affiliates providers.
 */
final class Comparison {

	/**
	 * Row schema: key => [ label, kind, better ]. kind: price|days|bool|text|rating|list|percent. better: low|high|null.
	 */
	public static function rows(): array {
		return apply_filters(
			'tlders_compare_rows',
			array(
				'rating'           => array( __( 'Our rating', 'tlders-hosting-comparison' ), 'rating', 'high' ),
				'price_from'       => array( __( 'Starting price', 'tlders-hosting-comparison' ), 'price', 'low' ),
				'price_renewal'    => array( __( 'Renewal price', 'tlders-hosting-comparison' ), 'price', 'low' ),
				'money_back_days'  => array( __( 'Money-back guarantee', 'tlders-hosting-comparison' ), 'days', 'high' ),
				'uptime_guarantee' => array( __( 'Uptime guarantee', 'tlders-hosting-comparison' ), 'percent', 'high' ),
				'storage'          => array( __( 'Storage', 'tlders-hosting-comparison' ), 'text', null ),
				'free_domain'      => array( __( 'Free domain', 'tlders-hosting-comparison' ), 'bool', 'high' ),
				'free_ssl'         => array( __( 'Free SSL', 'tlders-hosting-comparison' ), 'bool', 'high' ),
				'free_migration'   => array( __( 'Free migration', 'tlders-hosting-comparison' ), 'bool', 'high' ),
				'types'            => array( __( 'Hosting types', 'tlders-hosting-comparison' ), 'list', null ),
				'support'          => array( __( 'Support', 'tlders-hosting-comparison' ), 'text', null ),
				'data_centers'     => array( __( 'Data centers', 'tlders-hosting-comparison' ), 'list', null ),
				'founded'          => array( __( 'Founded', 'tlders-hosting-comparison' ), 'text', null ),
				'headquarters'     => array( __( 'Headquarters', 'tlders-hosting-comparison' ), 'text', null ),
				'coupon'           => array( __( 'Coupon', 'tlders-hosting-comparison' ), 'text', null ),
			)
		);
	}

	/** Comparable numeric value, or null when not comparable. */
	private static function number( array $p, string $key, string $kind ): ?float {
		$v = $p[ $key ] ?? '';
		return match ( $kind ) {
			'price', 'days', 'rating' => '' === $v || null === $v ? null : (float) $v,
			'percent'                 => preg_match( '/(\d+(?:\.\d+)?)/', (string) $v, $m ) ? (float) $m[1] : null,
			'bool'                    => $v ? 1.0 : 0.0,
			default                   => null,
		};
	}

	/**
	 * For each row, the indexes of the provider(s) with the best value.
	 * Prices are only compared when every provider uses the same currency and billing period.
	 *
	 * @return array<string, int[]>
	 */
	public static function best( array $providers, array $row_keys ): array {
		$best = array();
		if ( count( $providers ) < 2 ) {
			return $best;
		}
		$rows      = self::rows();
		$same_unit = 1 === count( array_unique( array_map( static fn( $p ) => $p['currency'] . '/' . $p['billing'], $providers ) ) );
		foreach ( $row_keys as $key ) {
			[ , $kind, $better ] = $rows[ $key ];
			if ( ! $better || ( 'price' === $kind && ! $same_unit ) ) {
				continue;
			}
			$values = array();
			foreach ( $providers as $i => $p ) {
				$n = self::number( $p, $key, $kind );
				if ( null !== $n ) {
					$values[ $i ] = $n;
				}
			}
			if ( count( $values ) < 2 || count( array_unique( $values ) ) < 2 ) {
				continue; // Nothing to win when everyone ties or data is missing.
			}
			$target       = 'low' === $better ? min( $values ) : max( $values );
			$best[ $key ] = array_keys( array_filter( $values, static fn( $v ) => $v === $target ) );
		}
		return $best;
	}

	public static function cell( array $p, string $key, string $kind ): string {
		$v = $p[ $key ] ?? '';
		switch ( $kind ) {
			case 'rating':
				return Format::stars( $v );
			case 'price':
				return esc_html( Format::price( $v, $p['currency'], $p['billing'] ) );
			case 'days':
				/* translators: %d days */
				return '' === $v || 0 === (int) $v ? '—' : esc_html( sprintf( _n( '%d day', '%d days', (int) $v, 'tlders-hosting-comparison' ), (int) $v ) );
			case 'bool':
				return $v ? '<span class="tlders-yes" aria-label="' . esc_attr__( 'Yes', 'tlders-hosting-comparison' ) . '">✓</span>' : '<span class="tlders-no" aria-label="' . esc_attr__( 'No', 'tlders-hosting-comparison' ) . '">—</span>';
			case 'list':
				if ( 'types' === $key ) {
					$names = array();
					foreach ( (array) $v as $slug ) {
						$term    = get_term_by( 'slug', $slug, Provider::TAX_TYPE );
						$names[] = $term ? $term->name : $slug;
					}
					return esc_html( implode( ', ', $names ) ) ?: '—';
				}
				$items = is_array( $v ) ? $v : array_filter( array_map( 'trim', preg_split( '/\R/', (string) $v ) ) );
				return esc_html( implode( ', ', $items ) ) ?: '—';
			default:
				return '' === (string) $v ? '—' : esc_html( (string) $v );
		}
	}

	/**
	 * @param array[]  $providers Provider::get() arrays.
	 * @param string[] $row_keys  Rows to show.
	 */
	public static function table( array $providers, array $row_keys, bool $highlight, string $cta ): string {
		$rows = self::rows();
		$row_keys = array_values( array_filter( $row_keys, static fn( $k ) => isset( $rows[ $k ] ) ) );
		// Drop rows where nobody has data.
		$row_keys = array_values( array_filter( $row_keys, static fn( $k ) => 'bool' === $rows[ $k ][1] || array_filter( $providers, static fn( $p ) => ! empty( $p[ $k ] ) ) ) );
		$best     = $highlight ? self::best( $providers, $row_keys ) : array();

		$html  = '<div class="tlders-cmp__scroll"><table class="tlders-table tlders-cmp" style="--tlders-cmp-cols:' . count( $providers ) . '"><thead><tr><td></td>';
		foreach ( $providers as $p ) {
			$logo  = $p['logo'] ? '<img src="' . esc_url( $p['logo'] ) . '" alt="" class="tlders-cmp__logo" loading="lazy">' : '';
			$html .= '<th scope="col">' . $logo . '<a href="' . esc_url( $p['url'] ) . '">' . esc_html( $p['name'] ) . '</a></th>';
		}
		$html .= '</tr></thead><tbody>';
		foreach ( $row_keys as $key ) {
			[ $label, $kind ] = $rows[ $key ];
			$html .= '<tr><th scope="row">' . esc_html( $label ) . '</th>';
			foreach ( $providers as $i => $p ) {
				$win   = isset( $best[ $key ] ) && in_array( $i, $best[ $key ], true );
				$html .= '<td' . ( $win ? ' class="is-best"' : '' ) . '>' . self::cell( $p, $key, $kind ) . ( $win ? ' <span class="tlders-cmp__best">' . esc_html__( 'Best', 'tlders-hosting-comparison' ) . '</span>' : '' ) . '</td>';
			}
			$html .= '</tr>';
		}
		$html .= '<tr class="tlders-cmp__cta"><td></td>';
		foreach ( $providers as $p ) {
			$is_aff = '' !== (string) get_post_meta( $p['id'], Provider::META_PREFIX . 'affiliate_url', true );
			$html  .= '<td>' . ( $p['visit_url'] ? '<a class="tlders-btn" href="' . esc_url( $p['visit_url'] ) . '" target="_blank" rel="' . ( $is_aff ? 'sponsored nofollow noopener' : 'noopener' ) . '">' . esc_html( str_contains( $cta, '%s' ) ? sprintf( $cta, $p['name'] ) : $cta ) . '</a>' : '' ) . '</td>';
		}
		return $html . '</tr></tbody></table></div>';
	}

	/** Plain-language head-to-head verdict for two providers. */
	public static function verdict( array $a, array $b ): array {
		$lines = array();
		$same  = $a['currency'] === $b['currency'] && $a['billing'] === $b['billing'];
		/* translators: 1: host, 2: price difference */
		foreach ( array( 'price_from' => __( '%1$s is cheaper to start, by %2$s.', 'tlders-hosting-comparison' ), 'price_renewal' => __( '%1$s renews for less, by %2$s.', 'tlders-hosting-comparison' ) ) as $key => $text ) {
			if ( $same && '' !== $a[ $key ] && '' !== $b[ $key ] && (float) $a[ $key ] !== (float) $b[ $key ] ) {
				$cheap   = (float) $a[ $key ] < (float) $b[ $key ] ? $a : $b;
				$diff    = abs( (float) $a[ $key ] - (float) $b[ $key ] );
				$lines[] = sprintf( $text, $cheap['name'], Format::price( $diff, $a['currency'], $a['billing'] ) );
			}
		}
		if ( (int) $a['money_back_days'] !== (int) $b['money_back_days'] ) {
			$longer = (int) $a['money_back_days'] > (int) $b['money_back_days'] ? $a : $b;
			/* translators: 1: host, 2: days */
			$lines[] = sprintf( __( '%1$s gives you longer to ask for a refund (%2$d days).', 'tlders-hosting-comparison' ), $longer['name'], (int) $longer['money_back_days'] );
		}
		if ( '' !== $a['rating'] && '' !== $b['rating'] && (float) $a['rating'] !== (float) $b['rating'] ) {
			$top = (float) $a['rating'] > (float) $b['rating'] ? $a : $b;
			/* translators: 1: host, 2: rating */
			$lines[] = sprintf( __( '%1$s scores higher in our rating (%2$s/5).', 'tlders-hosting-comparison' ), $top['name'], number_format_i18n( (float) $top['rating'], 1 ) );
		}
		/* translators: %s: host */
		foreach ( array( 'free_domain' => __( 'Only %s includes a free domain.', 'tlders-hosting-comparison' ), 'free_migration' => __( 'Only %s includes free migration.', 'tlders-hosting-comparison' ) ) as $key => $text ) {
			if ( (bool) $a[ $key ] !== (bool) $b[ $key ] ) {
				$lines[] = sprintf( $text, $a[ $key ] ? $a['name'] : $b['name'] );
			}
		}
		return $lines;
	}
}
