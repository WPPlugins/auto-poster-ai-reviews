<?php
/**
 * Plugin Name:       Auto Poster AI – Reviews
 * Plugin URI:        https://autoposter.ai/wordpress
 * Description:       Show star ratings and reviews from Google and Facebook on your site. Add the block or shortcode and paste your Auto Poster AI widget ID.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Auto Poster AI
 * Author URI:        https://autoposter.ai
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       auto-poster-ai-reviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const APAI_REVIEWS_OPTION    = 'apai_reviews_floating';
const APAI_REVIEWS_HOST      = 'https://cdn.autoposter.ai';
const APAI_REVIEWS_SHORTCODE = 'autoposter_reviews';

// Override with the AUTOPOSTERAI_WIDGET_HOST constant or the apai_reviews_widget_host filter (staging, dev).
function apai_reviews_host() {
	$host = defined( 'AUTOPOSTERAI_WIDGET_HOST' ) ? AUTOPOSTERAI_WIDGET_HOST : APAI_REVIEWS_HOST;
	return untrailingslashit( apply_filters( 'apai_reviews_widget_host', $host ) );
}

function apai_reviews_id( $id ) {
	return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $id );
}

function apai_reviews_enqueue() {
	wp_enqueue_script(
		'apai-reviews-embed',
		apai_reviews_host() . '/widgets/v1/embed.js',
		array(),
		null, // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- the CDN file is versioned by its /v1/ path.
		array(
			'in_footer' => true,
			'strategy'  => 'async',
		)
	);
}

// embed.js reads a non-default widget host from its own script tag.
add_filter( 'script_loader_tag', 'apai_reviews_script_tag', 10, 2 );
function apai_reviews_script_tag( $tag, $handle ) {
	$host = apai_reviews_host();
	if ( 'apai-reviews-embed' !== $handle || APAI_REVIEWS_HOST === $host ) {
		return $tag;
	}
	return preg_replace( '/<script\b/', '<script data-apai-cdn="' . esc_attr( $host ) . '"', $tag, 1 );
}

add_shortcode( APAI_REVIEWS_SHORTCODE, 'apai_reviews_shortcode' );
function apai_reviews_shortcode( $atts ) {
	$atts = shortcode_atts( array( 'id' => '' ), $atts, APAI_REVIEWS_SHORTCODE );
	$id   = apai_reviews_id( $atts['id'] );
	if ( ! $id ) {
		return '';
	}
	apai_reviews_enqueue();
	return '<div data-apai-widget="' . esc_attr( $id ) . '"></div>';
}

add_action( 'init', 'apai_reviews_register_block' );
function apai_reviews_register_block() {
	register_block_type(
		__DIR__ . '/block',
		array(
			'render_callback' => static function ( $attributes ) {
				return apai_reviews_shortcode( array( 'id' => isset( $attributes['widgetId'] ) ? $attributes['widgetId'] : '' ) );
			},
		)
	);
}

/* ---------- Floating widget on every page ---------- */

add_action( 'wp_enqueue_scripts', 'apai_reviews_enqueue_floating' );
function apai_reviews_enqueue_floating() {
	if ( apai_reviews_id( get_option( APAI_REVIEWS_OPTION, '' ) ) ) {
		apai_reviews_enqueue();
	}
}

// data-apai-floating loads the widget right away instead of when it scrolls into view.
add_action( 'wp_footer', 'apai_reviews_floating' );
function apai_reviews_floating() {
	$id = apai_reviews_id( get_option( APAI_REVIEWS_OPTION, '' ) );
	if ( $id ) {
		echo '<div data-apai-widget="' . esc_attr( $id ) . '" data-apai-floating="' . esc_attr( $id ) . '"></div>';
	}
}

/* ---------- Settings ---------- */

add_action( 'admin_init', 'apai_reviews_admin_init' );
function apai_reviews_admin_init() {
	register_setting(
		'apai_reviews',
		APAI_REVIEWS_OPTION,
		array(
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'apai_reviews_id',
		)
	);
}

add_action( 'admin_menu', 'apai_reviews_admin_menu' );
function apai_reviews_admin_menu() {
	add_options_page(
		__( 'Auto Poster AI – Reviews', 'auto-poster-ai-reviews' ),
		__( 'Reviews Widget', 'auto-poster-ai-reviews' ),
		'manage_options',
		'auto-poster-ai-reviews',
		'apai_reviews_render_page'
	);
}

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'apai_reviews_action_links' );
function apai_reviews_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=auto-poster-ai-reviews' ) ) . '">' . esc_html__( 'Settings', 'auto-poster-ai-reviews' ) . '</a>' );
	return $links;
}

function apai_reviews_render_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Auto Poster AI – Reviews', 'auto-poster-ai-reviews' ); ?></h1>
		<p>
			<?php
			echo wp_kses(
				sprintf(
					/* translators: %s: link to the Widgets page in Auto Poster AI */
					__( 'Design your reviews widget in <a href="%s" target="_blank" rel="noopener">Auto Poster AI → Widgets</a> and copy its widget ID. Then add the Auto Poster AI Reviews block to any page, or use the shortcode below.', 'auto-poster-ai-reviews' ),
					'https://app.autoposter.ai/widgets'
				),
				array(
					'a' => array(
						'href'   => array(),
						'target' => array(),
						'rel'    => array(),
					),
				)
			);
			?>
		</p>
		<p><code>[<?php echo esc_html( APAI_REVIEWS_SHORTCODE ); ?> id="wgt_..."]</code></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'apai_reviews' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="apai-reviews-floating"><?php esc_html_e( 'Floating widget ID', 'auto-poster-ai-reviews' ); ?></label></th>
					<td>
						<input id="apai-reviews-floating" type="text" class="regular-text" placeholder="wgt_..." name="<?php echo esc_attr( APAI_REVIEWS_OPTION ); ?>" value="<?php echo esc_attr( get_option( APAI_REVIEWS_OPTION, '' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Optional. Shows a floating widget on every page of your site. Leave empty to show widgets only where you add the block or shortcode.', 'auto-poster-ai-reviews' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
