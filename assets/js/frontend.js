pdfjsLib.GlobalWorkerOptions.workerSrc =
    'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';


document.addEventListener('DOMContentLoaded', function () {

    const viewer = document.querySelector('.ppm-pdf-viewer');

    if (!viewer) {
        return;
    }


    // =========================
    // Get elements
    // =========================

    const pdfUrl = viewer.dataset.pdfUrl;

    const canvas = viewer.querySelector(
        '.ppm-pdf-canvas'
    );

    const context = canvas.getContext('2d');

    const previousButton = viewer.querySelector(
        '.ppm-prev-page'
    );

    const nextButton = viewer.querySelector(
        '.ppm-next-page'
    );

    const pageInfo = viewer.querySelector(
        '.ppm-page-info'
    );


    // =========================
    // PDF state
    // =========================

    let pdfDocument = null;

    let currentPage = 1;

    let totalPages = 0;

    let isRendering = false;

    let pendingPage = null;


    // =========================
    // Render page
    // =========================

    function renderPage(pageNumber) {

        isRendering = true;


        pdfDocument.getPage(pageNumber).then(
            function (page) {

                const scale = 1.5;

                const viewport = page.getViewport({
                    scale: scale
                });


                canvas.width = viewport.width;

                canvas.height = viewport.height;


                const renderContext = {

                    canvasContext: context,

                    viewport: viewport

                };


                const renderTask = page.render(
                    renderContext
                );


                renderTask.promise.then(
                    function () {

                        isRendering = false;


                        // Update page number

                        pageInfo.textContent =
                            'Page ' +
                            currentPage +
                            ' / ' +
                            totalPages;


                        // Disable buttons when needed

                        previousButton.disabled =
                            currentPage <= 1;


                        nextButton.disabled =
                            currentPage >= totalPages;


                        // Render pending page

                        if (pendingPage !== null) {

                            const nextPage =
                                pendingPage;

                            pendingPage = null;

                            renderPage(nextPage);

                        }

                    }
                );

            }
        );

    }


    // =========================
    // Change page
    // =========================

    function queueRenderPage(pageNumber) {

        if (isRendering) {

            pendingPage = pageNumber;

        } else {

            renderPage(pageNumber);

        }

    }


    // =========================
    // Previous button
    // =========================

    previousButton.addEventListener(
        'click',
        function () {

            if (currentPage <= 1) {
                return;
            }

            currentPage--;

            queueRenderPage(currentPage);

        }
    );


    // =========================
    // Next button
    // =========================

    nextButton.addEventListener(
        'click',
        function () {

            if (currentPage >= totalPages) {
                return;
            }

            currentPage++;

            queueRenderPage(currentPage);

        }
    );


    // =========================
    // Load PDF
    // =========================

    pdfjsLib.getDocument(pdfUrl).promise.then(
        function (pdf) {

            pdfDocument = pdf;

            totalPages = pdf.numPages;


            console.log(
                'PDF loaded successfully'
            );

            console.log(
                'Total pages:',
                totalPages
            );


            // Start with page 1

            renderPage(currentPage);

        }
    ).catch(function (error) {

        console.error(
            'Could not load PDF:',
            error
        );

    });

});