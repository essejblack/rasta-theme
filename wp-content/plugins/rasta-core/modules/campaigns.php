<?php
/**
 * SMS campaigns: one-time sales campaigns, smart (dynamic) campaigns that keep adding newly
 * matching customers, and yearly occasion campaigns. Messages go through a queue
 * ({prefix}rasta_sms_queue) sent in batches by WP-Cron. Settings: Store tools → SMS panel → Sending engine.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Campaign post type + editor ---------- */

add_action(
	'init',
	function () {
		register_post_type(
			'rasta_campaign',
			array(
				'labels'       => array(
					'name'          => __( 'SMS campaigns', 'rasta-core' ),
					'singular_name' => __( 'SMS campaign', 'rasta-core' ),
					'add_new_item'  => __( 'Add SMS campaign', 'rasta-core' ),
					'edit_item'     => __( 'Edit SMS campaign', 'rasta-core' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'rasta',
				'supports'     => array( 'title' ),
				'capabilities' => array( 'create_posts' => 'manage_options' ),
				'map_meta_cap' => true,
			)
		);
	}
);

function rasta_campaign_kinds() {
	return array(
		'once'   => __( 'Sales campaign (send once)', 'rasta-core' ),
		'smart'  => __( 'Smart campaign (keeps finding new matching customers)', 'rasta-core' ),
		'yearly' => __( 'Occasion (every year on a date)', 'rasta-core' ),
	);
}

function rasta_campaign_audiences() {
	$a = array( 'all' => __( 'Everyone with a mobile number', 'rasta-core' ) );
	if ( class_exists( 'WooCommerce' ) ) {
		$a += array(
			'buyers'   => __( 'Customers with at least one order', 'rasta-core' ),
			'recent'   => __( 'Ordered in the last N days', 'rasta-core' ),
			'inactive' => __( 'Bought before, but no order in the last N days', 'rasta-core' ),
			'spent'    => __( 'Total spent at least X', 'rasta-core' ),
			'cat'      => __( 'Bought from a product category', 'rasta-core' ),
			'nobuy'    => __( 'Registered but never ordered', 'rasta-core' ),
		);
	}
	return $a;
}

/** Campaign settings with defaults. */
function rasta_campaign( $id ) {
	$m = function ( $k, $d ) use ( $id ) {
		$v = get_post_meta( $id, '_rasta_c_' . $k, true );
		return '' === $v ? $d : $v;
	};
	return array(
		'active'   => (bool) $m( 'active', 0 ),
		'kind'     => $m( 'kind', 'once' ),
		'audience' => $m( 'audience', 'all' ),
		'days'     => (int) $m( 'days', 30 ),
		'amount'   => (float) $m( 'amount', 0 ),
		'cat'      => (int) $m( 'cat', 0 ),
		'send_at'  => $m( 'send_at', '' ),
		'date'     => $m( 'date', '' ),
		'message'  => $m( 'message', '' ),
	);
}

add_action(
	'add_meta_boxes_rasta_campaign',
	function () {
		add_meta_box( 'rasta-campaign', __( 'Campaign', 'rasta-core' ), 'rasta_campaign_box', 'rasta_campaign', 'normal', 'high' );
	}
);

function rasta_campaign_box( $post ) {
	$c = rasta_campaign( $post->ID );
	wp_nonce_field( 'rasta_campaign_save', 'rasta_campaign_nonce' );
	$cats = class_exists( 'WooCommerce' ) ? get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	) : array();
	?>
	<table class="form-table" role="presentation">
		<tr><th scope="row"><?php esc_html_e( 'Status', 'rasta-core' ); ?></th><td><label><input type="checkbox" name="rasta_c[active]" value="1" <?php checked( $c['active'] ); ?>> <?php esc_html_e( 'Active', 'rasta-core' ); ?></label></td></tr>
		<tr><th scope="row"><label for="rasta-c-kind"><?php esc_html_e( 'Type', 'rasta-core' ); ?></label></th><td><select id="rasta-c-kind" name="rasta_c[kind]">
			<?php foreach ( rasta_campaign_kinds() as $k => $v ) : ?>
				<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $c['kind'], $k ); ?>><?php echo esc_html( $v ); ?></option>
			<?php endforeach; ?>
		</select></td></tr>
		<tr><th scope="row"><label for="rasta-c-send"><?php esc_html_e( 'Send at', 'rasta-core' ); ?></label></th><td><input type="datetime-local" id="rasta-c-send" name="rasta_c[send_at]" value="<?php echo esc_attr( $c['send_at'] ); ?>"> <span class="description"><?php esc_html_e( 'Sales campaign. Empty = as soon as it is activated. Site time zone.', 'rasta-core' ); ?></span></td></tr>
		<tr><th scope="row"><label for="rasta-c-date"><?php esc_html_e( 'Occasion date', 'rasta-core' ); ?></label></th><td><input type="date" id="rasta-c-date" name="rasta_c[date]" value="<?php echo esc_attr( $c['date'] ); ?>"> <span class="description"><?php esc_html_e( 'Occasion campaign: sent every year on this month and day (the year is ignored).', 'rasta-core' ); ?></span></td></tr>
		<tr><th scope="row"><label for="rasta-c-aud"><?php esc_html_e( 'Audience', 'rasta-core' ); ?></label></th><td><select id="rasta-c-aud" name="rasta_c[audience]">
			<?php foreach ( rasta_campaign_audiences() as $k => $v ) : ?>
				<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $c['audience'], $k ); ?>><?php echo esc_html( $v ); ?></option>
			<?php endforeach; ?>
		</select>
			<p>
				<label>N <?php esc_html_e( 'days', 'rasta-core' ); ?> <input type="number" min="1" max="3650" class="small-text" name="rasta_c[days]" value="<?php echo esc_attr( $c['days'] ); ?>"></label>
				<label>X <?php esc_html_e( 'amount', 'rasta-core' ); ?> <input type="number" min="0" step="any" class="small-text" name="rasta_c[amount]" value="<?php echo esc_attr( $c['amount'] ); ?>"></label>
				<?php if ( $cats && ! is_wp_error( $cats ) ) : ?>
					<label><?php esc_html_e( 'Category', 'rasta-core' ); ?> <select name="rasta_c[cat]"><option value="0">—</option>
						<?php foreach ( $cats as $t ) : ?>
							<option value="<?php echo esc_attr( $t->term_id ); ?>" <?php selected( $c['cat'], $t->term_id ); ?>><?php echo esc_html( $t->name ); ?></option>
						<?php endforeach; ?>
					</select></label>
				<?php endif; ?>
			</p>
		</td></tr>
		<tr><th scope="row"><label for="rasta-c-msg"><?php esc_html_e( 'Message', 'rasta-core' ); ?></label></th><td><textarea id="rasta-c-msg" name="rasta_c[message]" rows="4" class="large-text"><?php echo esc_textarea( $c['message'] ); ?></textarea>
			<p class="description"><?php esc_html_e( 'Placeholders: {name} {site}. Customers who turned off promotional SMS in their account are skipped.', 'rasta-core' ); ?></p></td></tr>
	</table>
	<?php
	$stats = rasta_campaign_stats( $post->ID );
	/* translators: 1: queued, 2: sent, 3: failed, 4: cancelled */
	echo '<p><strong>' . esc_html( sprintf( __( 'Queued %1$d · Sent %2$d · Failed %3$d · Cancelled %4$d', 'rasta-core' ), $stats['queued'], $stats['sent'], $stats['failed'], $stats['cancelled'] ) ) . '</strong></p>';
}

add_action(
	'save_post_rasta_campaign',
	function ( $post_id ) {
		if ( ! isset( $_POST['rasta_campaign_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rasta_campaign_nonce'] ), 'rasta_campaign_save' ) || ! current_user_can( 'manage_options' ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		$in   = isset( $_POST['rasta_c'] ) ? (array) wp_unslash( $_POST['rasta_c'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized per field below.
		$was  = rasta_campaign( $post_id );
		$vals = array(
			'active'   => empty( $in['active'] ) ? 0 : 1,
			'kind'     => isset( $in['kind'] ) && isset( rasta_campaign_kinds()[ $in['kind'] ] ) ? $in['kind'] : 'once',
			'audience' => isset( $in['audience'] ) && isset( rasta_campaign_audiences()[ $in['audience'] ] ) ? $in['audience'] : 'all',
			'days'     => max( 1, min( 3650, absint( isset( $in['days'] ) ? $in['days'] : 30 ) ) ),
			'amount'   => max( 0, (float) ( isset( $in['amount'] ) ? $in['amount'] : 0 ) ),
			'cat'      => absint( isset( $in['cat'] ) ? $in['cat'] : 0 ),
			'send_at'  => isset( $in['send_at'] ) && preg_match( '/^\d{4}-\d\d-\d\dT\d\d:\d\d$/', $in['send_at'] ) ? $in['send_at'] : '',
			'date'     => isset( $in['date'] ) && preg_match( '/^\d{4}-\d\d-\d\d$/', $in['date'] ) ? $in['date'] : '',
			'message'  => sanitize_textarea_field( isset( $in['message'] ) ? $in['message'] : '' ),
		);
		foreach ( $vals as $k => $v ) {
			update_post_meta( $post_id, '_rasta_c_' . $k, $v );
		}
		if ( $was['active'] && ! $vals['active'] && 'cancel' === rasta_opt( 'sms_on_pause', 'keep' ) ) {
			global $wpdb;
			$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}rasta_sms_queue SET status = 'cancelled' WHERE campaign_id = %d AND status = 'queued'", $post_id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
	}
);

add_filter(
	'manage_rasta_campaign_posts_columns',
	function ( $cols ) {
		return array_slice( $cols, 0, 2 ) + array(
			'rasta_kind'  => __( 'Type', 'rasta-core' ),
			'rasta_stats' => __( 'Queued / sent / failed', 'rasta-core' ),
		) + $cols;
	}
);
add_action(
	'manage_rasta_campaign_posts_custom_column',
	function ( $col, $id ) {
		$c = rasta_campaign( $id );
		if ( 'rasta_kind' === $col ) {
			$kinds = rasta_campaign_kinds();
			echo esc_html( isset( $kinds[ $c['kind'] ] ) ? $kinds[ $c['kind'] ] : '' ) . ( $c['active'] ? '' : ' — <em>' . esc_html__( 'inactive', 'rasta-core' ) . '</em>' );
		} elseif ( 'rasta_stats' === $col ) {
			$s = rasta_campaign_stats( $id );
			echo esc_html( $s['queued'] . ' / ' . $s['sent'] . ' / ' . $s['failed'] );
		}
	},
	10,
	2
);

/* ---------- Audience ---------- */

function rasta_campaign_mobile( $user_id ) {
	$m = get_user_meta( $user_id, 'rasta_mobile', true );
	return rasta_normalize_mobile( $m ? $m : (string) get_user_meta( $user_id, 'billing_phone', true ) );
}

/**
 * User IDs (with a mobile, not opted out) that match the campaign audience.
 * ponytail: checks every user with a phone on each scan; fine to tens of thousands, move to SQL per audience beyond that.
 */
function rasta_campaign_audience( array $c ) {
	$ids = get_users(
		array(
			'fields'     => 'ID',
			'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'relation' => 'OR',
				array(
					'key'     => 'rasta_mobile',
					'compare' => '!=',
					'value'   => '',
				),
				array(
					'key'     => 'billing_phone',
					'compare' => '!=',
					'value'   => '',
				),
			),
		)
	);
	$out = array();
	$now = time();
	foreach ( $ids as $uid ) {
		$uid = (int) $uid;
		if ( get_user_meta( $uid, 'rasta_sms_optout', true ) || ! rasta_campaign_mobile( $uid ) ) {
			continue;
		}
		$ok = true;
		if ( 'all' !== $c['audience'] && function_exists( 'wc_get_customer_order_count' ) ) {
			$count = (int) wc_get_customer_order_count( $uid );
			$last  = $count ? wc_get_customer_last_order( $uid ) : null;
			$age   = $last && $last->get_date_created() ? ( $now - $last->get_date_created()->getTimestamp() ) / DAY_IN_SECONDS : INF;
			switch ( $c['audience'] ) {
				case 'buyers':
					$ok = $count > 0;
					break;
				case 'nobuy':
					$ok = 0 === $count;
					break;
				case 'recent':
					$ok = $age <= $c['days'];
					break;
				case 'inactive':
					$ok = $count > 0 && $age > $c['days'];
					break;
				case 'spent':
					$ok = (float) wc_get_customer_total_spent( $uid ) >= $c['amount'];
					break;
				case 'cat':
					$ok = $count > 0 && $c['cat'] && rasta_campaign_bought_cat( $uid, $c['cat'] );
					break;
			}
		}
		if ( $ok ) {
			$out[] = $uid;
		}
	}
	return $out;
}

function rasta_campaign_bought_cat( $uid, $cat ) {
	$cats   = array_merge( array( $cat ), get_term_children( $cat, 'product_cat' ) );
	$orders = wc_get_orders(
		array(
			'customer_id' => $uid,
			'status'      => array( 'wc-completed', 'wc-processing' ),
			'limit'       => 50,
		)
	);
	foreach ( $orders as $o ) {
		foreach ( $o->get_items() as $item ) {
			$pid = $item->get_product_id();
			if ( $pid && has_term( $cats, 'product_cat', $pid ) ) {
				return true;
			}
		}
	}
	return false;
}

/* ---------- Queue + engine ---------- */

function rasta_campaign_stats( $campaign_id = 0 ) {
	global $wpdb;
	$where = $campaign_id ? $wpdb->prepare( 'WHERE campaign_id = %d', $campaign_id ) : '';
	$rows  = $wpdb->get_results( "SELECT status, COUNT(*) n FROM {$wpdb->prefix}rasta_sms_queue $where GROUP BY status", OBJECT_K ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $where is prepared above.
	$out   = array();
	foreach ( array( 'queued', 'sent', 'failed', 'cancelled' ) as $s ) {
		$out[ $s ] = isset( $rows[ $s ] ) ? (int) $rows[ $s ]->n : 0;
	}
	return $out;
}

/** Add the audience to the queue. The unique key keeps each customer to one message per campaign (per year for occasions). */
function rasta_campaign_enqueue( $campaign_id, array $c, $round = 0 ) {
	global $wpdb;
	$n = 0;
	foreach ( rasta_campaign_audience( $c ) as $uid ) {
		$user = get_userdata( $uid );
		$text = rasta_sms_template(
			$c['message'],
			array(
				'name' => $user->first_name ? $user->first_name : $user->display_name,
				'site' => get_bloginfo( 'name' ),
			)
		);
		$n   += (int) $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"INSERT IGNORE INTO {$wpdb->prefix}rasta_sms_queue (campaign_id, user_id, round, mobile, message, status, tries, created_at, send_after) VALUES (%d, %d, %d, %s, %s, 'queued', 0, %s, %s)",
				$campaign_id,
				$uid,
				$round,
				rasta_campaign_mobile( $uid ),
				$text,
				current_time( 'mysql', true ),
				current_time( 'mysql', true )
			)
		);
	}
	return $n;
}

add_filter(
	'cron_schedules',
	function ( $s ) {
		$s['rasta_5min'] = array(
			'interval' => 5 * MINUTE_IN_SECONDS,
			'display'  => 'Every 5 minutes',
		);
		return $s;
	}
);
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'rasta_sms_engine' ) ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, 'rasta_5min', 'rasta_sms_engine' );
		}
	}
);
add_action( 'rasta_sms_engine', 'rasta_sms_engine_run' );

/** One engine run: start due campaigns, expire old messages, send one batch. */
function rasta_sms_engine_run() {
	global $wpdb;
	if ( ! rasta_opt( 'sms_engine', 1 ) ) {
		return;
	}
	$table = $wpdb->prefix . 'rasta_sms_queue';
	$now   = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp -- compared with site-time inputs.
	$ids   = get_posts(
		array(
			'post_type'   => 'rasta_campaign',
			'post_status' => 'publish',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_key'    => '_rasta_c_active', // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'  => 1, // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	foreach ( $ids as $id ) {
		$c = rasta_campaign( $id );
		if ( '' === trim( $c['message'] ) ) {
			continue;
		}
		$year = (int) gmdate( 'Y', $now );
		if ( 'once' === $c['kind'] && ! get_post_meta( $id, '_rasta_c_started', true ) && ( ! $c['send_at'] || strtotime( $c['send_at'] ) <= $now ) ) {
			update_post_meta( $id, '_rasta_c_started', time() );
			rasta_campaign_enqueue( $id, $c );
		} elseif ( 'smart' === $c['kind'] && time() - (int) get_post_meta( $id, '_rasta_c_scanned', true ) >= HOUR_IN_SECONDS * max( 1, (int) rasta_opt( 'sms_scan_hours', 24 ) ) ) {
			update_post_meta( $id, '_rasta_c_scanned', time() );
			rasta_campaign_enqueue( $id, $c );
		} elseif ( 'yearly' === $c['kind'] && $c['date'] && gmdate( 'm-d', $now ) === substr( $c['date'], 5 ) && (int) get_post_meta( $id, '_rasta_c_round', true ) !== $year ) {
			update_post_meta( $id, '_rasta_c_round', $year );
			rasta_campaign_enqueue( $id, $c, $year );
		}
	}

	$days = (int) rasta_opt( 'sms_queue_days', 0 );
	if ( $days ) {
		$wpdb->query( $wpdb->prepare( "UPDATE $table SET status = 'cancelled', error = 'expired' WHERE status = 'queued' AND created_at < %s", gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	// Messages of paused campaigns stay queued until the campaign is active again.
	$active = array_map( 'intval', $ids );
	$batch  = max( 1, min( 100, (int) rasta_opt( 'sms_batch', 50 ) ) );
	$rows   = $active ? $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE status = 'queued' AND send_after <= %s AND campaign_id IN (" . implode( ',', $active ) . ') ORDER BY id LIMIT %d', current_time( 'mysql', true ), $batch ) ) : array(); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- ids are ints.
	foreach ( $rows as $r ) {
		if ( get_user_meta( (int) $r->user_id, 'rasta_sms_optout', true ) ) {
			$wpdb->update( $table, array( 'status' => 'cancelled', 'error' => 'opted out' ), array( 'id' => $r->id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			continue;
		}
		$res = rasta_sms_send( $r->mobile, $r->message );
		if ( ! is_wp_error( $res ) ) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$table,
				array(
					'status'  => 'sent',
					'sent_at' => current_time( 'mysql', true ),
					'tries'   => $r->tries + 1,
					'error'   => '',
				),
				array( 'id' => $r->id )
			);
			continue;
		}
		$tries = $r->tries + 1;
		$again = rasta_opt( 'sms_retry', 0 ) && $tries < 3;
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$table,
			array(
				'status'     => $again ? 'queued' : 'failed',
				'tries'      => $tries,
				'error'      => substr( $res->get_error_message(), 0, 250 ),
				'send_after' => gmdate( 'Y-m-d H:i:s', time() + MINUTE_IN_SECONDS * max( 5, (int) rasta_opt( 'sms_retry_minutes', 60 ) ) ),
			),
			array( 'id' => $r->id )
		);
	}
	update_option( 'rasta_sms_engine_last', time(), false );
}

/* Store tools → SMS panel → Sending engine: status + requeue tool. */
function rasta_campaign_engine_box() {
	$s    = rasta_campaign_stats();
	$last = (int) get_option( 'rasta_sms_engine_last', 0 );
	$next = wp_next_scheduled( 'rasta_sms_engine' );
	echo '<p><strong>' . ( rasta_opt( 'sms_engine', 1 ) ? '<span style="color:#008a20">●</span> ' . esc_html__( 'The sending engine is on', 'rasta-core' ) : '<span style="color:#b32d2e">●</span> ' . esc_html__( 'The sending engine is off', 'rasta-core' ) ) . '</strong></p>';
	/* translators: 1: queued, 2: sent, 3: failed, 4: cancelled */
	echo '<p>' . esc_html( sprintf( __( 'Queued %1$d · Sent %2$d · Failed %3$d · Cancelled %4$d', 'rasta-core' ), $s['queued'], $s['sent'], $s['failed'], $s['cancelled'] ) ) . '</p>';
	/* translators: 1: last run, 2: next run */
	echo '<p class="rp-desc">' . esc_html( sprintf( __( 'Last run: %1$s · Next run: %2$s', 'rasta-core' ), $last ? wp_date( 'Y-m-d H:i', $last ) : '—', $next ? wp_date( 'H:i', $next ) : '—' ) ) . '</p>';
	if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) {
		echo '<div class="rp-info rp-info-yellow">' . wp_kses_post( __( 'WP-Cron is disabled (<code>DISABLE_WP_CRON</code>). Scheduled messages such as abandoned-cart SMS are only sent if a server cron calls <code>wp-cron.php</code>.', 'rasta-core' ) ) . '</div>';
	}
	echo '<p><a class="button" href="' . esc_url( admin_url( 'edit.php?post_type=rasta_campaign' ) ) . '">' . esc_html__( 'Manage campaigns', 'rasta-core' ) . '</a> <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=rasta_sms_engine_now' ), 'rasta_sms_engine_now' ) ) . '">' . esc_html__( 'Run the engine now', 'rasta-core' ) . '</a></p>';
	$campaigns = get_posts(
		array(
			'post_type'   => 'rasta_campaign',
			'numberposts' => -1,
			'post_status' => 'any',
		)
	);
	if ( $campaigns ) {
		echo '<h4>' . esc_html__( 'Requeue messages', 'rasta-core' ) . '</h4><p class="rp-desc">' . esc_html__( 'Put a campaign’s failed or cancelled messages back in the queue. Sent messages are never repeated.', 'rasta-core' ) . '</p>';
		echo '<p><select name="rasta_requeue_campaign" form="rasta-requeue" aria-label="' . esc_attr__( 'Campaign', 'rasta-core' ) . '">';
		foreach ( $campaigns as $p ) {
			echo '<option value="' . esc_attr( $p->ID ) . '">' . esc_html( $p->post_title ) . '</option>';
		}
		echo '</select> <label><input type="checkbox" form="rasta-requeue" name="rasta_requeue_status[]" value="failed" checked> ' . esc_html__( 'Failed', 'rasta-core' ) . '</label> <label><input type="checkbox" form="rasta-requeue" name="rasta_requeue_status[]" value="cancelled"> ' . esc_html__( 'Cancelled', 'rasta-core' ) . '</label> <button class="button" form="rasta-requeue">' . esc_html__( 'Requeue', 'rasta-core' ) . '</button></p>';
	}
}
// The settings page is itself a form, so the requeue form lives outside it (its inputs use form="rasta-requeue").
add_action(
	'admin_footer',
	function () {
		if ( isset( $_GET['page'] ) && 'rasta-store' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<form id="rasta-requeue" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="rasta_sms_requeue">';
			wp_nonce_field( 'rasta_sms_requeue' );
			echo '</form>';
		}
	}
);
add_action(
	'admin_post_rasta_sms_requeue',
	function () {
		rasta_panel_guard( 'rasta_sms_requeue', 'manage_options' );
		global $wpdb;
		$id     = isset( $_POST['rasta_requeue_campaign'] ) ? absint( $_POST['rasta_requeue_campaign'] ) : 0;
		$status = array_intersect( isset( $_POST['rasta_requeue_status'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['rasta_requeue_status'] ) ) : array(), array( 'failed', 'cancelled' ) );
		$n      = 0;
		foreach ( $status as $st ) {
			$n += (int) $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->prefix}rasta_sms_queue SET status = 'queued', tries = 0, error = '', send_after = %s WHERE campaign_id = %d AND status = %s", current_time( 'mysql', true ), $id, $st ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		}
		/* translators: %d: number of messages */
		set_transient( 'rasta_store_notice_' . get_current_user_id(), sprintf( _n( '%d message requeued.', '%d messages requeued.', $n, 'rasta-core' ), $n ), 60 );
		wp_safe_redirect( rasta_store_url( 'sms', 'engine' ) );
		exit;
	}
);
add_action(
	'admin_post_rasta_sms_engine_now',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'rasta-core' ), 403 );
		}
		check_admin_referer( 'rasta_sms_engine_now' );
		rasta_sms_engine_run();
		set_transient( 'rasta_store_notice_' . get_current_user_id(), __( 'The sending engine ran once.', 'rasta-core' ), 60 );
		wp_safe_redirect( rasta_store_url( 'sms', 'engine' ) );
		exit;
	}
);

/* ---------- Customer opt-out (My account → Account details) ---------- */

add_action(
	'woocommerce_edit_account_form',
	function () {
		$off = get_user_meta( get_current_user_id(), 'rasta_sms_optout', true );
		echo '<p class="form-row"><label><input type="checkbox" name="rasta_sms_promo" value="1" ' . checked( ! $off, true, false ) . '> ' . esc_html__( 'Send me offers and news by SMS', 'rasta-core' ) . '</label></p>';
	}
);
add_action(
	'woocommerce_save_account_details',
	function ( $user_id ) {
		// WooCommerce checked its form nonce before this hook runs.
		if ( empty( $_POST['rasta_sms_promo'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			update_user_meta( $user_id, 'rasta_sms_optout', 1 );
		} else {
			delete_user_meta( $user_id, 'rasta_sms_optout' );
		}
	}
);
