<?php
/**
 * Outgoing email: optional SMTP transport and send-result tracking.
 *
 * SMTP is used only when SALU_SMTP_HOST is defined and not empty in wp-config.php.
 * Without it, WordPress uses PHP mail(), which fails on machines with no mail server.
 *
 * @package SALU_DXBTZ
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether an SMTP host has been configured.
 *
 * @return bool
 */
function salu_smtp_configured() {
	return defined( 'SALU_SMTP_HOST' ) && '' !== trim( (string) SALU_SMTP_HOST );
}

/**
 * Applies SMTP settings from wp-config.php to PHPMailer.
 *
 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer Mailer instance.
 */
function salu_smtp_configure( $phpmailer ) {
	if ( ! salu_smtp_configured() ) {
		return;
	}

	$secure = defined( 'SALU_SMTP_SECURE' ) ? strtolower( (string) SALU_SMTP_SECURE ) : 'tls';
	$user   = defined( 'SALU_SMTP_USER' ) ? (string) SALU_SMTP_USER : '';

	$phpmailer->isSMTP();
	$phpmailer->Host       = (string) SALU_SMTP_HOST;
	$phpmailer->Port       = defined( 'SALU_SMTP_PORT' ) ? (int) SALU_SMTP_PORT : 587;
	$phpmailer->SMTPSecure = in_array( $secure, array( 'tls', 'ssl' ), true ) ? $secure : '';
	$phpmailer->SMTPAuth   = '' !== $user;

	if ( $phpmailer->SMTPAuth ) {
		$phpmailer->Username = $user;
		$phpmailer->Password = defined( 'SALU_SMTP_PASS' ) ? (string) SALU_SMTP_PASS : '';
	}

	if ( defined( 'SALU_SMTP_FROM' ) && is_email( SALU_SMTP_FROM ) ) {
		$phpmailer->setFrom( SALU_SMTP_FROM, 'SALU DXBTZ' );
	}
}
add_action( 'phpmailer_init', 'salu_smtp_configure' );

/**
 * Chooses a valid sender address. WordPress defaults to wordpress@{host}, which
 * is rejected on hosts without a dot (such as localhost).
 *
 * @param string $from Default sender from WordPress.
 * @return string
 */
function salu_mail_from( $from ) {
	if ( defined( 'SALU_SMTP_FROM' ) && is_email( SALU_SMTP_FROM ) ) {
		return SALU_SMTP_FROM;
	}

	$domain = substr( strrchr( (string) $from, '@' ), 1 );
	if ( is_email( $from ) && false !== strpos( (string) $domain, '.' ) ) {
		return $from;
	}

	return 'no-reply@salu-dxbtz.local';
}
add_filter( 'wp_mail_from', 'salu_mail_from' );

/**
 * Sender name for quotation emails.
 *
 * @return string
 */
function salu_mail_from_name() {
	return 'SALU DXBTZ';
}
add_filter( 'wp_mail_from_name', 'salu_mail_from_name' );

/**
 * Captures the last wp_mail() failure message for the request record.
 *
 * @param WP_Error $error Failure details.
 */
function salu_capture_mail_error( $error ) {
	$GLOBALS['salu_last_mail_error'] = $error->get_error_message();
}
add_action( 'wp_mail_failed', 'salu_capture_mail_error' );

/** Official sales address: receives quotation requests, reviews and ratings. */
const SALU_SALES_EMAIL = 'sales@saludxbtz.com';

/**
 * Address that receives team alerts (quotation requests, reviews, ratings). Uses the
 * address set in Contact Information; the official sales address when none is set.
 *
 * @return string
 */
function salu_notification_recipient() {
	$to = sanitize_email( (string) salu_option( 'salu_notification_email', '' ) );
	return is_email( $to ) ? $to : SALU_SALES_EMAIL;
}

/**
 * Sends an email and returns a short status string: "sent" or "failed: reason".
 *
 * @param string|string[] $to      Recipient(s).
 * @param string          $subject Subject line.
 * @param string          $body    Plain-text body.
 * @param string[]        $headers Extra headers.
 * @return string
 */
function salu_send_mail( $to, $subject, $body, array $headers = array() ) {
	$GLOBALS['salu_last_mail_error'] = '';

	$sent = wp_mail( $to, $subject, $body, $headers );
	if ( $sent ) {
		return 'sent';
	}

	$reason = '' !== $GLOBALS['salu_last_mail_error'] ? $GLOBALS['salu_last_mail_error'] : 'unknown error';
	return 'failed: ' . $reason;
}
