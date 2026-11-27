<?php
/**
 * AI tools: an OpenAI-compatible chat client (Store tools → AI) and product review summaries.
 */

defined( 'ABSPATH' ) || exit;

/**
 * One chat completion. Returns the reply text or WP_Error.
 */
function rasta_ai_chat( $system, $user, array $history = array() ) {
	$key  = trim( (string) rasta_opt( 'ai_key', '' ) );
	$base = untrailingslashit( (string) rasta_opt( 'ai_base', 'https://api.openai.com/v1' ) );
	if ( '' === $key || ! wp_http_validate_url( $base ) ) {
		return new WP_Error( 'rasta_ai_config', __( 'Set the AI base URL and API key first.', 'rasta-core' ) );
	}
	$res = wp_remote_post(
		$base . '/chat/completions',
		array(
			'timeout' => 45,
			'headers' => array(
				'Authorization' => 'Bearer ' . $key,
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode(
				array(
					'model'    => (string) rasta_opt( 'ai_model', 'gpt-4o-mini' ),
					'messages' => array_merge(
						array(
							array(
								'role'    => 'system',
								'content' => (string) $system,
							),
						),
						$history,
						array(
							array(
								'role'    => 'user',
								'content' => (string) $user,
							),
						)
					),
				)
			),
		)
	);
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( 200 !== wp_remote_retrieve_response_code( $res ) || empty( $body['choices'][0]['message']['content'] ) ) {
		$msg = isset( $body['error']['message'] ) ? $body['error']['message'] : 'HTTP ' . wp_remote_retrieve_response_code( $res );
		return new WP_Error( 'rasta_ai_http', sanitize_text_field( $msg ) );
	}
	return trim( (string) $body['choices'][0]['message']['content'] );
}

add_action(
	'admin_post_rasta_ai_test',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'rasta-core' ), 403 );
		}
		check_admin_referer( 'rasta_ai_test' );
		$res = rasta_ai_chat( 'Reply with the single word: OK', 'Ping' );
		/* translators: %s: reply from the API */
		$msg = is_wp_error( $res ) ? $res->get_error_message() : sprintf( __( 'Connected. The model replied: %s', 'rasta-core' ), wp_html_excerpt( $res, 60 ) );
		set_transient( 'rasta_store_notice_' . get_current_user_id(), $msg, 60 );
		wp_safe_redirect( function_exists( 'rasta_store_url' ) ? rasta_store_url( 'ai', 'api' ) : admin_url() );
		exit;
	}
);

/* ---------- Review summary ---------- */

/**
 * Queue a summary when a product review is approved (runs in WP-Cron so the visitor never waits on the API).
 */
function rasta_ai_queue_summary( $comment ) {
	$comment = get_comment( $comment );
	if ( ! $comment || '1' !== (string) $comment->comment_approved || 'product' !== get_post_type( $comment->comment_post_ID ) || ! rasta_opt( 'ai_review_summary', 0 ) ) {
		return;
	}
	if ( ! wp_next_scheduled( 'rasta_ai_summarise', array( (int) $comment->comment_post_ID ) ) ) {
		wp_schedule_single_event( time() + 60, 'rasta_ai_summarise', array( (int) $comment->comment_post_ID ) );
	}
}
add_action(
	'wp_insert_comment',
	function ( $id, $comment ) {
		rasta_ai_queue_summary( $comment );
	},
	10,
	2
);
add_action(
	'transition_comment_status',
	function ( $new_status, $old_status, $comment ) {
		if ( 'approved' === $new_status ) {
			rasta_ai_queue_summary( $comment );
		}
	},
	10,
	3
);

add_action(
	'rasta_ai_summarise',
	function ( $product_id ) {
		$reviews = get_comments(
			array(
				'post_id' => (int) $product_id,
				'status'  => 'approve',
				'type'    => 'review',
				'number'  => 40,
			)
		);
		if ( count( $reviews ) < max( 1, (int) rasta_opt( 'ai_review_min', 3 ) ) ) {
			return;
		}
		$text = '';
		foreach ( $reviews as $r ) {
			$rating = (int) get_comment_meta( $r->comment_ID, 'rating', true );
			$text  .= '- ' . ( $rating ? $rating . '/5: ' : '' ) . wp_strip_all_tags( $r->comment_content ) . "\n";
		}
		$res = rasta_ai_chat( rasta_opt( 'ai_review_prompt', 'Summarise these customer reviews in 2-3 short sentences.' ), mb_substr( $text, 0, 12000 ) );
		if ( ! is_wp_error( $res ) ) {
			update_post_meta( (int) $product_id, '_rasta_ai_review_summary', sanitize_textarea_field( $res ) );
		}
	}
);

/** The stored summary for a product (HTML), or ''. */
function rasta_ai_review_summary_html( $product_id = 0 ) {
	$product_id = $product_id ? $product_id : get_the_ID();
	$summary    = rasta_opt( 'ai_review_summary', 0 ) ? (string) get_post_meta( $product_id, '_rasta_ai_review_summary', true ) : '';
	if ( '' === $summary ) {
		return '';
	}
	return '<div class="rasta-ai-summary"><strong>' . esc_html__( 'What buyers say (AI summary)', 'rasta-core' ) . '</strong>' . wpautop( esc_html( $summary ) ) . '</div>';
}
add_shortcode(
	'rasta_ai_review_summary',
	function () {
		return rasta_ai_review_summary_html();
	}
);
// The Rasta theme prints reviews through rasta_reviews_output(); other themes can use the shortcode.
add_action(
	'rasta_before_reviews',
	function () {
		echo rasta_ai_review_summary_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
	}
);

/* ---------- Automatic replies to reviews ---------- */

/** Queue an AI reply when a customer review/comment is approved (never to staff or to the bot itself). */
function rasta_ai_queue_reply( $comment ) {
	$comment = get_comment( $comment );
	if ( ! $comment || ! rasta_opt( 'ai_reply', 0 ) || '1' !== (string) $comment->comment_approved || get_comment_meta( $comment->comment_ID, 'rasta_ai_reply', true )
		|| ( $comment->user_id && user_can( (int) $comment->user_id, 'moderate_comments' ) ) || ! in_array( $comment->comment_type, array( 'review', 'comment', '' ), true ) ) {
		return;
	}
	if ( ! wp_next_scheduled( 'rasta_ai_reply', array( (int) $comment->comment_ID ) ) ) {
		wp_schedule_single_event( time() + 30, 'rasta_ai_reply', array( (int) $comment->comment_ID ) );
	}
}
add_action(
	'wp_insert_comment',
	function ( $id, $comment ) {
		rasta_ai_queue_reply( $comment );
	},
	10,
	2
);
add_action(
	'transition_comment_status',
	function ( $new_status, $old_status, $comment ) {
		if ( 'approved' === $new_status ) {
			rasta_ai_queue_reply( $comment );
		}
	},
	10,
	3
);
add_action( 'rasta_ai_reply', 'rasta_ai_reply_run' );

function rasta_ai_reply_run( $comment_id ) {
	$c = get_comment( $comment_id );
	if ( ! $c || get_comments( array( 'parent' => $c->comment_ID, 'meta_key' => 'rasta_ai_reply', 'count' => true ) ) ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		return 0;
	}
	$rating = (int) get_comment_meta( $c->comment_ID, 'rating', true );
	$prompt = (string) rasta_opt( 'ai_reply_prompt', '' );
	$res    = rasta_ai_chat(
		( '' !== trim( $prompt ) ? $prompt : 'You reply to customer reviews for an online store. Be polite and brief, thank the customer and address their point. Answer in the language of the review.' )
		. "\nStore: " . get_bloginfo( 'name' ) . "\nProduct/page: " . get_the_title( $c->comment_post_ID ),
		( $rating ? $rating . '/5: ' : '' ) . mb_substr( wp_strip_all_tags( $c->comment_content ), 0, 3000 )
	);
	if ( is_wp_error( $res ) ) {
		return 0;
	}
	return wp_insert_comment(
		array(
			'comment_post_ID'  => (int) $c->comment_post_ID,
			'comment_parent'   => (int) $c->comment_ID,
			'comment_author'   => rasta_opt( 'ai_reply_name', '' ) ? rasta_opt( 'ai_reply_name' ) : 'AI Bot',
			'comment_content'  => sanitize_textarea_field( $res ),
			'comment_approved' => 1,
			'comment_type'     => 'comment',
			'user_id'          => 0,
			'comment_meta'     => array( 'rasta_ai_reply' => 1 ),
		)
	);
}

/* ---------- Product / post text summaries ---------- */

function rasta_ai_summary_kind( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	if ( 'product' === $post->post_type && rasta_opt( 'ai_product_summary', 0 ) ) {
		return 'product';
	}
	return 'post' === $post->post_type && rasta_opt( 'ai_post_summary', 0 ) ? 'post' : '';
}

// Summarise in the background after publish/update; only when the text really changed.
add_action(
	'save_post',
	function ( $post_id, $post ) {
		if ( wp_is_post_revision( $post_id ) || 'publish' !== $post->post_status || ! rasta_ai_summary_kind( $post ) ) {
			return;
		}
		if ( md5( $post->post_content ) !== get_post_meta( $post_id, '_rasta_ai_summary_hash', true ) && ! wp_next_scheduled( 'rasta_ai_text_summary', array( (int) $post_id ) ) ) {
			wp_schedule_single_event( time() + 30, 'rasta_ai_text_summary', array( (int) $post_id ) );
		}
	},
	20,
	2
);
add_action( 'rasta_ai_text_summary', 'rasta_ai_text_summary_run' );

function rasta_ai_text_summary_run( $post_id ) {
	$post = get_post( $post_id );
	$kind = rasta_ai_summary_kind( $post );
	$text = $kind ? trim( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) ) : '';
	if ( mb_strlen( $text ) < 300 ) { // Short texts need no summary.
		return;
	}
	$prompt = (string) rasta_opt( 'ai_' . $kind . '_prompt', '' );
	$res    = rasta_ai_chat( '' !== trim( $prompt ) ? $prompt : 'Summarise the following text in 2-3 short, plain sentences. Answer in the language of the text.', mb_substr( $text, 0, 12000 ) );
	if ( ! is_wp_error( $res ) ) {
		update_post_meta( $post_id, '_rasta_ai_summary', sanitize_textarea_field( $res ) );
		update_post_meta( $post_id, '_rasta_ai_summary_hash', md5( $post->post_content ) );
	}
}

add_filter(
	'the_content',
	function ( $content ) {
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || ! rasta_ai_summary_kind( get_the_ID() ) ) {
			return $content;
		}
		$sum = (string) get_post_meta( get_the_ID(), '_rasta_ai_summary', true );
		return '' === $sum ? $content : '<div class="rasta-ai-summary"><strong>' . esc_html__( 'Summary (AI)', 'rasta-core' ) . '</strong>' . wpautop( esc_html( $sum ) ) . '</div>' . $content;
	},
	5
);

/* ---------- Chatbot ---------- */

add_action(
	'wp_enqueue_scripts',
	function () {
		if ( ! rasta_opt( 'ai_chat', 0 ) ) {
			return;
		}
		wp_enqueue_script( 'rasta-ai-chat', RASTA_CORE_URL . 'assets/ai-chat.js', array(), RASTA_CORE_VERSION, true );
		$questions = array();
		foreach ( (array) rasta_opt( 'ai_chat_questions', array() ) as $q ) {
			if ( ! empty( $q['title'] ) ) {
				$questions[] = (string) $q['title'];
			}
		}
		wp_localize_script(
			'rasta-ai-chat',
			'rastaChat',
			array(
				'ajax'        => admin_url( 'admin-ajax.php' ),
				'nonce'       => wp_create_nonce( 'rasta_ai_chat' ),
				'title'       => rasta_opt( 'ai_chat_title', '' ) ? rasta_opt( 'ai_chat_title' ) : __( 'How can I help you?', 'rasta-core' ),
				'name'        => rasta_opt( 'ai_chat_name', '' ) ? rasta_opt( 'ai_chat_name' ) : __( 'Store assistant', 'rasta-core' ),
				'intro'       => (string) rasta_opt( 'ai_chat_intro', '' ),
				'placeholder' => rasta_opt( 'ai_chat_placeholder', '' ) ? rasta_opt( 'ai_chat_placeholder' ) : __( 'Write your question…', 'rasta-core' ),
				'questions'   => $questions,
				'open'        => __( 'Open chat', 'rasta-core' ),
				'close'       => __( 'Close chat', 'rasta-core' ),
				'send'        => __( 'Send', 'rasta-core' ),
				'error'       => __( 'Sorry, something went wrong. Please try again.', 'rasta-core' ),
			)
		);
	}
);

function rasta_ai_chat_reply() {
	check_ajax_referer( 'rasta_ai_chat', 'nonce' );
	if ( ! rasta_opt( 'ai_chat', 0 ) ) {
		wp_send_json_error( array( 'message' => __( 'The chat is turned off.', 'rasta-core' ) ), 403 );
	}
	$msg = isset( $_POST['message'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['message'] ) ), 0, 1000 ) : '';
	if ( '' === trim( $msg ) ) {
		wp_send_json_error( array( 'message' => __( 'Write a message first.', 'rasta-core' ) ), 400 );
	}
	// Rate limit per IP: N messages, then blocked until M minutes after the first one.
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
	$key   = 'rasta_aic_' . md5( $ip );
	$count = (int) get_transient( $key );
	if ( $count >= max( 1, (int) rasta_opt( 'ai_chat_limit', 20 ) ) ) {
		wp_send_json_error( array( 'message' => __( 'You have sent too many messages. Please try again later.', 'rasta-core' ) ), 429 );
	}
	set_transient( $key, $count + 1, MINUTE_IN_SECONDS * max( 1, (int) rasta_opt( 'ai_chat_block', 60 ) ) );

	$history = array();
	$raw     = isset( $_POST['history'] ) ? json_decode( wp_unslash( $_POST['history'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- each entry sanitized below.
	foreach ( array_slice( is_array( $raw ) ? $raw : array(), -10 ) as $h ) {
		if ( isset( $h['role'], $h['content'] ) && in_array( $h['role'], array( 'user', 'assistant' ), true ) && is_string( $h['content'] ) ) {
			$history[] = array(
				'role'    => $h['role'],
				'content' => mb_substr( sanitize_textarea_field( $h['content'] ), 0, 1000 ),
			);
		}
	}
	$prompt  = (string) rasta_opt( 'ai_chat_prompt', '' );
	$context = "\n\nStore: " . get_bloginfo( 'name' ) . ' - ' . get_bloginfo( 'description' ) . "\nSite: " . home_url( '/' );
	if ( function_exists( 'wc_get_products' ) ) {
		$found = wc_get_products(
			array(
				's'      => $msg,
				'limit'  => 5,
				'status' => 'publish',
			)
		);
		if ( $found ) {
			$context .= "\nProducts that may match the question (name | price | link):";
			foreach ( $found as $p ) {
				$context .= "\n- " . $p->get_name() . ' | ' . rasta_price_text( $p->get_price() ) . ( $p->is_in_stock() ? '' : ' (out of stock)' ) . ' | ' . $p->get_permalink();
			}
		}
	}
	$res = rasta_ai_chat( ( '' !== trim( $prompt ) ? $prompt : 'You are the helpful assistant of an online store. Answer briefly and only about the store, its products, shipping and orders. Answer in the language of the question.' ) . $context, $msg, $history );
	if ( is_wp_error( $res ) ) {
		wp_send_json_error( array( 'message' => __( 'Sorry, something went wrong. Please try again.', 'rasta-core' ) ), 502 );
	}
	wp_send_json_success( array( 'reply' => sanitize_textarea_field( $res ) ) );
}
add_action( 'wp_ajax_rasta_ai_chat', 'rasta_ai_chat_reply' );
add_action( 'wp_ajax_nopriv_rasta_ai_chat', 'rasta_ai_chat_reply' );
