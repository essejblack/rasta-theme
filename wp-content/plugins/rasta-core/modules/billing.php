<?php
/**
 * Manual billing: invoices, pro-forma invoices and drafts written by hand (or issued from an order),
 * payments, customer balances, CSV export, SMS/email notices and due-date reminders.
 * Admin: Rasta → Billing. Customer view: /?rasta_bill=ID&key=KEY (the key is required for guests).
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		register_post_type(
			'rasta_bill',
			array(
				'public'  => false,
				'show_ui' => false,
				'label'   => __( 'Billing', 'rasta-core' ),
			)
		);
	}
);

function rasta_bill_cap() {
	return class_exists( 'WooCommerce' ) ? 'manage_woocommerce' : 'manage_options';
}

function rasta_bill_types() {
	return array(
		'invoice'  => __( 'Invoice', 'rasta-core' ),
		'proforma' => __( 'Pro-forma invoice', 'rasta-core' ),
		'draft'    => __( 'Draft', 'rasta-core' ),
	);
}

function rasta_bill_statuses() {
	return array(
		'unpaid'    => __( 'Unpaid', 'rasta-core' ),
		'partial'   => __( 'Partly paid', 'rasta-core' ),
		'paid'      => __( 'Paid', 'rasta-core' ),
		'overdue'   => __( 'Overdue', 'rasta-core' ),
		'draft'     => __( 'Draft', 'rasta-core' ),
		'cancelled' => __( 'Cancelled', 'rasta-core' ),
	);
}

/* ---------- Settings ---------- */

function rasta_bill_sms_events() {
	return array(
		'issue'  => array( __( 'Invoice issued', 'rasta-core' ), __( '{name}, invoice #{number} for {total} was issued. {link}', 'rasta-core' ) ),
		'paid'   => array( __( 'Payment recorded', 'rasta-core' ), __( 'Payment of {amount} for invoice #{number} received. Balance: {balance}', 'rasta-core' ) ),
		'before' => array( __( 'Reminder before the due date', 'rasta-core' ), __( 'Reminder: invoice #{number} ({balance}) is due on {due}. {link}', 'rasta-core' ) ),
		'after'  => array( __( 'Reminder after the due date', 'rasta-core' ), __( 'Invoice #{number} is overdue. Balance: {balance}. {link}', 'rasta-core' ) ),
		'cancel' => array( __( 'Invoice cancelled', 'rasta-core' ), __( 'Invoice #{number} was cancelled.', 'rasta-core' ) ),
		'admin'  => array( __( 'To the admin mobile when an invoice is issued', 'rasta-core' ), __( 'New invoice #{number} for {name}: {total}', 'rasta-core' ) ),
	);
}

function rasta_bill_settings() {
	$d = array(
		'seller'      => rasta_opt( 'inv_store_name', get_bloginfo( 'name' ) ),
		'seller_info' => rasta_opt( 'inv_store_address' ),
		'currency'    => function_exists( 'get_woocommerce_currency_symbol' ) ? html_entity_decode( get_woocommerce_currency_symbol() ) : '',
		'due_days'    => 0,
		'tax'         => 0,
		'methods'     => implode( "\n", array( __( 'Card to card', 'rasta-core' ), __( 'Bank transfer', 'rasta-core' ), __( 'Cash', 'rasta-core' ) ) ),
		'online'      => 0,
		'auto_order'  => 0,
		'email'       => 0,
		'before_days' => 2,
		'after_days'  => 1,
		'sms_on'      => array(),
	);
	foreach ( rasta_bill_sms_events() as $k => $e ) {
		$d[ 'sms_' . $k ] = $e[1];
	}
	return array_merge( $d, (array) get_option( 'rasta_bill_settings', array() ) );
}

function rasta_bill_money( $n ) {
	$n = (float) $n;
	return trim( number_format_i18n( $n, floor( $n ) == $n ? 0 : 2 ) . ' ' . rasta_bill_settings()['currency'] ); // phpcs:ignore Universal.Operators.StrictComparisons -- float vs float.
}

/* ---------- Data ---------- */

function rasta_bill( $id ) {
	$p = get_post( $id );
	if ( ! $p || 'rasta_bill' !== $p->post_type ) {
		return null;
	}
	$m = function ( $k, $d ) use ( $id ) {
		$v = get_post_meta( $id, '_rasta_bill_' . $k, true );
		return '' === $v ? $d : $v;
	};
	$b = array(
		'id'        => (int) $id,
		'number'    => $m( 'number', $id ),
		'type'      => $m( 'type', 'invoice' ),
		'customer'  => wp_parse_args( (array) $m( 'customer', array() ), array( 'user_id' => 0, 'name' => '', 'mobile' => '', 'email' => '', 'address' => '' ) ),
		'items'     => (array) $m( 'items', array() ),
		'discount'  => (float) $m( 'discount', 0 ),
		'tax'       => (float) $m( 'tax', 0 ),
		'due'       => $m( 'due', '' ),
		'note'      => $m( 'note', '' ),
		'key'       => $m( 'key', '' ),
		'payments'  => (array) $m( 'payments', array() ),
		'cancelled' => (bool) $m( 'cancelled', 0 ),
		'order_id'  => (int) $m( 'order', 0 ),
		'date'      => $p->post_date_gmt,
	);
	$sub = 0;
	foreach ( $b['items'] as $it ) {
		$sub += (float) $it['qty'] * (float) $it['price'];
	}
	$after          = max( 0, $sub - $b['discount'] );
	$b['subtotal']  = $sub;
	$b['tax_total'] = round( $after * $b['tax'] / 100, 2 );
	$b['total']     = $after + $b['tax_total'];
	$b['paid']      = array_sum( wp_list_pluck( $b['payments'], 'amount' ) );
	$b['balance']   = max( 0, $b['total'] - $b['paid'] );
	if ( $b['cancelled'] ) {
		$b['status'] = 'cancelled';
	} elseif ( 'draft' === $b['type'] ) {
		$b['status'] = 'draft';
	} elseif ( $b['total'] > 0 && $b['balance'] <= 0 ) {
		$b['status'] = 'paid';
	} elseif ( $b['due'] && $b['due'] < current_time( 'Y-m-d' ) ) {
		$b['status'] = 'overdue';
	} else {
		$b['status'] = $b['paid'] > 0 ? 'partial' : 'unpaid';
	}
	return $b;
}

/** Keep the queryable "open" flag in step (overdue is worked out on read). */
function rasta_bill_sync( $id ) {
	$b = rasta_bill( $id );
	update_post_meta( $id, '_rasta_bill_open', in_array( $b['status'], array( 'unpaid', 'partial', 'overdue' ), true ) ? 1 : 0 );
	return $b;
}

function rasta_bill_url( array $b ) {
	return add_query_arg(
		array(
			'rasta_bill' => $b['id'],
			'key'        => $b['key'],
		),
		home_url( '/' )
	);
}

/**
 * Create or update a bill. $data: type, customer[], items[] (name, qty, price), discount, tax, due, note.
 * ponytail: numbers come from an option counter; two bills saved in the same instant could share a number.
 */
function rasta_bill_save( $id, array $data ) {
	$types = rasta_bill_types();
	$items = array();
	foreach ( (array) ( isset( $data['items'] ) ? $data['items'] : array() ) as $it ) {
		$name = sanitize_text_field( isset( $it['name'] ) ? $it['name'] : '' );
		if ( '' !== $name ) {
			$items[] = array(
				'name'  => $name,
				'qty'   => max( 0, (float) ( isset( $it['qty'] ) ? $it['qty'] : 1 ) ),
				'price' => max( 0, (float) ( isset( $it['price'] ) ? $it['price'] : 0 ) ),
			);
		}
	}
	$c    = (array) ( isset( $data['customer'] ) ? $data['customer'] : array() );
	$vals = array(
		'type'     => isset( $data['type'], $types[ $data['type'] ] ) ? $data['type'] : 'invoice',
		'customer' => array(
			'user_id' => absint( isset( $c['user_id'] ) ? $c['user_id'] : 0 ),
			'name'    => sanitize_text_field( isset( $c['name'] ) ? $c['name'] : '' ),
			'mobile'  => sanitize_text_field( isset( $c['mobile'] ) ? $c['mobile'] : '' ),
			'email'   => sanitize_email( isset( $c['email'] ) ? $c['email'] : '' ),
			'address' => sanitize_textarea_field( isset( $c['address'] ) ? $c['address'] : '' ),
		),
		'items'    => $items,
		'discount' => max( 0, (float) ( isset( $data['discount'] ) ? $data['discount'] : 0 ) ),
		'tax'      => min( 100, max( 0, (float) ( isset( $data['tax'] ) ? $data['tax'] : 0 ) ) ),
		'due'      => isset( $data['due'] ) && preg_match( '/^\d{4}-\d\d-\d\d$/', $data['due'] ) ? $data['due'] : '',
		'note'     => sanitize_textarea_field( isset( $data['note'] ) ? $data['note'] : '' ),
	);
	if ( ! $id ) {
		$id = wp_insert_post(
			array(
				'post_type'   => 'rasta_bill',
				'post_status' => 'publish',
				'post_title'  => $vals['customer']['name'],
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		$seq = (int) get_option( 'rasta_bill_seq', 1000 ) + 1;
		update_option( 'rasta_bill_seq', $seq, false );
		update_post_meta( $id, '_rasta_bill_number', $seq );
		update_post_meta( $id, '_rasta_bill_key', wp_generate_password( 20, false ) );
	} else {
		wp_update_post(
			array(
				'ID'         => $id,
				'post_title' => $vals['customer']['name'],
			)
		);
	}
	foreach ( $vals as $k => $v ) {
		update_post_meta( $id, '_rasta_bill_' . $k, $v );
	}
	$b = rasta_bill_sync( $id );
	if ( 'draft' !== $b['type'] && ! get_post_meta( $id, '_rasta_bill_issued', true ) ) {
		update_post_meta( $id, '_rasta_bill_issued', time() );
		rasta_bill_notify( $b, 'issue' );
		rasta_bill_notify( $b, 'admin' );
	}
	return $id;
}

function rasta_bill_add_payment( $id, $amount, $method = '', $date = '', $note = '' ) {
	$b = rasta_bill( $id );
	if ( ! $b || $b['cancelled'] || $amount <= 0 || $b['balance'] <= 0 ) {
		return false;
	}
	$amount          = min( (float) $amount, $b['balance'] );
	$b['payments'][] = array(
		'amount' => $amount,
		'method' => sanitize_text_field( $method ),
		'date'   => preg_match( '/^\d{4}-\d\d-\d\d$/', $date ) ? $date : current_time( 'Y-m-d' ),
		'note'   => sanitize_text_field( $note ),
	);
	update_post_meta( $id, '_rasta_bill_payments', $b['payments'] );
	$b = rasta_bill_sync( $id );
	rasta_bill_notify( $b, 'paid', $amount );
	return true;
}

/* ---------- Notices (SMS + email) ---------- */

function rasta_bill_notify( array $b, $event, $amount = 0 ) {
	if ( 'draft' === $b['type'] ) {
		return;
	}
	$set  = rasta_bill_settings();
	$vars = array(
		'name'    => $b['customer']['name'],
		'number'  => $b['number'],
		'total'   => rasta_bill_money( $b['total'] ),
		'balance' => rasta_bill_money( $b['balance'] ),
		'amount'  => rasta_bill_money( $amount ),
		'due'     => $b['due'] ? rasta_display_date( strtotime( $b['due'] ) ) : '',
		'link'    => rasta_bill_url( $b ),
		'site'    => get_bloginfo( 'name' ),
	);
	$text = rasta_sms_template( (string) $set[ 'sms_' . $event ], $vars );
	if ( ! empty( $set['sms_on'][ $event ] ) && function_exists( 'rasta_sms_send' ) ) {
		$to = 'admin' === $event ? rasta_opt( 'admin_mobile' ) : $b['customer']['mobile'];
		if ( $to ) {
			rasta_sms_send( $to, $text );
		}
	}
	if ( 'admin' !== $event && $set['email'] && is_email( $b['customer']['email'] ) ) {
		$types = rasta_bill_types();
		/* translators: 1: document type, 2: number, 3: site name */
		wp_mail( $b['customer']['email'], sprintf( __( '%1$s #%2$s — %3$s', 'rasta-core' ), $types[ $b['type'] ], $b['number'], $vars['site'] ), $text . "\n\n" . $vars['link'] );
	}
}

add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'rasta_bill_reminders' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'rasta_bill_reminders' );
		}
	}
);
add_action( 'rasta_bill_reminders', 'rasta_bill_reminders_run' );

/** Due-date reminders, sent once each: N days before and N days after the due date. */
function rasta_bill_reminders_run() {
	$set   = rasta_bill_settings();
	$today = strtotime( current_time( 'Y-m-d' ) . ' 00:00:00 UTC' );
	$ids   = get_posts(
		array(
			'post_type'   => 'rasta_bill',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => '_rasta_bill_open', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => 1, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	foreach ( $ids as $id ) {
		$b = rasta_bill( $id );
		if ( ! $b['due'] || 'invoice' !== $b['type'] ) {
			continue;
		}
		$days = (int) round( ( strtotime( $b['due'] . ' 00:00:00 UTC' ) - $today ) / DAY_IN_SECONDS );
		foreach ( array( 'before' => (int) $set['before_days'], 'after' => -(int) $set['after_days'] ) as $ev => $want ) {
			if ( $days === $want && ! get_post_meta( $id, '_rasta_bill_rem_' . $ev, true ) ) {
				update_post_meta( $id, '_rasta_bill_rem_' . $ev, time() );
				rasta_bill_notify( $b, $ev );
			}
		}
	}
}

/* ---------- WooCommerce: issue from order, auto-issue, online payment ---------- */

function rasta_bill_from_order( $order ) {
	$items = array();
	foreach ( $order->get_items() as $item ) {
		$items[] = array(
			'name'  => $item->get_name(),
			'qty'   => max( 1, $item->get_quantity() ),
			'price' => (float) $order->get_item_total( $item, true, false ),
		);
	}
	foreach ( array_merge( $order->get_items( 'shipping' ), $order->get_items( 'fee' ) ) as $item ) {
		$items[] = array(
			'name'  => $item->get_name(),
			'qty'   => 1,
			'price' => (float) $item->get_total() + (float) $item->get_total_tax(),
		);
	}
	$id = rasta_bill_save(
		0,
		array(
			'type'     => 'invoice',
			'customer' => array(
				'user_id' => $order->get_customer_id(),
				'name'    => $order->get_formatted_billing_full_name(),
				'mobile'  => $order->get_billing_phone(),
				'email'   => $order->get_billing_email(),
				'address' => wp_strip_all_tags( str_replace( '<br/>', "\n", (string) $order->get_formatted_billing_address() ) ),
			),
			'items'    => $items,
			/* translators: %s: order number */
			'note'     => sprintf( __( 'Order #%s', 'rasta-core' ), $order->get_order_number() ),
		)
	);
	if ( $id ) {
		update_post_meta( $id, '_rasta_bill_order', $order->get_id() );
		$order->update_meta_data( '_rasta_bill_issued', $id );
		$order->save();
		if ( $order->is_paid() ) {
			rasta_bill_add_payment( $id, (float) $order->get_total(), $order->get_payment_method_title(), '', __( 'Paid with the order', 'rasta-core' ) );
		}
	}
	return $id;
}

foreach ( array( 'woocommerce_order_status_processing', 'woocommerce_order_status_completed' ) as $rasta_hook ) {
	add_action(
		$rasta_hook,
		function ( $order_id ) {
			$order = wc_get_order( $order_id );
			if ( ! $order ) {
				return;
			}
			$bill = (int) $order->get_meta( '_rasta_bill' );
			if ( $bill ) { // Online payment of a manual bill.
				if ( ! $order->get_meta( '_rasta_bill_recorded' ) ) {
					$order->update_meta_data( '_rasta_bill_recorded', 1 );
					$order->save();
					/* translators: %s: order number */
					rasta_bill_add_payment( $bill, (float) $order->get_total(), $order->get_payment_method_title(), '', sprintf( __( 'Online payment, order #%s', 'rasta-core' ), $order->get_order_number() ) );
				}
			} elseif ( rasta_bill_settings()['auto_order'] && ! $order->get_meta( '_rasta_bill_issued' ) ) {
				rasta_bill_from_order( $order );
			}
		}
	);
}

foreach ( array( 'admin_post_rasta_bill_online', 'admin_post_nopriv_rasta_bill_online' ) as $rasta_hook ) {
	add_action(
		$rasta_hook,
		function () {
			// Authorised by the bill key, like the view link.
			$b   = rasta_bill( isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0 ); // phpcs:ignore WordPress.Security.NonceVerification
			$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
			if ( ! $b || '' === $key || ! hash_equals( $b['key'], $key ) || ! rasta_bill_settings()['online'] || ! function_exists( 'wc_create_order' ) || $b['balance'] <= 0 || in_array( $b['status'], array( 'draft', 'cancelled' ), true ) ) {
				wp_die( esc_html__( 'This invoice cannot be paid online.', 'rasta-core' ), '', array( 'response' => 403 ) );
			}
			$order = wc_create_order( array( 'customer_id' => $b['customer']['user_id'] ) );
			$fee   = new WC_Order_Item_Fee();
			/* translators: %s: invoice number */
			$fee->set_name( sprintf( __( 'Invoice #%s', 'rasta-core' ), $b['number'] ) );
			$fee->set_amount( $b['balance'] );
			$fee->set_total( $b['balance'] );
			$fee->set_tax_status( 'none' );
			$order->add_item( $fee );
			$order->set_billing_first_name( $b['customer']['name'] );
			$order->set_billing_phone( $b['customer']['mobile'] );
			$order->set_billing_email( $b['customer']['email'] );
			$order->update_meta_data( '_rasta_bill', $b['id'] );
			$order->calculate_totals( false );
			$order->save();
			wp_redirect( $order->get_checkout_payment_url() ); // phpcs:ignore WordPress.Security.SafeRedirect -- own checkout URL.
			exit;
		}
	);
}

/* ---------- Customer view / print ---------- */

add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['rasta_bill'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$b   = rasta_bill( absint( $_GET['rasta_bill'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$key = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$ok  = $b && ( current_user_can( rasta_bill_cap() ) || ( '' !== $key && hash_equals( $b['key'], $key ) && 'draft' !== $b['type'] ) );
		if ( ! $ok ) {
			wp_die( esc_html__( 'You are not allowed to view this document.', 'rasta-core' ), '', array( 'response' => 403 ) );
		}
		nocache_headers();
		header( 'X-Robots-Tag: noindex' );
		$set   = rasta_bill_settings();
		$types = rasta_bill_types();
		$st    = rasta_bill_statuses();
		$items = array();
		foreach ( $b['items'] as $it ) {
			$items[] = array(
				'name'  => $it['name'],
				'sku'   => '',
				'qty'   => $it['qty'],
				'price' => $it['price'],
				'total' => $it['qty'] * $it['price'],
			);
		}
		$totals = array( array( __( 'Subtotal', 'rasta-core' ), esc_html( rasta_bill_money( $b['subtotal'] ) ) ) );
		if ( $b['discount'] ) {
			$totals[] = array( __( 'Discount', 'rasta-core' ), esc_html( rasta_bill_money( $b['discount'] ) ) );
		}
		if ( $b['tax'] ) {
			/* translators: %s: tax percent */
			$totals[] = array( sprintf( __( 'Tax (%s%%)', 'rasta-core' ), number_format_i18n( $b['tax'], 2 ) ), esc_html( rasta_bill_money( $b['tax_total'] ) ) );
		}
		$totals[] = array( __( 'Total', 'rasta-core' ), '<strong>' . esc_html( rasta_bill_money( $b['total'] ) ) . '</strong>' );
		$totals[] = array( __( 'Paid', 'rasta-core' ), esc_html( rasta_bill_money( $b['paid'] ) ) );
		$totals[] = array( __( 'Balance due', 'rasta-core' ), '<strong>' . esc_html( rasta_bill_money( $b['balance'] ) ) . '</strong>' );
		$pay      = '';
		if ( $set['online'] && function_exists( 'wc_create_order' ) && $b['balance'] > 0 && in_array( $b['status'], array( 'unpaid', 'partial', 'overdue' ), true ) ) {
			$pay = add_query_arg(
				array(
					'action' => 'rasta_bill_online',
					'id'     => $b['id'],
					'key'    => $b['key'],
				),
				admin_url( 'admin-post.php' )
			);
		}
		$data = array(
			'doc'          => 'bill',
			'title'        => $types[ $b['type'] ],
			'number'       => $b['number'],
			'number_label' => __( 'Invoice number:', 'rasta-core' ),
			'date'         => rasta_display_date( $b['date'] ),
			'seller'       => array(
				'name'    => $set['seller'],
				'address' => $set['seller_info'],
				'phone'   => rasta_opt( 'inv_store_phone' ),
				'code'    => rasta_opt( 'inv_economic_code' ),
				'logo'    => rasta_opt( 'inv_logo' ),
				'footer'  => rasta_opt( 'inv_footer' ),
			),
			'buyer'        => array(
				'name'     => $b['customer']['name'],
				'phone'    => $b['customer']['mobile'],
				'email'    => $b['customer']['email'],
				'address'  => nl2br( esc_html( $b['customer']['address'] ) ),
				'postcode' => '',
			),
			'items'        => $items,
			'totals'       => $totals,
			'money'        => 'rasta_bill_money',
			/* translators: %s: due date */
			'payment'      => $st[ $b['status'] ] . ( $b['due'] ? ' — ' . sprintf( __( 'due %s', 'rasta-core' ), rasta_display_date( strtotime( $b['due'] ) ) ) : '' ),
			'pay_url'      => $pay,
			'tracking'     => '',
			'delivery'     => '',
			'note'         => $b['note'],
		);
		include RASTA_CORE_DIR . 'templates/invoice.php';
		exit;
	}
);

/* ---------- Admin ---------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'rasta', __( 'Billing', 'rasta-core' ), __( 'Billing', 'rasta-core' ), rasta_bill_cap(), 'rasta-billing', 'rasta_bill_page' );
	},
	20
);

function rasta_bill_admin_url( $args = array() ) {
	return add_query_arg( array_merge( array( 'page' => 'rasta-billing' ), $args ), admin_url( 'admin.php' ) );
}

function rasta_bill_guard( $action ) {
	if ( ! current_user_can( rasta_bill_cap() ) ) {
		wp_die( esc_html__( 'You are not allowed to do this.', 'rasta-core' ), 403 );
	}
	check_admin_referer( $action );
}

function rasta_bill_back( $msg, $args = array() ) {
	wp_safe_redirect( rasta_bill_admin_url( array_merge( $args, array( 'msg' => rawurlencode( $msg ) ) ) ) );
	exit;
}

function rasta_bill_all() {
	$out = array();
	foreach ( get_posts(
		array(
			'post_type'   => 'rasta_bill',
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	) as $id ) {
		$out[] = rasta_bill( $id );
	}
	return $out;
}

function rasta_bill_badge( $status ) {
	$st = rasta_bill_statuses();
	return '<span class="rasta-bill__badge rasta-bill__badge--' . esc_attr( $status ) . '">' . esc_html( $st[ $status ] ) . '</span>';
}

function rasta_bill_page() {
	$tab  = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'list'; // phpcs:ignore WordPress.Security.NonceVerification
	$tabs = array(
		'list'      => array( __( 'Invoices', 'rasta-core' ), 'media-text' ),
		'customers' => array( __( 'Customers & balances', 'rasta-core' ), 'groups' ),
		'settings'  => array( __( 'Billing settings', 'rasta-core' ), 'admin-generic' ),
	);
	$msg  = isset( $_GET['msg'] ) ? sanitize_text_field( wp_unslash( $_GET['msg'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div class="wrap rasta-bill">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Billing', 'rasta-core' ); ?></h1>
		<a class="page-title-action" href="<?php echo esc_url( rasta_bill_admin_url( array( 'tab' => 'edit' ) ) ); ?>"><?php esc_html_e( 'New invoice', 'rasta-core' ); ?></a>
		<a class="page-title-action" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rasta_bill_csv' ), 'rasta_bill_csv' ) ); ?>"><?php esc_html_e( 'Export CSV', 'rasta-core' ); ?></a>
		<hr class="wp-header-end">
		<p class="description"><?php esc_html_e( 'Issue invoices and pro-forma invoices, record payments and follow up on what customers owe.', 'rasta-core' ); ?></p>
		<?php if ( $msg ) : ?><div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div><?php endif; ?>
		<nav class="nav-tab-wrapper">
			<?php foreach ( $tabs as $k => $t ) : ?>
				<a class="nav-tab <?php echo $k === $tab || ( 'edit' === $tab && 'list' === $k ) ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( rasta_bill_admin_url( array( 'tab' => $k ) ) ); ?>"><span class="dashicons dashicons-<?php echo esc_attr( $t[1] ); ?>"></span> <?php echo esc_html( $t[0] ); ?></a>
			<?php endforeach; ?>
		</nav>
		<style>
			.rasta-bill .nav-tab .dashicons{font-size:16px;vertical-align:text-bottom}
			.rasta-bill__cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin:16px 0}
			.rasta-bill__card{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:14px 16px;border-block-start:3px solid #dba617}
			.rasta-bill__card b{display:block;font-size:20px;margin:4px 0}
			.rasta-bill__card small{color:#646970}
			.rasta-bill__bar{height:4px;background:#f0f0f1;border-radius:4px;overflow:hidden;margin-block:6px}.rasta-bill__bar i{display:block;height:100%;background:#00a32a}
			.rasta-bill__box{background:#fff;border:1px solid #dcdcde;border-radius:10px;padding:16px;margin:16px 0}
			.rasta-bill__grid{display:grid;grid-template-columns:2fr 1fr;gap:16px;align-items:start}
			@media (max-width:960px){.rasta-bill__grid{grid-template-columns:1fr}}
			.rasta-bill__fields{display:grid;grid-template-columns:1fr 1fr;gap:10px}.rasta-bill__fields label{display:block;font-weight:600;margin-block-end:4px}.rasta-bill__fields input,.rasta-bill__fields textarea{width:100%}
			.rasta-bill__rows input{width:100%}.rasta-bill__rows td{vertical-align:middle}
			.rasta-bill__sum th{text-align:start;font-weight:400}.rasta-bill__sum td{text-align:end}.rasta-bill__sum tr.total th,.rasta-bill__sum tr.total td{font-weight:700;font-size:15px;border-block-start:1px solid #dcdcde;padding-block-start:8px}
			.rasta-bill__badge{display:inline-block;padding:1px 8px;border-radius:20px;font-size:12px;background:#f0f0f1}
			.rasta-bill__badge--paid{background:#edfaef;color:#00650f}.rasta-bill__badge--overdue{background:#fcf0f1;color:#b32d2e}.rasta-bill__badge--partial{background:#fcf9e8;color:#8a6100}.rasta-bill__badge--cancelled{text-decoration:line-through}
			.rasta-bill__empty{text-align:center;padding:40px 10px}.rasta-bill__empty .dashicons{font-size:40px;width:40px;height:40px;color:#8c8f94}
			.rasta-bill details summary{cursor:pointer;color:#2271b1}
		</style>
		<?php
		if ( 'edit' === $tab ) {
			rasta_bill_edit_view();
		} elseif ( 'customers' === $tab ) {
			rasta_bill_customers_view();
		} elseif ( 'settings' === $tab ) {
			rasta_bill_settings_view();
		} else {
			rasta_bill_list_view();
		}
		?>
	</div>
	<?php
}

function rasta_bill_list_view() {
	$all    = rasta_bill_all();
	$filter = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$q      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$sum    = array_fill_keys( array( 'issued', 'paid', 'month', 'open', 'overdue', 'n_overdue' ), 0 );
	$count  = array_fill_keys( array_keys( rasta_bill_types() ), 0 );
	$month  = current_time( 'Y-m' );
	$types  = rasta_bill_types();
	foreach ( $all as $b ) {
		++$count[ $b['type'] ];
		if ( 'invoice' !== $b['type'] || $b['cancelled'] ) {
			continue;
		}
		$sum['issued'] += $b['total'];
		$sum['paid']   += $b['paid'];
		foreach ( $b['payments'] as $p ) {
			if ( 0 === strpos( $p['date'], $month ) ) {
				$sum['month'] += $p['amount'];
			}
		}
		$sum['open'] += $b['balance'];
		if ( 'overdue' === $b['status'] ) {
			$sum['overdue'] += $b['balance'];
			++$sum['n_overdue'];
		}
	}
	$pct = $sum['issued'] > 0 ? round( 100 * $sum['paid'] / $sum['issued'] ) : 0;
	?>
	<div class="rasta-bill__cards">
		<div class="rasta-bill__card"><small><?php esc_html_e( 'Issued invoices', 'rasta-core' ); ?></small><b><?php echo esc_html( rasta_bill_money( $sum['issued'] ) ); ?></b>
			<?php /* translators: 1: invoices, 2: pro-formas, 3: drafts */ ?>
			<small><?php echo esc_html( sprintf( __( '%1$d invoices · %2$d pro-forma · %3$d drafts', 'rasta-core' ), $count['invoice'], $count['proforma'], $count['draft'] ) ); ?></small></div>
		<div class="rasta-bill__card" style="border-block-start-color:#00a32a"><small><?php esc_html_e( 'Received', 'rasta-core' ); ?></small><b><?php echo esc_html( rasta_bill_money( $sum['paid'] ) ); ?></b>
			<div class="rasta-bill__bar"><i style="width:<?php echo (int) $pct; ?>%"></i></div>
			<?php /* translators: 1: percent collected, 2: amount this month */ ?>
			<small><?php echo esc_html( sprintf( __( '%1$d%% collected · this month %2$s', 'rasta-core' ), $pct, rasta_bill_money( $sum['month'] ) ) ); ?></small></div>
		<div class="rasta-bill__card"><small><?php esc_html_e( 'Outstanding', 'rasta-core' ); ?></small><b><?php echo esc_html( rasta_bill_money( $sum['open'] ) ); ?></b><small><?php esc_html_e( 'Still to be collected from customers', 'rasta-core' ); ?></small></div>
		<div class="rasta-bill__card" style="border-block-start-color:#d63638"><small><?php esc_html_e( 'Overdue', 'rasta-core' ); ?></small><b><?php echo esc_html( rasta_bill_money( $sum['overdue'] ) ); ?></b>
			<?php /* translators: %d: number of invoices */ ?>
			<small><?php echo esc_html( sprintf( _n( '%d overdue invoice', '%d overdue invoices', $sum['n_overdue'], 'rasta-core' ), $sum['n_overdue'] ) ); ?></small></div>
	</div>
	<?php if ( class_exists( 'WooCommerce' ) ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="rasta_bill_from_order"><?php wp_nonce_field( 'rasta_bill_from_order' ); ?>
			<label><?php esc_html_e( 'Issue from order', 'rasta-core' ); ?> <input type="number" name="order_id" min="1" class="small-text" placeholder="#" required></label>
			<button class="button"><?php esc_html_e( 'Issue', 'rasta-core' ); ?></button>
		</form>
	<?php endif; ?>
	<div class="rasta-bill__box">
		<?php if ( ! $all ) : ?>
			<div class="rasta-bill__empty"><span class="dashicons dashicons-media-text"></span><h3><?php esc_html_e( 'No documents issued yet', 'rasta-core' ); ?></h3><p><?php esc_html_e( 'Create your first invoice or pro-forma, or issue one from a WooCommerce order.', 'rasta-core' ); ?></p>
				<a class="button button-primary" href="<?php echo esc_url( rasta_bill_admin_url( array( 'tab' => 'edit' ) ) ); ?>"><?php esc_html_e( 'New invoice', 'rasta-core' ); ?></a></div>
		</div>
			<?php
			return;
		endif;
		?>
		<form method="get" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;margin-block-end:12px">
			<input type="hidden" name="page" value="rasta-billing">
			<?php
			foreach ( array( '' => __( 'All', 'rasta-core' ) ) + rasta_bill_statuses() as $k => $label ) {
				$n = '' === $k ? count( $all ) : count( wp_list_filter( $all, array( 'status' => $k ) ) );
				echo '<a class="button' . ( $filter === $k ? ' button-primary' : '' ) . '" href="' . esc_url( rasta_bill_admin_url( array_filter( array( 'status' => $k ) ) ) ) . '">' . esc_html( $label ) . ' ' . (int) $n . '</a>';
			}
			?>
			<input type="search" name="s" value="<?php echo esc_attr( $q ); ?>" placeholder="<?php esc_attr_e( 'Search number, customer, mobile or email…', 'rasta-core' ); ?>" aria-label="<?php esc_attr_e( 'Search', 'rasta-core' ); ?>" style="margin-inline-start:auto;min-width:260px">
		</form>
		<?php
		$rows    = array_filter(
			$all,
			function ( $b ) use ( $filter, $q ) {
				if ( $filter && $b['status'] !== $filter ) {
					return false;
				}
				return '' === $q || false !== stripos( implode( ' ', array( $b['number'], $b['customer']['name'], $b['customer']['mobile'], $b['customer']['email'] ) ), $q );
			}
		);
		$methods = array_filter( array_map( 'trim', explode( "\n", rasta_bill_settings()['methods'] ) ) );
		?>
		<table class="widefat striped">
			<thead><tr><th>#</th><th><?php esc_html_e( 'Customer', 'rasta-core' ); ?></th><th><?php esc_html_e( 'Type', 'rasta-core' ); ?></th><th><?php esc_html_e( 'Total', 'rasta-core' ); ?></th><th><?php esc_html_e( 'Balance', 'rasta-core' ); ?></th><th><?php esc_html_e( 'Due date', 'rasta-core' ); ?></th><th><?php esc_html_e( 'Status', 'rasta-core' ); ?></th><th></th></tr></thead>
			<tbody>
			<?php if ( ! $rows ) : ?>
				<tr><td colspan="8"><?php esc_html_e( 'Nothing matches.', 'rasta-core' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $b ) : ?>
				<tr>
					<td><a href="<?php echo esc_url( rasta_bill_admin_url( array( 'tab' => 'edit', 'id' => $b['id'] ) ) ); ?>"><strong><?php echo esc_html( $b['number'] ); ?></strong></a><br><small><?php echo esc_html( rasta_display_date( $b['date'] ) ); ?></small></td>
					<td><?php echo esc_html( $b['customer']['name'] ); ?><br><small dir="ltr"><?php echo esc_html( $b['customer']['mobile'] ); ?></small></td>
					<td><?php echo esc_html( $types[ $b['type'] ] ); ?></td>
					<td><?php echo esc_html( rasta_bill_money( $b['total'] ) ); ?></td>
					<td><?php echo esc_html( rasta_bill_money( $b['balance'] ) ); ?></td>
					<td><?php echo esc_html( $b['due'] ? rasta_display_date( strtotime( $b['due'] ) ) : '—' ); ?></td>
					<td><?php echo rasta_bill_badge( $b['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
					<td>
						<a href="<?php echo esc_url( rasta_bill_admin_url( array( 'tab' => 'edit', 'id' => $b['id'] ) ) ); ?>"><?php esc_html_e( 'Edit', 'rasta-core' ); ?></a> |
						<a href="<?php echo esc_url( rasta_bill_url( $b ) ); ?>" target="_blank"><?php esc_html_e( 'View / print', 'rasta-core' ); ?></a>
						<?php if ( $b['balance'] > 0 && in_array( $b['status'], array( 'unpaid', 'partial', 'overdue' ), true ) ) : ?>
							<details><summary><?php esc_html_e( 'Record payment', 'rasta-core' ); ?></summary>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="rasta_bill_pay"><input type="hidden" name="id" value="<?php echo (int) $b['id']; ?>"><?php wp_nonce_field( 'rasta_bill_pay_' . $b['id'] ); ?>
									<p><input type="number" name="amount" step="any" min="0" value="<?php echo esc_attr( $b['balance'] ); ?>" aria-label="<?php esc_attr_e( 'Amount', 'rasta-core' ); ?>" style="width:110px">
									<select name="method" aria-label="<?php esc_attr_e( 'Payment method', 'rasta-core' ); ?>"><?php foreach ( $methods as $mt ) : ?><option><?php echo esc_html( $mt ); ?></option><?php endforeach; ?></select>
									<input type="date" name="date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" aria-label="<?php esc_attr_e( 'Date', 'rasta-core' ); ?>"></p>
									<p><input type="text" name="note" placeholder="<?php esc_attr_e( 'Reference / note', 'rasta-core' ); ?>" aria-label="<?php esc_attr_e( 'Reference / note', 'rasta-core' ); ?>"> <button class="button button-primary"><?php esc_html_e( 'Save payment', 'rasta-core' ); ?></button></p>
								</form>
							</details>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
	</div>
	<?php
}

function rasta_bill_edit_view() {
	$id  = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$b   = $id ? rasta_bill( $id ) : null;
	$set = rasta_bill_settings();
	if ( ! $b ) {
		$id = 0;
		$b  = array(
			'type'     => 'invoice',
			'customer' => array( 'user_id' => 0, 'name' => '', 'mobile' => '', 'email' => '', 'address' => '' ),
			'items'    => array( array( 'name' => '', 'qty' => 1, 'price' => 0 ) ),
			'discount' => 0,
			'tax'      => (float) $set['tax'],
			'due'      => (int) $set['due_days'] ? gmdate( 'Y-m-d', strtotime( current_time( 'Y-m-d' ) ) + DAY_IN_SECONDS * (int) $set['due_days'] ) : '',
			'note'     => '',
			'payments' => array(),
			'status'   => '',
		);
	}
	if ( ! $b['items'] ) {
		$b['items'] = array( array( 'name' => '', 'qty' => 1, 'price' => 0 ) );
	}
	// ponytail: the customer picker lists the 500 newest users; switch to AJAX search for bigger stores.
	$users = get_users(
		array(
			'number'  => 500,
			'orderby' => 'registered',
			'order'   => 'DESC',
		)
	);
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="rasta-bill-form">
		<input type="hidden" name="action" value="rasta_bill_save"><input type="hidden" name="id" value="<?php echo (int) $id; ?>"><?php wp_nonce_field( 'rasta_bill_save' ); ?>
		<?php /* translators: %s: number */ ?>
		<h2><?php echo $id ? esc_html( sprintf( __( 'Document #%s', 'rasta-core' ), $b['number'] ) ) . ' ' . rasta_bill_badge( $b['status'] ) : esc_html__( 'New document', 'rasta-core' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h2>
		<div class="rasta-bill__grid">
			<div>
				<div class="rasta-bill__box">
					<h3><?php esc_html_e( 'Customer', 'rasta-core' ); ?></h3>
					<p><label for="rasta-bill-pick"><?php esc_html_e( 'Pick a store customer (optional)', 'rasta-core' ); ?></label><br>
						<input type="search" id="rasta-bill-pick" list="rasta-bill-users" class="regular-text" placeholder="<?php esc_attr_e( 'Name, email or mobile…', 'rasta-core' ); ?>"></p>
					<datalist id="rasta-bill-users">
						<?php
						foreach ( $users as $u ) {
							$mob = get_user_meta( $u->ID, 'rasta_mobile', true );
							$mob = $mob ? $mob : get_user_meta( $u->ID, 'billing_phone', true );
							$adr = trim( get_user_meta( $u->ID, 'billing_city', true ) . ' ' . get_user_meta( $u->ID, 'billing_address_1', true ) );
							echo '<option value="' . esc_attr( $u->display_name . ' — ' . $u->user_email . ( $mob ? ' — ' . $mob : '' ) ) . '" data-id="' . (int) $u->ID . '" data-name="' . esc_attr( $u->display_name ) . '" data-email="' . esc_attr( $u->user_email ) . '" data-mobile="' . esc_attr( $mob ) . '" data-address="' . esc_attr( $adr ) . '"></option>';
						}
						?>
					</datalist>
					<input type="hidden" name="customer[user_id]" id="rasta-bill-uid" value="<?php echo (int) $b['customer']['user_id']; ?>">
					<div class="rasta-bill__fields">
						<div><label for="rasta-bill-name"><?php esc_html_e( 'Customer name', 'rasta-core' ); ?> *</label><input id="rasta-bill-name" name="customer[name]" required value="<?php echo esc_attr( $b['customer']['name'] ); ?>"></div>
						<div><label for="rasta-bill-mobile"><?php esc_html_e( 'Mobile', 'rasta-core' ); ?></label><input id="rasta-bill-mobile" name="customer[mobile]" dir="ltr" placeholder="09xxxxxxxxx" value="<?php echo esc_attr( $b['customer']['mobile'] ); ?>"><small class="description"><?php esc_html_e( 'For invoice SMS', 'rasta-core' ); ?></small></div>
						<div><label for="rasta-bill-email"><?php esc_html_e( 'Email', 'rasta-core' ); ?></label><input id="rasta-bill-email" type="email" name="customer[email]" dir="ltr" value="<?php echo esc_attr( $b['customer']['email'] ); ?>"></div>
						<div><label for="rasta-bill-address"><?php esc_html_e( 'Address and details', 'rasta-core' ); ?></label><textarea id="rasta-bill-address" name="customer[address]" rows="2"><?php echo esc_textarea( $b['customer']['address'] ); ?></textarea></div>
					</div>
				</div>
				<div class="rasta-bill__box">
					<h3><?php esc_html_e( 'Rows', 'rasta-core' ); ?></h3>
					<table class="widefat rasta-bill__rows">
						<thead><tr><th style="width:30px">#</th><th><?php esc_html_e( 'Product / service', 'rasta-core' ); ?></th><th style="width:90px"><?php esc_html_e( 'Qty', 'rasta-core' ); ?></th><th style="width:140px"><?php esc_html_e( 'Unit price', 'rasta-core' ); ?></th><th style="width:130px"><?php esc_html_e( 'Total', 'rasta-core' ); ?></th><th style="width:40px"></th></tr></thead>
						<tbody id="rasta-bill-rows">
						<?php foreach ( array_values( $b['items'] ) as $i => $it ) : ?>
							<tr>
								<td class="n"><?php echo (int) $i + 1; ?></td>
								<td><input name="items[<?php echo (int) $i; ?>][name]" value="<?php echo esc_attr( $it['name'] ); ?>" placeholder="<?php esc_attr_e( 'Product or service name', 'rasta-core' ); ?>" aria-label="<?php esc_attr_e( 'Product / service', 'rasta-core' ); ?>"></td>
								<td><input type="number" step="any" min="0" name="items[<?php echo (int) $i; ?>][qty]" value="<?php echo esc_attr( $it['qty'] ); ?>" class="q" aria-label="<?php esc_attr_e( 'Qty', 'rasta-core' ); ?>"></td>
								<td><input type="number" step="any" min="0" name="items[<?php echo (int) $i; ?>][price]" value="<?php echo esc_attr( $it['price'] ); ?>" class="p" aria-label="<?php esc_attr_e( 'Unit price', 'rasta-core' ); ?>"></td>
								<td class="t">0</td>
								<td><button type="button" class="button-link rasta-bill-del" aria-label="<?php esc_attr_e( 'Remove row', 'rasta-core' ); ?>"><span class="dashicons dashicons-trash"></span></button></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<p><button type="button" class="button" id="rasta-bill-add">+ <?php esc_html_e( 'Add row', 'rasta-core' ); ?></button></p>
				</div>
				<div class="rasta-bill__box">
					<h3><label for="rasta-bill-note"><?php esc_html_e( 'Notes', 'rasta-core' ); ?></label></h3>
					<textarea id="rasta-bill-note" name="note" rows="3" class="large-text" placeholder="<?php esc_attr_e( 'Payment terms, account number, a note for the customer…', 'rasta-core' ); ?>"><?php echo esc_textarea( $b['note'] ); ?></textarea>
				</div>
				<?php if ( $b['payments'] ) : ?>
					<div class="rasta-bill__box">
						<h3><?php esc_html_e( 'Payments', 'rasta-core' ); ?></h3>
						<table class="widefat striped"><tbody>
						<?php foreach ( $b['payments'] as $p ) : ?>
							<tr><td><?php echo esc_html( rasta_display_date( strtotime( $p['date'] ) ) ); ?></td><td><?php echo esc_html( rasta_bill_money( $p['amount'] ) ); ?></td><td><?php echo esc_html( $p['method'] ); ?></td><td><?php echo esc_html( $p['note'] ); ?></td></tr>
						<?php endforeach; ?>
						</tbody></table>
					</div>
				<?php endif; ?>
			</div>
			<div>
				<div class="rasta-bill__box">
					<h3><?php esc_html_e( 'Document type', 'rasta-core' ); ?></h3>
					<?php foreach ( rasta_bill_types() as $k => $label ) : ?>
						<label style="margin-inline-end:10px"><input type="radio" name="type" value="<?php echo esc_attr( $k ); ?>" <?php checked( $b['type'], $k ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
					<p class="description"><?php esc_html_e( 'Drafts are not sent to the customer and do not count as owed.', 'rasta-core' ); ?></p>
				</div>
				<div class="rasta-bill__box">
					<h3><label for="rasta-bill-due"><?php esc_html_e( 'Payment due date', 'rasta-core' ); ?></label></h3>
					<input type="date" id="rasta-bill-due" name="due" value="<?php echo esc_attr( $b['due'] ); ?>">
					<p class="description"><?php esc_html_e( 'Empty = no due date', 'rasta-core' ); ?></p>
					<p>
						<?php foreach ( array( 7, 14, 30 ) as $d ) : ?>
							<?php /* translators: %d: days */ ?>
							<button type="button" class="button button-small rasta-bill-due" data-days="<?php echo (int) $d; ?>"><?php echo esc_html( sprintf( __( '%d days', 'rasta-core' ), $d ) ); ?></button>
						<?php endforeach; ?>
						<button type="button" class="button button-small rasta-bill-due" data-days="0"><?php esc_html_e( 'None', 'rasta-core' ); ?></button>
					</p>
				</div>
				<div class="rasta-bill__box">
					<?php /* translators: %s: currency */ ?>
					<h3><?php echo esc_html( sprintf( __( 'Totals (%s)', 'rasta-core' ), $set['currency'] ) ); ?></h3>
					<table class="rasta-bill__sum" style="width:100%">
						<tr><th><?php esc_html_e( 'Rows total', 'rasta-core' ); ?></th><td id="rasta-bill-sub">0</td></tr>
						<tr><th><label for="rasta-bill-discount"><?php esc_html_e( 'Discount amount', 'rasta-core' ); ?></label></th><td><input type="number" step="any" min="0" id="rasta-bill-discount" name="discount" value="<?php echo esc_attr( $b['discount'] ); ?>" style="width:110px"></td></tr>
						<tr><th><label for="rasta-bill-tax"><?php esc_html_e( 'Tax (%)', 'rasta-core' ); ?></label></th><td><input type="number" step="any" min="0" max="100" id="rasta-bill-tax" name="tax" value="<?php echo esc_attr( $b['tax'] ); ?>" style="width:110px"></td></tr>
						<tr><th><?php esc_html_e( 'Tax amount', 'rasta-core' ); ?></th><td id="rasta-bill-taxv">0</td></tr>
						<tr class="total"><th><?php esc_html_e( 'Grand total', 'rasta-core' ); ?></th><td id="rasta-bill-total">0</td></tr>
					</table>
					<p><button class="button button-primary button-large" style="width:100%"><?php esc_html_e( 'Save document', 'rasta-core' ); ?></button></p>
					<?php if ( $id ) : ?>
						<p><a class="button" style="width:100%;text-align:center" target="_blank" href="<?php echo esc_url( rasta_bill_url( $b ) ); ?>"><?php esc_html_e( 'View / print', 'rasta-core' ); ?></a></p>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</form>
	<?php if ( $id ) : ?>
		<p>
			<?php if ( ! $b['cancelled'] ) : ?>
				<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rasta_bill_cancel&id=' . $id ), 'rasta_bill_cancel_' . $id ) ); ?>"><?php esc_html_e( 'Cancel document', 'rasta-core' ); ?></a>
			<?php endif; ?>
			<a class="button-link-delete" style="margin-inline-start:8px" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rasta_bill_delete&id=' . $id ), 'rasta_bill_delete_' . $id ) ); ?>"><?php esc_html_e( 'Delete permanently', 'rasta-core' ); ?></a>
		</p>
	<?php endif; ?>
	<script>
	( function () {
		var body = document.getElementById( 'rasta-bill-rows' ), f = new Intl.NumberFormat( document.documentElement.lang || undefined );
		function num( el ) { return parseFloat( el && el.value ) || 0; }
		function calc() {
			var sub = 0;
			body.querySelectorAll( 'tr' ).forEach( function ( tr, i ) {
				var t = num( tr.querySelector( '.q' ) ) * num( tr.querySelector( '.p' ) );
				sub += t; tr.querySelector( '.t' ).textContent = f.format( t ); tr.querySelector( '.n' ).textContent = i + 1;
				tr.querySelectorAll( 'input' ).forEach( function ( inp ) { inp.name = inp.name.replace( /items\[\d+\]/, 'items[' + i + ']' ); } );
			} );
			var after = Math.max( 0, sub - num( document.getElementById( 'rasta-bill-discount' ) ) ), tax = Math.round( after * num( document.getElementById( 'rasta-bill-tax' ) ) ) / 100;
			document.getElementById( 'rasta-bill-sub' ).textContent = f.format( sub );
			document.getElementById( 'rasta-bill-taxv' ).textContent = f.format( tax );
			document.getElementById( 'rasta-bill-total' ).textContent = f.format( after + tax );
		}
		document.getElementById( 'rasta-bill-form' ).addEventListener( 'input', calc );
		document.getElementById( 'rasta-bill-add' ).addEventListener( 'click', function () {
			var tr = body.querySelector( 'tr' ).cloneNode( true );
			tr.querySelectorAll( 'input' ).forEach( function ( inp ) { inp.value = inp.classList.contains( 'q' ) ? 1 : ( inp.classList.contains( 'p' ) ? 0 : '' ); } );
			body.appendChild( tr ); calc(); tr.querySelector( 'input' ).focus();
		} );
		body.addEventListener( 'click', function ( e ) {
			var b = e.target.closest( '.rasta-bill-del' );
			if ( b && body.children.length > 1 ) { b.closest( 'tr' ).remove(); calc(); }
		} );
		document.querySelectorAll( '.rasta-bill-due' ).forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				var d = +b.dataset.days;
				document.getElementById( 'rasta-bill-due' ).value = d ? new Date( Date.now() + d * 864e5 ).toISOString().slice( 0, 10 ) : '';
			} );
		} );
		document.getElementById( 'rasta-bill-pick' ).addEventListener( 'change', function () {
			var v = this.value, o = Array.prototype.find.call( document.querySelectorAll( '#rasta-bill-users option' ), function ( x ) { return x.value === v; } );
			if ( ! o ) { return; }
			document.getElementById( 'rasta-bill-uid' ).value = o.dataset.id;
			[ 'name', 'email', 'mobile', 'address' ].forEach( function ( k ) { if ( o.dataset[ k ] ) { document.getElementById( 'rasta-bill-' + k ).value = o.dataset[ k ]; } } );
		} );
		calc();
	} )();
	</script>
	<?php
}

function rasta_bill_customers_view() {
	$cust = array();
	foreach ( rasta_bill_all() as $b ) {
		if ( 'invoice' !== $b['type'] || $b['cancelled'] ) {
			continue;
		}
		$c   = $b['customer'];
		$key = $c['user_id'] ? 'u' . $c['user_id'] : strtolower( $c['mobile'] ? $c['mobile'] : ( $c['email'] ? $c['email'] : $c['name'] ) );
		if ( ! isset( $cust[ $key ] ) ) {
			$cust[ $key ] = array( 'c' => $c, 'n' => 0, 'total' => 0, 'paid' => 0, 'balance' => 0, 'overdue' => 0 );
		}
		++$cust[ $key ]['n'];
		$cust[ $key ]['total']   += $b['total'];
		$cust[ $key ]['paid']    += $b['paid'];
		$cust[ $key ]['balance'] += $b['balance'];
		$cust[ $key ]['overdue'] += 'overdue' === $b['status'] ? $b['balance'] : 0;
	}
	uasort(
		$cust,
		function ( $a, $b ) {
			return $b['balance'] <=> $a['balance'];
		}
	);
	?>
	<div class="rasta-bill__box">
		<h3><?php esc_html_e( 'Customers and balances', 'rasta-core' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Worked out from issued invoices. Biggest debtors first.', 'rasta-core' ); ?></p>
		<?php if ( ! $cust ) : ?>
			<div class="rasta-bill__empty"><span class="dashicons dashicons-groups"></span><h3><?php esc_html_e( 'No customers with issued invoices yet', 'rasta-core' ); ?></h3></div>
		<?php else : ?>
			<table class="widefat striped">
				<thead><tr><th><?php esc_html_e( 'Customer', 'rasta-core' ); ?></th><th><?php esc_html_e( 'Invoices', 'rasta-core' ); ?></th><th><?php esc_html_e( 'Total', 'rasta-core' ); ?></th><th><?php esc_html_e( 'Paid', 'rasta-core' ); ?></th><th><?php esc_html_e( 'Balance', 'rasta-core' ); ?></th><th><?php esc_html_e( 'Overdue', 'rasta-core' ); ?></th></tr></thead>
				<tbody>
				<?php foreach ( $cust as $r ) : ?>
					<tr>
						<td><a href="<?php echo esc_url( rasta_bill_admin_url( array( 's' => $r['c']['mobile'] ? $r['c']['mobile'] : $r['c']['name'] ) ) ); ?>"><?php echo esc_html( $r['c']['name'] ); ?></a><br><small dir="ltr"><?php echo esc_html( trim( $r['c']['mobile'] . ' ' . $r['c']['email'] ) ); ?></small></td>
						<td><?php echo (int) $r['n']; ?></td>
						<td><?php echo esc_html( rasta_bill_money( $r['total'] ) ); ?></td>
						<td><?php echo esc_html( rasta_bill_money( $r['paid'] ) ); ?></td>
						<td><strong><?php echo esc_html( rasta_bill_money( $r['balance'] ) ); ?></strong></td>
						<td><?php echo $r['overdue'] ? '<span style="color:#b32d2e">' . esc_html( rasta_bill_money( $r['overdue'] ) ) . '</span>' : '—'; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>
	<?php
}

function rasta_bill_settings_view() {
	$s  = rasta_bill_settings();
	$sw = function ( $k, $title, $desc ) use ( $s ) {
		echo '<tr><th scope="row">' . esc_html( $title ) . '</th><td><label><input type="checkbox" name="s[' . esc_attr( $k ) . ']" value="1" ' . checked( ! empty( $s[ $k ] ), true, false ) . '> ' . esc_html( $desc ) . '</label></td></tr>';
	};
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="rasta-bill__box">
		<input type="hidden" name="action" value="rasta_bill_settings"><?php wp_nonce_field( 'rasta_bill_settings' ); ?>
		<p class="description"><?php esc_html_e( 'Turning the billing module off (Rasta → Settings → Modules) keeps every document; old orders are not imported automatically.', 'rasta-core' ); ?></p>
		<table class="form-table" role="presentation">
			<?php
			if ( class_exists( 'WooCommerce' ) ) {
				$sw( 'online', __( 'Online payment', 'rasta-core' ), __( 'Customers can pay the balance with the store’s payment gateways (only when the invoice currency matches WooCommerce).', 'rasta-core' ) );
				$sw( 'auto_order', __( 'Auto-issue for paid orders', 'rasta-core' ), __( 'Issue an invoice for every new paid order; amounts use the WooCommerce currency.', 'rasta-core' ) );
			}
			$sw( 'email', __( 'Email the customer', 'rasta-core' ), __( 'Issue, payment, reminder and cancel notices by email (SMS is set below).', 'rasta-core' ) );
			?>
			<tr><th scope="row"><label for="rb-seller"><?php esc_html_e( 'Seller name', 'rasta-core' ); ?></label></th><td><input id="rb-seller" class="regular-text" name="s[seller]" value="<?php echo esc_attr( $s['seller'] ); ?>"></td></tr>
			<tr><th scope="row"><label for="rb-info"><?php esc_html_e( 'Seller details', 'rasta-core' ); ?></label></th><td><textarea id="rb-info" class="large-text" rows="3" name="s[seller_info]" placeholder="<?php esc_attr_e( 'Address, phone, national / economic ID…', 'rasta-core' ); ?>"><?php echo esc_textarea( $s['seller_info'] ); ?></textarea></td></tr>
			<tr><th scope="row"><label for="rb-cur"><?php esc_html_e( 'Currency for manual invoices', 'rasta-core' ); ?></label></th><td><input id="rb-cur" class="small-text" name="s[currency]" value="<?php echo esc_attr( $s['currency'] ); ?>"></td></tr>
			<tr><th scope="row"><label for="rb-due"><?php esc_html_e( 'Default payment term (days)', 'rasta-core' ); ?></label></th><td><input id="rb-due" type="number" min="0" max="365" class="small-text" name="s[due_days]" value="<?php echo esc_attr( $s['due_days'] ); ?>"> <span class="description"><?php esc_html_e( '0 = no due date', 'rasta-core' ); ?></span></td></tr>
			<tr><th scope="row"><label for="rb-tax"><?php esc_html_e( 'Default tax rate (%)', 'rasta-core' ); ?></label></th><td><input id="rb-tax" type="number" min="0" max="100" step="any" class="small-text" name="s[tax]" value="<?php echo esc_attr( $s['tax'] ); ?>"></td></tr>
			<tr><th scope="row"><label for="rb-methods"><?php esc_html_e( 'Payment methods', 'rasta-core' ); ?></label></th><td><textarea id="rb-methods" rows="4" class="regular-text" name="s[methods]"><?php echo esc_textarea( $s['methods'] ); ?></textarea><p class="description"><?php esc_html_e( 'One per line; offered when you record a payment.', 'rasta-core' ); ?></p></td></tr>
		</table>
		<h2><?php esc_html_e( 'Invoice SMS', 'rasta-core' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Placeholders: {name} {number} {total} {balance} {amount} {due} {link} {site}. Uses the SMS panel provider.', 'rasta-core' ); ?></p>
		<table class="form-table" role="presentation">
			<?php foreach ( rasta_bill_sms_events() as $k => $e ) : ?>
				<tr><th scope="row"><label><input type="checkbox" name="s[sms_on][<?php echo esc_attr( $k ); ?>]" value="1" <?php checked( ! empty( $s['sms_on'][ $k ] ) ); ?>> <?php echo esc_html( $e[0] ); ?></label></th>
					<td><textarea class="large-text" rows="2" name="s[sms_<?php echo esc_attr( $k ); ?>]" aria-label="<?php echo esc_attr( $e[0] ); ?>"><?php echo esc_textarea( $s[ 'sms_' . $k ] ); ?></textarea>
					<?php if ( 'before' === $k || 'after' === $k ) : ?>
						<label><input type="number" min="1" max="60" class="small-text" name="s[<?php echo esc_attr( $k ); ?>_days]" value="<?php echo esc_attr( $s[ $k . '_days' ] ); ?>"> <?php echo esc_html( 'before' === $k ? __( 'days before the due date', 'rasta-core' ) : __( 'days after the due date', 'rasta-core' ) ); ?></label>
					<?php endif; ?></td></tr>
			<?php endforeach; ?>
		</table>
		<?php submit_button( __( 'Save settings', 'rasta-core' ) ); ?>
	</form>
	<?php
}

/* ---------- Admin actions ---------- */

add_action(
	'admin_post_rasta_bill_save',
	function () {
		rasta_bill_guard( 'rasta_bill_save' );
		$id   = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$data = array(
			'type'     => isset( $_POST['type'] ) ? sanitize_key( $_POST['type'] ) : 'invoice',
			'customer' => isset( $_POST['customer'] ) ? (array) wp_unslash( $_POST['customer'] ) : array(), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized in rasta_bill_save().
			'items'    => isset( $_POST['items'] ) ? (array) wp_unslash( $_POST['items'] ) : array(), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized in rasta_bill_save().
			'discount' => isset( $_POST['discount'] ) ? sanitize_text_field( wp_unslash( $_POST['discount'] ) ) : 0,
			'tax'      => isset( $_POST['tax'] ) ? sanitize_text_field( wp_unslash( $_POST['tax'] ) ) : 0,
			'due'      => isset( $_POST['due'] ) ? sanitize_text_field( wp_unslash( $_POST['due'] ) ) : '',
			'note'     => isset( $_POST['note'] ) ? wp_unslash( $_POST['note'] ) : '', // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized in rasta_bill_save().
		);
		if ( $id && ! rasta_bill( $id ) ) {
			$id = 0;
		}
		$id = rasta_bill_save( $id, $data );
		rasta_bill_back( __( 'Document saved.', 'rasta-core' ), array( 'tab' => 'edit', 'id' => $id ) );
	}
);

add_action(
	'admin_post_rasta_bill_pay',
	function () {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		rasta_bill_guard( 'rasta_bill_pay_' . $id );
		$ok = rasta_bill_add_payment(
			$id,
			isset( $_POST['amount'] ) ? (float) $_POST['amount'] : 0,
			isset( $_POST['method'] ) ? sanitize_text_field( wp_unslash( $_POST['method'] ) ) : '',
			isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : '',
			isset( $_POST['note'] ) ? sanitize_text_field( wp_unslash( $_POST['note'] ) ) : ''
		);
		rasta_bill_back( $ok ? __( 'Payment recorded.', 'rasta-core' ) : __( 'The payment was not recorded.', 'rasta-core' ) );
	}
);

add_action(
	'admin_post_rasta_bill_cancel',
	function () {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		rasta_bill_guard( 'rasta_bill_cancel_' . $id );
		if ( rasta_bill( $id ) ) {
			update_post_meta( $id, '_rasta_bill_cancelled', 1 );
			rasta_bill_notify( rasta_bill_sync( $id ), 'cancel' );
		}
		rasta_bill_back( __( 'Document cancelled.', 'rasta-core' ), array( 'tab' => 'edit', 'id' => $id ) );
	}
);

add_action(
	'admin_post_rasta_bill_delete',
	function () {
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		rasta_bill_guard( 'rasta_bill_delete_' . $id );
		if ( rasta_bill( $id ) ) {
			wp_delete_post( $id, true );
		}
		rasta_bill_back( __( 'Document deleted.', 'rasta-core' ) );
	}
);

add_action(
	'admin_post_rasta_bill_from_order',
	function () {
		rasta_bill_guard( 'rasta_bill_from_order' );
		$order = function_exists( 'wc_get_order' ) && isset( $_POST['order_id'] ) ? wc_get_order( absint( $_POST['order_id'] ) ) : null;
		if ( ! $order ) {
			rasta_bill_back( __( 'Order not found.', 'rasta-core' ) );
		}
		$done = (int) $order->get_meta( '_rasta_bill_issued' );
		if ( $done && rasta_bill( $done ) ) {
			rasta_bill_back( __( 'This order already has an invoice.', 'rasta-core' ), array( 'tab' => 'edit', 'id' => $done ) );
		}
		$id = rasta_bill_from_order( $order );
		rasta_bill_back( __( 'Invoice issued from the order.', 'rasta-core' ), array( 'tab' => 'edit', 'id' => $id ) );
	}
);

add_action(
	'admin_post_rasta_bill_settings',
	function () {
		rasta_bill_guard( 'rasta_bill_settings' );
		$in  = isset( $_POST['s'] ) ? (array) wp_unslash( $_POST['s'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per key below.
		$out = array(
			'seller'      => sanitize_text_field( isset( $in['seller'] ) ? $in['seller'] : '' ),
			'seller_info' => sanitize_textarea_field( isset( $in['seller_info'] ) ? $in['seller_info'] : '' ),
			'currency'    => sanitize_text_field( isset( $in['currency'] ) ? $in['currency'] : '' ),
			'due_days'    => min( 365, absint( isset( $in['due_days'] ) ? $in['due_days'] : 0 ) ),
			'tax'         => min( 100, max( 0, (float) ( isset( $in['tax'] ) ? $in['tax'] : 0 ) ) ),
			'methods'     => sanitize_textarea_field( isset( $in['methods'] ) ? $in['methods'] : '' ),
			'online'      => empty( $in['online'] ) ? 0 : 1,
			'auto_order'  => empty( $in['auto_order'] ) ? 0 : 1,
			'email'       => empty( $in['email'] ) ? 0 : 1,
			'before_days' => max( 1, min( 60, absint( isset( $in['before_days'] ) ? $in['before_days'] : 2 ) ) ),
			'after_days'  => max( 1, min( 60, absint( isset( $in['after_days'] ) ? $in['after_days'] : 1 ) ) ),
			'sms_on'      => array(),
		);
		foreach ( rasta_bill_sms_events() as $k => $e ) {
			$out['sms_on'][ $k ] = empty( $in['sms_on'][ $k ] ) ? 0 : 1;
			$out[ 'sms_' . $k ]  = sanitize_textarea_field( isset( $in[ 'sms_' . $k ] ) ? $in[ 'sms_' . $k ] : '' );
		}
		update_option( 'rasta_bill_settings', $out, false );
		rasta_bill_back( __( 'Settings saved.', 'rasta-core' ), array( 'tab' => 'settings' ) );
	}
);

add_action(
	'admin_post_rasta_bill_csv',
	function () {
		rasta_bill_guard( 'rasta_bill_csv' );
		$types = rasta_bill_types();
		$st    = rasta_bill_statuses();
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=invoices-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- UTF-8 BOM so Excel reads Persian.
		$cell = function ( $v ) {
			$v = (string) $v;
			return preg_match( '/^[=+\-@\t\r]/', $v ) ? "'" . $v : $v; // Block spreadsheet formula injection.
		};
		fputcsv( $out, array( 'number', 'type', 'status', 'date', 'customer', 'mobile', 'email', 'total', 'paid', 'balance', 'due' ) );
		foreach ( rasta_bill_all() as $b ) {
			fputcsv( $out, array_map( $cell, array( $b['number'], $types[ $b['type'] ], $st[ $b['status'] ], $b['date'], $b['customer']['name'], $b['customer']['mobile'], $b['customer']['email'], $b['total'], $b['paid'], $b['balance'], $b['due'] ) ) );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}
);
