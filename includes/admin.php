<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


/* =========================================================
   ADMIN MENU
========================================================= */

function ppm_register_admin_menu() {

    // Main menu
    add_menu_page(
        'PDF Preview Manager',
        'PDF Preview',
        'manage_options',
        'pdf-preview-manager',
        'ppm_admin_page',
        'dashicons-media-document',
        25
    );


    // All PDFs
    add_submenu_page(
        'pdf-preview-manager',
        'All PDFs',
        'All PDFs',
        'manage_options',
        'pdf-preview-manager',
        'ppm_admin_page'
    );


    // Add New PDF
    add_submenu_page(
        'pdf-preview-manager',
        'Add New PDF',
        'Add New PDF',
        'manage_options',
        'ppm-add-pdf',
        'ppm_add_pdf_page'
    );


    // Edit PDF - hidden submenu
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


/* =========================================================
   MIGRATE OLD RECORDS
========================================================= */

/**
 * Add UUID to old PDF records.
 *
 * Old records may have:
 *
 * id
 * title
 * description
 *
 * This adds:
 *
 * uid
 */
function ppm_migrate_pdf_uids() {

    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }


    $pdfs = get_option(
        'ppm_pdf_data',
        array()
    );


    if ( ! is_array( $pdfs ) ) {
        return;
    }


    $changed = false;

    $existing_uids = array();


    foreach ( $pdfs as &$pdf ) {

        if ( ! is_array( $pdf ) ) {
            continue;
        }


        /*
         * Keep existing UUID.
         */
        if ( ! empty( $pdf['uid'] ) ) {

            $existing_uids[] = (string) $pdf['uid'];

            continue;
        }


        /*
         * Generate UUID.
         */
        do {

            $new_uid = wp_generate_uuid4();

        } while (
            in_array(
                $new_uid,
                $existing_uids,
                true
            )
        );


        $pdf['uid'] = $new_uid;

        $existing_uids[] = $new_uid;

        $changed = true;
    }


    unset( $pdf );


    /*
     * Save only if something changed.
     */
    if ( $changed ) {

        update_option(
            'ppm_pdf_data',
            $pdfs
        );
    }
}

add_action(
    'admin_init',
    'ppm_migrate_pdf_uids',
    5
);


/* =========================================================
   ADMIN SCRIPTS
========================================================= */

function ppm_enqueue_admin_scripts() {

    if ( ! isset( $_GET['page'] ) ) {
        return;
    }


    $page = sanitize_key(
        $_GET['page']
    );


    $allowed_pages = array(
        'pdf-preview-manager',
        'ppm-add-pdf',
        'ppm-edit-pdf',
    );


    if (
        ! in_array(
            $page,
            $allowed_pages,
            true
        )
    ) {
        return;
    }


    /*
     * Load WordPress Media Library.
     */
    wp_enqueue_media();


    /*
     * Load custom JS.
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


/* =========================================================
   SAVE NEW PDF
========================================================= */

function ppm_save_pdf() {

    /*
     * Only run when our form is submitted.
     */
    if (
        ! isset(
            $_POST['ppm_pdf_id']
        )
    ) {
        return;
    }


    /*
     * Permission.
     */
    if (
        ! current_user_can(
            'manage_options'
        )
    ) {
        return;
    }


    /*
     * Verify nonce.
     */
    if (
        ! isset(
            $_POST['ppm_save_pdf_nonce']
        ) ||
        ! wp_verify_nonce(
            $_POST['ppm_save_pdf_nonce'],
            'ppm_save_pdf_action'
        )
    ) {
        return;
    }


    /*
     * PDF attachment ID.
     *
     * This is the WordPress Media Library ID.
     *
     * It is NOT used for Edit/Delete identification.
     */
    $pdf_id = absint(
        $_POST['ppm_pdf_id']
    );


    /*
     * Title.
     */
    $title = isset(
        $_POST['ppm_pdf_title']
    )
        ? sanitize_text_field(
            wp_unslash(
                $_POST['ppm_pdf_title']
            )
        )
        : '';


    /*
     * Description.
     */
    $description = isset(
        $_POST['ppm_pdf_description']
    )
        ? sanitize_textarea_field(
            wp_unslash(
                $_POST['ppm_pdf_description']
            )
        )
        : '';


    /*
     * PDF required.
     */
    if ( ! $pdf_id ) {

        ppm_redirect_with_message(
            'error'
        );

        return;
    }


    /*
     * Get attachment.
     */
    $attachment = get_post(
        $pdf_id
    );


    if ( ! $attachment ) {

        ppm_redirect_with_message(
            'error'
        );

        return;
    }


    /*
     * Must be PDF.
     */
    if (
        'application/pdf' !==
        $attachment->post_mime_type
    ) {

        ppm_redirect_with_message(
            'error'
        );

        return;
    }


    /*
     * Get existing PDFs.
     */
    $pdfs = get_option(
        'ppm_pdf_data',
        array()
    );


    if ( ! is_array( $pdfs ) ) {
        $pdfs = array();
    }


    /*
     * Generate unique UUID.
     */
    do {

        $uid = wp_generate_uuid4();

        $uid_exists = false;


        foreach ( $pdfs as $existing_pdf ) {

            if (
                is_array( $existing_pdf ) &&
                isset(
                    $existing_pdf['uid']
                ) &&
                $existing_pdf['uid'] === $uid
            ) {

                $uid_exists = true;

                break;
            }
        }

    } while ( $uid_exists );


    /*
     * Add PDF record.
     */
    $pdfs[] = array(

        /*
         * Unique record identifier.
         */
        'uid' => $uid,

        /*
         * WordPress Media Library attachment ID.
         */
        'id' => $pdf_id,

        /*
         * PDF title.
         */
        'title' => $title,

        /*
         * PDF description.
         */
        'description' => $description,
    );


    /*
     * Save.
     */
    update_option(
        'ppm_pdf_data',
        $pdfs
    );


    /*
     * Redirect.
     */
    ppm_redirect_with_message(
        'success'
    );
}

add_action(
    'admin_init',
    'ppm_save_pdf'
);


/* =========================================================
   REDIRECT WITH MESSAGE
========================================================= */

function ppm_redirect_with_message(
    $status
) {

    $url = add_query_arg(
        array(
            'page'       => 'pdf-preview-manager',
            'ppm_status' => $status,
        ),
        admin_url(
            'admin.php'
        )
    );


    wp_safe_redirect(
        $url
    );

    exit;
}


/* =========================================================
   ADMIN NOTICES
========================================================= */

function ppm_admin_notices() {

    if (
        ! isset(
            $_GET['ppm_status']
        )
    ) {
        return;
    }


    $status = sanitize_key(
        $_GET['ppm_status']
    );


    /*
     * Saved.
     */
    if (
        'success' === $status
    ) {
        ?>

        <div class="notice notice-success is-dismissible">

            <p>
                <strong>
                    PDF saved successfully!
                </strong>
            </p>

        </div>

        <?php
    }


    /*
     * Error.
     */
    if (
        'error' === $status
    ) {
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


    /*
     * Updated.
     */
    if (
        'updated' === $status
    ) {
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


    /*
     * Deleted.
     */
    if (
        'deleted' === $status
    ) {
        ?>

        <div class="notice notice-success is-dismissible">

            <p>
                <strong>
                    PDF deleted successfully!
                </strong>
            </p>

        </div>

        <?php
    }


    /*
     * Not found.
     */
    if (
        'not_found' === $status
    ) {
        ?>

        <div class="notice notice-warning is-dismissible">

            <p>
                <strong>
                    PDF record could not be found.
                </strong>
            </p>

        </div>

        <?php
    }

            /*
        * Bulk deleted.
        */
        if (
            'bulk_deleted' === $status
        ) {

            $deleted_count = isset(
                $_GET['deleted_count']
            )
                ? absint(
                    $_GET['deleted_count']
                )
                : 0;

            ?>

            <div class="notice notice-success is-dismissible">

                <p>

                    <strong>

                        <?php

                        printf(
                            '%d PDF(s) deleted successfully.',
                            $deleted_count
                        );

                        ?>

                    </strong>

                </p>

            </div>

            <?php
        }

        /*
        * Nothing selected.
        */
        if (
            'nothing_selected' === $status
        ) {

            ?>

            <div class="notice notice-warning is-dismissible">

                <p>

                    <strong>
                        Please select at least one PDF to delete.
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


/* =========================================================
   ADMIN PAGE
========================================================= */

function ppm_admin_page() {

    /*
     * Make sure old records have UUIDs.
     */
    ppm_migrate_pdf_uids();


    /*
     * Get fresh data.
     */
    $pdfs = get_option(
        'ppm_pdf_data',
        array()
    );


    if ( ! is_array( $pdfs ) ) {
        $pdfs = array();
    }


    ppm_render_pdf_list_page(
        $pdfs
    );
}


/* =========================================================
   PDF LIST PAGE
========================================================= */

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


            <!-- ==========================================
                 BULK DELETE FORM
            =========================================== -->

            <form
                method="post"
                id="ppm-bulk-delete-form"
            >

                <?php

                wp_nonce_field(
                    'ppm_bulk_delete_action',
                    'ppm_bulk_delete_nonce'
                );

                ?>


                <!-- ==========================================
                     BULK ACTION BAR
                =========================================== -->

                <div
                    style="
                        margin: 15px 0;
                        display: flex;
                        align-items: center;
                        gap: 10px;
                    "
                >

                    <button
                        type="submit"
                        name="ppm_bulk_delete"
                        value="1"
                        class="button"
                        style="
                            color: #b32d2e;
                            border-color: #b32d2e;
                        "
                        onclick="return ppmConfirmBulkDelete();"
                    >
                        Delete Selected
                    </button>


                    <span
                        id="ppm-selected-count"
                        style="font-weight: 500;"
                    >
                        0 selected
                    </span>

                </div>


                <!-- ==========================================
                     PDF TABLE
                =========================================== -->

                <table
                    class="wp-list-table widefat fixed striped"
                >

                    <thead>

                        <tr>

                            <!-- SELECT ALL -->

                            <th
                                style="width:50px;"
                            >

                                <input
                                    type="checkbox"
                                    id="ppm-select-all"
                                >

                            </th>


                            <!-- SERIAL NUMBER -->

                            <th
                                style="width:70px;"
                            >
                                S.N.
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


                            <th
                                style="width:180px;"
                            >
                                Actions
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        <?php

                        /*
                         * Serial number starts from 1.
                         */
                        $serial_number = 1;

                        ?>


                        <?php foreach ( $pdfs as $pdf ) : ?>

                            <?php

                            /*
                             * Skip invalid records.
                             */
                            if (
                                ! is_array( $pdf )
                            ) {
                                continue;
                            }


                            /*
                             * WordPress Media Library ID.
                             *
                             * This is ONLY used to get
                             * the actual PDF file.
                             */
                            $pdf_id = isset(
                                $pdf['id']
                            )
                                ? absint(
                                    $pdf['id']
                                )
                                : 0;


                            /*
                             * Unique record UUID.
                             *
                             * This is what we use for
                             * edit/delete/bulk delete.
                             */
                            $uid = isset(
                                $pdf['uid']
                            )
                                ? sanitize_text_field(
                                    $pdf['uid']
                                )
                                : '';


                            /*
                             * Title.
                             */
                            $title = isset(
                                $pdf['title']
                            )
                                ? $pdf['title']
                                : '';


                            /*
                             * Description.
                             */
                            $description = isset(
                                $pdf['description']
                            )
                                ? $pdf['description']
                                : '';


                            /*
                             * PDF URL.
                             */
                            $pdf_url = $pdf_id
                                ? wp_get_attachment_url(
                                    $pdf_id
                                )
                                : '';

                            ?>


                            <tr>


                                <!-- =================================
                                     CHECKBOX
                                ================================== -->

                                <td>

                                    <?php if ( $uid ) : ?>

                                        <input
                                            type="checkbox"
                                            class="ppm-pdf-checkbox"
                                            name="ppm_selected_uids[]"
                                            value="<?php echo esc_attr(
                                                $uid
                                            ); ?>"
                                        >

                                    <?php endif; ?>

                                </td>


                                <!-- =================================
                                     SERIAL NUMBER
                                ================================== -->

                                <td>

                                    <?php

                                    echo esc_html(
                                        $serial_number
                                    );

                                    ?>

                                </td>


                                <!-- =================================
                                     TITLE
                                ================================== -->

                                <td>

                                    <strong>

                                        <?php

                                        echo esc_html(
                                            $title
                                        );

                                        ?>

                                    </strong>

                                </td>


                                <!-- =================================
                                     DESCRIPTION
                                ================================== -->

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


                                <!-- =================================
                                     PDF
                                ================================== -->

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


                                <!-- =================================
                                     ACTIONS
                                ================================== -->

                                <td>

                                    <?php if ( $uid ) : ?>


                                        <!-- EDIT -->

                                        <?php

                                        $edit_url = add_query_arg(
                                            array(
                                                'page'    => 'ppm-edit-pdf',
                                                'pdf_uid' => $uid,
                                            ),
                                            admin_url(
                                                'admin.php'
                                            )
                                        );

                                        ?>


                                        <a
                                            href="<?php echo esc_url(
                                                $edit_url
                                            ); ?>"
                                            class="button button-small"
                                        >
                                            Edit
                                        </a>


                                        <!-- DELETE -->

                                        <?php

                                        $delete_url = add_query_arg(
                                            array(
                                                'page'    => 'pdf-preview-manager',
                                                'action'  => 'delete',
                                                'pdf_uid' => $uid,
                                            ),
                                            admin_url(
                                                'admin.php'
                                            )
                                        );


                                        $delete_url = wp_nonce_url(
                                            $delete_url,
                                            'ppm_delete_pdf_' . $uid
                                        );

                                        ?>


                                        <a
                                            href="<?php echo esc_url(
                                                $delete_url
                                            ); ?>"
                                            class="button button-small"
                                            style="
                                                color:#b32d2e;
                                            "
                                            onclick="
                                                return confirm(
                                                    'Are you sure you want to delete this PDF?'
                                                );
                                            "
                                        >
                                            Delete
                                        </a>


                                    <?php endif; ?>

                                </td>

                            </tr>


                            <?php

                            /*
                             * Increase serial number.
                             */
                            $serial_number++;

                            ?>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </form>

        <?php endif; ?>

    </div>


    <!-- ==============================================
         JAVASCRIPT
    =============================================== -->

    <script>

        document.addEventListener(
            'DOMContentLoaded',
            function () {

                const selectAll =
                    document.getElementById(
                        'ppm-select-all'
                    );

                const checkboxes =
                    document.querySelectorAll(
                        '.ppm-pdf-checkbox'
                    );

                const selectedCount =
                    document.getElementById(
                        'ppm-selected-count'
                    );


                /*
                 * Update selected count.
                 */
                function updateSelectedCount() {

                    const selected =
                        document.querySelectorAll(
                            '.ppm-pdf-checkbox:checked'
                        ).length;


                    if ( selectedCount ) {

                        selectedCount.textContent =
                            selected + ' selected';

                    }


                    /*
                     * Update Select All checkbox.
                     */
                    if ( selectAll ) {

                        selectAll.checked =
                            checkboxes.length > 0 &&
                            selected === checkboxes.length;

                    }

                }


                /*
                 * Select All.
                 */
                if ( selectAll ) {

                    selectAll.addEventListener(
                        'change',
                        function () {

                            checkboxes.forEach(
                                function (checkbox) {

                                    checkbox.checked =
                                        selectAll.checked;

                                }
                            );


                            updateSelectedCount();

                        }
                    );

                }


                /*
                 * Individual checkbox.
                 */
                checkboxes.forEach(
                    function (checkbox) {

                        checkbox.addEventListener(
                            'change',
                            updateSelectedCount
                        );

                    }
                );


                updateSelectedCount();

            }
        );


        /*
         * Confirm bulk delete.
         */
        function ppmConfirmBulkDelete() {

            const selected =
                document.querySelectorAll(
                    '.ppm-pdf-checkbox:checked'
                ).length;


            /*
             * Don't submit if nothing
             * is selected.
             */
            if ( selected === 0 ) {

                alert(
                    'Please select at least one PDF to delete.'
                );

                return false;

            }


            /*
             * Confirmation.
             */
            return confirm(
                'Are you sure you want to delete ' +
                selected +
                ' selected PDF(s)?'
            );

        }

    </script>

    <?php
}


/* =========================================================
   ADD PDF PAGE
========================================================= */

function ppm_add_pdf_page() {

    ?>

    <div class="wrap">

        <h1>
            Add New PDF
        </h1>


        <form method="post">

            <?php

            wp_nonce_field(
                'ppm_save_pdf_action',
                'ppm_save_pdf_nonce'
            );

            ?>


            <table class="form-table">


                <!-- TITLE -->

                <tr>

                    <th>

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
                            placeholder="Enter PDF title"
                            required
                        >

                    </td>

                </tr>


                <!-- DESCRIPTION -->

                <tr>

                    <th>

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
                            rows="5"
                            placeholder="Enter PDF description"
                        ></textarea>

                    </td>

                </tr>


                <!-- PDF -->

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

                            <strong
                                id="ppm-selected-pdf"
                            >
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


/* =========================================================
   EDIT PDF PAGE
========================================================= */

function ppm_edit_pdf_page() {

    /*
     * Get UUID from URL.
     */
    $pdf_uid = isset(
        $_GET['pdf_uid']
    )
        ? sanitize_text_field(
            wp_unslash(
                $_GET['pdf_uid']
            )
        )
        : '';


    /*
     * UUID required.
     */
    if ( empty( $pdf_uid ) ) {

        echo '<div class="notice notice-error">';
        echo '<p>PDF record UUID is missing.</p>';
        echo '</div>';

        return;
    }


    /*
     * Get PDFs.
     */
    $pdfs = get_option(
        'ppm_pdf_data',
        array()
    );


    if ( ! is_array( $pdfs ) ) {
        $pdfs = array();
    }


    /*
     * Find record using UUID.
     */
    $selected_pdf = null;


    foreach (
        $pdfs as $pdf
    ) {

        if (
            ! is_array(
                $pdf
            )
        ) {
            continue;
        }


        if (
            isset(
                $pdf['uid']
            ) &&
            hash_equals(
                (string) $pdf['uid'],
                (string) $pdf_uid
            )
        ) {

            $selected_pdf = $pdf;

            break;
        }
    }


    /*
     * Record not found.
     */
    if ( ! $selected_pdf ) {

        echo '<div class="notice notice-error">';
        echo '<p>PDF could not be found.</p>';
        echo '</div>';

        return;
    }


    /*
     * Media Library attachment ID.
     */
    $current_pdf_id = absint(
        $selected_pdf['id']
    );


    /*
     * PDF URL.
     */
    $current_pdf_url = wp_get_attachment_url(
        $current_pdf_id
    );


    /*
     * Get filename.
     */
    $current_pdf_path = get_attached_file(
        $current_pdf_id
    );


    $current_pdf_filename = '';


    if (
        $current_pdf_path
    ) {

        $current_pdf_filename = basename(
            $current_pdf_path
        );
    }


    /*
     * Fallback to attachment title.
     */
    if (
        ! $current_pdf_filename
    ) {

        $current_pdf_filename =
            get_the_title(
                $current_pdf_id
            );
    }


    /*
     * Title.
     */
    $title = isset(
        $selected_pdf['title']
    )
        ? $selected_pdf['title']
        : '';


    /*
     * Description.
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
                IMPORTANT:
                UUID identifies the record.
            -->

            <input
                type="hidden"
                name="ppm_edit_pdf_uid"
                value="<?php echo esc_attr(
                    $pdf_uid
                ); ?>"
            >


            <table class="form-table">


                <!-- TITLE -->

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


                <!-- DESCRIPTION -->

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


                <!-- CURRENT PDF -->

                <tr>

                    <th scope="row">
                        Current PDF
                    </th>

                    <td>

                        <?php if ( $current_pdf_url ) : ?>

                            <div
                                style="
                                    border:1px solid #dcdcde;
                                    background:#fff;
                                    padding:20px;
                                    max-width:650px;
                                    border-radius:6px;
                                "
                            >

                                <div
                                    style="
                                        display:flex;
                                        align-items:center;
                                        gap:12px;
                                        margin-bottom:15px;
                                    "
                                >

                                    <span
                                        class="dashicons dashicons-media-document"
                                        style="
                                            font-size:36px;
                                            width:36px;
                                            height:36px;
                                        "
                                    ></span>


                                    <strong
                                        style="
                                            font-size:15px;
                                        "
                                    >

                                        <?php

                                        echo esc_html(
                                            $current_pdf_filename
                                        );

                                        ?>

                                    </strong>

                                </div>


                                <a
                                    href="<?php echo esc_url(
                                        $current_pdf_url
                                    ); ?>"
                                    target="_blank"
                                    rel="noopener noreferrer"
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


                <!-- REPLACE PDF -->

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
                            This is still the Media Library ID.
                            It is NOT the record identifier.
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


            <!-- BUTTONS -->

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


/* =========================================================
   UPDATE PDF
========================================================= */

function ppm_update_pdf() {

    /*
     * Only run for our edit form.
     */
    if (
        ! isset(
            $_POST['ppm_edit_pdf_uid']
        )
    ) {
        return;
    }


    /*
     * Permission.
     */
    if (
        ! current_user_can(
            'manage_options'
        )
    ) {
        return;
    }


    /*
     * Verify nonce.
     */
    if (
        ! isset(
            $_POST['ppm_update_pdf_nonce']
        ) ||
        ! wp_verify_nonce(
            $_POST['ppm_update_pdf_nonce'],
            'ppm_update_pdf_action'
        )
    ) {
        return;
    }


    /*
     * Get UUID.
     */
    $pdf_uid = sanitize_text_field(
        wp_unslash(
            $_POST['ppm_edit_pdf_uid']
        )
    );


    /*
     * Get Media Library attachment ID.
     */
    $new_pdf_id = isset(
        $_POST['ppm_pdf_id']
    )
        ? absint(
            $_POST['ppm_pdf_id']
        )
        : 0;


    /*
     * Title.
     */
    $title = isset(
        $_POST['ppm_pdf_title']
    )
        ? sanitize_text_field(
            wp_unslash(
                $_POST['ppm_pdf_title']
            )
        )
        : '';


    /*
     * Description.
     */
    $description = isset(
        $_POST['ppm_pdf_description']
    )
        ? sanitize_textarea_field(
            wp_unslash(
                $_POST['ppm_pdf_description']
            )
        )
        : '';


    /*
     * UUID required.
     */
    if (
        empty( $pdf_uid )
    ) {

        ppm_redirect_with_message(
            'not_found'
        );

        return;
    }


    /*
     * PDF required.
     */
    if (
        ! $new_pdf_id
    ) {

        ppm_redirect_with_message(
            'error'
        );

        return;
    }


    /*
     * Get attachment.
     */
    $attachment = get_post(
        $new_pdf_id
    );


    if (
        ! $attachment
    ) {

        ppm_redirect_with_message(
            'error'
        );

        return;
    }


    /*
     * Verify PDF.
     */
    if (
        'application/pdf' !==
        $attachment->post_mime_type
    ) {

        ppm_redirect_with_message(
            'error'
        );

        return;
    }


    /*
     * Get saved PDFs.
     */
    $pdfs = get_option(
        'ppm_pdf_data',
        array()
    );


    if (
        ! is_array(
            $pdfs
        )
    ) {
        $pdfs = array();
    }


    /*
     * Find record by UUID.
     */
    $found = false;


    foreach (
        $pdfs as &$pdf
    ) {

        if (
            ! is_array(
                $pdf
            )
        ) {
            continue;
        }


        if (
            isset(
                $pdf['uid']
            ) &&
            hash_equals(
                (string) $pdf['uid'],
                (string) $pdf_uid
            )
        ) {

            /*
             * Update Media Library ID.
             */
            $pdf['id'] =
                $new_pdf_id;


            /*
             * Update title.
             */
            $pdf['title'] =
                $title;


            /*
             * Update description.
             */
            $pdf['description'] =
                $description;


            /*
             * Keep UUID unchanged.
             */
            $pdf['uid'] =
                $pdf_uid;


            $found = true;

            break;
        }
    }


    unset( $pdf );


    /*
     * Record not found.
     */
    if (
        ! $found
    ) {

        ppm_redirect_with_message(
            'not_found'
        );

        return;
    }


    /*
     * Save.
     */
    update_option(
        'ppm_pdf_data',
        $pdfs
    );


    /*
     * Redirect.
     */
    ppm_redirect_with_message(
        'updated'
    );
}

add_action(
    'admin_init',
    'ppm_update_pdf'
);


/* =========================================================
   DELETE PDF
========================================================= */

function ppm_delete_pdf() {

    /*
     * Only handle delete action.
     */
    if (
        ! isset(
            $_GET['action']
        ) ||
        'delete' !==
        sanitize_key(
            $_GET['action']
        )
    ) {
        return;
    }


    /*
     * Get UUID.
     */
    $pdf_uid = isset(
        $_GET['pdf_uid']
    )
        ? sanitize_text_field(
            wp_unslash(
                $_GET['pdf_uid']
            )
        )
        : '';


    /*
     * UUID required.
     */
    if (
        empty( $pdf_uid )
    ) {
        return;
    }


    /*
     * Permission.
     */
    if (
        ! current_user_can(
            'manage_options'
        )
    ) {

        wp_die(
            'You do not have permission to delete PDFs.'
        );
    }


    /*
     * Verify nonce.
     */
    check_admin_referer(
        'ppm_delete_pdf_' . $pdf_uid
    );


    /*
     * Get PDFs.
     */
    $pdfs = get_option(
        'ppm_pdf_data',
        array()
    );


    if (
        ! is_array(
            $pdfs
        )
    ) {
        $pdfs = array();
    }


    /*
     * Find exact record using UUID.
     */
    $found = false;


    foreach (
        $pdfs as $index => $pdf
    ) {

        if (
            ! is_array(
                $pdf
            )
        ) {
            continue;
        }


        /*
         * IMPORTANT:
         *
         * We DO NOT compare:
         *
         * $pdf['id']
         *
         * We compare:
         *
         * $pdf['uid']
         *
         */
        if (
            isset(
                $pdf['uid']
            ) &&
            hash_equals(
                (string) $pdf['uid'],
                (string) $pdf_uid
            )
        ) {

            /*
             * Delete ONLY this record.
             */
            unset(
                $pdfs[ $index ]
            );


            $found = true;

            break;
        }
    }


    /*
     * Record not found.
     */
    if (
        ! $found
    ) {

        ppm_redirect_with_message(
            'not_found'
        );

        return;
    }


    /*
     * Re-index array.
     */
    $pdfs = array_values(
        $pdfs
    );


    /*
     * Save.
     */
    update_option(
        'ppm_pdf_data',
        $pdfs
    );


    /*
     * Redirect.
     */
    ppm_redirect_with_message(
        'deleted'
    );

    exit;
}

add_action(
    'admin_init',
    'ppm_delete_pdf'
);


/* =========================================================
   BULK DELETE PDF RECORDS
========================================================= */

function ppm_bulk_delete_pdf() {

    /*
     * Only run when the bulk delete form
     * has been submitted.
     */
    if (
        ! isset(
            $_POST['ppm_bulk_delete']
        )
    ) {
        return;
    }


    /*
     * Permission check.
     */
    if (
        ! current_user_can(
            'manage_options'
        )
    ) {

        wp_die(
            'You do not have permission to delete PDFs.'
        );

    }


    /*
     * Verify nonce.
     */
    if (
        ! isset(
            $_POST['ppm_bulk_delete_nonce']
        ) ||
        ! wp_verify_nonce(
            sanitize_text_field(
                wp_unslash(
                    $_POST['ppm_bulk_delete_nonce']
                )
            ),
            'ppm_bulk_delete_action'
        )
    ) {

        wp_die(
            'Security verification failed.'
        );

    }


    /*
     * Get selected UIDs.
     */
    $selected_uids = isset(
        $_POST['ppm_selected_uids']
    )
        ? (array) $_POST['ppm_selected_uids']
        : array();


    /*
     * Nothing selected.
     */
    if (
        empty( $selected_uids )
    ) {

        ppm_redirect_with_message(
            'nothing_selected'
        );

        return;
    }


    /*
     * Sanitize UIDs.
     */
    $selected_uids = array_map(
        'sanitize_text_field',
        array_map(
            'wp_unslash',
            $selected_uids
        )
    );


    /*
     * Remove duplicates.
     */
    $selected_uids = array_unique(
        $selected_uids
    );


    /*
     * Get existing PDFs.
     */
    $pdfs = get_option(
        'ppm_pdf_data',
        array()
    );


    /*
     * Make sure array.
     */
    if (
        ! is_array( $pdfs )
    ) {

        $pdfs = array();

    }


    /*
     * Store remaining PDFs.
     */
    $remaining_pdfs = array();


    /*
     * Count deleted records.
     */
    $deleted_count = 0;


    /*
     * Loop through every saved record.
     */
    foreach (
        $pdfs as $pdf
    ) {

        /*
         * Invalid record.
         */
        if (
            ! is_array( $pdf )
        ) {

            $remaining_pdfs[] = $pdf;

            continue;

        }


        /*
         * Get UID.
         */
        $uid = isset(
            $pdf['uid']
        )
            ? (string) $pdf['uid']
            : '';


        /*
         * If this UID was selected,
         * DO NOT add it to remaining records.
         */
        if (
            $uid &&
            in_array(
                $uid,
                $selected_uids,
                true
            )
        ) {

            $deleted_count++;

            continue;

        }


        /*
         * Keep this record.
         */
        $remaining_pdfs[] = $pdf;

    }


    /*
     * Save remaining records.
     */
    update_option(
        'ppm_pdf_data',
        array_values(
            $remaining_pdfs
        )
    );


    /*
     * Redirect.
     */
    $redirect_url = add_query_arg(
        array(
            'page'          => 'pdf-preview-manager',
            'ppm_status'    => 'bulk_deleted',
            'deleted_count' => $deleted_count,
        ),
        admin_url(
            'admin.php'
        )
    );


    wp_safe_redirect(
        $redirect_url
    );

    exit;
}

add_action(
    'admin_init',
    'ppm_bulk_delete_pdf',
    1
);