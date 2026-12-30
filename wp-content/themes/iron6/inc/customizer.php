<?php
/**
 * Homepage content and photography, in Appearance > Customize > Homepage.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

/** Homepage text defaults. */
function i6t_home_defaults(): array {
	return array(
		'hero_title'   => __( 'Built for strength.', 'iron6' ),
		'hero_text'    => __( 'Performance apparel designed for those who push beyond their limits.', 'iron6' ),
		'announcement' => '',
		'promo_title'  => __( 'Train heavier. Pay less.', 'iron6' ),
		'promo_text'   => __( 'Selected training gear is marked down while sizes last.', 'iron6' ),
		'promo_button' => __( 'Shop the sale', 'iron6' ),
		'promo_link'   => '/sale/',
		'story_title'  => __( 'Driven by discipline.', 'iron6' ),
		'story_text'   => __( 'Strength comes from showing up. Iron 6 Apparel makes clothing for people who train on the days they do not feel like it: it moves when you move, stays where you put it, and never gives you a reason to cut a set short.', 'iron6' ),
	);
}

/**
 * One homepage text.
 *
 * @param string $key Key.
 */
function i6t_home( string $key ): string {
	return (string) get_theme_mod( 'i6_' . $key, i6t_home_defaults()[ $key ] );
}

add_action(
	'customize_register',
	static function ( WP_Customize_Manager $wp_customize ) {
		$wp_customize->add_section(
			'i6_home',
			array(
				'title'    => __( 'Homepage', 'iron6' ),
				'priority' => 25,
			)
		);
		$labels = array(
			'announcement' => __( 'Announcement bar (empty hides it)', 'iron6' ),
			'hero_title'   => __( 'Hero headline', 'iron6' ),
			'hero_text'    => __( 'Hero text', 'iron6' ),
			'promo_title'  => __( 'Promotion headline (empty hides it)', 'iron6' ),
			'promo_text'   => __( 'Promotion text', 'iron6' ),
			'promo_button' => __( 'Promotion button', 'iron6' ),
			'promo_link'   => __( 'Promotion link', 'iron6' ),
			'story_title'  => __( 'Brand story headline', 'iron6' ),
			'story_text'   => __( 'Brand story text', 'iron6' ),
		);
		foreach ( $labels as $key => $label ) {
			$link = 'promo_link' === $key;
			$wp_customize->add_setting(
				'i6_' . $key,
				array(
					'default'           => i6t_home_defaults()[ $key ],
					'sanitize_callback' => $link ? 'esc_url_raw' : 'sanitize_text_field',
				)
			);
			$wp_customize->add_control(
				'i6_' . $key,
				array(
					'section' => 'i6_home',
					'label'   => $label,
					'type'    => str_ends_with( $key, '_text' ) ? 'textarea' : 'text',
				)
			);
		}
		foreach ( array(
			'hero_image'        => __( 'Hero photo (landscape, 2400 px wide)', 'iron6' ),
			'men_image'         => __( 'Men photo (portrait, 1200 px wide)', 'iron6' ),
			'women_image'       => __( 'Women photo (portrait, 1200 px wide)', 'iron6' ),
			'accessories_image' => __( 'Accessories photo (portrait, 1200 px wide)', 'iron6' ),
			'story_image'       => __( 'Brand story photo (landscape, 1600 px wide)', 'iron6' ),
		) as $key => $label ) {
			$wp_customize->add_setting( 'i6_' . $key, array( 'sanitize_callback' => 'absint' ) );
			$wp_customize->add_control(
				new WP_Customize_Media_Control(
					$wp_customize,
					'i6_' . $key,
					array(
						'section'   => 'i6_home',
						'label'     => $label,
						'mime_type' => 'image',
					)
				)
			);
		}
	}
);
