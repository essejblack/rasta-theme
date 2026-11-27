<?php
/**
 * Ticketing. Ticket = private CPT `rasta_ticket` (author = customer, content = first message).
 * Replies = comments of type `rasta_ticket_reply`. Status/priority/order in post meta.
 */

defined( 'ABSPATH' ) || exit;

const RASTA_TICKET_REPLY = 'rasta_ticket_reply';

function rasta_ticket_statuses() {
	return array(
		'open'     => __( 'Awaiting reply', 'rasta-core' ),
		'answered' => __( 'Answered', 'rasta-core' ),
		'closed'   => __( 'Closed', 'rasta-core' ),
	);
}

function rasta_ticket_priorities() {
	return array(
		'low'    => __( 'Low', 'rasta-core' ),
		'normal' => __( 'Normal', 'rasta-core' ),
		'high'   => __( 'High', 'rasta-core' ),
	);
}

function rasta_ticket_label( $map, $key ) {
	$all = call_user_func( $map );
	return isset( $all[ $key ] ) ? $all[ $key ] : $key;
}

add_action(
	'init',
	function () {
		register_post_type(
			'rasta_ticket',
			array(
				'labels'          => array(
					'name'          => __( 'Tickets', 'rasta-core' ),
					'singular_name' => __( 'Ticket', 'rasta-core' ),
					'edit_item'     => __( 'Ticket', 'rasta-core' ),
					'search_items'  => __( 'Search tickets', 'rasta-core' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'rasta',
				'supports'        => array( 'title', 'author' ),
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
			)
		);
		register_taxonomy(
			'rasta_ticket_dept',
			'rasta_ticket',
			array(
				'labels'            => array(
					'name'          => __( 'Departments', 'rasta-core' ),
					'singular_name' => __( 'Department', 'rasta-core' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'hierarchical'      => true,
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'rasta', __( 'Departments', 'rasta-core' ), __( 'Departments', 'rasta-core' ), 'manage_categories', 'edit-tags.php?taxonomy=rasta_ticket_dept&post_type=rasta_ticket' );
	},
	20
);

/**
 * Hide ticket replies from the normal Comments screen and widgets.
 */
add_action(
	'pre_get_comments',
	function ( $q ) {
		if ( empty( $q->query_vars['type'] ) && empty( $q->query_vars['post_type'] ) ) {
			$q->query_vars['type__not_in'] = array_merge( array_filter( (array) $q->query_vars['type__not_in'] ), array( RASTA_TICKET_REPLY ) );
		}
	}
);

function rasta_ticket_replies( $ticket_id ) {
	return get_comments(
		array(
			'post_id' => $ticket_id,
			'type'    => RASTA_TICKET_REPLY,
			'order'   => 'ASC',
			'status'  => 'approve',
		)
	);
}

function rasta_ticket_add_reply( $ticket_id, $user_id, $text, $is_staff ) {
	$user = get_userdata( $user_id );
	$cid  = wp_insert_comment(
		array(
			'comment_post_ID'      => $ticket_id,
			'comment_content'      => $text,
			'comment_type'         => RASTA_TICKET_REPLY,
			'user_id'              => $user_id,
			'comment_author'       => $user ? $user->display_name : '',
			'comment_author_email' => $user ? $user->user_email : '',
			'comment_approved'     => 1,
		)
	);
	if ( $cid && $is_staff ) {
		update_comment_meta( $cid, '_rasta_staff', 1 );
	}
	update_post_meta( $ticket_id, '_rasta_status', $is_staff ? 'answered' : 'open' );
	rasta_ticket_notify( $ticket_id, $is_staff );
	return $cid;
}

/**
 * Staff reply → notify customer. Customer message → notify admin.
 */
function rasta_ticket_notify( $ticket_id, $to_customer ) {
	$ticket = get_post( $ticket_id );
	$vars   = array(
		'id'    => $ticket_id,
		'title' => $ticket->post_title,
	);
	if ( $to_customer ) {
		$tpl = rasta_opt( 'ticket_sms_customer', __( 'Your ticket #{id} has a new reply.', 'rasta-core' ) );
		$m   = rasta_user_mobile( $ticket->post_author );
		if ( $tpl && $m ) {
			rasta_sms_send( $m, rasta_sms_template( $tpl, $vars ) );
		}
		$user = get_userdata( $ticket->post_author );
		if ( $user && $user->user_email && function_exists( 'wc_get_account_endpoint_url' ) ) {
			/* translators: %d: ticket id */
			wp_mail( $user->user_email, sprintf( __( 'New reply to your ticket #%d', 'rasta-core' ), $ticket_id ), add_query_arg( 'ticket', $ticket_id, wc_get_account_endpoint_url( 'rasta-tickets' ) ) );
		}
	} else {
		$tpl = rasta_opt( 'ticket_sms_admin', __( 'Ticket #{id}: {title}', 'rasta-core' ) );
		$m   = rasta_opt( 'admin_mobile' );
		if ( $tpl && $m ) {
			rasta_sms_send( $m, rasta_sms_template( $tpl, $vars ) );
		}
		/* translators: %d: ticket id */
		wp_mail( get_option( 'admin_email' ), sprintf( __( 'Ticket #%d needs a reply', 'rasta-core' ), $ticket_id ), get_edit_post_link( $ticket_id, 'raw' ) );
	}
}

/* ---------------- Front end (My Account) ---------------- */

function rasta_ticket_url( $args = array() ) {
	$base = function_exists( 'wc_get_account_endpoint_url' ) ? wc_get_account_endpoint_url( 'rasta-tickets' ) : home_url( '/' );
	return add_query_arg( $args, $base );
}

function rasta_ticket_owned( $ticket_id ) {
	$t = get_post( $ticket_id );
	return $t && 'rasta_ticket' === $t->post_type && (int) $t->post_author === get_current_user_id();
}

add_action(
	'template_redirect',
	function () {
		if ( empty( $_POST['rasta_ticket_action'] ) || ! is_user_logged_in() ) {
			return;
		}
		if ( ! isset( $_POST['rasta_ticket_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rasta_ticket_nonce'] ), 'rasta_ticket' ) ) {
			return;
		}
		$uid    = get_current_user_id();
		$action = sanitize_key( $_POST['rasta_ticket_action'] );
		$text   = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';

		if ( 'new' === $action ) {
			$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
			if ( '' === $title || '' === $text ) {
				wc_add_notice( __( 'Please fill in the subject and message.', 'rasta-core' ), 'error' );
				return;
			}
			$id = wp_insert_post(
				array(
					'post_type'    => 'rasta_ticket',
					'post_status'  => 'publish',
					'post_title'   => $title,
					'post_content' => $text,
					'post_author'  => $uid,
				)
			);
			if ( ! $id || is_wp_error( $id ) ) {
				return;
			}
			$prio = isset( $_POST['priority'] ) ? sanitize_key( $_POST['priority'] ) : 'normal';
			update_post_meta( $id, '_rasta_priority', array_key_exists( $prio, rasta_ticket_priorities() ) ? $prio : 'normal' );
			update_post_meta( $id, '_rasta_status', 'open' );
			$order_id = isset( $_POST['order'] ) ? absint( $_POST['order'] ) : 0;
			$order    = $order_id && function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : null;
			if ( $order && (int) $order->get_customer_id() === $uid ) {
				update_post_meta( $id, '_rasta_order', $order_id );
			}
			$dept = isset( $_POST['dept'] ) ? absint( $_POST['dept'] ) : 0;
			if ( $dept && term_exists( $dept, 'rasta_ticket_dept' ) ) {
				wp_set_object_terms( $id, array( $dept ), 'rasta_ticket_dept' );
			}
			rasta_ticket_notify( $id, false );
			wp_safe_redirect( rasta_ticket_url( array( 'ticket' => $id ) ) );
			exit;
		}

		$id = isset( $_POST['ticket'] ) ? absint( $_POST['ticket'] ) : 0;
		if ( ! rasta_ticket_owned( $id ) ) {
			return;
		}
		if ( 'reply' === $action && '' !== $text ) {
			rasta_ticket_add_reply( $id, $uid, $text, false );
		} elseif ( 'close' === $action ) {
			update_post_meta( $id, '_rasta_status', 'closed' );
		} elseif ( 'feedback' === $action ) {
			$cid = isset( $_POST['reply'] ) ? absint( $_POST['reply'] ) : 0;
			$c   = get_comment( $cid );
			$val = isset( $_POST['value'] ) && 'down' === $_POST['value'] ? 'down' : 'up';
			if ( $c && (int) $c->comment_post_ID === $id && get_comment_meta( $cid, '_rasta_staff', true ) ) {
				update_comment_meta( $cid, '_rasta_feedback', $val );
			}
		}
		wp_safe_redirect( rasta_ticket_url( array( 'ticket' => $id ) ) );
		exit;
	}
);

function rasta_ticket_message( $author_name, $date, $text, $is_staff, $extra = '' ) {
	printf(
		'<div class="rasta-msg %s"><div class="rasta-msg__meta"><strong>%s</strong> <span>%s</span></div><div class="rasta-msg__body">%s</div>%s</div>',
		$is_staff ? 'rasta-msg--staff' : 'rasta-msg--customer',
		esc_html( $author_name ),
		esc_html( $date ),
		wp_kses_post( wpautop( esc_html( $text ) ) ),
		$extra // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts below.
	);
}

function rasta_ticket_view( $id ) {
	$t      = get_post( $id );
	$status = get_post_meta( $id, '_rasta_status', true );
	$nonce  = wp_nonce_field( 'rasta_ticket', 'rasta_ticket_nonce', true, false );
	echo '<p><a href="' . esc_url( rasta_ticket_url() ) . '">&larr; ' . esc_html__( 'All tickets', 'rasta-core' ) . '</a></p>';
	echo '<h3>#' . esc_html( $id ) . ' — ' . esc_html( $t->post_title ) . ' <span class="rasta-badge rasta-badge--' . esc_attr( $status ) . '">' . esc_html( rasta_ticket_label( 'rasta_ticket_statuses', $status ) ) . '</span></h3>';
	echo '<div class="rasta-thread">';
	rasta_ticket_message( get_the_author_meta( 'display_name', $t->post_author ), rasta_display_date( $t->post_date_gmt, true ), $t->post_content, false );
	foreach ( rasta_ticket_replies( $id ) as $c ) {
		$staff = (bool) get_comment_meta( $c->comment_ID, '_rasta_staff', true );
		$extra = '';
		if ( $staff ) {
			$fb    = get_comment_meta( $c->comment_ID, '_rasta_feedback', true );
			$extra = '<form method="post" class="rasta-feedback">' . $nonce
				. '<input type="hidden" name="rasta_ticket_action" value="feedback"><input type="hidden" name="ticket" value="' . esc_attr( $id ) . '"><input type="hidden" name="reply" value="' . esc_attr( $c->comment_ID ) . '">'
				. '<span>' . esc_html__( 'Was this helpful?', 'rasta-core' ) . '</span>'
				. '<button name="value" value="up" class="' . ( 'up' === $fb ? 'is-active' : '' ) . '" aria-label="' . esc_attr__( 'Yes', 'rasta-core' ) . '">👍</button>'
				. '<button name="value" value="down" class="' . ( 'down' === $fb ? 'is-active' : '' ) . '" aria-label="' . esc_attr__( 'No', 'rasta-core' ) . '">👎</button></form>';
		}
		rasta_ticket_message( $staff ? __( 'Support', 'rasta-core' ) : $c->comment_author, rasta_display_date( $c->comment_date_gmt, true ), $c->comment_content, $staff, $extra );
	}
	echo '</div>';
	if ( 'closed' !== $status ) {
		echo '<form method="post" class="rasta-form">' . $nonce // phpcs:ignore WordPress.Security.EscapeOutput
			. '<input type="hidden" name="ticket" value="' . esc_attr( $id ) . '">'
			. '<label for="rasta-reply">' . esc_html__( 'Your reply', 'rasta-core' ) . '</label><textarea id="rasta-reply" name="message" rows="5" required></textarea>'
			. '<p><button class="button" name="rasta_ticket_action" value="reply">' . esc_html__( 'Send reply', 'rasta-core' ) . '</button> '
			. '<button class="button button-secondary" name="rasta_ticket_action" value="close" formnovalidate>' . esc_html__( 'Close ticket', 'rasta-core' ) . '</button></p></form>';
	}
}

function rasta_ticket_new_form() {
	$depts  = get_terms(
		array(
			'taxonomy'   => 'rasta_ticket_dept',
			'hide_empty' => false,
		)
	);
	$orders = function_exists( 'wc_get_orders' ) ? wc_get_orders(
		array(
			'customer_id' => get_current_user_id(),
			'limit'       => 20,
		)
	) : array();
	if ( rasta_opt( 'ticket_intro', '' ) ) {
		echo '<div class="rasta-ticket-intro">' . wp_kses_post( wpautop( rasta_opt( 'ticket_intro' ) ) ) . '</div>';
	}
	foreach ( (array) rasta_opt( 'ticket_faq', array() ) as $faq ) {
		if ( is_array( $faq ) && ! empty( $faq['title'] ) ) {
			echo '<details class="rasta-ticket-faq"><summary>' . esc_html( $faq['title'] ) . '</summary>' . wp_kses_post( wpautop( isset( $faq['text'] ) ? $faq['text'] : '' ) ) . '</details>';
		}
	}
	?>
	<form method="post" class="rasta-form">
		<?php wp_nonce_field( 'rasta_ticket', 'rasta_ticket_nonce' ); ?>
		<input type="hidden" name="rasta_ticket_action" value="new">
		<p><label for="rasta-t-title"><?php esc_html_e( 'Subject', 'rasta-core' ); ?></label><input id="rasta-t-title" name="title" type="text" required></p>
		<div class="rasta-grid-3">
			<?php if ( $depts && ! is_wp_error( $depts ) ) : ?>
				<p><label for="rasta-t-dept"><?php esc_html_e( 'Department', 'rasta-core' ); ?></label>
				<select id="rasta-t-dept" name="dept"><?php foreach ( $depts as $d ) : ?><option value="<?php echo esc_attr( $d->term_id ); ?>"><?php echo esc_html( $d->name ); ?></option><?php endforeach; ?></select></p>
			<?php endif; ?>
			<p><label for="rasta-t-prio"><?php esc_html_e( 'Priority', 'rasta-core' ); ?></label>
			<select id="rasta-t-prio" name="priority"><?php foreach ( rasta_ticket_priorities() as $k => $v ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, 'normal' ); ?>><?php echo esc_html( $v ); ?></option><?php endforeach; ?></select></p>
			<?php if ( $orders ) : ?>
				<p><label for="rasta-t-order"><?php esc_html_e( 'Related order', 'rasta-core' ); ?></label>
				<select id="rasta-t-order" name="order"><option value=""><?php esc_html_e( 'None', 'rasta-core' ); ?></option><?php foreach ( $orders as $o ) : ?><option value="<?php echo esc_attr( $o->get_id() ); ?>">#<?php echo esc_html( $o->get_order_number() ); ?></option><?php endforeach; ?></select></p>
			<?php endif; ?>
		</div>
		<p><label for="rasta-t-msg"><?php esc_html_e( 'Message', 'rasta-core' ); ?></label><textarea id="rasta-t-msg" name="message" rows="6" required></textarea></p>
		<p><button class="button" type="submit"><?php esc_html_e( 'Submit ticket', 'rasta-core' ); ?></button></p>
	</form>
	<?php
}

function rasta_tickets_page() {
	// phpcs:disable WordPress.Security.NonceVerification -- read-only view switches.
	if ( isset( $_GET['ticket'] ) && rasta_ticket_owned( absint( $_GET['ticket'] ) ) ) {
		rasta_ticket_view( absint( $_GET['ticket'] ) );
		return;
	}
	if ( isset( $_GET['new'] ) ) {
		echo '<p><a href="' . esc_url( rasta_ticket_url() ) . '">&larr; ' . esc_html__( 'All tickets', 'rasta-core' ) . '</a></p>';
		rasta_ticket_new_form();
		return;
	}
	// phpcs:enable
	echo '<p><a class="button" href="' . esc_url( rasta_ticket_url( array( 'new' => 1 ) ) ) . '">' . esc_html__( 'New ticket', 'rasta-core' ) . '</a></p>';
	$tickets = get_posts(
		array(
			'post_type'   => 'rasta_ticket',
			'author'      => get_current_user_id(),
			'numberposts' => 50,
		)
	);
	if ( ! $tickets ) {
		echo '<p class="rasta-empty">' . esc_html__( 'You have no tickets.', 'rasta-core' ) . '</p>';
		return;
	}
	echo '<table class="rasta-table shop_table"><thead><tr><th>#</th><th>' . esc_html__( 'Subject', 'rasta-core' ) . '</th><th>' . esc_html__( 'Status', 'rasta-core' ) . '</th><th>' . esc_html__( 'Last update', 'rasta-core' ) . '</th></tr></thead><tbody>';
	foreach ( $tickets as $t ) {
		$s = get_post_meta( $t->ID, '_rasta_status', true );
		printf(
			'<tr><td>%1$d</td><td><a href="%2$s">%3$s</a></td><td><span class="rasta-badge rasta-badge--%4$s">%5$s</span></td><td>%6$s</td></tr>',
			(int) $t->ID,
			esc_url( rasta_ticket_url( array( 'ticket' => $t->ID ) ) ),
			esc_html( $t->post_title ),
			esc_attr( $s ),
			esc_html( rasta_ticket_label( 'rasta_ticket_statuses', $s ) ),
			esc_html( rasta_display_date( $t->post_modified_gmt ) )
		);
	}
	echo '</tbody></table>';
}

if ( class_exists( 'WooCommerce' ) ) {
	rasta_account_endpoint( 'rasta-tickets', __( 'Support tickets', 'rasta-core' ), 'rasta_tickets_page', 'orders' );
} else {
	// Without WooCommerce: shortcode for any page.
	add_shortcode(
		'rasta_tickets',
		function () {
			if ( ! is_user_logged_in() ) {
				return '<p>' . esc_html__( 'Please log in to see your tickets.', 'rasta-core' ) . '</p>';
			}
			ob_start();
			rasta_tickets_page();
			return ob_get_clean();
		}
	);
}

// Replies bump the ticket's modified date (direct query: wp_update_post would re-run save_post).
add_action(
	'wp_insert_comment',
	function ( $cid, $c ) {
		global $wpdb;
		if ( RASTA_TICKET_REPLY === $c->comment_type ) {
			$wpdb->update(
				$wpdb->posts,
				array(
					'post_modified'     => current_time( 'mysql' ),
					'post_modified_gmt' => current_time( 'mysql', true ),
				),
				array( 'ID' => $c->comment_post_ID )
			);
			clean_post_cache( $c->comment_post_ID );
		}
	},
	10,
	2
);

/* ---------------- Admin ---------------- */

add_action(
	'add_meta_boxes_rasta_ticket',
	function () {
		add_meta_box( 'rasta-ticket-thread', __( 'Conversation', 'rasta-core' ), 'rasta_ticket_admin_box', 'rasta_ticket', 'normal', 'high' );
		add_meta_box( 'rasta-ticket-info', __( 'Ticket', 'rasta-core' ), 'rasta_ticket_admin_side', 'rasta_ticket', 'side', 'high' );
	}
);

function rasta_ticket_admin_box( $post ) {
	echo '<div class="rasta-thread">';
	rasta_ticket_message( get_the_author_meta( 'display_name', $post->post_author ), rasta_display_date( $post->post_date_gmt, true ), $post->post_content, false );
	foreach ( rasta_ticket_replies( $post->ID ) as $c ) {
		$staff = (bool) get_comment_meta( $c->comment_ID, '_rasta_staff', true );
		$fb    = get_comment_meta( $c->comment_ID, '_rasta_feedback', true );
		$extra = $fb ? '<p class="rasta-muted">' . esc_html__( 'Customer feedback:', 'rasta-core' ) . ' ' . ( 'up' === $fb ? '👍' : '👎' ) . '</p>' : '';
		rasta_ticket_message( $c->comment_author, rasta_display_date( $c->comment_date_gmt, true ), $c->comment_content, $staff, $extra );
	}
	echo '</div>';
	wp_nonce_field( 'rasta_ticket_admin', 'rasta_ticket_admin_nonce' );
	echo '<p><label for="rasta-admin-reply"><strong>' . esc_html__( 'Reply', 'rasta-core' ) . '</strong></label><textarea id="rasta-admin-reply" name="rasta_reply" rows="6" class="large-text"></textarea></p>';
	echo '<style>.rasta-msg{border:1px solid #dcdcde;border-radius:8px;padding:10px 14px;margin:0 0 10px}.rasta-msg--staff{background:#f0f6fc}.rasta-msg__meta span{color:#646970;margin-inline-start:8px}</style>';
}

function rasta_ticket_admin_side( $post ) {
	$status = get_post_meta( $post->ID, '_rasta_status', true );
	$prio   = get_post_meta( $post->ID, '_rasta_priority', true );
	$order  = (int) get_post_meta( $post->ID, '_rasta_order', true );
	echo '<p><label for="rasta-status">' . esc_html__( 'Status', 'rasta-core' ) . '</label><br><select id="rasta-status" name="rasta_status"><option value="">' . esc_html__( 'Automatic', 'rasta-core' ) . '</option>';
	foreach ( rasta_ticket_statuses() as $k => $v ) {
		echo '<option value="' . esc_attr( $k ) . '" ' . selected( $status, $k, false ) . '>' . esc_html( $v ) . '</option>';
	}
	echo '</select></p><p>' . esc_html__( 'Priority', 'rasta-core' ) . ': <strong>' . esc_html( rasta_ticket_label( 'rasta_ticket_priorities', $prio ) ) . '</strong></p>';
	$mobile = rasta_user_mobile( $post->post_author );
	echo '<p>' . esc_html__( 'Customer', 'rasta-core' ) . ': <a href="' . esc_url( get_edit_user_link( $post->post_author ) ) . '">' . esc_html( get_the_author_meta( 'display_name', $post->post_author ) ) . '</a>' . ( $mobile ? ' <span dir="ltr">' . esc_html( $mobile ) . '</span>' : '' ) . '</p>';
	if ( $order && function_exists( 'wc_get_order' ) && wc_get_order( $order ) ) {
		echo '<p>' . esc_html__( 'Order', 'rasta-core' ) . ': <a href="' . esc_url( wc_get_order( $order )->get_edit_order_url() ) . '">#' . esc_html( wc_get_order( $order )->get_order_number() ) . '</a></p>';
	}
}

add_action(
	'save_post_rasta_ticket',
	function ( $post_id ) {
		if ( ! isset( $_POST['rasta_ticket_admin_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rasta_ticket_admin_nonce'] ), 'rasta_ticket_admin' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$reply = isset( $_POST['rasta_reply'] ) ? sanitize_textarea_field( wp_unslash( $_POST['rasta_reply'] ) ) : '';
		if ( '' !== $reply ) {
			rasta_ticket_add_reply( $post_id, get_current_user_id(), $reply, true );
		}
		$status = isset( $_POST['rasta_status'] ) ? sanitize_key( $_POST['rasta_status'] ) : '';
		if ( $status && array_key_exists( $status, rasta_ticket_statuses() ) ) {
			update_post_meta( $post_id, '_rasta_status', $status );
		}
	}
);

add_filter(
	'manage_rasta_ticket_posts_columns',
	function ( $cols ) {
		$cols['rasta_status']   = __( 'Status', 'rasta-core' );
		$cols['rasta_priority'] = __( 'Priority', 'rasta-core' );
		return $cols;
	}
);

add_action(
	'manage_rasta_ticket_posts_custom_column',
	function ( $col, $id ) {
		if ( 'rasta_status' === $col ) {
			echo esc_html( rasta_ticket_label( 'rasta_ticket_statuses', get_post_meta( $id, '_rasta_status', true ) ) );
		} elseif ( 'rasta_priority' === $col ) {
			echo esc_html( rasta_ticket_label( 'rasta_ticket_priorities', get_post_meta( $id, '_rasta_priority', true ) ) );
		}
	},
	10,
	2
);

// Menu bubble with the number of tickets awaiting a reply.
add_action(
	'admin_menu',
	function () {
		global $submenu;
		if ( empty( $submenu['rasta'] ) ) {
			return;
		}
		$open = count(
			get_posts(
				array(
					'post_type'   => 'rasta_ticket',
					'meta_key'    => '_rasta_status', // phpcs:ignore WordPress.DB.SlowDBQuery
					'meta_value'  => 'open', // phpcs:ignore WordPress.DB.SlowDBQuery
					'numberposts' => 99,
					'fields'      => 'ids',
				)
			)
		);
		if ( ! $open ) {
			return;
		}
		foreach ( $submenu['rasta'] as &$item ) {
			if ( 'edit.php?post_type=rasta_ticket' === $item[2] ) {
				$item[0] .= ' <span class="awaiting-mod">' . (int) $open . '</span>';
			}
		}
	},
	99
);
