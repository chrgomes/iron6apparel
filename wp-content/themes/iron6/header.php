<?php
/**
 * Header.
 *
 * @package Iron6
 */

defined( 'ABSPATH' ) || exit;

$i6t_shop = class_exists( 'WooCommerce' );
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="visually-hidden-focusable skip-link" href="#content"><?php esc_html_e( 'Skip to content', 'iron6' ); ?></a>
<?php if ( i6t_home( 'announcement' ) ) : ?>
	<p class="announcement"><?php echo esc_html( i6t_home( 'announcement' ) ); ?></p>
<?php endif; ?>
<header class="site-header">
	<div class="container-xxl site-header__row">
		<button class="header-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobile-nav" aria-controls="mobile-nav" aria-label="<?php esc_attr_e( 'Menu', 'iron6' ); ?>"><?php i6t_icon( 'menu' ); ?></button>
		<?php i6t_logo( 128, true ); ?>
		<nav class="main-nav d-none d-lg-block" aria-label="<?php esc_attr_e( 'Main', 'iron6' ); ?>">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'depth'          => 2,
					'fallback_cb'    => false,
				)
			);
			?>
		</nav>
		<div class="site-header__tools">
			<?php if ( $i6t_shop ) : ?>
				<button class="header-icon" type="button" data-bs-toggle="collapse" data-bs-target="#site-search" aria-expanded="false" aria-controls="site-search" aria-label="<?php esc_attr_e( 'Search', 'iron6' ); ?>"><?php i6t_icon( 'search' ); ?></button>
				<a class="header-icon header-icon--account" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" aria-label="<?php esc_attr_e( 'My account', 'iron6' ); ?>"><?php i6t_icon( 'user' ); ?></a>
				<?php i6t_cart_link(); ?>
			<?php endif; ?>
		</div>
	</div>
	<?php if ( $i6t_shop ) : ?>
	<div class="collapse site-search" id="site-search">
		<div class="container-xxl"><?php get_product_search_form(); ?></div>
	</div>
	<?php endif; ?>
</header>

<div class="offcanvas offcanvas-start" tabindex="-1" id="mobile-nav" aria-label="<?php esc_attr_e( 'Menu', 'iron6' ); ?>">
	<div class="offcanvas-header"><?php i6t_logo( 96 ); ?><button type="button" class="header-icon" data-bs-dismiss="offcanvas" aria-label="<?php esc_attr_e( 'Close', 'iron6' ); ?>"><?php i6t_icon( 'close' ); ?></button></div>
	<nav class="offcanvas-body mobile-nav" aria-label="<?php esc_attr_e( 'Mobile', 'iron6' ); ?>">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'depth'          => 2,
				'fallback_cb'    => false,
				'menu_id'        => 'mobile-menu',
			)
		);
		?>
		<?php if ( $i6t_shop ) : ?>
		<ul class="mobile-nav__extra">
			<li><a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>"><?php esc_html_e( 'My account', 'iron6' ); ?></a></li>
			<?php if ( i6t_page_url( 'order-tracking' ) ) : ?>
				<li><a href="<?php echo esc_url( i6t_page_url( 'order-tracking' ) ); ?>"><?php esc_html_e( 'Track an order', 'iron6' ); ?></a></li>
			<?php endif; ?>
		</ul>
		<?php endif; ?>
	</nav>
</div>

<?php if ( $i6t_shop ) : ?>
<div class="offcanvas offcanvas-end" tabindex="-1" id="mini-cart" aria-labelledby="mini-cart-title">
	<div class="offcanvas-header"><h2 id="mini-cart-title"><?php esc_html_e( 'Your cart', 'iron6' ); ?></h2><button type="button" class="header-icon" data-bs-dismiss="offcanvas" aria-label="<?php esc_attr_e( 'Close', 'iron6' ); ?>"><?php i6t_icon( 'close' ); ?></button></div>
	<div class="offcanvas-body"><div class="widget_shopping_cart_content"><?php WC()->cart ? woocommerce_mini_cart() : ''; ?></div></div>
</div>
<?php endif; ?>

<main id="content">
