<?php
/**
 * Sample catalogue. Names, prices, weights and quantities are placeholders for the owner to replace.
 *
 * Fields: SKU stem, name, category slug, regular price, sale price, colours, sizes, weight (kg), image, copy.
 *
 * @package Iron6Core
 */

defined( 'ABSPATH' ) || exit;

$i6_top    = array( 'S', 'M', 'L', 'XL', 'XXL' );
$i6_womens = array( 'XS', 'S', 'M', 'L', 'XL' );

return array(
	array( 'I6-M-TEE-001', 'Foundation Training Tee', 'men-training-shirts', '39.00', '', array( 'Black', 'Charcoal', 'White' ), $i6_top, 0.2, 'tee', 'The everyday training shirt. Cut to move under a bar, long enough to stay put at the bottom of a squat.' ),
	array( 'I6-M-TEE-002', 'Heavy Set Oversized Tee', 'men-training-shirts', '48.00', '', array( 'Black', 'Grey' ), $i6_top, 0.28, 'tee', 'A roomier, heavier shirt for warm-ups, accessory days and everything after.' ),
	array( 'I6-M-CMP-003', 'Brace Compression Long Sleeve', 'men-compression-shirts', '58.00', '', array( 'Black', 'Charcoal' ), $i6_top, 0.22, 'longsleeve', 'Close, supportive fit from shoulder to wrist. Wear it alone or as a base layer.' ),
	array( 'I6-M-TNK-004', 'Pull Day Tank', 'men-tank-tops', '34.00', '27.00', array( 'Black', 'White', 'Red' ), $i6_top, 0.15, 'tank', 'Open arms and a full back. Built for rows, pull-ups and hot gyms.' ),
	array( 'I6-M-SHT-005', 'Squat Rack Short', 'men-gym-shorts', '46.00', '', array( 'Black', 'Grey' ), $i6_top, 0.2, 'shorts', 'Above-the-knee training shorts that clear your knees through full depth.' ),
	array( 'I6-M-JOG-006', 'Warm-Up Jogger', 'men-joggers', '72.00', '', array( 'Black', 'Charcoal' ), $i6_top, 0.45, 'joggers', 'Tapered leg, ribbed cuff. On for the warm-up, back on for the drive home.' ),
	array( 'I6-M-HOD-007', 'Iron Standard Hoodie', 'men-hoodies', '89.00', '', array( 'Black', 'Grey' ), $i6_top, 0.65, 'hoodie', 'A solid pullover hoodie with a roomy hood and front pocket.' ),
	array( 'I6-M-PNT-008', 'Platform Training Pant', 'men-training-pants', '78.00', '59.00', array( 'Black', 'Charcoal' ), $i6_top, 0.4, 'pants', 'Straight-leg training pants with room through the thigh.' ),
	array( 'I6-W-BRA-001', 'Lockout Sports Bra', 'women-sports-bras', '49.00', '', array( 'Black', 'Red', 'White' ), $i6_womens, 0.12, 'bra', 'A secure racerback bra for heavy days and high-rep finishers.' ),
	array( 'I6-W-LEG-002', 'Full Depth Legging', 'women-leggings', '84.00', '', array( 'Black', 'Charcoal' ), $i6_womens, 0.25, 'leggings', 'High-waisted leggings that stay where you put them, set after set.' ),
	array( 'I6-W-LEG-003', 'Tempo Seven-Eighth Legging', 'women-leggings', '79.00', '62.00', array( 'Black', 'Grey' ), $i6_womens, 0.23, 'leggings', 'A shorter-leg version of our high-waisted legging.' ),
	array( 'I6-W-CMP-004', 'Brace Compression Top', 'women-compression-tops', '56.00', '', array( 'Black', 'White' ), $i6_womens, 0.18, 'longsleeve', 'Long-sleeve compression with a close fit that layers under anything.' ),
	array( 'I6-W-SHT-005', 'Hip Drive Training Short', 'women-training-shorts', '44.00', '', array( 'Black', 'Red' ), $i6_womens, 0.15, 'shorts', 'A fitted short with a wide waistband that will not roll.' ),
	array( 'I6-W-TNK-006', 'Chalk Line Tank', 'women-tank-tops', '36.00', '', array( 'Black', 'White', 'Grey' ), $i6_womens, 0.13, 'tank', 'A light, relaxed tank made to layer over a sports bra.' ),
	array( 'I6-W-CRP-007', 'Set and Rep Crop Top', 'women-crop-tops', '38.00', '', array( 'Black', 'Grey' ), $i6_womens, 0.13, 'crop', 'Cropped at the waist to pair with a high-rise legging.' ),
	array( 'I6-W-HOD-008', 'Rest Day Hoodie', 'women-hoodies', '86.00', '', array( 'Charcoal', 'White' ), $i6_womens, 0.6, 'hoodie', 'An easy, relaxed hoodie for the days between sessions.' ),
	array( 'I6-A-BAG-001', 'Loadout Gym Bag', 'gym-bags', '95.00', '', array( 'Black', 'Charcoal' ), array(), 0.9, 'bag', 'A full-size duffel for shoes, belt, wraps and a change of clothes.' ),
	array( 'I6-A-SHK-002', 'Steel Set Shaker Bottle', 'shaker-bottles', '29.00', '', array( 'Black', 'Red' ), array(), 0.35, 'shaker', 'A shaker bottle with a secure lid and carry loop.' ),
	array( 'I6-A-SOC-003', 'Deadlift Crew Socks', 'athletic-socks', '18.00', '', array( 'Black', 'White', 'Red' ), array( 'M', 'L' ), 0.08, 'socks', 'Tall crew socks to keep the bar off your shins.' ),
	array( 'I6-A-BLT-004', 'Heavy Single Lifting Belt', 'training-accessories', '110.00', '', array( 'Black' ), array( 'S', 'M', 'L', 'XL' ), 1.2, 'belt', 'A wide lifting belt to brace against on your heaviest work.' ),
	array( 'I6-A-CAP-005', 'Six Day Cap', 'caps', '35.00', '28.00', array( 'Black', 'Charcoal' ), array(), 0.12, 'cap', 'A structured cap with an adjustable back.' ),
);
