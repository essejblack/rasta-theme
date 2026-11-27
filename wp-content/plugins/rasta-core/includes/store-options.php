<?php
/**
 * Rasta → Store tools: the store dashboard sections (SMS, login, orders, billing, club, support, AI, app, plugins).
 * Same panel engine and page as Theme settings; every field is stored in rasta_core_settings, so the keys are the
 * ones the modules already read (Rasta → Settings shows the same values).
 */

defined( 'ABSPATH' ) || exit;

Rasta_Panel::register( 'store', 'rasta_store_options_schema' );

function rasta_store_url( $sid = '', $bid = '' ) {
	return add_query_arg( array_filter( array( 'page' => 'rasta-store', 'section' => $sid, 'sub' => $bid ) ), admin_url( 'admin.php' ) );
}

add_action(
	'admin_menu',
	function () {
		$hook = add_submenu_page( 'rasta', __( 'Store tools', 'rasta-core' ), __( 'Store tools', 'rasta-core' ), 'manage_options', 'rasta-store', 'rasta_store_options_page' );
		add_action( 'load-' . $hook, array( 'Rasta_Panel', 'enqueue' ) );
	},
	11
);

function rasta_store_options_page() {
	rasta_panel_page( 'store' );
}

/** Product categories: id => name (for app sliders and menus). */
function rasta_store_product_cats() {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}
	$out   = array();
	$terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
			'number'     => 300,
		)
	);
	foreach ( is_wp_error( $terms ) ? array() : $terms as $t ) {
		$out[ (string) $t->term_id ] = $t->name;
	}
	return $out;
}

function rasta_store_sms_drivers() {
	$out = array();
	foreach ( rasta_sms_drivers() as $k => $d ) {
		$out[ $k ] = $d[0];
	}
	return $out;
}

function rasta_store_options_schema() {
	$s = array();

	/* ===================================================================== SMS */
	$s['sms'] = array(
		'title' => __( 'SMS panel', 'rasta-core' ),
		'icon'  => 'email-alt',
		'store' => 'opt',
		'desc'  => __( 'SMS provider account used by login codes, order, ticket, waitlist and cart messages.', 'rasta-core' ),
		'subs'  => array(
			'account' => array(
				'title'  => __( 'Account info', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'With the “Log only” provider messages are written to the debug log instead of being sent — use it for testing.', 'rasta-core' ) ),
					rasta_f( 'select', 'sms_driver', __( 'Provider', 'rasta-core' ), 'log', array( 'options' => 'rasta_store_sms_drivers' ) ),
					rasta_f( 'text', 'sms_api_key', __( 'API key', 'rasta-core' ), '', array( 'desc' => __( 'Used by Kavenegar.', 'rasta-core' ) ) ),
					rasta_f( 'text', 'sms_username', __( 'Username', 'rasta-core' ), '', array( 'desc' => __( 'Used by Melipayamak.', 'rasta-core' ) ) ),
					rasta_f( 'password', 'sms_password', __( 'Password', 'rasta-core' ), '' ),
					rasta_f( 'text', 'sms_sender', __( 'Sender number', 'rasta-core' ), '' ),
					rasta_f( 'text', 'admin_mobile', __( 'Admin mobile (alerts)', 'rasta-core' ), '' ),
				),
			),
			'engine'  => array(
				'title'  => __( 'Sending engine & campaigns', 'rasta-core' ),
				'fields' => array(
					array(
						'type'   => 'html',
						'id'     => '',
						'title'  => '',
						'render' => 'rasta_store_engine_box',
					),
					rasta_f( 'switch', 'sms_engine', __( 'Sending engine', 'rasta-core' ), 1, array( 'desc' => __( 'Sends queued campaign messages every 5 minutes. Turn off to pause all campaigns.', 'rasta-core' ) ) ),
					rasta_f( 'number', 'sms_batch', __( 'Messages per run', 'rasta-core' ), 50, array( 'min' => 1, 'max' => 100, 'desc' => __( 'The rest are sent in the next runs.', 'rasta-core' ) ) ),
					rasta_f( 'number', 'sms_scan_hours', __( 'Smart campaigns look for new customers every (hours)', 'rasta-core' ), 24, array( 'min' => 1, 'max' => 168 ) ),
					rasta_f( 'switch', 'sms_retry', __( 'Retry failed messages', 'rasta-core' ), 0, array( 'desc' => __( 'Up to 3 attempts, e.g. when the panel has no credit.', 'rasta-core' ) ) ),
					rasta_f( 'number', 'sms_retry_minutes', __( 'Wait between attempts (minutes)', 'rasta-core' ), 60, array( 'min' => 5, 'max' => 1440, 'requires' => array( 'sms_retry', 1 ) ) ),
					rasta_f(
						'select',
						'sms_on_pause',
						__( 'When I deactivate a campaign', 'rasta-core' ),
						'keep',
						array(
							'options' => array(
								'keep'   => __( 'Keep its queued messages and send them after reactivation', 'rasta-core' ),
								'cancel' => __( 'Cancel its queued messages', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'number', 'sms_queue_days', __( 'Maximum days in the queue', 'rasta-core' ), 0, array( 'min' => 0, 'max' => 365, 'desc' => __( 'Older queued messages are cancelled (e.g. expired offers). 0 = no limit.', 'rasta-core' ) ) ),
				),
			),
			'tools'   => array(
				'title'  => __( 'Quick operations', 'rasta-core' ),
				'fields' => array(
					array(
						'type'   => 'html',
						'id'     => '',
						'title'  => '',
						'render' => 'rasta_store_sms_tools',
					),
				),
			),
		),
	);

	/* ===================================================================== Login & signup */
	$s['login'] = array(
		'title' => __( 'Login & signup', 'rasta-core' ),
		'icon'  => 'admin-users',
		'store' => 'opt',
		'desc'  => __( 'SMS one-time-code login and registration.', 'rasta-core' ),
		'subs'  => array(
			'general' => array(
				'title'  => __( 'General & appearance', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'otp_replace_login', __( 'Replace the My Account login form', 'rasta-core' ), 1 ),
					rasta_f( 'text', 'otp_title', __( 'Form title', 'rasta-core' ), __( 'Log in or sign up', 'rasta-core' ) ),
					rasta_f( 'switch', 'otp_show_name', __( 'Show site name next to the form logo', 'rasta-core' ), 1 ),
					rasta_f( 'slider', 'otp_logo_height', __( 'Form logo max height', 'rasta-core' ), 48, array( 'min' => 16, 'max' => 200, 'unit' => 'px' ) ),
				),
			),
			'otp'     => array(
				'title'  => __( 'SMS login & OTP', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'slider', 'otp_ttl', __( 'Code validity', 'rasta-core' ), 120, array( 'min' => 30, 'max' => 900, 'unit' => __( 'seconds', 'rasta-core' ) ) ),
					rasta_f( 'slider', 'otp_cooldown', __( 'Wait before resending', 'rasta-core' ), 60, array( 'min' => 15, 'max' => 600, 'unit' => __( 'seconds', 'rasta-core' ) ) ),
					rasta_f( 'slider', 'otp_tries', __( 'Wrong attempts allowed', 'rasta-core' ), 5, array( 'min' => 1, 'max' => 10 ) ),
					rasta_f( 'slider', 'otp_ip_limit', __( 'Codes per IP per hour', 'rasta-core' ), 10, array( 'min' => 1, 'max' => 100 ) ),
					rasta_f( 'slider', 'otp_digits', __( 'Code digits', 'rasta-core' ), 5, array( 'min' => 4, 'max' => 6 ) ),
				),
			),
			'after'   => array(
				'title'  => __( 'Register & after login', 'rasta-core' ),
				'fields' => array(
					rasta_f(
						'select',
						'login_redirect',
						__( 'Redirect after login', 'rasta-core' ),
						'account',
						array(
							'options' => array(
								'account'  => __( 'My account', 'rasta-core' ),
								'previous' => __( 'Previous page', 'rasta-core' ),
								'home'     => __( 'Home page', 'rasta-core' ),
								'custom'   => __( 'Custom URL', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'url', 'login_redirect_url', __( 'Custom URL', 'rasta-core' ), '', array( 'requires' => array( 'login_redirect', 'custom' ) ) ),
				),
			),
			'sms'     => array(
				'title'  => __( 'Login SMS', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'textarea', 'otp_message', __( 'Code message', 'rasta-core' ), __( 'Your login code: {code}', 'rasta-core' ), array( 'desc' => __( 'Placeholders: {code} {site}', 'rasta-core' ) ) ),
				),
			),
			'google'  => array(
				'title'  => __( 'Login with Google', 'rasta-core' ),
				'fields' => array(
					array(
						'type'   => 'html',
						'id'     => '',
						'title'  => __( 'Setup guide', 'rasta-core' ),
						'render' => 'rasta_store_google_guide',
					),
					rasta_f( 'text', 'google_client_id', __( 'Client ID', 'rasta-core' ), '' ),
					rasta_f( 'password', 'google_secret', __( 'Client secret', 'rasta-core' ), '' ),
					rasta_f( 'switch', 'google_login', __( 'Show “Continue with Google”', 'rasta-core' ), 0, array( 'desc' => __( 'On the login and register forms. Administrators still log in with their password.', 'rasta-core' ) ) ),
				),
			),
			'security' => array(
				'title'  => __( 'Security (reCAPTCHA)', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'switch', 'recaptcha', __( 'Google reCAPTCHA', 'rasta-core' ), 0, array( 'desc' => __( 'Adds “I’m not a robot” to login, register, lost password and the first SMS code request.', 'rasta-core' ) ) ),
					rasta_f( 'text', 'recaptcha_site', __( 'Site key', 'rasta-core' ), '', array( 'desc' => __( 'reCAPTCHA v2 (checkbox) keys from google.com/recaptcha/admin.', 'rasta-core' ) ) ),
					rasta_f( 'password', 'recaptcha_secret', __( 'Secret key', 'rasta-core' ), '' ),
				),
			),
		),
	);

	/* ===================================================================== Orders & shipping */
	$order_sms = array(
		rasta_f( 'textarea', 'sms_admin_new_order', __( 'SMS to admin on new order', 'rasta-core' ), __( 'New order #{order_id}: {total}', 'rasta-core' ), array( 'desc' => __( 'Leave empty to disable.', 'rasta-core' ) ) ),
		rasta_f( 'textarea', 'sms_tracking', __( 'SMS with the postal tracking code', 'rasta-core' ), __( '{name}, order #{order_id} was shipped. Tracking code: {tracking}', 'rasta-core' ) ),
	);
	if ( function_exists( 'wc_get_order_statuses' ) ) {
		$order_sms[] = rasta_g( __( 'Customer SMS per order status', 'rasta-core' ) );
		$order_sms[] = rasta_i( __( 'Placeholders: {name} {order_id} {total} {status} {site}. Leave empty to send nothing for that status.', 'rasta-core' ) );
		foreach ( wc_get_order_statuses() as $slug => $label ) {
			$order_sms[] = rasta_f( 'textarea', 'sms_status_' . substr( $slug, 3 ), $label, '' );
		}
	}
	$s['orders'] = array(
		'title' => __( 'Orders & shipping', 'rasta-core' ),
		'icon'  => 'car',
		'store' => 'opt',
		'subs'  => array(
			'delivery' => array(
				'title'  => __( 'Delivery time', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'number', 'delivery_days', __( 'Days to offer', 'rasta-core' ), 5, array( 'min' => 1, 'max' => 30 ) ),
					rasta_f( 'number', 'delivery_skip', __( 'Earliest day (0 = today)', 'rasta-core' ), 1, array( 'min' => 0, 'max' => 30 ) ),
					rasta_f( 'textarea', 'delivery_slots', __( 'Time slots (one per line)', 'rasta-core' ), "9-12\n12-15\n15-18\n18-21" ),
					rasta_f( 'text', 'delivery_closed', __( 'Closed weekdays', 'rasta-core' ), '5', array( 'desc' => __( 'Comma-separated, 0 = Sunday … 6 = Saturday (5 = Friday)', 'rasta-core' ) ) ),
					rasta_f( 'switch', 'delivery_required', __( 'Required at checkout', 'rasta-core' ), 0 ),
				),
			),
			'sms'      => array(
				'title'  => __( 'Order SMS', 'rasta-core' ),
				'fields' => $order_sms,
			),
		),
	);

	/* ===================================================================== Billing */
	$s['billing'] = array(
		'title' => __( 'Invoices', 'rasta-core' ),
		'icon'  => 'media-spreadsheet',
		'store' => 'opt',
		'subs'  => array(
			'seller'  => array(
				'title'  => __( 'Seller info', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'text', 'inv_store_name', __( 'Seller name', 'rasta-core' ), get_bloginfo( 'name' ) ),
					rasta_f( 'textarea', 'inv_store_address', __( 'Seller address', 'rasta-core' ), '' ),
					rasta_f( 'text', 'inv_store_phone', __( 'Seller phone', 'rasta-core' ), '' ),
					rasta_f( 'text', 'inv_economic_code', __( 'Economic code / national ID', 'rasta-core' ), '' ),
				),
			),
			'invoice' => array(
				'title'  => __( 'Order invoice', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'image', 'inv_logo', __( 'Invoice logo', 'rasta-core' ), '' ),
					rasta_f(
						'buttons',
						'inv_template',
						__( 'Template', 'rasta-core' ),
						'modern',
						array(
							'options' => array(
								'modern'  => __( 'Modern', 'rasta-core' ),
								'classic' => __( 'Classic (bordered)', 'rasta-core' ),
							),
						)
					),
					rasta_f( 'textarea', 'inv_footer', __( 'Footer note', 'rasta-core' ), '' ),
				),
			),
		),
	);

	/* ===================================================================== Customer club */
	$s['club'] = array(
		'title' => __( 'Customer club', 'rasta-core' ),
		'icon'  => 'awards',
		'store' => 'opt',
		'subs'  => array(
			'wallet'   => array(
				'title'  => __( 'Wallet settings', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'number', 'wallet_min_topup', __( 'Minimum top-up', 'rasta-core' ), 10000, array( 'min' => 0 ) ),
					rasta_f( 'number', 'wallet_max_topup', __( 'Maximum top-up (0 = no limit)', 'rasta-core' ), 0, array( 'min' => 0 ) ),
				),
			),
			'cashback' => array(
				'title'  => __( 'Cashback settings', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'Cashback is credited to the wallet when an order is completed and reversed on refund or cancel.', 'rasta-core' ) ),
					rasta_f( 'number', 'cashback_percent', __( 'Cashback percent', 'rasta-core' ), 5, array( 'min' => 0, 'max' => 100 ) ),
					rasta_f( 'number', 'cashback_min', __( 'Minimum order for cashback', 'rasta-core' ), 0, array( 'min' => 0 ) ),
					rasta_f( 'number', 'cashback_max', __( 'Maximum cashback per order (0 = no limit)', 'rasta-core' ), 0, array( 'min' => 0 ) ),
					rasta_f( 'switch', 'cashback_no_coupon', __( 'No cashback for orders with a coupon', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'cashback_show_cart', __( 'Show the expected cashback in cart and checkout', 'rasta-core' ), 1 ),
				),
			),
			'points'   => array(
				'title'  => __( 'Points & levels', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'number', 'club_spend_per_point', __( 'Amount spent per 1 point', 'rasta-core' ), 10000, array( 'min' => 1 ) ),
					rasta_f( 'number', 'club_point_value', __( 'Wallet credit per point when converting', 'rasta-core' ), 100, array( 'min' => 0 ) ),
					rasta_f( 'number', 'club_min_convert', __( 'Minimum points to convert', 'rasta-core' ), 100, array( 'min' => 0 ) ),
					rasta_f( 'number', 'club_silver', __( 'Points for Silver level', 'rasta-core' ), 500, array( 'min' => 0 ) ),
					rasta_f( 'number', 'club_gold', __( 'Points for Gold level', 'rasta-core' ), 2000, array( 'min' => 0 ) ),
				),
			),
		),
	);

	/* ===================================================================== Support */
	$s['support'] = array(
		'title' => __( 'Support tickets', 'rasta-core' ),
		'icon'  => 'sos',
		'store' => 'opt',
		'subs'  => array(
			'settings' => array(
				'title'  => __( 'Ticket settings', 'rasta-core' ),
				'fields' => array(
					rasta_i( '<a href="' . esc_url( admin_url( 'edit.php?post_type=rasta_ticket' ) ) . '">' . esc_html__( 'All tickets', 'rasta-core' ) . '</a> · <a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=rasta_ticket_dept&post_type=rasta_ticket' ) ) . '">' . esc_html__( 'Departments', 'rasta-core' ) . '</a>' ),
					rasta_f( 'wysiwyg', 'ticket_intro', __( 'Text above the new-ticket form', 'rasta-core' ), '' ),
					rasta_f(
						'repeater',
						'ticket_faq',
						__( 'Frequently asked questions', 'rasta-core' ),
						array(),
						array(
							'item'   => __( 'Question', 'rasta-core' ),
							'add'    => __( 'Add question', 'rasta-core' ),
							'fields' => array(
								rasta_f( 'text', 'title', __( 'Question', 'rasta-core' ), '' ),
								rasta_f( 'textarea', 'text', __( 'Answer', 'rasta-core' ), '' ),
							),
						)
					),
				),
			),
			'sms'      => array(
				'title'  => __( 'Ticket SMS', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'textarea', 'ticket_sms_customer', __( 'SMS to customer on staff reply', 'rasta-core' ), __( 'Your ticket #{id} has a new reply.', 'rasta-core' ), array( 'desc' => __( 'Leave empty to disable. Placeholders: {id} {title}', 'rasta-core' ) ) ),
					rasta_f( 'textarea', 'ticket_sms_admin', __( 'SMS to admin on new ticket/reply', 'rasta-core' ), __( 'Ticket #{id}: {title}', 'rasta-core' ), array( 'desc' => __( 'Leave empty to disable.', 'rasta-core' ) ) ),
				),
			),
		),
	);

	/* ===================================================================== AI */
	$s['ai'] = array(
		'title' => __( 'AI', 'rasta-core' ),
		'icon'  => 'superhero',
		'store' => 'opt',
		'desc'  => __( 'Any OpenAI-compatible API (OpenAI, OpenRouter, a local server…). Needs the “AI tools” module.', 'rasta-core' ),
		'subs'  => array(
			'api'     => array(
				'title'  => __( 'API connection', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'url', 'ai_base', __( 'Base URL', 'rasta-core' ), 'https://api.openai.com/v1', array( 'desc' => __( 'The part before /chat/completions.', 'rasta-core' ) ) ),
					rasta_f( 'password', 'ai_key', __( 'API key', 'rasta-core' ), '' ),
					rasta_f( 'text', 'ai_model', __( 'Model', 'rasta-core' ), 'gpt-4o-mini' ),
					array(
						'type'   => 'html',
						'id'     => '',
						'title'  => '',
						'render' => 'rasta_store_ai_status',
					),
				),
			),
			'reviews' => array(
				'title'  => __( 'Product review summary', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'After a review is approved, the product’s reviews are summarised in the background and the summary is shown above the reviews.', 'rasta-core' ) ),
					rasta_f( 'switch', 'ai_review_summary', __( 'Enable', 'rasta-core' ), 0 ),
					rasta_f( 'number', 'ai_review_min', __( 'Minimum reviews before summarising', 'rasta-core' ), 3, array( 'min' => 1 ) ),
					rasta_f( 'textarea', 'ai_review_prompt', __( 'System instruction', 'rasta-core' ), __( 'Summarise these customer reviews in 2–3 short sentences: what buyers like and what they complain about. Be neutral. Answer in the language of the reviews.', 'rasta-core' ) ),
				),
			),
			'reply'   => array(
				'title'  => __( 'Automatic review replies', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'When a customer review or comment is approved, the AI posts a reply under it (in the background). Staff comments are never answered.', 'rasta-core' ) ),
					rasta_f( 'switch', 'ai_reply', __( 'Enable automatic replies', 'rasta-core' ), 0 ),
					rasta_f( 'text', 'ai_reply_name', __( 'Reply author name', 'rasta-core' ), '', array( 'placeholder' => __( 'e.g. Store support', 'rasta-core' ), 'desc' => __( 'Default: AI Bot', 'rasta-core' ) ) ),
					rasta_f( 'textarea', 'ai_reply_prompt', __( 'System instruction', 'rasta-core' ), '', array( 'placeholder' => __( 'e.g. Be polite and brief, thank the customer and address their problem.', 'rasta-core' ) ) ),
				),
			),
			'product' => array(
				'title'  => __( 'Product text summary', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'Long product descriptions get a short AI summary above the description, made in the background when the product is saved.', 'rasta-core' ) ),
					rasta_f( 'switch', 'ai_product_summary', __( 'Enable product summaries', 'rasta-core' ), 0 ),
					rasta_f( 'textarea', 'ai_product_prompt', __( 'System instruction', 'rasta-core' ), '', array( 'placeholder' => __( 'e.g. Summarise the main features of the product in 3 sentences.', 'rasta-core' ) ) ),
				),
			),
			'post'    => array(
				'title'  => __( 'Post text summary', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'Long blog posts get a short AI summary at the top, made in the background when the post is saved.', 'rasta-core' ) ),
					rasta_f( 'switch', 'ai_post_summary', __( 'Enable post summaries', 'rasta-core' ), 0 ),
					rasta_f( 'textarea', 'ai_post_prompt', __( 'System instruction', 'rasta-core' ), '', array( 'placeholder' => __( 'e.g. Summarise the article in 3 short sentences.', 'rasta-core' ) ) ),
				),
			),
			'chat'    => array(
				'title'  => __( 'Chatbot', 'rasta-core' ),
				'fields' => array(
					rasta_i( __( 'A chat button on every page. The assistant sees the store name and products matching the question.', 'rasta-core' ) ),
					rasta_f( 'switch', 'ai_chat', __( 'Enable the chatbot', 'rasta-core' ), 0 ),
					rasta_f( 'text', 'ai_chat_title', __( 'Conversation title', 'rasta-core' ), '', array( 'placeholder' => __( 'e.g. How can I help you?', 'rasta-core' ) ) ),
					rasta_f( 'text', 'ai_chat_name', __( 'Assistant name', 'rasta-core' ), '', array( 'placeholder' => __( 'e.g. Store assistant', 'rasta-core' ) ) ),
					rasta_f( 'textarea', 'ai_chat_intro', __( 'Welcome message', 'rasta-core' ), '', array( 'placeholder' => __( 'e.g. I answer questions about products, shipping and orders.', 'rasta-core' ), 'desc' => __( 'Shown when the chat opens, before the conversation starts.', 'rasta-core' ) ) ),
					rasta_f( 'text', 'ai_chat_placeholder', __( 'Input placeholder', 'rasta-core' ), '', array( 'placeholder' => __( 'e.g. Write your question…', 'rasta-core' ) ) ),
					rasta_f( 'textarea', 'ai_chat_prompt', __( 'System instruction', 'rasta-core' ), '', array( 'placeholder' => __( 'e.g. Only answer about the store’s products and services.', 'rasta-core' ) ) ),
					rasta_f( 'number', 'ai_chat_limit', __( 'Messages per IP', 'rasta-core' ), 20, array( 'min' => 1, 'max' => 500 ) ),
					rasta_f( 'number', 'ai_chat_block', __( 'Limit window per IP (minutes)', 'rasta-core' ), 60, array( 'min' => 1, 'max' => 1440 ) ),
					rasta_f(
						'repeater',
						'ai_chat_questions',
						__( 'Ready questions', 'rasta-core' ),
						array(),
						array(
							'item'   => __( 'Question', 'rasta-core' ),
							'add'    => __( 'Add question', 'rasta-core' ),
							'fields' => array( rasta_f( 'text', 'title', __( 'Question', 'rasta-core' ), '' ) ),
						)
					),
				),
			),
		),
	);

	/* ===================================================================== App & API */
	$banner = array(
		rasta_f( 'image', 'image', __( 'Image', 'rasta-core' ), '' ),
		rasta_f( 'url', 'link', __( 'Link', 'rasta-core' ), '' ),
	);
	$s['app'] = array(
		'title' => __( 'App & API', 'rasta-core' ),
		'icon'  => 'smartphone',
		'store' => 'opt',
		'desc'  => __( 'Settings a mobile app reads from the REST endpoint below. Needs the “Mobile app API” module.', 'rasta-core' ),
		'subs'  => array(
			'features' => array(
				'title'  => __( 'Features', 'rasta-core' ),
				'fields' => array(
					rasta_i( sprintf( /* translators: %s: REST URL */ __( 'Endpoint: %s', 'rasta-core' ), '<code dir="ltr">' . esc_html( rest_url( 'rasta/v1/app-config' ) ) . '</code>' ) ),
					rasta_f( 'switch', 'app_price_chart', __( 'Price history chart', 'rasta-core' ), 0 ),
					rasta_f( 'switch', 'app_otp', __( 'SMS login in the app', 'rasta-core' ), 1 ),
				),
			),
			'brand'    => array(
				'title'  => __( 'Logos & colors', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'image', 'app_logo', __( 'Main logo', 'rasta-core' ), '' ),
					rasta_f( 'image', 'app_logo2', __( 'Secondary logo', 'rasta-core' ), '' ),
					rasta_f( 'color', 'app_primary', __( 'Primary color', 'rasta-core' ), '#2563eb' ),
					rasta_f( 'color', 'app_secondary', __( 'Secondary color', 'rasta-core' ), '#f97316' ),
				),
			),
			'home'     => array(
				'title'  => __( 'Home screen', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'multi', 'app_menu_cats', __( 'Main menu categories', 'rasta-core' ), array(), array( 'options' => 'rasta_store_product_cats' ) ),
					rasta_f( 'repeater', 'app_slider', __( 'Slider', 'rasta-core' ), array(), array( 'item' => __( 'Slide', 'rasta-core' ), 'add' => __( 'Add slide', 'rasta-core' ), 'fields' => $banner ) ),
					rasta_f( 'repeater', 'app_banners', __( 'Banners', 'rasta-core' ), array(), array( 'item' => __( 'Banner', 'rasta-core' ), 'add' => __( 'Add banner', 'rasta-core' ), 'fields' => $banner ) ),
					rasta_f(
						'repeater',
						'app_product_sliders',
						__( 'Product sliders', 'rasta-core' ),
						array(),
						array(
							'item'   => __( 'Product slider', 'rasta-core' ),
							'add'    => __( 'Add product slider', 'rasta-core' ),
							'fields' => array(
								rasta_f( 'text', 'title', __( 'Title', 'rasta-core' ), '' ),
								rasta_f( 'select', 'category', __( 'Category', 'rasta-core' ), '', array( 'options' => 'rasta_store_product_cats' ) ),
								rasta_f( 'number', 'count', __( 'Products', 'rasta-core' ), 4, array( 'min' => 1, 'max' => 10 ) ),
								rasta_f( 'switch', 'hide_oos', __( 'Hide out-of-stock products', 'rasta-core' ), 1 ),
							),
						)
					),
				),
			),
			'contact'  => array(
				'title'  => __( 'Contact info', 'rasta-core' ),
				'fields' => array(
					rasta_f( 'text', 'app_phone', __( 'Phone', 'rasta-core' ), '' ),
					rasta_f( 'text', 'app_email', __( 'Email', 'rasta-core' ), '' ),
					rasta_f( 'textarea', 'app_address', __( 'Address', 'rasta-core' ), '' ),
					rasta_i( __( 'Social links come from Theme settings → Social profiles.', 'rasta-core' ) ),
				),
			),
		),
	);

	/* ===================================================================== Plugins */
	$s['plugins'] = array(
		'title' => __( 'Plugins', 'rasta-core' ),
		'icon'  => 'admin-plugins',
		'store' => 'opt',
		'subs'  => array(
			'main' => array(
				'title'  => __( 'Plugins', 'rasta-core' ),
				'fields' => array(
					array(
						'type'   => 'html',
						'id'     => '',
						'title'  => '',
						'render' => 'rasta_store_plugins',
					),
				),
			),
		),
	);

	return apply_filters( 'rasta_store_options_schema', $s );
}

/* ---------- SMS tools ---------- */

function rasta_store_sms_tools() {
	$cron = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;
	?>
	<div class="rp-tools">
		<?php if ( $cron ) : ?>
			<div class="rp-info rp-info-yellow"><?php echo wp_kses_post( __( 'WP-Cron is disabled (<code>DISABLE_WP_CRON</code>). Scheduled messages such as abandoned-cart SMS are only sent if a server cron calls <code>wp-cron.php</code>.', 'rasta-core' ) ); ?></div>
		<?php endif; ?>
		<form class="rp-group" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<h4><?php esc_html_e( 'Send a test SMS', 'rasta-core' ); ?></h4>
			<p><?php esc_html_e( 'Sends a short test message with the saved provider settings.', 'rasta-core' ); ?></p>
			<input type="hidden" name="action" value="rasta_store_sms_test">
			<?php wp_nonce_field( 'rasta_store_sms_test' ); ?>
			<p><input type="tel" name="mobile" class="regular-text" dir="ltr" placeholder="09xxxxxxxxx" value="<?php echo esc_attr( rasta_opt( 'admin_mobile', '' ) ); ?>" required></p>
			<?php submit_button( __( 'Send test', 'rasta-core' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
	<?php
}

add_action(
	'admin_post_rasta_store_sms_test',
	function () {
		rasta_panel_guard( 'rasta_store_sms_test', 'manage_options' );
		$mobile = isset( $_POST['mobile'] ) ? (string) rasta_normalize_mobile( sanitize_text_field( wp_unslash( $_POST['mobile'] ) ) ) : '';
		/* translators: %s: site name */
		$res = $mobile ? rasta_sms_send( $mobile, sprintf( __( 'Test message from %s', 'rasta-core' ), get_bloginfo( 'name' ) ) ) : new WP_Error( 'mobile', __( 'Enter a valid mobile number.', 'rasta-core' ) );
		set_transient( 'rasta_store_notice_' . get_current_user_id(), is_wp_error( $res ) ? $res->get_error_message() : __( 'Test SMS sent.', 'rasta-core' ), 60 );
		wp_safe_redirect( rasta_store_url( 'sms', 'tools' ) );
		exit;
	}
);

add_action(
	'admin_notices',
	function () {
		$key = 'rasta_store_notice_' . get_current_user_id();
		$msg = get_transient( $key );
		if ( $msg ) {
			delete_transient( $key );
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
		}
	}
);

/* ---------- AI status ---------- */

function rasta_store_ai_status() {
	if ( ! function_exists( 'rasta_ai_chat' ) ) {
		echo '<div class="rp-info rp-info-yellow">' . esc_html__( 'Turn on the “AI tools” module in Rasta → Settings → Modules to use these settings.', 'rasta-core' ) . '</div>';
		return;
	}
	$url = wp_nonce_url( admin_url( 'admin-post.php?action=rasta_ai_test' ), 'rasta_ai_test' );
	echo '<p><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Test connection', 'rasta-core' ) . '</a> <span class="rp-desc">' . esc_html__( 'Save first.', 'rasta-core' ) . '</span></p>';
}

/* ---------- Sending engine ---------- */

function rasta_store_engine_box() {
	if ( ! function_exists( 'rasta_campaign_engine_box' ) ) {
		echo '<div class="rp-info rp-info-yellow">' . esc_html__( 'Turn on the “SMS campaigns” module in Rasta → Settings → Modules to use these settings.', 'rasta-core' ) . '</div>';
		return;
	}
	rasta_campaign_engine_box();
}

/* ---------- Login with Google ---------- */

function rasta_store_google_guide() {
	if ( ! function_exists( 'rasta_google_on' ) ) {
		echo '<div class="rp-info rp-info-yellow">' . esc_html__( 'Turn on the “Google login & reCAPTCHA” module in Rasta → Settings → Modules to use these settings.', 'rasta-core' ) . '</div>';
	}
	$uri = admin_url( 'admin-post.php?action=rasta_google' );
	echo '<ol class="rp-steps">';
	echo '<li>' . esc_html__( 'In Google Cloud Console → APIs & Services → Credentials, create an OAuth client of type “Web application”.', 'rasta-core' ) . '</li>';
	echo '<li>' . esc_html__( 'Add this exact address under “Authorized redirect URIs”:', 'rasta-core' ) . '<br><input type="text" class="regular-text code" dir="ltr" readonly value="' . esc_attr( $uri ) . '" onfocus="this.select()"></li>';
	echo '<li>' . esc_html__( 'Paste the Client ID and Client secret below, save, then turn the button on.', 'rasta-core' ) . '</li>';
	echo '</ol>';
}

/* ---------- Plugins ---------- */

function rasta_store_plugins() {
	if ( ! function_exists( 'get_plugins' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$installed = get_plugins();
	$list      = array(
		array( 'Elementor', 'elementor/elementor.php', true, __( 'Page builder for demos, layouts and HTML blocks.', 'rasta-core' ), RASTA_ELEMENTOR_TESTED ),
		array( 'WooCommerce', 'woocommerce/woocommerce.php', true, __( 'Store engine (required for shop features).', 'rasta-core' ), '' ),
		array( 'Contact Form 7', 'contact-form-7/wp-contact-form-7.php', false, __( 'Contact forms on the company demo.', 'rasta-core' ), '' ),
	);
	echo '<div class="rp-plugins">';
	foreach ( $list as $p ) {
		$is   = isset( $installed[ $p[1] ] );
		$ver  = $is ? $installed[ $p[1] ]['Version'] : '';
		$slug = dirname( $p[1] );
		if ( is_plugin_active( $p[1] ) ) {
			$btn = '<span class="rp-badge rp-badge-ok">' . esc_html__( 'Active', 'rasta-core' ) . '</span>';
		} elseif ( $is ) {
			$btn = current_user_can( 'activate_plugins' ) ? '<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $p[1] ) ), 'activate-plugin_' . $p[1] ) ) . '">' . esc_html__( 'Activate', 'rasta-core' ) . '</a>' : '';
		} else {
			$btn = current_user_can( 'install_plugins' ) ? '<a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'update.php?action=install-plugin&plugin=' . rawurlencode( $slug ) ), 'install-plugin_' . $slug ) ) . '">' . esc_html__( 'Install', 'rasta-core' ) . '</a>' : '';
		}
		echo '<div class="rp-plugin"><h4>' . esc_html( $p[0] ) . ' <span class="rp-badge">' . esc_html( $p[2] ? __( 'Recommended', 'rasta-core' ) : __( 'Optional', 'rasta-core' ) ) . '</span></h4>';
		echo '<p>' . esc_html( $p[3] ) . '</p><p class="rp-desc">';
		/* translators: %s: version */
		echo $ver ? esc_html( sprintf( __( 'Installed: %s', 'rasta-core' ), $ver ) ) : esc_html__( 'Not installed', 'rasta-core' );
		if ( $p[4] ) {
			/* translators: %s: version */
			echo ' · <strong>' . esc_html( sprintf( __( 'Most compatible version: %s (tested)', 'rasta-core' ), $p[4] ) ) . '</strong>';
		}
		echo '</p>' . $btn . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts.
	}
	echo '</div>';
}
