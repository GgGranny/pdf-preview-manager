function ppm_pdf_preview_shortcode() {

    $pdf_id = get_option( 'ppm_pdf_id' );

    if ( ! $pdf_id ) {
        return '<p>No PDF has been uploaded yet.</p>';
    }

    $pdf_url = wp_get_attachment_url( $pdf_id );

    if ( ! $pdf_url ) {
        return '<p>PDF could not be found.</p>';
    }

    ob_start();

    ?>

    <div class="ppm-pdf-preview">

        <iframe
            src="<?php echo esc_url( $pdf_url ); ?>"
            width="100%"
            height="700"
            style="border: none;"
        ></iframe>

    </div>

    <?php

    return ob_get_clean();
}

add_shortcode(
    'ppm_pdf_preview',
    'ppm_pdf_preview_shortcode'
);