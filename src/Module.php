<?php
namespace TLDers\HostingCompare;

use TLDers\Core\Features;
use TLDers\Core\Module as Base;
use TLDers\Hosting\Provider;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

final class Module extends Base {

	public function slug(): string {
		return 'compare';
	}

	public function name(): string {
		return 'TLDers Hosting Comparison';
	}

	public function version(): string {
		return '0.2.2';
	}

	public function description(): string {
		return __( 'Compare hosting providers and plans side by side.', 'tlders-hosting-comparison' );
	}

	public function shortcodes(): array {
		return array( 'tlders_compare', 'tlders_compare_tool', 'tlders_versus' );
	}

	protected function menu_title(): string {
		return __( 'Comparison', 'tlders-hosting-comparison' );
	}

	public function free_features(): array {
		return array(
			__( 'Comparison tables with the best value in each row highlighted', 'tlders-hosting-comparison' ),
			__( 'Interactive picker with shareable links', 'tlders-hosting-comparison' ),
			__( '"X vs Y" pages with an automatic verdict', 'tlders-hosting-comparison' ),
			__( 'Choice of rows, mobile layout, shortcodes and blocks', 'tlders-hosting-comparison' ),
		);
	}

	public function pro_features(): array {
		return array(
			'hostcompare.pages' => array( 'label' => __( 'Generated "X vs Y" pages', 'tlders-hosting-comparison' ), 'description' => __( 'Create a comparison page for every pair of chosen providers in one step, with SEO titles, and keep them up to date.', 'tlders-hosting-comparison' ) ),
			'hostcompare.rows' => array( 'label' => __( 'Custom comparison rows', 'tlders-hosting-comparison' ), 'description' => __( 'Define your own rows (yes/no, number or text); each one becomes a field on every hosting provider.', 'tlders-hosting-comparison' ) ),
			'hostcompare.report' => array( 'label' => __( 'Comparison report', 'tlders-hosting-comparison' ), 'description' => __( 'Which providers and pairs visitors compare most with the interactive picker.', 'tlders-hosting-comparison' ) ),
		);
	}

	public function settings_fields(): array {
		return array(
			'rows'      => array( 'type' => 'multicheck', 'label' => __( 'Rows to show', 'tlders-hosting-comparison' ), 'default' => array( 'rating', 'price_from', 'price_renewal', 'money_back_days', 'uptime_guarantee', 'storage', 'free_domain', 'free_ssl', 'free_migration', 'support', 'data_centers' ), 'options' => array_map( static fn( $r ) => $r[0], Comparison::rows() ) ),
			'highlight' => array( 'type' => 'checkbox', 'label' => __( 'Highlight the best value', 'tlders-hosting-comparison' ), 'default' => true, 'description' => __( 'Marks the lowest price, longest guarantee, highest rating… in each row.', 'tlders-hosting-comparison' ) ),
			'max'       => array( 'type' => 'number', 'label' => __( 'Providers per comparison', 'tlders-hosting-comparison' ), 'default' => 4, 'min' => 2 ),
			/* translators: %s: provider name */
			'cta_text'  => array( 'type' => 'text', 'label' => __( 'Button text', 'tlders-hosting-comparison' ), 'default' => __( 'Visit %s', 'tlders-hosting-comparison' ), 'description' => __( '%s is replaced with the provider name.', 'tlders-hosting-comparison' ) ),
			'rate_limit' => array( 'type' => 'number', 'label' => __( 'Tool requests per visitor per minute', 'tlders-hosting-comparison' ), 'default' => 30, 'min' => 1 ),
		);
	}

	public function init(): void {
		add_shortcode( 'tlders_compare', array( $this, 'shortcode_compare' ) );
		add_shortcode( 'tlders_compare_tool', array( $this, 'shortcode_tool' ) );
		add_shortcode( 'tlders_versus', array( $this, 'shortcode_versus' ) );
	}

	public function register_routes(): void {
		$this->public_route( '/compare', array( $this, 'rest_compare' ), array( 'hosts' => array( 'required' => true, 'type' => 'string' ) ) );
	}

	/** Resolve "slug,slug" or "12,7" to published providers (max N, no duplicates). */
	public function providers( string $list ): array {
		$out  = array();
		$seen = array();
		foreach ( array_filter( array_map( 'trim', explode( ',', $list ) ) ) as $item ) {
			$p = Provider::find( sanitize_title( $item ) === $item || ctype_digit( $item ) ? $item : sanitize_title( $item ) );
			if ( $p && ! isset( $seen[ $p['id'] ] ) && 'publish' === get_post_status( $p['id'] ) ) {
				$seen[ $p['id'] ] = true;
				$out[]            = $p;
			}
			if ( count( $out ) >= max( 2, (int) $this->setting( 'max' ) ) ) {
				break;
			}
		}
		return $out;
	}

	public function table( array $providers, string $rows = '' ): string {
		$keys = $rows ? array_map( 'trim', explode( ',', $rows ) ) : (array) $this->setting( 'rows' );
		return Comparison::table( $providers, $keys, (bool) $this->setting( 'highlight' ), (string) $this->setting( 'cta_text' ) );
	}

	public function shortcode_compare( $atts ): string {
		$atts      = shortcode_atts( array( 'hosts' => '', 'ids' => '', 'rows' => '' ), $atts, 'tlders_compare' );
		$providers = $this->providers( $atts['hosts'] ?: $atts['ids'] );
		if ( count( $providers ) < 2 ) {
			return self::kses( current_user_can( 'edit_posts' ) ? '<p>' . esc_html__( 'Add at least two published providers, e.g. [tlders_compare hosts="bluehost,hostinger"].', 'tlders-hosting-comparison' ) . '</p>' : '' );
		}
		$this->enqueue_assets();
		return self::kses( '<div class="tlders-tool tlders-cmp-wrap">' . $this->table( $providers, $atts['rows'] ) . '</div>' );
	}

	public function shortcode_versus( $atts ): string {
		$atts      = shortcode_atts( array( 'a' => '', 'b' => '', 'rows' => '' ), $atts, 'tlders_versus' );
		$providers = $this->providers( $atts['a'] . ',' . $atts['b'] );
		if ( 2 !== count( $providers ) ) {
			return self::kses( current_user_can( 'edit_posts' ) ? '<p>' . esc_html__( 'Use two published providers, e.g. [tlders_versus a="bluehost" b="hostinger"].', 'tlders-hosting-comparison' ) . '</p>' : '' );
		}
		$this->enqueue_assets();
		$lines = Comparison::verdict( $providers[0], $providers[1] );
		/* translators: 1: host, 2: host */
		$html  = '<div class="tlders-tool tlders-cmp-wrap tlders-versus"><h2 class="tlders-versus__title">' . esc_html( sprintf( __( '%1$s vs %2$s', 'tlders-hosting-comparison' ), $providers[0]['name'], $providers[1]['name'] ) ) . '</h2>';
		if ( $lines ) {
			$html .= '<ul class="tlders-versus__verdict"><li>' . implode( '</li><li>', array_map( 'esc_html', $lines ) ) . '</li></ul>';
		}
		return self::kses( $html . $this->table( $providers, $atts['rows'] ) . '</div>' );
	}

	public function shortcode_tool( $atts ): string {
		$atts = shortcode_atts( array( 'hosts' => '', 'slots' => 3 ), $atts, 'tlders_compare_tool' );
		$all  = Provider::query( array( 'limit' => 100, 'orderby' => 'title' ) );
		if ( count( $all ) < 2 ) {
			return '';
		}
		// ?compare=a,b in the URL (shareable) wins over the shortcode default.
		$pre       = isset( $_GET['compare'] ) ? sanitize_text_field( wp_unslash( $_GET['compare'] ) ) : $atts['hosts']; // phpcs:ignore WordPress.Security.NonceVerification
		$selected  = array_column( $this->providers( (string) $pre ), 'slug' );
		$slots     = max( 2, min( (int) $this->setting( 'max' ), (int) $atts['slots'] ) );
		$this->enqueue_assets();

		$html = '<div class="tlders-tool tlders-cmp-tool"><form class="tlders-cmp-tool__form">';
		for ( $i = 0; $i < $slots; $i++ ) {
			/* translators: %d position */
			$html .= '<select name="host' . $i . '" aria-label="' . esc_attr( sprintf( __( 'Provider %d', 'tlders-hosting-comparison' ), $i + 1 ) ) . '"><option value="">' . esc_html__( '— Choose a host —', 'tlders-hosting-comparison' ) . '</option>';
			foreach ( $all as $p ) {
				$html .= '<option value="' . esc_attr( $p['slug'] ) . '"' . selected( $selected[ $i ] ?? '', $p['slug'], false ) . '>' . esc_html( $p['name'] ) . '</option>';
			}
			$html .= '</select>';
		}
		$html .= '</form><div class="tlders-cmp-tool__out" aria-live="polite">';
		if ( count( $selected ) >= 2 ) {
			$html .= $this->table( $this->providers( implode( ',', $selected ) ) );
		} else {
			$html .= '<p class="tlders-cmp-tool__hint">' . esc_html__( 'Choose at least two hosts to compare them side by side.', 'tlders-hosting-comparison' ) . '</p>';
		}
		return self::kses( $html . '</div></div>' );
	}

	public function rest_compare( WP_REST_Request $request ) {
		$providers = $this->providers( (string) $request['hosts'] );
		if ( count( $providers ) < 2 ) {
			return new WP_Error( 'tlders_cmp_two', __( 'Choose at least two hosts to compare them side by side.', 'tlders-hosting-comparison' ), array( 'status' => 400 ) );
		}
		/** A visitor compared these providers with the interactive tool (TLDers Pro counts them). */
		do_action( 'tlders_compare_used', array_column( $providers, 'slug' ) );
		return array( 'html' => $this->table( $providers ), 'hosts' => array_column( $providers, 'slug' ) );
	}

	protected function render_settings_extra(): void {
		/** TLDers Pro adds its tools for this plugin here. */
		do_action( 'tlders_compare_settings_extra', $this );
		foreach ( array_keys( $this->pro_features() ) as $id ) {
			if ( ! Features::can_use( $id ) ) {
				echo wp_kses( Features::locked( $id ), \TLDers\Core\Module::allowed_html() );
			}
		}
	}
}
