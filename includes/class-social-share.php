<?php
/**
 * Social share shortcode renderer.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Social_Share {

	/**
	 * @param array<string,string> $atts
	 */
	public static function render_shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'slug'     => '',
				'id'       => '',
				'use'      => 'wp',
				'networks' => 'twitter,facebook,linkedin,email',
				'class'    => '',
				'label'    => __( 'Share', 'snipr-affiliate-links' ),
			),
			$atts,
			'snipr_share'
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

		wp_enqueue_style( 'snipr-afl-frontend', SNIPR_AFL_URL . 'assets/css/frontend.css', array(), SNIPR_AFL_VERSION );

		$share_url = 'snipr' === $atts['use'] && ! empty( $link->snipr_url )
			? (string) $link->snipr_url
			: Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug );
		$share_url = esc_url_raw( apply_filters( 'snipr_affiliate_short_url', $share_url, $link ) );
		if ( ! $share_url ) {
			return '';
		}

		$title    = sanitize_text_field( (string) ( $link->title ?: $link->slug ) );
		$label    = sanitize_text_field( (string) $atts['label'] );
		$networks = self::parse_networks( (string) $atts['networks'] );
		if ( ! $networks ) {
			return '';
		}

		$class = 'snipr-afl-share';
		if ( ! empty( $atts['class'] ) ) {
			$extra_classes = preg_split( '/\s+/', (string) $atts['class'] );
			if ( is_array( $extra_classes ) ) {
				$extra_classes = array_filter( array_map( 'sanitize_html_class', $extra_classes ) );
				if ( $extra_classes ) {
					$class .= ' ' . implode( ' ', $extra_classes );
				}
			}
		}

		ob_start();
		?>
		<div class="<?php echo esc_attr( $class ); ?>">
			<span class="snipr-afl-share-label"><?php echo esc_html( $label ); ?></span>
			<div class="snipr-afl-share-buttons">
				<?php foreach ( $networks as $network ) : ?>
					<?php $button = self::network_button( $network, $share_url, $title ); ?>
					<?php if ( ! $button ) : continue; endif; ?>
					<a
						class="snipr-afl-share-btn snipr-afl-share-btn-<?php echo esc_attr( $network ); ?>"
						href="<?php echo esc_url( $button['href'] ); ?>"
						<?php echo ! empty( $button['new_tab'] ) ? 'target="_blank" rel="noopener noreferrer nofollow"' : ''; ?>
					><?php echo esc_html( $button['label'] ); ?></a>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * @return array<int,string>
	 */
	private static function parse_networks( string $raw ): array {
		$allowed  = array( 'twitter', 'facebook', 'linkedin', 'email', 'whatsapp', 'pinterest', 'telegram', 'reddit' );
		$parts    = array_map( 'trim', explode( ',', strtolower( $raw ) ) );
		$networks = array_values( array_unique( array_intersect( $allowed, $parts ) ) );
		return $networks;
	}

	/**
	 * @return array{href:string,label:string,new_tab:bool}|null
	 */
	private static function network_button( string $network, string $url, string $title ): ?array {
		$encoded_url   = rawurlencode( $url );
		$encoded_title = rawurlencode( $title );

		switch ( $network ) {
			case 'twitter':
				return array(
					'href'    => 'https://twitter.com/intent/tweet?url=' . $encoded_url . '&text=' . $encoded_title,
					'label'   => __( 'Twitter', 'snipr-affiliate-links' ),
					'new_tab' => true,
				);
			case 'facebook':
				return array(
					'href'    => 'https://www.facebook.com/sharer/sharer.php?u=' . $encoded_url,
					'label'   => __( 'Facebook', 'snipr-affiliate-links' ),
					'new_tab' => true,
				);
			case 'linkedin':
				return array(
					'href'    => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $encoded_url,
					'label'   => __( 'LinkedIn', 'snipr-affiliate-links' ),
					'new_tab' => true,
				);
			case 'email':
				return array(
					'href'    => 'mailto:?subject=' . $encoded_title . '&body=' . rawurlencode( $title . "\n\n" . $url ),
					'label'   => __( 'Email', 'snipr-affiliate-links' ),
					'new_tab' => false,
				);
			case 'whatsapp':
				return array(
					'href'    => 'https://wa.me/?text=' . rawurlencode( $title . ' ' . $url ),
					'label'   => __( 'WhatsApp', 'snipr-affiliate-links' ),
					'new_tab' => true,
				);
			case 'pinterest':
				return array(
					'href'    => 'https://pinterest.com/pin/create/button/?url=' . $encoded_url . '&description=' . $encoded_title,
					'label'   => __( 'Pinterest', 'snipr-affiliate-links' ),
					'new_tab' => true,
				);
			case 'telegram':
				return array(
					'href'    => 'https://t.me/share/url?url=' . $encoded_url . '&text=' . $encoded_title,
					'label'   => __( 'Telegram', 'snipr-affiliate-links' ),
					'new_tab' => true,
				);
			case 'reddit':
				return array(
					'href'    => 'https://www.reddit.com/submit?url=' . $encoded_url . '&title=' . $encoded_title,
					'label'   => __( 'Reddit', 'snipr-affiliate-links' ),
					'new_tab' => true,
				);
		}

		return null;
	}
}
