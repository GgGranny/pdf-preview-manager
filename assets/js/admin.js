console.log('PPM admin.js loaded');
console.log('wp object:', typeof wp);
console.log(
    'wp.media:',
    typeof wp !== 'undefined'
        ? typeof wp.media
        : 'wp is undefined'
);


document.addEventListener('DOMContentLoaded', function () {

    const selectButton =
        document.getElementById('ppm-select-pdf');

    const pdfIdInput =
        document.getElementById('ppm-pdf-id');

    const selectedPdf =
        document.getElementById('ppm-selected-pdf');


    if (!selectButton) {
        return;
    }


    let mediaFrame;


    selectButton.addEventListener(
        'click',
        function (event) {

            event.preventDefault();

            if (mediaFrame) {
                mediaFrame.open();
                return;
            }


            mediaFrame = wp.media({

                title: 'Select PDF',

                button: {
                    text: 'Use this PDF'
                },

                library: {
                    type: 'application/pdf'
                },

                multiple: false

            });


            mediaFrame.on(
                'select',
                function () {

                    const attachment =
                        mediaFrame
                            .state()
                            .get('selection')
                            .first()
                            .toJSON();


                    if (
                        attachment.mime !==
                        'application/pdf'
                    ) {

                        alert(
                            'Please select a PDF file.'
                        );

                        return;
                    }


                    pdfIdInput.value =
                        attachment.id;


                    selectedPdf.textContent =
                        attachment.filename;

                }
            );


            mediaFrame.open();

        }
    );

});