<?php
/**
 * Contact forms of a SyncBooking Hospitality site.
 *
 * The theme shows the Contact Form 7 forms chosen in its settings (option
 * syncbooking_theme_options, key cf7_forms: "contact", "weddings" and one per
 * extra page language, e.g. "contact_it"), but a theme may never create
 * content - wordpress.org ticket #292974 - so a freshly installed design used
 * to leave its contacts and wedding pages without a form. Installing the
 * design from this plugin now also creates the forms it needs.
 *
 * Rules kept here:
 *  - it only runs when an administrator presses a button of the install page
 *    (install the design, recreate the missing pages): never on its own;
 *  - it only fills a slot that is empty or points at something that is not a
 *    Contact Form 7 form: a form the owner chose is never replaced or edited;
 *  - it needs Contact Form 7 active, and sends nothing anywhere: the forms
 *    deliver to the site's own administration e-mail address.
 *
 * The wording of a form is content of one page language, like the page it sits
 * on: the English and the Italian form below are kept as they are, not passed
 * through the translation functions (that would follow the administrator's
 * language instead of the page's).
 *
 * @package SyncBooking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** True when Contact Form 7 is active and can build a form. */
function syncbooking_tf_cf7_ready() {
	return class_exists( 'WPCF7_ContactForm' ) && method_exists( 'WPCF7_ContactForm', 'get_template' );
}

/** True when $id is a Contact Form 7 form of this site. */
function syncbooking_tf_is_form( $id ) {
	$id = absint( $id );

	return $id && 'wpcf7_contact_form' === get_post_type( $id );
}

/** One field of a form, in the markup the theme styles. */
function syncbooking_tf_field( $label, $tag ) {
	return '<div class="sbtw-field"><label>' . $label . '</label>' . $tag . '</div>';
}

/**
 * The form of a slot, in one page language: title, form template, e-mail subject
 * and body, and the messages shown to the visitor. Null when this language has
 * no ready wording (the theme then shows the main form on its pages).
 */
function syncbooking_tf_form_spec( $kind, $language ) {
	$en = 'it' !== $language;
	if ( ! in_array( $language, array( 'en', 'it' ), true ) ) {
		return null;
	}

	if ( 'weddings' === $kind ) {
		$fields = $en
			? array(
				syncbooking_tf_field( 'Full Name', '[text* your-name autocomplete:name]' ),
				syncbooking_tf_field( 'Email', '[email* your-email autocomplete:email]' ),
				syncbooking_tf_field( 'Phone', '[tel* your-phone autocomplete:tel]' ),
				syncbooking_tf_field( 'Notes', '[textarea your-message "Request for wedding information"]' ),
				syncbooking_tf_field( 'Anti-spam', '[quiz sbt-quiz "How much is 6 + 2?|8"]' ),
				'[submit class:sbtw-btn "Send request"]',
			)
			: array(
				syncbooking_tf_field( 'Nome e cognome', '[text* your-name autocomplete:name]' ),
				syncbooking_tf_field( 'Email', '[email* your-email autocomplete:email]' ),
				syncbooking_tf_field( 'Telefono', '[tel* your-phone autocomplete:tel]' ),
				syncbooking_tf_field( 'Note', '[textarea your-message "Richiesta di informazioni per matrimonio"]' ),
				syncbooking_tf_field( 'Anti-spam', '[quiz sbt-quiz "Quanto fa 6 + 2?|8"]' ),
				'[submit class:sbtw-btn "Invia richiesta"]',
			);
		$title   = $en ? 'SyncBooking Weddings' : 'SyncBooking Weddings (IT)';
		$subject = $en ? '[_site_title] - Wedding quote request from [your-name]' : '[_site_title] - Richiesta preventivo matrimonio da [your-name]';
	} else {
		$fields = $en
			? array(
				syncbooking_tf_field( 'Name', '[text* your-name autocomplete:name]' ),
				syncbooking_tf_field( 'Email', '[email* your-email autocomplete:email]' ),
				syncbooking_tf_field( 'Phone', '[tel* your-phone autocomplete:tel]' ),
				syncbooking_tf_field( 'Message', '[textarea* your-message]' ),
				syncbooking_tf_field( 'Anti-spam', '[quiz sbt-quiz "How much is 3 + 4?|7"]' ),
				'[submit class:sbtw-btn "Send message"]',
			)
			: array(
				syncbooking_tf_field( 'Nome', '[text* your-name autocomplete:name]' ),
				syncbooking_tf_field( 'Email', '[email* your-email autocomplete:email]' ),
				syncbooking_tf_field( 'Telefono', '[tel* your-phone autocomplete:tel]' ),
				syncbooking_tf_field( 'Messaggio', '[textarea* your-message]' ),
				syncbooking_tf_field( 'Anti-spam', '[quiz sbt-quiz "Quanto fa 3 + 4?|7"]' ),
				'[submit class:sbtw-btn "Invia messaggio"]',
			);
		$title   = $en ? 'SyncBooking Contact' : 'SyncBooking Contact (IT)';
		$subject = $en ? '[_site_title] - Contact request from [your-name]' : '[_site_title] - Richiesta di contatto da [your-name]';
	}

	$body = $en
		? "Name: [your-name]\nEmail: [your-email]\nPhone: [your-phone]\n\nMessage:\n[your-message]\n\n-- \nSent from the form on [_site_title] ([_site_url])"
		: "Nome: [your-name]\nEmail: [your-email]\nTelefono: [your-phone]\n\nMessaggio:\n[your-message]\n\n-- \nInviato dal modulo di [_site_title] ([_site_url])";

	$messages = $en ? array() : array(
		'mail_sent_ok'             => 'Grazie per il tuo messaggio, è stato inviato.',
		'mail_sent_ng'             => "Si è verificato un errore durante l'invio del messaggio. Riprova più tardi.",
		'validation_error'         => 'Uno o più campi contengono un errore. Controlla e riprova.',
		'spam'                     => "Si è verificato un errore durante l'invio del messaggio. Riprova più tardi.",
		'accept_terms'             => 'Devi accettare i termini e le condizioni prima di inviare il messaggio.',
		'invalid_required'         => 'Compila questo campo.',
		'invalid_too_long'         => 'Questo campo è troppo lungo.',
		'invalid_too_short'        => 'Questo campo è troppo corto.',
		'upload_failed'            => 'Si è verificato un errore sconosciuto durante il caricamento del file.',
		'upload_file_type_invalid' => 'Non è consentito caricare file di questo tipo.',
		'upload_file_too_large'    => 'Il file caricato è troppo grande.',
		'upload_failed_php_error'  => 'Si è verificato un errore durante il caricamento del file.',
		'invalid_date'             => 'Inserisci una data nel formato AAAA-MM-GG.',
		'date_too_early'           => 'Questa data è precedente a quella consentita.',
		'date_too_late'            => 'Questa data è successiva a quella consentita.',
		'invalid_number'           => 'Inserisci un numero.',
		'number_too_small'         => 'Questo numero è troppo piccolo.',
		'number_too_large'         => 'Questo numero è troppo grande.',
		'quiz_answer_not_correct'  => 'La risposta alla domanda non è corretta.',
		'invalid_email'            => 'Inserisci un indirizzo email valido.',
		'invalid_url'              => 'Inserisci un indirizzo web valido.',
		'invalid_tel'              => 'Inserisci un numero di telefono valido.',
	);

	return array(
		'title'    => $title,
		'form'     => implode( "\n", $fields ),
		'subject'  => $subject,
		'body'     => $body,
		'messages' => $messages,
		'locale'   => $en ? 'en_US' : 'it_IT',
	);
}

/** Builds one Contact Form 7 form from a spec and returns its ID (0 on failure). */
function syncbooking_tf_create_form( $spec ) {
	$form = WPCF7_ContactForm::get_template(
		array(
			'title'  => $spec['title'],
			'locale' => $spec['locale'],
		)
	);
	if ( ! $form ) {
		return 0;
	}

	$properties = $form->get_properties();
	$properties['form'] = $spec['form'];
	$mail = isset( $properties['mail'] ) && is_array( $properties['mail'] ) ? $properties['mail'] : array();
	$mail['subject']            = $spec['subject'];
	$mail['body']               = $spec['body'];
	$mail['recipient']          = '[_site_admin_email]';
	$mail['additional_headers'] = 'Reply-To: [your-email]';
	$properties['mail'] = $mail;
	if ( $spec['messages'] ) {
		$properties['messages'] = array_merge( isset( $properties['messages'] ) && is_array( $properties['messages'] ) ? $properties['messages'] : array(), $spec['messages'] );
	}
	$form->set_properties( $properties );

	return absint( $form->save() );
}

/**
 * The slots the active design needs, as slot => array( kind, page language ): the main one of
 * each kind (in the site's base language, English when that has no wording) and
 * one per other enabled page language that has a ready wording.
 */
function syncbooking_tf_needed_slots( $subtheme_key = '' ) {
	$key = $subtheme_key ? sanitize_key( $subtheme_key ) : syncbooking_ta_active_subtheme_key();
	// Weddings and events exist in design 02 only; every design has a contacts page.
	$kinds = 'theme02' === $key ? array( 'contact', 'weddings' ) : array( 'contact' );

	$options   = syncbooking_ta_get_options();
	$base      = function_exists( 'syncbooking_tc_default_language' ) ? syncbooking_tc_default_language() : ( isset( $options['default_language'] ) ? sanitize_key( $options['default_language'] ) : 'en' );
	$languages = function_exists( 'syncbooking_tc_enabled_languages' ) ? (array) syncbooking_tc_enabled_languages() : ( isset( $options['languages'] ) ? (array) $options['languages'] : array( 'en' ) );

	$slots = array();
	foreach ( $kinds as $kind ) {
		$slots[ $kind ] = array( $kind, syncbooking_tf_form_spec( $kind, $base ) ? $base : 'en' );
		foreach ( $languages as $language ) {
			$language = sanitize_key( $language );
			if ( $language !== $base && syncbooking_tf_form_spec( $kind, $language ) ) {
				$slots[ $kind . '_' . $language ] = array( $kind, $language );
			}
		}
	}

	return $slots;
}

/**
 * Makes sure the design has its forms (see syncbooking_tf_needed_slots()).
 * Returns a line for the notice, or '' when there was nothing to do.
 */
function syncbooking_tf_ensure_forms( $subtheme_key = '' ) {
	if ( ! syncbooking_tf_cf7_ready() ) {
		return __( 'Contact Form 7 is not active, so the design has no contact form yet: activate it, then press "Create the missing contact forms" in the Maintenance tab.', 'syncbooking' );
	}

	$options = syncbooking_ta_get_options();
	$forms   = isset( $options['cf7_forms'] ) && is_array( $options['cf7_forms'] ) ? $options['cf7_forms'] : array();

	$created = 0;
	foreach ( syncbooking_tf_needed_slots( $subtheme_key ) as $slot => $need ) {
		list( $kind, $language ) = $need;
		if ( isset( $forms[ $slot ] ) && syncbooking_tf_is_form( $forms[ $slot ] ) ) {
			continue;
		}
		$id = syncbooking_tf_create_form( syncbooking_tf_form_spec( $kind, $language ) );
		if ( $id ) {
			$forms[ $slot ] = $id;
			$created++;
		}
	}

	if ( ! $created ) {
		return '';
	}

	// Read the option again right before writing: only this one key changes.
	$fresh = syncbooking_ta_get_options();
	$fresh['cf7_forms'] = $forms;
	update_option( SYNCBOOKING_TA_OPTION, $fresh );

	return sprintf(
		/* translators: %d: number of contact forms created */
		_n( '%d contact form created in Contact Form 7 and shown on the pages of the design; it sends to the site\'s administration e-mail address.', '%d contact forms created in Contact Form 7 and shown on the pages of the design; they send to the site\'s administration e-mail address.', $created, 'syncbooking' ),
		$created
	);
}

/** Where each needed form stands, for the Maintenance tab: slot => form title or ''. */
function syncbooking_tf_status() {
	$options = syncbooking_ta_get_options();
	$forms   = isset( $options['cf7_forms'] ) && is_array( $options['cf7_forms'] ) ? $options['cf7_forms'] : array();
	$status  = array();
	foreach ( syncbooking_tf_needed_slots() as $slot => $need ) {
		$status[ $slot ] = ( isset( $forms[ $slot ] ) && syncbooking_tf_is_form( $forms[ $slot ] ) ) ? get_the_title( absint( $forms[ $slot ] ) ) : '';
	}

	return $status;
}

/** The section of the Maintenance tab: which forms the design shows, and the button. */
function syncbooking_tf_render_section() {
	$status  = syncbooking_tf_status();
	$missing = count( array_filter( $status, 'strlen' ) ) < count( $status );
	?>
	<h2><?php esc_html_e( 'Contact forms of the design', 'syncbooking' ); ?></h2>
	<p style="max-width:1100px;">
		<?php esc_html_e( 'The contacts page (and, in design 02, the wedding and event pages) shows a Contact Form 7 form, one per page language. Installing the design creates the ones that are missing; this button does the same at any time. A form you have chosen or edited is never replaced.', 'syncbooking' ); ?>
	</p>
	<?php if ( ! syncbooking_tf_cf7_ready() ) : ?>
		<p class="description"><?php esc_html_e( 'Contact Form 7 is not active: install and activate it to give the design its forms.', 'syncbooking' ); ?></p>
		<?php return; ?>
	<?php endif; ?>
	<ul style="list-style:disc;margin-left:20px;">
		<?php foreach ( $status as $slot => $title ) : ?>
			<li>
				<code><?php echo esc_html( $slot ); ?></code>:
				<?php echo '' !== $title ? esc_html( $title ) : '<em>' . esc_html__( 'missing', 'syncbooking' ) . '</em>'; ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php if ( $missing ) : ?>
		<form method="post">
			<?php wp_nonce_field( 'syncbooking_tu' ); ?>
			<p><button type="submit" class="button button-primary" name="syncbooking_tu_action" value="crea_moduli"><?php esc_html_e( 'Create the missing contact forms', 'syncbooking' ); ?></button></p>
		</form>
	<?php endif; ?>
	<?php
}
