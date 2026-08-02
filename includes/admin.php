<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/**
 * Add admin menu
 */
function ppm_register_admin_menu() {

    /*
     * Main menu
     */
    add_menu_page(
        'PDF Preview Manager',
        'PDF Preview',
        'manage_options',
        'pdf-preview-manager',
        'ppm_admin_page',
        'dashicons-media-document',
        25
    );


    /*
     * All PDFs
     */
    add_submenu_page(
        'pdf-preview-manager',
        'All PDFs',
        'All PDFs',
        'manage_options',
        'pdf-preview-manager',
        'ppm_admin_page'
    );


    /*
     * Add New PDF
     */
    add_submenu_page(
        'pdf-preview-manager',
        'Add New PDF',
        'Add New PDF',
        'manage_options',
        'ppm-add-pdf',
        'ppm_add_pdf_page'
    );

    add_submenu_page(
    null,
    'Edit PDF',
    'Edit PDF',
    'manage_options',
    'ppm-edit-pdf',
    'ppm_edit_pdf_page'
    );
}

add_action(
    'admin_menu',
    'ppm_register_admin_menu'
);


/**
 * Load admin scripts
 */
function ppm_enqueue_admin_scripts() {

    // Make sure this is one of our plugin pages.
    if ( ! isset( $_GET['page'] ) ) {
        return;
    }

    $page = sanitize_key(
        $_GET['page']
    );


    // Pages where we need the Media Library.
    $allowed_pages = array(
        'pdf-preview-manager',
        'ppm-add-pdf',
        'ppm-edit-pdf',
    );


    if ( ! in_array( $page, $allowed_pages, true ) ) {
        return;
    }


    /*
     * Load WordPress Media Library.
     */
    wp_enqueue_media();


    /*
     * Load our admin JavaScript.
     */
    wp_enqueue_script(
        'ppm-admin-script',
        PPM_URL . 'assets/js/admin.js',
        array( 'jquery' ),
        '1.0.0',
        true
    );
}

add_action(
    'admin_enqueue_scripts',
    'ppm_enqueue_admin_scripts'
);

/**
 * Save PDF
 */
function ppm_save_pdf() {

    // Make sure the form was submitted.
    if ( ! isset( $_POST['ppm_pdf_id'] ) ) {
        return;
    }

    // Check user permission.
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    // Verify nonce.
    if (
        ! isset( $_POST['ppm_save_pdf_nonce'] ) ||
        ! wp_verify_nonce(
            $_POST['ppm_save_pdf_nonce'],
            'ppm_save_pdf_action'
        )
    ) {
        return;
    }

    // Get and sanitize values.
    $pdf_id = absint( $_POST['ppm_pdf_id'] );

    $title = isset( $_POST['ppm_pdf_title'] )
        ? sanitize_text_field( wp_unslash( $_POST['ppm_pdf_title'] ) )
        : '';

    $description = isset( $_POST['ppm_pdf_description'] )
        ? sanitize_textarea_field( wp_unslash( $_POST['ppm_pdf_description'] ) )
        : '';

    // PDF must be selected.
    if ( ! $pdf_id ) {

        ppm_redirect_with_message( 'error' );

        return;
    }

    // Get attachment.
    $attachment = get_post( $pdf_id );

    if ( ! $attachment ) {

        ppm_redirect_with_message( 'error' );

        return;
    }

    // Make sure it is actually a PDF.
    if ( 'application/pdf' !== $attachment->post_mime_type ) {

        ppm_redirect_with_message( 'error' );

        return;
    }

    /*
     * Store PDF information together.
     */
    $pdfs = get_option(
    'ppm_pdf_data',
    array()
    );

    $pdfs[] = array(
        'id'          => $pdf_id,
        'title'       => $title,
        'description' => $description,
    );

    update_option(
        'ppm_pdf_data',
        $pdfs
    );

    /*
     * Redirect after successful save.
     *
     * This prevents the form from being
     * submitted again when the page refreshes.
     */
    ppm_redirect_with_message( 'success' );
}



add_action(
    'admin_init',
    'ppm_save_pdf'
);

function ppm_redirect_with_message( $status ) {

    $url = add_query_arg(
        array(
            'page'       => 'pdf-preview-manager',
            'ppm_status' => $status,
        ),
        admin_url( 'admin.php' )
    );

    wp_safe_redirect( $url );

    exit;
}


// Notify the Admin of the save status.
function ppm_admin_notices() {

    if ( ! isset( $_GET['ppm_status'] ) ) {
        return;
    }

    $status = sanitize_key(
        $_GET['ppm_status']
    );

    if ( 'success' === $status ) {

        ?>

        <div class="notice notice-success is-dismissible">

            <p>
                <strong>PDF saved successfully!</strong>
            </p>

        </div>

        <?php

    }

    if ( 'error' === $status ) {

        ?>

        <div class="notice notice-error is-dismissible">

            <p>
                <strong>
                    PDF could not be saved.
                    Please select a valid PDF.
                </strong>
            </p>

        </div>

        <?php
    }

    if ( 'updated' === $status ) {

    ?>

    <div class="notice notice-success is-dismissible">

        <p>

            <strong>
                PDF updated successfully!
            </strong>

        </p>

    </div>

    <?php
    }

    if (
    isset( $_GET['ppm_status'] ) &&
    $_GET['ppm_status'] === 'deleted'
        ) {

            ?>

            <div class="notice notice-success is-dismissible">

                <p>
                    <strong>
                        PDF deleted successfully.
                    </strong>
                </p>

            </div>

            <?php
        }
}

add_action(
    'admin_notices',
    'ppm_admin_notices'
);

/**
 * Admin page
 */
function ppm_admin_page() {

    $pdfs = get_option(
        'ppm_pdf_data',
        array()
    );

    $action = isset( $_GET['action'] )
        ? sanitize_key( $_GET['action'] )
        : '';

    $edit_id = isset( $_GET['pdf_id'] )
        ? absint( $_GET['pdf_id'] )
        : 0;


    /*
     * Edit screen
     */

    if (
        'edit' === $action &&
        $edit_id
    ) {

        ppm_render_edit_pdf_page(
            $edit_id,
            $pdfs
        );

        return;
    }


    /*
     * Add screen
     */

    if ( 'add' === $action ) {

        ppm_render_add_pdf_page();

        return;
    }


    /*
     * Default screen:
     * PDF list
     */

    ppm_render_pdf_list_page(
        $pdfs
    );
}


function ppm_render_pdf_list_page( $pdfs ) {

    ?>

    <div class="wrap">

        <h1 class="wp-heading-inline">
            PDF Preview Manager
        </h1>
        <a
            href="<?php echo esc_url(
                admin_url(
                    'admin.php?page=ppm-add-pdf'
                )
            ); ?>"
            class="button button-primary"
        >
            Add New PDF
        </a>


        <hr class="wp-header-end">


        <?php if ( empty( $pdfs ) ) : ?>

            <div class="notice notice-info">

                <p>
                    No PDFs have been added yet.
                </p>

            </div>

        <?php else : ?>

            <table class="wp-list-table widefat fixed striped">

                <thead>

                    <tr>

                        <th style="width:60px;">
                            ID
                        </th>

                        <th>
                            Title
                        </th>

                        <th>
                            Description
                        </th>

                        <th>
                            PDF File
                        </th>

                        <th style="width:180px;">
                            Actions
                        </th>

                    </tr>

                </thead>


                <tbody>

                    <?php foreach ( $pdfs as $pdf ) : ?>

                        <?php

                        $pdf_id = isset(
                            $pdf['id']
                        )
                            ? absint(
                                $pdf['id']
                            )
                            : 0;

                        $title = isset(
                            $pdf['title']
                        )
                            ? $pdf['title']
                            : '';

                        $description = isset(
                            $pdf['description']
                        )
                            ? $pdf['description']
                            : '';

                        $pdf_url = $pdf_id
                            ? wp_get_attachment_url(
                                $pdf_id
                            )
                            : '';

                        ?>

                        <tr>

                            <!-- ID -->

                            <td>

                                <?php
                                echo esc_html(
                                    $pdf_id
                                );
                                ?>

                            </td>


                            <!-- Title -->

                            <td>

                                <strong>

                                    <?php
                                    echo esc_html(
                                        $title
                                    );
                                    ?>

                                </strong>

                            </td>


                            <!-- Description -->

                            <td>

                                <?php

                                echo esc_html(
                                    wp_trim_words(
                                        $description,
                                        15
                                    )
                                );

                                ?>

                            </td>


                            <!-- PDF -->

                            <td>

                                <?php if ( $pdf_url ) : ?>

                                    <a
                                        href="<?php echo esc_url(
                                            $pdf_url
                                        ); ?>"
                                        target="_blank"
                                    >
                                        View PDF
                                    </a>

                                <?php else : ?>

                                    <span>
                                        File not found
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- Actions -->

                            <td>

                            <!-- Edit -->

                                <a
                                    href="<?php echo esc_url(
                                        admin_url(
                                            'admin.php?page=ppm-edit-pdf&pdf_id=' . $pdf_id
                                        )
                                    ); ?>"
                                    class="button button-small"
                                >
                                    Edit
                                </a>


                                <!-- Delete -->

                                <?php

                                $delete_url = add_query_arg(
                                    array(
                                        'page'   => 'pdf-preview-manager',
                                        'action' => 'delete',
                                        'pdf_id' => absint( $pdf_id ),
                                    ),
                                    admin_url( 'admin.php' )
                                );

                                $delete_url = wp_nonce_url(
                                    $delete_url,
                                    'ppm_delete_pdf_' . absint( $pdf_id )
                                );

                                ?>

                                <!-- <a
                                    href="<?php echo esc_url( $delete_url ); ?>"
                                    class="button button-small"
                                    style="color:#b32d2e;"
                                    onclick="return confirm('Are you sure you want to delete this PDF?');"
                                >
                                    Delete
                                </a> -->
                                <a
                                    href="<?php echo esc_url(
                                        wp_nonce_url(
                                            admin_url(
                                                'admin.php?page=pdf-preview-manager&action=delete&pdf_id=' . absint( $pdf_id )
                                            ),
                                            'ppm_delete_pdf_' . absint( $pdf_id )
                                        )
                                    ); ?>"
                                    class="button button-small"
                                    style="color:#b32d2e;"
                                    onclick="return confirm('Are you sure you want to delete this PDF?');"
                                >
                                    Delete
                                </a>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php endif; ?>

    </div>

    <?php
}



function ppm_add_pdf_page() {

    ?>

    <div class="wrap">

        <h1>
            add new PDF
        </h1>


        <form method="post">

            <?php

            wp_nonce_field(
                'ppm_save_pdf_action',
                'ppm_save_pdf_nonce'
            );

            ?>


            <table class="form-table">

                <tr>

                    <th>

                        <label for="ppm-pdf-title">
                            PDF Title
                        </label>

                    </th>

                    <td>

                        <input
                            type="text"
                            id="ppm-pdf-title"
                            name="ppm_pdf_title"
                            class="regular-text"
                            placeholder="Enter PDF title"
                            required
                        >

                    </td>

                </tr>


                <tr>

                    <th>

                        <label for="ppm-pdf-description">
                            Description
                        </label>

                    </th>

                    <td>

                        <textarea
                            id="ppm-pdf-description"
                            name="ppm_pdf_description"
                            class="large-text"
                            rows="5"
                            placeholder="Enter PDF description"
                        ></textarea>

                    </td>

                </tr>


                <tr>

                    <th>
                        PDF File
                    </th>

                    <td>

                        <button
                            type="button"
                            class="button"
                            id="ppm-select-pdf"
                        >
                            Select PDF
                        </button>


                        <p>

                            Selected PDF:

                            <strong id="ppm-selected-pdf">
                                No PDF selected
                            </strong>

                        </p>


                        <input
                            type="hidden"
                            id="ppm-pdf-id"
                            name="ppm_pdf_id"
                            value=""
                        >

                    </td>

                </tr>

            </table>


            <p>

                <button
                    type="submit"
                    class="button button-primary"
                >
                    Save PDF
                </button>

            </p>

        </form>

    </div>

    <?php
}

// Edit The PDF
function ppm_edit_pdf_page() {

    /*
     * Get the record ID from URL.
     *
     * Example:
     *
     * admin.php?page=ppm-edit-pdf&pdf_id=123
     */

    $pdf_id = isset( $_GET['pdf_id'] )
        ? absint( $_GET['pdf_id'] )
        : 0;


    /*
     * Make sure an ID exists.
     */

    if ( ! $pdf_id ) {

        echo '<div class="notice notice-error">';
        echo '<p>PDF ID is missing.</p>';
        echo '</div>';

        return;
    }


    /*
     * Get saved PDFs.
     */

    $pdfs = get_option(
        'ppm_pdf_data',
        array()
    );


    /*
     * Find the selected PDF.
     */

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


    /*
     * PDF not found.
     */

    if ( ! $selected_pdf ) {

        echo '<div class="notice notice-error">';
        echo '<p>PDF could not be found.</p>';
        echo '</div>';

        return;
    }


    /*
     * IMPORTANT:
     *
     * In your database, `id` is the
     * WordPress Media Library attachment ID.
     */

    $current_pdf_id = absint(
        $selected_pdf['id']
    );


    /*
     * Get actual PDF URL.
     */

    $current_pdf_url = wp_get_attachment_url(
        $current_pdf_id
    );


    /*
     * Get PDF filename.
     */

    $current_pdf_path = get_attached_file(
        $current_pdf_id
    );

    $current_pdf_filename = '';

    if ( $current_pdf_path ) {

        $current_pdf_filename = basename(
            $current_pdf_path
        );
    }


    /*
     * Fallback to attachment title.
     */

    if ( ! $current_pdf_filename ) {

        $current_pdf_filename =
            get_the_title(
                $current_pdf_id
            );
    }


    /*
     * Get title.
     */

    $title = isset(
        $selected_pdf['title']
    )
        ? $selected_pdf['title']
        : '';


    /*
     * Get description.
     */

    $description = isset(
        $selected_pdf['description']
    )
        ? $selected_pdf['description']
        : '';

    ?>

    <div class="wrap">

        <h1>
            Edit PDF
        </h1>


        <form method="post">

            <?php

            wp_nonce_field(
                'ppm_update_pdf_action',
                'ppm_update_pdf_nonce'
            );

            ?>


            <!--
                Record ID

                This is the ID of the PDF record
                we are editing.
            -->

            <input
                type="hidden"
                name="ppm_edit_pdf_id"
                value="<?php echo esc_attr(
                    $pdf_id
                ); ?>"
            >


            <table class="form-table">


                <!-- =========================
                     TITLE
                ========================== -->

                <tr>

                    <th scope="row">

                        <label
                            for="ppm-pdf-title"
                        >
                            PDF Title
                        </label>

                    </th>

                    <td>

                        <input
                            type="text"
                            id="ppm-pdf-title"
                            name="ppm_pdf_title"
                            class="regular-text"
                            value="<?php echo esc_attr(
                                $title
                            ); ?>"
                            required
                        >

                    </td>

                </tr>


                <!-- =========================
                     DESCRIPTION
                ========================== -->

                <tr>

                    <th scope="row">

                        <label
                            for="ppm-pdf-description"
                        >
                            Description
                        </label>

                    </th>

                    <td>

                        <textarea
                            id="ppm-pdf-description"
                            name="ppm_pdf_description"
                            class="large-text"
                            rows="6"
                        ><?php

                            echo esc_textarea(
                                $description
                            );

                        ?></textarea>

                    </td>

                </tr>


                <!-- =========================
                     CURRENT PDF
                ========================== -->

                <tr>

                    <th scope="row">

                        <label>
                            Current PDF
                        </label>

                    </th>

                    <td>

                        <?php if ( $current_pdf_url ) : ?>

                            <div
                                style="
                                    border: 1px solid #dcdcde;
                                    background: #ffffff;
                                    padding: 20px;
                                    max-width: 650px;
                                    border-radius: 6px;
                                "
                            >

                                <div
                                    style="
                                        display: flex;
                                        align-items: center;
                                        gap: 12px;
                                        margin-bottom: 15px;
                                    "
                                >

                                    <span
                                        class="dashicons dashicons-media-document"
                                        style="
                                            font-size: 36px;
                                            width: 36px;
                                            height: 36px;
                                        "
                                    ></span>


                                    <strong
                                        style="
                                            font-size: 15px;
                                        "
                                    >

                                        <?php

                                        echo esc_html(
                                            $current_pdf_filename
                                        );

                                        ?>

                                    </strong>

                                </div>


                                <!--
                                    Open the actual PDF
                                    currently stored in DB.
                                -->

                                <a
                                    href="<?php echo esc_url(
                                        $current_pdf_url
                                    ); ?>"
                                    target="_blank"
                                    class="button"
                                >
                                    View Current PDF
                                </a>

                            </div>

                        <?php else : ?>

                            <p>
                                <strong>
                                    Current PDF could not be found.
                                </strong>
                            </p>

                        <?php endif; ?>

                    </td>

                </tr>


                <!-- =========================
                     REPLACE PDF
                ========================== -->

                <tr>

                    <th scope="row">

                        <label>
                            Replace PDF
                        </label>

                    </th>

                    <td>

                        <button
                            type="button"
                            class="button"
                            id="ppm-select-pdf"
                        >
                            Select New PDF
                        </button>


                        <p>

                            Selected replacement:

                            <strong
                                id="ppm-selected-pdf"
                            >
                                No new PDF selected
                            </strong>

                        </p>


                        <!--
                            IMPORTANT:

                            We put the CURRENT attachment ID
                            here.

                            If admin doesn't select a new PDF,
                            the current PDF will remain.
                        -->

                        <input
                            type="hidden"
                            id="ppm-pdf-id"
                            name="ppm_pdf_id"
                            value="<?php echo esc_attr(
                                $current_pdf_id
                            ); ?>"
                        >

                    </td>

                </tr>


            </table>


            <!-- =========================
                 BUTTONS
            ========================== -->

            <p class="submit">

                <button
                    type="submit"
                    class="button button-primary"
                >
                    Update PDF
                </button>


                <a
                    href="<?php echo esc_url(
                        admin_url(
                            'admin.php?page=pdf-preview-manager'
                        )
                    ); ?>"
                    class="button"
                >
                    Cancel
                </a>

            </p>


        </form>

    </div>

    <?php
}
// Update PDF 
function ppm_update_pdf() {

    /*
     * Only run when our edit form is submitted.
     */
    if ( ! isset( $_POST['ppm_edit_pdf_id'] ) ) {
        return;
    }


    /*
     * Check permission.
     */
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }


    /*
     * Verify nonce.
     */
    if (
        ! isset( $_POST['ppm_update_pdf_nonce'] ) ||
        ! wp_verify_nonce(
            $_POST['ppm_update_pdf_nonce'],
            'ppm_update_pdf_action'
        )
    ) {
        return;
    }


    /*
     * Get the record we are editing.
     */
    $record_id = absint(
        $_POST['ppm_edit_pdf_id']
    );


    /*
     * Get the new PDF attachment ID.
     *
     * This is either:
     *
     * - the existing PDF ID
     * - OR the newly selected PDF ID
     */
    $new_pdf_id = isset( $_POST['ppm_pdf_id'] )
        ? absint( $_POST['ppm_pdf_id'] )
        : 0;


    /*
     * Get title.
     */
    $title = isset( $_POST['ppm_pdf_title'] )
        ? sanitize_text_field(
            wp_unslash(
                $_POST['ppm_pdf_title']
            )
        )
        : '';


    /*
     * Get description.
     */
    $description = isset( $_POST['ppm_pdf_description'] )
        ? sanitize_textarea_field(
            wp_unslash(
                $_POST['ppm_pdf_description']
            )
        )
        : '';


    /*
     * Make sure we have a PDF.
     */
    if ( ! $new_pdf_id ) {

        wp_safe_redirect(
            add_query_arg(
                array(
                    'page'       => 'pdf-preview-manager',
                    'ppm_status' => 'error',
                ),
                admin_url( 'admin.php' )
            )
        );

        exit;
    }


    /*
     * Get attachment.
     */
    $attachment = get_post(
        $new_pdf_id
    );


    if ( ! $attachment ) {

        wp_safe_redirect(
            add_query_arg(
                array(
                    'page'       => 'pdf-preview-manager',
                    'ppm_status' => 'error',
                ),
                admin_url( 'admin.php' )
            )
        );

        exit;
    }


    /*
     * Make sure selected attachment is PDF.
     */
    if (
        'application/pdf' !==
        $attachment->post_mime_type
    ) {

        wp_safe_redirect(
            add_query_arg(
                array(
                    'page'       => 'pdf-preview-manager',
                    'ppm_status' => 'error',
                ),
                admin_url( 'admin.php' )
            )
        );

        exit;
    }


    /*
     * Get all saved PDFs.
     */
    $pdfs = get_option(
        'ppm_pdf_data',
        array()
    );


    /*
     * Find and update the record.
     */
    $found = false;

    foreach ( $pdfs as &$pdf ) {

        if (
            isset( $pdf['id'] ) &&
            absint( $pdf['id'] ) === $record_id
        ) {

            /*
             * Update PDF attachment ID.
             */
            $pdf['id'] = $new_pdf_id;


            /*
             * Update title.
             */
            $pdf['title'] = $title;


            /*
             * Update description.
             */
            $pdf['description'] = $description;


            $found = true;

            break;
        }
    }

    unset( $pdf );


    /*
     * If PDF wasn't found.
     */
    if ( ! $found ) {

        wp_safe_redirect(
            add_query_arg(
                array(
                    'page'       => 'pdf-preview-manager',
                    'ppm_status' => 'not_found',
                ),
                admin_url( 'admin.php' )
            )
        );

        exit;
    }


    /*
     * Save updated data.
     */
    update_option(
        'ppm_pdf_data',
        $pdfs
    );


    /*
     * Redirect back to All PDFs.
     */
    wp_safe_redirect(
        add_query_arg(
            array(
                'page'       => 'pdf-preview-manager',
                'ppm_status' => 'updated',
            ),
            admin_url( 'admin.php' )
        )
    );

    exit;
}


add_action(
    'admin_init',
    'ppm_update_pdf'
);


// Delete PDF 
function ppm_delete_pdf() {

    /*
     * Only handle our delete action.
     */
    if (
        ! isset( $_GET['action'] ) ||
        'delete' !== sanitize_key( $_GET['action'] )
    ) {
        return;
    }


    /*
     * Get PDF attachment ID.
     */
    $pdf_id = isset( $_GET['pdf_id'] )
        ? absint( $_GET['pdf_id'] )
        : 0;


    /*
     * Stop if no valid PDF ID.
     */
    if ( ! $pdf_id ) {
        return;
    }


    /*
     * Permission check.
     */
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'You do not have permission to delete PDFs.' );
    }


    /*
     * Verify nonce.
     */
    check_admin_referer(
        'ppm_delete_pdf_' . $pdf_id
    );


    /*
     * Get saved PDFs.
     */
    $pdfs = get_option(
        'ppm_pdf_data',
        array()
    );


    /*
     * Make sure the option contains an array.
     */
    if ( ! is_array( $pdfs ) ) {
        $pdfs = array();
    }


    /*
     * Find and remove ONLY the matching PDF.
     */
    $found = false;

    foreach ( $pdfs as $index => $pdf ) {

        if ( ! is_array( $pdf ) ) {
            continue;
        }


        if (
            isset( $pdf['id'] ) &&
            absint( $pdf['id'] ) === $pdf_id
        ) {

            unset( $pdfs[ $index ] );

            $found = true;

            break;
        }
    }


    /*
     * PDF wasn't found.
     */
    if ( ! $found ) {

        wp_safe_redirect(
            add_query_arg(
                array(
                    'page'       => 'pdf-preview-manager',
                    'ppm_status' => 'not_found',
                ),
                admin_url( 'admin.php' )
            )
        );

        exit;
    }


    /*
     * Re-index the array.
     */
    $pdfs = array_values( $pdfs );


    /*
     * Save the remaining PDFs.
     */
    update_option(
        'ppm_pdf_data',
        $pdfs
    );


    /*
     * Redirect back to All PDFs.
     */
    wp_safe_redirect(
        add_query_arg(
            array(
                'page'       => 'pdf-preview-manager',
                'ppm_status' => 'deleted',
            ),
            admin_url( 'admin.php' )
        )
    );

    exit;
}


add_action(
    'admin_init',
    'ppm_delete_pdf'
);