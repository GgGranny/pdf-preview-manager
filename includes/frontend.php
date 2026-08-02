<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function ppm_enqueue_frontend_styles() {

    wp_enqueue_style(
        'ppm-frontend-style',
        PPM_URL . 'assets/css/frontend.css',
        array(),
        '1.0.0'
    );
}

add_action(
    'wp_enqueue_scripts',
    'ppm_enqueue_frontend_styles'
);



/// load PDF.js library and custom frontend script
function ppm_enqueue_pdfjs() {

    if ( ! is_singular() ) {
        return;
    }

    wp_enqueue_script(
        'pdfjs',
        'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js',
        array(),
        '3.11.174',
        true
    );

    wp_enqueue_script(
        'ppm-frontend-script',
        PPM_URL . 'assets/js/frontend.js',
        array( 'pdfjs' ),
        '1.0.0',
        true
    );
}

add_action(
    'wp_enqueue_scripts',
    'ppm_enqueue_pdfjs'
);



/**
 * PDF Preview Shortcode
 */
function ppm_pdf_preview_shortcode() {

    $pdfs = get_option(
        'ppm_pdf_data',
        array()
    );

    if ( empty( $pdfs ) ) {

        return '<p>No PDF documents have been uploaded yet.</p>';

    }

    ob_start();

    ?>

    <div class="ppm-pdf-list">

        <?php foreach ( $pdfs as $index => $pdf ) : ?>

            <?php

            $pdf_id = isset( $pdf['id'] )
                ? absint( $pdf['id'] )
                : 0;

            $title = isset( $pdf['title'] )
                ? $pdf['title']
                : 'Untitled PDF';

            $description = isset( $pdf['description'] )
                ? $pdf['description']
                : '';

            if ( ! $pdf_id ) {
                continue;
            }

            $pdf_url = wp_get_attachment_url(
                $pdf_id
            );

            if ( ! $pdf_url ) {
                continue;
            }

            /*
             * Create preview URL
             */
            $preview_url = add_query_arg(
                array(
                    'ppm_pdf' => $pdf_id,
                ),
                home_url( '/pdf-preview/' )
            );

            ?>

            <article class="ppm-pdf-card">

                <div class="ppm-pdf-thumbnail">

                    <div class="ppm-pdf-icon">

                        <span class="ppm-pdf-icon-text">
                            PDF
                        </span>

                    </div>

                </div>


                <div class="ppm-pdf-card-content">

                    <h3 class="ppm-pdf-title">

                        <?php
                        echo esc_html( $title );
                        ?>

                    </h3>


                    <?php if ( $description ) : ?>

                        <p class="ppm-pdf-description">

                            <?php
                            echo esc_html(
                                $description
                            );
                            ?>

                        </p>

                    <?php endif; ?>


                    <div class="ppm-pdf-actions">

                    <button
                        type="button"
                        class="ppm-preview-btn ppm-open-preview"
                        data-pdf-url="<?php echo esc_url( $pdf_url ); ?>"
                        data-pdf-title="<?php echo esc_attr( $title ); ?>"
                        data-pdf-description="<?php echo esc_attr( $description ); ?>"

                    >
                        Preview PDF
                    </button>

                        <a
                            href="<?php echo esc_url( $pdf_url ); ?>"
                            class="ppm-download-btn"
                            download
                        >
                            Download PDF
                        </a>

                    </div>

                </div>

            </article>

        <?php endforeach; ?>

    </div>

    <!-- =========================================
            PDF PREVIEW MODAL
        ========================================= -->

        <div
            id="ppm-preview-modal"
            class="ppm-preview-modal"
            aria-hidden="true"
        >

            <!-- =====================================
                OVERLAY
            ====================================== -->

            <div class="ppm-preview-overlay"></div>


            <!-- =====================================
                MODAL DIALOG
            ====================================== -->

            <div
                class="ppm-preview-dialog"
                role="dialog"
                aria-modal="true"
                aria-labelledby="ppm-preview-title"
            >


                <!-- =================================
                    HEADER
                ================================== -->

                <div class="ppm-preview-header">

                    <div class="ppm-preview-header-content">

                        <h3 id="ppm-preview-title">
                            PDF Preview
                        </h3>


                        <p
                            id="ppm-preview-description"
                            class="ppm-preview-description"
                        ></p>

                    </div>


                    <!-- Close button -->

                    <button
                        type="button"
                        class="ppm-preview-close"
                        aria-label="Close preview"
                    >
                        &times;
                    </button>

                </div>


                <!-- =================================
                    PDF PREVIEW BODY
                ================================== -->

                <div class="ppm-preview-body">

                    <!-- Loading message -->

                    <div class="ppm-preview-loading">
                        Loading PDF...
                    </div>


                    <!-- PDF Canvas -->

                    <canvas
                        id="ppm-preview-canvas"
                    ></canvas>

                </div>


                <!-- =================================
                    PAGE NAVIGATION
                ================================== -->

                <div class="ppm-preview-toolbar">

                    <button
                        type="button"
                        class="ppm-modal-prev"
                    >
                        Previous
                    </button>


                    <span class="ppm-modal-page-info">
                        Page 1 / 2
                    </span>


                    <button
                        type="button"
                        class="ppm-modal-next"
                    >
                        Next
                    </button>

                </div>


                <!-- =================================
                    FOOTER
                ================================== -->

                <div class="ppm-preview-footer">

                    <a
                        id="ppm-modal-download"
                        class="ppm-modal-download"
                        href="#"
                        download
                    >
                        Download PDF
                    </a>

                </div>


            </div>

        </div>

    <?php

    return ob_get_clean();
}

add_shortcode(
    'ppm_pdf_preview',
    'ppm_pdf_preview_shortcode'
);

function ppm_pdf_single_preview_shortcode() {

    if ( ! isset( $_GET['ppm_pdf'] ) ) {

        return '<p>No PDF was selected.</p>';

    }

    $pdf_id = absint(
        $_GET['ppm_pdf']
    );

    if ( ! $pdf_id ) {

        return '<p>Invalid PDF.</p>';

    }

    $pdfs = get_option(
        'ppm_pdf_data',
        array()
    );

    $selected_pdf = null;

    foreach ( $pdfs as $pdf ) {

        if (
            isset( $pdf['id'] ) &&
            absint( $pdf['id'] ) === $pdf_id
        ) {

            $selected_pdf = $pdf;

            break;

        }

    }

    if ( ! $selected_pdf ) {

        return '<p>PDF not found.</p>';

    }

    $pdf_url = wp_get_attachment_url(
        $pdf_id
    );

    if ( ! $pdf_url ) {

        return '<p>PDF file could not be found.</p>';

    }

    $title = isset(
        $selected_pdf['title']
    )
        ? $selected_pdf['title']
        : 'PDF Preview';

    $description = isset(
        $selected_pdf['description']
    )
        ? $selected_pdf['description']
        : '';

    ob_start();

    ?>

    <div class="ppm-single-pdf">

        <a
            href="<?php echo esc_url( wp_get_referer() ); ?>"
            class="ppm-back-button"
        >
            ← Back to Documents
        </a>


        <div class="ppm-single-pdf-header">

            <h1>

                <?php
                echo esc_html( $title );
                ?>

            </h1>


            <?php if ( $description ) : ?>

                <p>

                    <?php
                    echo esc_html(
                        $description
                    );
                    ?>

                </p>

            <?php endif; ?>

        </div>


        <div
            class="ppm-pdf-viewer"
            data-pdf-url="<?php echo esc_url( $pdf_url ); ?>"
        >

            <div class="ppm-pdf-toolbar">

                <button
                    type="button"
                    class="ppm-prev-page"
                >
                    Previous
                </button>


                <span class="ppm-page-info">
                    Page 1
                </span>


                <button
                    type="button"
                    class="ppm-next-page"
                >
                    Next
                </button>

            </div>


            <div class="ppm-pdf-canvas-container">

                <canvas
                    class="ppm-pdf-canvas"
                ></canvas>

            </div>

        </div>

    </div>

    <?php

    return ob_get_clean();
}

add_shortcode(
    'ppm_single_pdf',
    'ppm_pdf_single_preview_shortcode'
);