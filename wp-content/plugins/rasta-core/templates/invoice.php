<?php
/**
 * Printable document. Variables: $data (see rasta_doc_from_order / rasta_doc_from_cart).
 * Override by copying to yourtheme/rasta/invoice.php.
 */

defined( 'ABSPATH' ) || exit;

$rasta_override = locate_template( 'rasta/invoice.php' );
if ( $rasta_override ) {
	include $rasta_override;
	return;
}

$s     = $data['seller'];
$b     = $data['buyer'];
$tpl   = rasta_opt( 'inv_template', 'modern' );
$label = 'label' === $data['doc'];
$money = isset( $data['money'] ) ? $data['money'] : 'wc_price'; // Manual bills format their own currency.
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( $data['title'] . ( $data['number'] ? ' #' . $data['number'] : '' ) ); ?></title>
<style>
	@font-face{font-family:Vazirmatn;src:url(<?php echo esc_url( get_template_directory_uri() . '/assets/fonts/Vazirmatn-Variable.woff2' ); ?>) format('woff2');font-weight:100 900}
	*{box-sizing:border-box}
	body{font-family:Vazirmatn,system-ui,sans-serif;color:#1f2937;margin:0;background:#f3f4f6;font-size:13px;line-height:1.7}
	.page{max-width:820px;margin:24px auto;background:#fff;padding:32px;border-radius:12px}
	.head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;border-bottom:2px solid #111827;padding-bottom:16px;margin-bottom:16px}
	.head img{max-height:56px}
	h1{font-size:20px;margin:0}
	.muted{color:#6b7280}
	.parties{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px}
	.box{background:#f9fafb;border-radius:8px;padding:12px 14px}
	.box h3{margin:0 0 6px;font-size:13px}
	table{width:100%;border-collapse:collapse;margin-bottom:16px}
	th,td{padding:8px;text-align:start;border-bottom:1px solid #e5e7eb}
	th{background:#111827;color:#fff;font-weight:600}
	td.num,th.num{text-align:end;white-space:nowrap}
	.totals{width:auto;margin-inline-start:auto;min-width:280px}
	.totals th{background:none;color:inherit;text-align:start}
	.foot{margin-top:24px;padding-top:12px;border-top:1px dashed #d1d5db}
	.actions{text-align:center;margin:16px}
	.actions button,.actions .pay{font:inherit;padding:8px 24px;border:0;border-radius:6px;background:#111827;color:#fff;cursor:pointer;text-decoration:none;display:inline-block}.actions .pay{background:#00a32a}
	.classic .page{border:2px solid #111827;border-radius:0}
	.classic th,.classic td{border:1px solid #111827}
	.label .page{max-width:520px;border:2px dashed #111827}
	.label .big{font-size:18px;font-weight:700}
	@media print{body{background:#fff}.page{margin:0;box-shadow:none;border-radius:0}.actions{display:none}}
</style>
</head>
<body class="<?php echo esc_attr( $tpl . ( $label ? ' label' : '' ) ); ?>">
<div class="actions"><button onclick="window.print()"><?php esc_html_e( 'Print', 'rasta-core' ); ?></button>
	<?php if ( ! empty( $data['pay_url'] ) ) : ?> <a class="pay" href="<?php echo esc_url( $data['pay_url'] ); ?>"><?php esc_html_e( 'Pay online', 'rasta-core' ); ?></a><?php endif; ?></div>
<div class="page">
	<div class="head">
		<div>
			<?php if ( $s['logo'] ) : ?><img src="<?php echo esc_url( $s['logo'] ); ?>" alt=""><?php endif; ?>
			<h1><?php echo esc_html( $data['title'] ); ?></h1>
		</div>
		<div class="muted">
			<?php if ( $data['number'] ) : ?><div><?php echo esc_html( isset( $data['number_label'] ) ? $data['number_label'] : __( 'Order number:', 'rasta-core' ) ); ?> <strong>#<?php echo esc_html( $data['number'] ); ?></strong></div><?php endif; ?>
			<div><?php esc_html_e( 'Date:', 'rasta-core' ); ?> <?php echo esc_html( $data['date'] ); ?></div>
		</div>
	</div>

	<?php if ( $label ) : ?>
		<div class="box">
			<h3><?php esc_html_e( 'Recipient', 'rasta-core' ); ?></h3>
			<div class="big"><?php echo esc_html( $b['name'] ); ?></div>
			<div><?php echo wp_kses_post( $b['address'] ); ?></div>
			<?php if ( $b['postcode'] ) : ?><div><?php esc_html_e( 'Postcode:', 'rasta-core' ); ?> <span dir="ltr"><?php echo esc_html( $b['postcode'] ); ?></span></div><?php endif; ?>
			<div><?php esc_html_e( 'Phone:', 'rasta-core' ); ?> <span dir="ltr"><?php echo esc_html( $b['phone'] ); ?></span></div>
		</div>
		<div class="box" style="margin-top:12px">
			<h3><?php esc_html_e( 'Sender', 'rasta-core' ); ?></h3>
			<div><?php echo esc_html( $s['name'] ); ?></div>
			<div><?php echo nl2br( esc_html( $s['address'] ) ); ?></div>
			<div dir="ltr"><?php echo esc_html( $s['phone'] ); ?></div>
		</div>
		<?php if ( $data['tracking'] ) : ?><p><?php esc_html_e( 'Tracking code:', 'rasta-core' ); ?> <strong dir="ltr"><?php echo esc_html( $data['tracking'] ); ?></strong></p><?php endif; ?>
		<?php if ( $data['delivery'] ) : ?><p><?php esc_html_e( 'Delivery time:', 'rasta-core' ); ?> <?php echo esc_html( $data['delivery'] ); ?></p><?php endif; ?>
	<?php else : ?>
		<div class="parties">
			<div class="box">
				<h3><?php esc_html_e( 'Seller', 'rasta-core' ); ?></h3>
				<div><strong><?php echo esc_html( $s['name'] ); ?></strong></div>
				<?php if ( $s['code'] ) : ?><div><?php esc_html_e( 'Economic code:', 'rasta-core' ); ?> <?php echo esc_html( $s['code'] ); ?></div><?php endif; ?>
				<div><?php echo nl2br( esc_html( $s['address'] ) ); ?></div>
				<div dir="ltr"><?php echo esc_html( $s['phone'] ); ?></div>
			</div>
			<div class="box">
				<h3><?php esc_html_e( 'Buyer', 'rasta-core' ); ?></h3>
				<div><strong><?php echo esc_html( $b['name'] ); ?></strong></div>
				<div><?php echo wp_kses_post( $b['address'] ); ?></div>
				<div dir="ltr"><?php echo esc_html( $b['phone'] ); ?></div>
				<div><?php echo esc_html( $b['email'] ); ?></div>
			</div>
		</div>
		<table>
			<thead><tr><th>#</th><th><?php esc_html_e( 'Product', 'rasta-core' ); ?></th><th><?php esc_html_e( 'SKU', 'rasta-core' ); ?></th><th class="num"><?php esc_html_e( 'Qty', 'rasta-core' ); ?></th><th class="num"><?php esc_html_e( 'Unit price', 'rasta-core' ); ?></th><th class="num"><?php esc_html_e( 'Total', 'rasta-core' ); ?></th></tr></thead>
			<tbody>
			<?php foreach ( $data['items'] as $i => $it ) : ?>
				<tr>
					<td><?php echo esc_html( number_format_i18n( $i + 1 ) ); ?></td>
					<td><?php echo esc_html( $it['name'] ); ?></td>
					<td dir="ltr"><?php echo esc_html( $it['sku'] ); ?></td>
					<td class="num"><?php echo esc_html( number_format_i18n( $it['qty'] ) ); ?></td>
					<td class="num"><?php echo wp_kses_post( call_user_func( $money, $it['price'] ) ); ?></td>
					<td class="num"><?php echo wp_kses_post( call_user_func( $money, $it['total'] ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<table class="totals">
			<?php foreach ( $data['totals'] as $row ) : ?>
				<tr><th><?php echo esc_html( $row[0] ); ?></th><td class="num"><?php echo wp_kses_post( $row[1] ); ?></td></tr>
			<?php endforeach; ?>
		</table>
		<?php if ( $data['payment'] ) : ?><p><?php esc_html_e( 'Payment method:', 'rasta-core' ); ?> <?php echo esc_html( $data['payment'] ); ?></p><?php endif; ?>
		<?php if ( $data['delivery'] ) : ?><p><?php esc_html_e( 'Delivery time:', 'rasta-core' ); ?> <?php echo esc_html( $data['delivery'] ); ?></p><?php endif; ?>
		<?php if ( $data['note'] ) : ?><p class="muted"><?php echo esc_html( $data['note'] ); ?></p><?php endif; ?>
	<?php endif; ?>

	<?php if ( $s['footer'] ) : ?><div class="foot muted"><?php echo nl2br( esc_html( $s['footer'] ) ); ?></div><?php endif; ?>
</div>
</body>
</html>
