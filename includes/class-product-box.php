<?php
/**
 * Product display boxes — PrettyLinks Pro style affiliate cards.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Product_Box {

	public static function register(): void {
		add_shortcode( 'snipr_product_box', array( self::class, 'render_shortcode' ) );
		add_shortcode( 'snipr_product', array( self::class, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue_styles' ) );
	}

	public static function enqueue_styles(): void {
		if ( ! is_singular() && ! is_home() ) {
			return;
		}
		wp_enqueue_style( 'snipr-afl-frontend', SNIPR_AFL_URL . 'assets/css/frontend.css', array(), SNIPR_AFL_VERSION );
	}

	/**
	 * @param array<string,string> $atts
	 */
	public static function render_shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'slug'                 => '',
				'id'                   => '',
				'style'                => '',
				'use'                  => 'wp',
				'class'                => '',
				'stripe_mode'          => '',
				'stripe_buy_button_id' => '',
				'stripe_publishable_key' => '',
			),
			$atts,
			'snipr_product_box'
		);

		$link = null;
		if ( $atts['slug'] ) {
			$link = Snipr_Affiliate_Links_Link_Repository::get_by_slug( sanitize_title( $atts['slug'] ) );
		} elseif ( $atts['id'] ) {
			$link = Snipr_Affiliate_Links_Link_Repository::get( (int) $atts['id'] );
		}
		if ( ! $link || ! (int) $link->enabled ) {
			return '';
		}
		return self::render( $link, $atts['style'] ?: ( $link->product_box_style ?? 'card' ), $atts['use'], $atts['class'], $atts );
	}

	/**
	 * @param array<string,string> $options
	 */
	public static function render( object $link, string $style = 'card', string $use = 'wp', string $extra_class = '', array $options = array() ): string {
		$href = 'snipr' === $use && ! empty( $link->snipr_url )
			? (string) $link->snipr_url
			: Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug );
		$href = esc_url( apply_filters( 'snipr_affiliate_short_url', $href, $link ) );

		$styles = self::styles();
		$style  = in_array( $style, $styles, true ) ? $style : 'card';
		if ( Snipr_Affiliate_Links_PrettyPay::LINK_TYPE_PAYMENT === ( $link->link_type ?? '' ) ) {
			$style = 'payment';
		}

		$title       = esc_html( $link->title ?: $link->slug );
		$desc        = esc_html( $link->product_description ?? '' );
		$price       = esc_html( Snipr_Affiliate_Links_PrettyPay::price_display( $link ) );
		$button      = esc_html( Snipr_Affiliate_Links_PrettyPay::default_button_text( $link ) );
		$img         = ! empty( $link->product_image ) ? esc_url( $link->product_image ) : '';
		$rel         = (int) ( $link->nofollow ?? 1 ) ? ' rel="nofollow sponsored"' : '';
		$target      = (int) ( $link->new_tab ?? 0 ) ? ' target="_blank"' : '';
		$data        = Snipr_Affiliate_Links_Analytics_Bridge::link_data_attr( $link );
		$class       = 'snipr-afl-box snipr-afl-box-' . esc_attr( $style );
		if ( $extra_class ) {
			$class .= ' ' . esc_attr( $extra_class );
		}
		$embed       = Snipr_Affiliate_Links_PrettyPay::render_buy_button_embed( $link, $options );

		ob_start();
		?>
		<div class="<?php echo esc_attr( $class ); ?>">
			<?php if ( $img ) : ?>
				<div class="snipr-afl-box-media"><img src="<?php echo esc_url( $img ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy" /></div>
			<?php endif; ?>
			<div class="snipr-afl-box-body">
				<h3 class="snipr-afl-box-title"><?php echo $title; ?></h3>
				<?php if ( $desc ) : ?><p class="snipr-afl-box-desc"><?php echo $desc; ?></p><?php endif; ?>
				<?php if ( $price ) : ?><div class="snipr-afl-box-price"><?php echo $price; ?></div><?php endif; ?>
				<?php if ( 'payment' === $style && $embed ) : ?>
					<div class="snipr-afl-box-buy-button"><?php echo $embed; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<?php else : ?>
					<a class="snipr-afl-box-btn" href="<?php echo $href; ?>"<?php echo $rel . $target . $data; ?>><?php echo $button; ?></a>
				<?php endif; ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * @return array<int,string>
	 */
	private static function styles(): array {
		return array(
			'card',
			'minimal',
			'highlight',
			'payment',
			'grid',
			'banner',
			'compact',
			'featured',
		);
	}
}
