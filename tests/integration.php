<?php
/**
 * Integration tests. Run on a TEST site with sample products and support/mail-catcher.php installed:
 *
 *   wp eval-file tests/integration.php
 *
 * @package Iron6
 */

// phpcs:disable
use Automattic\WooCommerce\Admin\Features\Fulfillments\Fulfillment;

if ( 'production' === wp_get_environment_type() ) {
	WP_CLI::error( 'Refusing to run on a production site.' );
}
$pass = 0;
$fail = 0;
$check = function ( string $name, $got, $want = true ) use ( &$pass, &$fail ) {
	$ok = is_float( $want ) ? abs( (float) $got - $want ) < 0.005 : $got === $want;
	$ok ? $pass++ : $fail++;
	echo ( $ok ? 'ok    ' : 'FAIL  ' ) . $name . ( $ok ? '' : '  got ' . wp_json_encode( $got ) . ' want ' . wp_json_encode( $want ) ) . "\n";
};
$mail_file = WP_CONTENT_DIR . '/test-mail.jsonl';
$mails = fn() => file_exists( $mail_file ) ? array_map( 'json_decode', array_filter( explode( "\n", file_get_contents( $mail_file ) ) ) ) : array();
$sent = fn( $to, $subject ) => (bool) array_filter( $mails(), fn( $m ) => $m->to === $to && str_contains( $m->subject, $subject ) );
$run_queue = function () { for ( $i = 0; $i < 10 && ActionScheduler_QueueRunner::instance()->run(); $i++ ); };
global $wpdb;
wp_set_current_user( get_users( array( 'role' => 'administrator', 'number' => 1 ) )[0]->ID );
$tag = strtolower( wp_generate_password( 6, false ) );
WC()->mailer();

// Test product: 2 sizes, no SKU on the second so it is generated.
$p = new WC_Product_Variable();
$p->set_name( "Test Tee $tag" );
$num = wp_rand( 100, 999 );
$stem = 'I6-M-ZZT-' . $num;
$p->set_sku( $stem );
$attrs = array();
foreach ( array( 'pa_colour' => array( 'black' ), 'pa_size' => array( 'm', 'l' ) ) as $tax => $slugs ) {
	$a = new WC_Product_Attribute();
	$a->set_id( wc_attribute_taxonomy_id_by_name( $tax ) );
	$a->set_name( $tax );
	$a->set_options( array_map( fn( $s ) => get_term_by( 'slug', $s, $tax )->term_id, $slugs ) );
	$a->set_variation( true );
	$attrs[] = $a;
}
$p->set_attributes( $attrs );
$p->set_category_ids( array( get_term_by( 'slug', 'men', 'product_cat' )->term_id ) );
$p->save();
$v = array();
foreach ( array( 'm', 'l' ) as $size ) {
	$x = new WC_Product_Variation();
	$x->set_parent_id( $p->get_id() );
	$x->set_attributes( array( 'pa_colour' => 'black', 'pa_size' => $size ) );
	$x->set_regular_price( '40' );
	$x->set_manage_stock( true );
	$x->set_stock_quantity( 10 );
	$x->save();
	i6_generate_variation_sku( $x->get_id() );
	$v[ $size ] = $x->get_id();
}
$sku = "$stem-BLK-M";
$check( 'SKU is generated from parent, colour code and size', wc_get_product( $v['m'] )->get_sku(), $sku );
$stock = fn( $id ) => (int) wc_get_product( $id )->get_stock_quantity();
$last = fn() => I6_Stock_Movements::query( array( 'sku' => $sku, 'limit' => 1 ) )['rows'][0];

// Tax by province.
$rates = array( 'ON' => 13.0, 'NS' => 14.0, 'NB' => 15.0, 'NL' => 15.0, 'PE' => 15.0, 'AB' => 5.0, 'BC' => 5.0, 'QC' => 5.0, 'SK' => 5.0, 'MB' => 5.0, 'YT' => 5.0, 'NT' => 5.0, 'NU' => 5.0 );
$tax_on_100 = fn( $state ) => array_sum( WC_Tax::calc_tax( 100, WC_Tax::find_rates( array( 'country' => 'CA', 'state' => $state ) ) ) );
I6_Setup::taxes( array( 'gst' ) );
foreach ( $rates as $state => $rate ) {
	$check( "GST/HST only: $state", $tax_on_100( $state ), $rate );
}
I6_Setup::taxes( array( 'gst', 'bc', 'sk', 'mb', 'qc' ) );
WC_Cache_Helper::invalidate_cache_group( 'taxes' );
foreach ( array( 'BC' => 12.0, 'SK' => 11.0, 'MB' => 12.0, 'QC' => 14.975, 'ON' => 13.0 ) as $state => $rate ) {
	$check( "All registrations: $state", $tax_on_100( $state ), $rate );
}
I6_Setup::taxes( array( 'gst' ) );
WC_Cache_Helper::invalidate_cache_group( 'taxes' );

// Shipping zones.
$zone_names = array( 'ON' => 'Ontario', 'QC' => 'Quebec', 'BC' => 'Western Canada', 'NS' => 'Atlantic Canada', 'NU' => 'Northern Territories' );
foreach ( $zone_names as $state => $zone ) {
	$check( "Shipping zone: $state", WC_Shipping_Zones::get_zone_matching_package( array( 'destination' => array( 'country' => 'CA', 'state' => $state, 'postcode' => '' ) ) )->get_zone_name(), $zone );
}
$zones_before = count( WC_Shipping_Zones::get_zones() );
I6_Setup::shipping();
$check( 'Setup can be repeated without duplicate zones', count( WC_Shipping_Zones::get_zones() ), $zones_before );

// Orders move stock and the ledger records why.
$make = function ( int $qty, string $email, string $date = '' ) use ( $v ) {
	$o = wc_create_order();
	$o->add_product( wc_get_product( $v['m'] ), $qty );
	$addr = array( 'first_name' => 'Test', 'last_name' => 'Buyer', 'email' => $email, 'address_1' => '1 Test St', 'city' => 'Toronto', 'state' => 'ON', 'postcode' => 'M5V 2T6', 'country' => 'CA' );
	$o->set_address( $addr, 'billing' );
	$o->set_address( $addr, 'shipping' );
	if ( $date ) { $o->set_date_created( $date ); }
	$o->calculate_totals();
	$o->save();
	return $o;
};
$email = "buyer-$tag@example.test";
sleep( 6 ); // Let orders from an earlier run reach the reports before taking the baseline.
$run_queue();
WC_Cache_Helper::get_transient_version( 'woocommerce_reports', true );
\Automattic\WooCommerce\Admin\API\Reports\Cache::invalidate();
$base = I6_Reporting::kpis( I6_Reporting::range( 'today' ) );
$run_queue();
$o1 = $make( 3, $email );
$check( 'HST on the order', (float) $o1->get_total_tax(), 15.60 );
$o1->update_status( 'processing' );
$check( 'Order reduces stock', $stock( $v['m'] ), 7 );
$check( 'Ledger: order change', (float) $last()->qty_change, -3.0 );
$check( 'Ledger: reason and order', array( $last()->reason, (int) $last()->order_id ), array( 'order', $o1->get_id() ) );
$check( 'Customer receives the order email', $sent( $email, 'order' ) );
$o2 = $make( 2, $email );
$o2->update_status( 'processing' );
$o2->update_status( 'cancelled' );
$check( 'Cancelling returns stock', $stock( $v['m'] ), 7 );
$check( 'Ledger: cancelled', $last()->reason, 'cancelled' );

// Manual adjustments.
$check( 'Adjust: add', I6_Inventory::adjust( $sku, 'add', 5, 'received' ), 12.0 );
$check( 'Adjust: ledger reason', $last()->reason, 'received' );
$check( 'Adjust: set', I6_Inventory::adjust( $sku, 'set', 7, 'count' ), 7.0 );
$check( 'Adjust: unknown SKU is refused', is_wp_error( I6_Inventory::adjust( 'NOPE', 'add', 1, 'received' ) ) );
$check( 'Adjust: parent product is refused', is_wp_error( I6_Inventory::adjust( $stem, 'add', 1, 'received' ) ) );
$x = wc_get_product( $v['m'] ); $x->set_stock_quantity( 8 ); $x->save();
$check( 'Editing a product is recorded as an edit', array( $last()->reason, (float) $last()->qty_before, (float) $last()->qty_after ), array( 'edit', 7.0, 8.0 ) );
$sum = (float) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(qty_change) FROM %i WHERE sku = %s', i6_table( 'stock_movements' ), $sku ) );
$created = (float) $wpdb->get_var( $wpdb->prepare( 'SELECT SUM(qty_change) FROM %i WHERE product_id = %d', i6_table( 'stock_movements' ), $v['m'] ) );
$check( 'Ledger adds up to the stock on hand', $created, (float) $stock( $v['m'] ) );

// Low stock.
I6_Inventory::adjust( $sku, 'set', 6, 'count' );
$o3 = $make( 2, $email );
$o3->update_status( 'processing' );
$run_queue();
$check( 'Low-stock list includes the SKU', in_array( $sku, wp_list_pluck( I6_Inventory::stock( array( 'filter' => 'low' ) )['rows'], 'sku' ), true ) );
$check( 'Low-stock email is sent', (bool) array_filter( $mails(), fn( $m ) => str_contains( strtolower( $m->subject ), 'low in stock' ) && str_contains( $m->message, $sku ) ) );
$check( 'Overselling is blocked', wc_get_product( $v['m'] )->has_enough_stock( 5 ), false );

// Fulfilment with a tracking number.
$f = new Fulfillment();
$f->set_entity_type( WC_Order::class );
$f->set_entity_id( (string) $o1->get_id() );
$f->set_items( array( array( 'item_id' => array_key_first( $o1->get_items() ), 'qty' => 3 ) ) );
$f->set_tracking_number( '7023210039414604' );
$f->set_shipment_provider( 'canada-post' );
$f->set_tracking_url( 'https://www.canadapost-postescanada.ca/track-reperage/en#/search?searchFor=7023210039414604' );
$f->set_status( 'fulfilled' );
$f->save();
do_action( 'woocommerce_fulfillment_created_notification', $o1->get_id(), $f, wc_get_order( $o1->get_id() ) );
$check( 'Dashboard shows the order as shipped', I6_Dashboard::shipping_status( wc_get_order( $o1->get_id() ) ), 'Shipped' );
$check( 'Customer receives the tracking number', (bool) array_filter( $mails(), fn( $m ) => $m->to === $email && str_contains( $m->message, '7023210039414604' ) ) );

// Returns.
$o1 = wc_get_order( $o1->get_id() );
$item = array_key_first( $o1->get_items() );
$ask = fn( $qty, $res = 'refund' ) => I6_Returns::create( wc_get_order( $o1->get_id() ), array( 'items' => array( $item => $qty ), 'reason' => 'too_small', 'resolution' => $res, 'note' => 'Test' ) );
$check( 'No return before the order is complete', is_wp_error( $ask( 1 ) ) );
$o1->update_status( 'completed' );
$check( 'Cannot return more than was bought', is_wp_error( $ask( 4 ) ) );
$rid = $ask( 2 );
$check( 'Return is created', is_int( $rid ) );
$check( 'Cannot claim the same units twice', is_wp_error( $ask( 2 ) ) );
$check( 'Cannot skip a step', is_wp_error( I6_Returns::set_status( $rid, 'completed' ) ) );
$check( 'Approve', I6_Returns::set_status( $rid, 'approved', "Send to 1 Test St <script>x</script>" ) );
$check( 'Customer is emailed on approval, with markup escaped', (bool) array_filter( $mails(), fn( $m ) => $m->to === $email && str_contains( $m->subject, "Return #$rid" ) && str_contains( $m->message, '1 Test St' ) && ! str_contains( $m->message, '<script>x' ) ) );
I6_Returns::set_status( $rid, 'received' );
$before = $stock( $v['m'] );
$taxes = $o1->get_items( 'tax' );
$rate_id = reset( $taxes )->get_rate_id();
$refund = wc_create_refund( array( 'order_id' => $o1->get_id(), 'amount' => 90.40, 'line_items' => array( $item => array( 'qty' => 2, 'refund_total' => 80, 'refund_tax' => array( $rate_id => 10.40 ) ) ), 'restock_items' => true ) );
$check( 'Refund is created', $refund instanceof WC_Order_Refund );
$check( 'Refund restocks', $stock( $v['m'] ), $before + 2 );
$check( 'Ledger: refund', array( $last()->reason, (int) $last()->order_id ), array( 'refund', $o1->get_id() ) );
$check( 'Complete', I6_Returns::set_status( $rid, 'completed' ) );
$check( 'One unit is still returnable after refunding two', I6_Returns::returnable( wc_get_order( $o1->get_id() ) )[ $item ]['qty'] ?? 0, 1 );
$old = wc_get_order( $o1->get_id() );
$old->set_date_completed( time() - 31 * DAY_IN_SECONDS );
$check( 'Return window closes', I6_Returns::returnable( $old ), array() );

// Reports, compared with hand-worked figures: o1 = 3 x 40, o3 = 2 x 40, refund 2 x 40.
wc_create_order(); // Pending, must not count.
sleep( 7 ); // WooCommerce queues report updates five seconds ahead.
$run_queue();
WC_Cache_Helper::get_transient_version( 'woocommerce_reports', true );
\Automattic\WooCommerce\Admin\API\Reports\Cache::invalidate();
$k = I6_Reporting::kpis( I6_Reporting::range( 'today' ) );
$check( 'KPI: gross sales', $k['gross'] - $base['gross'], 200.0 );
$check( 'KPI: refunds, including tax', $k['refunds'] - $base['refunds'], 90.40 );
$check( 'KPI: net sales', $k['net'] - $base['net'], 120.0 );
$check( 'KPI: orders', $k['orders'] - $base['orders'], 2 );
$check( 'KPI: repeat customer', $k['repeat'] - $base['repeat'], 1 );
$cats = array_column( array_filter( I6_Reporting::categories( I6_Reporting::range( 'today' ) ), fn( $c ) => $c['top'] ), 'net', 'name' );
$check( 'Sales by collection includes Men', ( $cats['Men'] ?? 0 ) >= 120 );
$cust = I6_Reporting::customers( 1, $email )['rows'][0] ?? array();
$check( 'Customer lifetime value', array( (int) ( $cust['orders_count'] ?? 0 ), round( (float) ( $cust['total_spend'] ?? 0 ), 2 ) ), array( 2, 135.6 ) );
foreach ( array_keys( I6_Reporting::periods() ) as $period ) {
	$r = I6_Reporting::range( $period );
	$rev = I6_Reporting::revenue( $r );
	$total = array_sum( array_map( fn( $i ) => (float) ( (object) $i['subtotals'] )->net_revenue, $rev['intervals'] ) );
	$check( "Chart bars add up to net sales: $period (" . count( $rev['intervals'] ) . ' bars)', $total, (float) $rev['totals']->net_revenue );
}

// Newsletter.
$news = "news-$tag@example.test";
I6_Newsletter::subscribe( $news, 'footer' );
$check( 'Newsletter waits for confirmation', I6_Newsletter::find( $news )->status, 'pending' );
$check( 'Confirmation email is sent', $sent( $news, 'Confirm' ) );
I6_Newsletter::subscribe( $news, 'account', true );
$check( 'Signed-in opt-in is immediate', I6_Newsletter::find( $news )->status, 'subscribed' );
I6_Newsletter::unsubscribe( $news );
$check( 'Unsubscribe', I6_Newsletter::find( $news )->status, 'unsubscribed' );

// Privacy tools.
$ex = apply_filters( 'wp_privacy_personal_data_exporters', array() );
$check( 'Privacy export finds returns', count( $ex['i6-returns']['callback']( $email )['data'] ), 1 );
$er = apply_filters( 'wp_privacy_personal_data_erasers', array() );
$er['i6-returns']['callback']( $email );
$check( 'Privacy erasure clears the return note', I6_Returns::get( $rid )->customer_note, '' );
$er['i6-newsletter']['callback']( $news );
$check( 'Privacy erasure removes the subscriber', I6_Newsletter::find( $news ), null );

// Platform.
$check( 'HPOS is on', \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() );
$check( 'Tables use the site prefix', str_starts_with( i6_table( 'returns' ), $wpdb->prefix ) && 'wp_' !== $wpdb->prefix );
$check( 'CSV cells cannot run as formulas', array( i6_csv_cell( '=1+1' ), i6_csv_cell( -3 ), i6_csv_cell( 'Tee' ) ), array( "'=1+1", '-3', 'Tee' ) );
$check( 'Audit log records the refund', (bool) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM %i WHERE action = 'refund' AND object_id = %d", i6_table( 'audit_logs' ), $o1->get_id() ) ) );

echo "\n{$pass} passed, {$fail} failed\n";
exit( $fail ? 1 : 0 );
