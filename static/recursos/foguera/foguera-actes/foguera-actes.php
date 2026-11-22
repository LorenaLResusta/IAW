<?php
/**
 * Plugin Name:       Foguera Actes
 * Description:       Calendario de actos de FogueraAlacant: tipo de contenido «Acte» con fecha y lugar, y shortcode [foguera_actes].
 * Version:           1.0.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            FogueraAlacant
 * License:           GPL-2.0-or-later
 * Text Domain:       foguera-actes
 */

defined( 'ABSPATH' ) || exit;   // No se ejecuta si se pide el fichero directamente por URL

const FOGUERA_ACTES_FORMAT = 'Y-m-d\TH:i';   // formato de <input type="datetime-local">

/** Registra el tipo de contenido «acte» y sus metadatos. */
function foguera_actes_registra(): void {
	register_post_type( 'acte', [
		'labels'       => [
			'name'          => __( 'Actes', 'foguera-actes' ),
			'singular_name' => __( 'Acte', 'foguera-actes' ),
			'add_new_item'  => __( 'Afegir acte', 'foguera-actes' ),
			'edit_item'     => __( 'Editar acte', 'foguera-actes' ),
		],
		'public'       => true,
		'has_archive'  => true,
		'rewrite'      => [ 'slug' => 'actes' ],
		'menu_icon'    => 'dashicons-calendar-alt',
		'supports'     => [ 'title', 'editor', 'thumbnail' ],
		'show_in_rest' => true,
	] );

	foreach ( [ 'foguera_inici', 'foguera_lloc' ] as $clau ) {
		register_post_meta( 'acte', $clau, [
			'type'              => 'string',
			'single'            => true,
			'show_in_rest'      => true,
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => fn() => current_user_can( 'edit_posts' ),
		] );
	}
}
add_action( 'init', 'foguera_actes_registra' );

/** Al activar: registrar el tipo y regenerar las reglas de URL para que /actes/ funcione. */
register_activation_hook( __FILE__, function (): void {
	foguera_actes_registra();
	flush_rewrite_rules();
} );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/** Caja lateral con la fecha y el lugar en el editor del acto. */
add_action( 'add_meta_boxes', function (): void {
	add_meta_box( 'foguera_acte_dades', __( "Dades de l'acte", 'foguera-actes' ), 'foguera_actes_caixa', 'acte', 'side' );
} );

function foguera_actes_caixa( WP_Post $post ): void {
	wp_nonce_field( 'foguera_acte_desa', 'foguera_acte_nonce' );
	printf(
		'<p><label>%s<br><input type="datetime-local" name="foguera_inici" value="%s"></label></p>',
		esc_html__( 'Inici', 'foguera-actes' ),
		esc_attr( get_post_meta( $post->ID, 'foguera_inici', true ) )
	);
	printf(
		'<p><label>%s<br><input type="text" name="foguera_lloc" value="%s" class="widefat"></label></p>',
		esc_html__( 'Lloc', 'foguera-actes' ),
		esc_attr( get_post_meta( $post->ID, 'foguera_lloc', true ) )
	);
}

/** Guarda los datos de la caja comprobando nonce, permisos y formato. */
add_action( 'save_post_acte', function ( int $post_id ): void {
	$nonce = sanitize_text_field( wp_unslash( $_POST['foguera_acte_nonce'] ?? '' ) );
	if ( ! wp_verify_nonce( $nonce, 'foguera_acte_desa' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$inici = sanitize_text_field( wp_unslash( $_POST['foguera_inici'] ?? '' ) );
	if ( '' === $inici || DateTimeImmutable::createFromFormat( FOGUERA_ACTES_FORMAT, $inici ) ) {
		update_post_meta( $post_id, 'foguera_inici', $inici );
	}
	update_post_meta( $post_id, 'foguera_lloc', sanitize_text_field( wp_unslash( $_POST['foguera_lloc'] ?? '' ) ) );
} );

/** Shortcode [foguera_actes num="5"]: próximos actos ordenados por fecha. */
add_shortcode( 'foguera_actes', function ( $atts ): string {
	$atts = shortcode_atts( [ 'num' => 5 ], $atts, 'foguera_actes' );
	$ara  = new DateTimeImmutable( 'now', wp_timezone() );

	$consulta = new WP_Query( [
		'post_type'      => 'acte',
		'posts_per_page' => max( 1, min( 50, (int) $atts['num'] ) ),
		'meta_key'       => 'foguera_inici',
		'orderby'        => 'meta_value',
		'order'          => 'ASC',
		'meta_query'     => [ [
			'key'     => 'foguera_inici',
			'value'   => $ara->format( FOGUERA_ACTES_FORMAT ),
			'compare' => '>=',
		] ],
	] );

	if ( ! $consulta->have_posts() ) {
		return '<p class="foguera-actes-buit">' . esc_html__( 'No hi ha actes programats.', 'foguera-actes' ) . '</p>';
	}

	$html = '<ul class="foguera-actes">';
	while ( $consulta->have_posts() ) {
		$consulta->the_post();
		$inici = get_post_meta( get_the_ID(), 'foguera_inici', true );
		$data  = DateTimeImmutable::createFromFormat( FOGUERA_ACTES_FORMAT, $inici, wp_timezone() );
		$html .= sprintf(
			'<li><time datetime="%s">%s</time> · <a href="%s">%s</a> <span class="foguera-actes-lloc">%s</span></li>',
			esc_attr( $inici ),
			esc_html( $data ? wp_date( 'd/m/Y H:i', $data->getTimestamp() ) : '' ),
			esc_url( get_permalink() ),
			esc_html( get_the_title() ),
			esc_html( get_post_meta( get_the_ID(), 'foguera_lloc', true ) )
		);
	}
	wp_reset_postdata();
	return $html . '</ul>';
} );
