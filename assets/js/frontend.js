/* =========================================================
   PDF.js WORKER
========================================================= */

pdfjsLib.GlobalWorkerOptions.workerSrc =
    'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';


/* =========================================================
   DOM READY
========================================================= */

document.addEventListener('DOMContentLoaded', function () {


    /* =====================================================
       MODAL ELEMENTS
    ===================================================== */

    const modal =
        document.getElementById(
            'ppm-preview-modal'
        );


    if (!modal) {
        return;
    }


    const overlay =
        modal.querySelector(
            '.ppm-preview-overlay'
        );


    const closeButton =
        modal.querySelector(
            '.ppm-preview-close'
        );


    const titleElement =
        document.getElementById(
            'ppm-preview-title'
        );


    const descriptionElement =
        document.getElementById(
            'ppm-preview-description'
        );


    const downloadButton =
        document.getElementById(
            'ppm-modal-download'
        );


    const canvas =
        document.getElementById(
            'ppm-preview-canvas'
        );


    const context =
        canvas.getContext('2d');


    const loadingMessage =
        modal.querySelector(
            '.ppm-preview-loading'
        );


    const previousButton =
        modal.querySelector(
            '.ppm-modal-prev'
        );


    const nextButton =
        modal.querySelector(
            '.ppm-modal-next'
        );


    const pageInfo =
        modal.querySelector(
            '.ppm-modal-page-info'
        );


    /* =====================================================
       PDF STATE
    ===================================================== */

    let pdfDocument = null;

    let currentPage = 1;

    let totalPages = 0;

    let previewPages = 0;

    let isRendering = false;

    let pendingPage = null;


    /* =====================================================
       MAXIMUM PREVIEW PAGES
       
       User can only preview first 2 pages.
    ===================================================== */

    const MAX_PREVIEW_PAGES = 2;


    /* =====================================================
       OPEN PREVIEW BUTTONS
    ===================================================== */

    const previewButtons =
        document.querySelectorAll(
            '.ppm-open-preview'
        );


    /* =====================================================
       OPEN MODAL
    ===================================================== */

    function openPreview(
        pdfUrl,
        pdfTitle,
        pdfDescription
    ) {

        if (!pdfUrl) {
            return;
        }


        /* ---------------------------------------------
           Reset previous PDF state
        --------------------------------------------- */

        pdfDocument = null;

        currentPage = 1;

        totalPages = 0;

        previewPages = 0;

        isRendering = false;

        pendingPage = null;


        /* ---------------------------------------------
           Clear canvas
        --------------------------------------------- */

        context.clearRect(
            0,
            0,
            canvas.width,
            canvas.height
        );


        canvas.width = 0;

        canvas.height = 0;


        /* ---------------------------------------------
           Set title
        --------------------------------------------- */

        titleElement.textContent =
            pdfTitle || 'PDF Preview';


        /* ---------------------------------------------
           Set description
        --------------------------------------------- */

        descriptionElement.textContent =
            pdfDescription || '';


        /* ---------------------------------------------
           Set download URL
        --------------------------------------------- */

        downloadButton.href = pdfUrl;


        /* ---------------------------------------------
           Reset page information
        --------------------------------------------- */

        pageInfo.textContent =
            'Loading...';


        /* ---------------------------------------------
           Disable navigation while loading
        --------------------------------------------- */

        previousButton.disabled = true;

        nextButton.disabled = true;


        /* ---------------------------------------------
           Show loading
        --------------------------------------------- */

        loadingMessage.style.display =
            'block';


        loadingMessage.textContent =
            'Loading PDF...';


        /* ---------------------------------------------
           Open modal
        --------------------------------------------- */

        modal.classList.add(
            'is-open'
        );


        modal.setAttribute(
            'aria-hidden',
            'false'
        );


        /* ---------------------------------------------
           Prevent background scrolling
        --------------------------------------------- */

        document.body.style.overflow =
            'hidden';


        /* ---------------------------------------------
           Load PDF
        --------------------------------------------- */

        pdfjsLib
            .getDocument(pdfUrl)
            .promise
            .then(function (pdf) {

                pdfDocument = pdf;

                totalPages = pdf.numPages;


                /*
                 * Only allow first 2 pages
                 */

                previewPages =
                    Math.min(
                        totalPages,
                        MAX_PREVIEW_PAGES
                    );


                console.log(
                    'PDF loaded successfully'
                );


                console.log(
                    'Total pages:',
                    totalPages
                );


                console.log(
                    'Preview pages:',
                    previewPages
                );


                /* -------------------------------------
                   Hide loading
                ------------------------------------- */

                loadingMessage.style.display =
                    'none';


                /* -------------------------------------
                   Update page information
                ------------------------------------- */

                updatePageControls();


                /* -------------------------------------
                   Render first page
                ------------------------------------- */

                renderPage(
                    currentPage
                );

            })
            .catch(function (error) {

                console.error(
                    'Could not load PDF:',
                    error
                );


                loadingMessage.style.display =
                    'block';


                loadingMessage.textContent =
                    'Could not load PDF.';


                pageInfo.textContent =
                    'Preview unavailable';


                previousButton.disabled =
                    true;


                nextButton.disabled =
                    true;

            });

    }


    /* =====================================================
       RENDER PAGE
    ===================================================== */

    function renderPage(
        pageNumber
    ) {

        if (!pdfDocument) {
            return;
        }


        if (
            pageNumber < 1 ||
            pageNumber > previewPages
        ) {
            return;
        }


        isRendering = true;


        pdfDocument
            .getPage(pageNumber)
            .then(function (page) {


                /* -----------------------------------------
                   PDF SCALE
                ----------------------------------------- */

                const scale = 1.15;


                const viewport =
                    page.getViewport({
                        scale: scale
                    });


                /* -----------------------------------------
                   Canvas dimensions
                ----------------------------------------- */

                canvas.width =
                    viewport.width;


                canvas.height =
                    viewport.height;


                /* -----------------------------------------
                   Render settings
                ----------------------------------------- */

                const renderContext = {

                    canvasContext:
                        context,

                    viewport:
                        viewport

                };


                /* -----------------------------------------
                   Render PDF page
                ----------------------------------------- */

                const renderTask =
                    page.render(
                        renderContext
                    );


                return renderTask.promise;

            })
            .then(function () {


                isRendering = false;


                /* -----------------------------------------
                   Update page controls
                ----------------------------------------- */

                updatePageControls();


                /* -----------------------------------------
                   Render pending page
                ----------------------------------------- */

                if (
                    pendingPage !== null
                ) {

                    const nextPage =
                        pendingPage;


                    pendingPage = null;


                    renderPage(
                        nextPage
                    );

                }

            })
            .catch(function (error) {

                isRendering = false;


                console.error(
                    'Error rendering PDF page:',
                    error
                );

            });

    }


    /* =====================================================
       UPDATE PAGE CONTROLS
    ===================================================== */

    function updatePageControls() {

        if (!previewPages) {
            return;
        }


        /* -----------------------------------------
           Page text
        ----------------------------------------- */

        pageInfo.textContent =
            'Page ' +
            currentPage +
            ' / ' +
            previewPages;


        /* -----------------------------------------
           Previous
        ----------------------------------------- */

        previousButton.disabled =
            currentPage <= 1;


        /* -----------------------------------------
           Next
           
           IMPORTANT:
           It stops at page 2 even if PDF has
           10, 20, 50 etc. pages.
        ----------------------------------------- */

        nextButton.disabled =
            currentPage >= previewPages;

    }


    /* =====================================================
       QUEUE PAGE RENDER
    ===================================================== */

    function queueRenderPage(
        pageNumber
    ) {

        if (
            pageNumber < 1 ||
            pageNumber > previewPages
        ) {
            return;
        }


        if (isRendering) {

            pendingPage =
                pageNumber;

        } else {

            renderPage(
                pageNumber
            );

        }

    }


    /* =====================================================
       PREVIOUS BUTTON
    ===================================================== */

    previousButton.addEventListener(
        'click',
        function () {

            if (
                currentPage <= 1
            ) {
                return;
            }


            currentPage--;


            queueRenderPage(
                currentPage
            );

        }
    );


    /* =====================================================
       NEXT BUTTON
    ===================================================== */

    nextButton.addEventListener(
        'click',
        function () {

            /*
             * Never allow more than
             * the first 2 pages.
             */

            if (
                currentPage >= previewPages
            ) {
                return;
            }


            currentPage++;


            queueRenderPage(
                currentPage
            );

        }
    );


    /* =====================================================
       CLOSE MODAL FUNCTION
    ===================================================== */

    function closePreview() {

        modal.classList.remove(
            'is-open'
        );


        modal.setAttribute(
            'aria-hidden',
            'true'
        );


        /* -----------------------------------------
           Restore page scrolling
        ----------------------------------------- */

        document.body.style.overflow =
            '';


        /* -----------------------------------------
           Clear PDF state
        ----------------------------------------- */

        pdfDocument = null;

        currentPage = 1;

        totalPages = 0;

        previewPages = 0;

        isRendering = false;

        pendingPage = null;


        /* -----------------------------------------
           Clear canvas
        ----------------------------------------- */

        context.clearRect(
            0,
            0,
            canvas.width,
            canvas.height
        );


        canvas.width = 0;

        canvas.height = 0;


        /* -----------------------------------------
           Reset loading
        ----------------------------------------- */

        loadingMessage.style.display =
            'block';


        loadingMessage.textContent =
            'Loading PDF...';


        /* -----------------------------------------
           Reset page info
        ----------------------------------------- */

        pageInfo.textContent =
            'Page 1 / 2';


        previousButton.disabled =
            true;


        nextButton.disabled =
            true;

    }


    /* =====================================================
       CLOSE BUTTON
    ===================================================== */

    closeButton.addEventListener(
        'click',
        function () {

            closePreview();

        }
    );


    /* =====================================================
       CLICK OVERLAY TO CLOSE
    ===================================================== */

    overlay.addEventListener(
        'click',
        function () {

            closePreview();

        }
    );


    /* =====================================================
       ESCAPE KEY TO CLOSE
    ===================================================== */

    document.addEventListener(
        'keydown',
        function (event) {

            if (
                event.key === 'Escape' &&
                modal.classList.contains(
                    'is-open'
                )
            ) {

                closePreview();

            }

        }
    );


    /* =====================================================
       PREVIEW BUTTON EVENTS
    ===================================================== */

    previewButtons.forEach(
        function (button) {

            button.addEventListener(
                'click',
                function () {


                    /* ---------------------------------
                       Get PDF URL
                    --------------------------------- */

                    const pdfUrl =
                        button.getAttribute(
                            'data-pdf-url'
                        );


                    /* ---------------------------------
                       Get PDF title
                    --------------------------------- */

                    const pdfTitle =
                        button.getAttribute(
                            'data-pdf-title'
                        );


                    /* ---------------------------------
                       Get PDF description
                    --------------------------------- */

                    const pdfDescription =
                        button.getAttribute(
                            'data-pdf-description'
                        );


                    if (!pdfUrl) {

                        console.error(
                            'PDF URL is missing.'
                        );

                        return;

                    }


                    /* ---------------------------------
                       Open selected PDF
                    --------------------------------- */

                    openPreview(
                        pdfUrl,
                        pdfTitle,
                        pdfDescription
                    );

                }
            );

        }
    );


});