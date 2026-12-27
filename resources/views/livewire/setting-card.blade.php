@if ($event && filled($event->card_template))
    <div>
        <input type="hidden" name="id" id="id">

        <input type="hidden" name="halaman_tt" id="halaman_tt">
        <input type="hidden" name="posisi_x" id="posisi_x">
        <input type="hidden" name="posisi_y" id="posisi_y">

        <input type="hidden" name="halaman_no" id="halaman_no">
        <input type="hidden" name="posisi_x2" id="posisi_x2">
        <input type="hidden" name="posisi_y2" id="posisi_y2">

        <input type="hidden" name="halaman_tt3" id="halaman_tt3">
        <input type="hidden" name="posisi_x3" id="posisi_x3">
        <input type="hidden" name="posisi_y3" id="posisi_y3">

        <input type="hidden" name="halaman_qr" id="halaman_qr">
        <input type="hidden" name="posisi_x4" id="posisi_x4">
        <input type="hidden" name="posisi_y4" id="posisi_y4">

        <input type="hidden" id="nilaiSetinganNo" name="nilaiSetinganNo">
        <input type="hidden" id="nilaiSetinganTt" name="nilaiSetinganTt">

        <div>
            <nav class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-slate-50 p-4" aria-label="Kontrol pengaturan kartu">
                <button type="button" id="prev" class="btn-secondary btn-sm">
                    Previous
                </button>
                <span class="text-sm text-slate-600"><span id="page_num">0</span> of <span id="page_count">0</span></span>
                <button type="button" id="next" class="btn-secondary btn-sm">
                    Next
                </button>
                <button type="button" onclick="show_no()" title="Letak Nama" class="btn-secondary btn-sm">
                    [Nama]
                </button>
                <button type="button" onclick="show_tt()" title="Letak Photo" class="btn-secondary btn-sm">
                    [Photo]
                </button>
                {{-- <button type="button" onclick="show_tt3()" title="Letak spesimen #2" class="btn-secondary btn-sm">
                [TTE #2]
            </button> --}}
                <button type="button" onclick="show_qr()" title="Letak QrCode" class="btn-secondary btn-sm">
                    [QrCode]
                </button>
                <a id="preview" title="Preview hasil akhir pengaturan" target="_blank" class="btn-primary btn-sm">
                    [Preview]
                </a>
            </nav>
        </div>
        <div>
            <div>
                <div style="text-align: -webkit-auto;">
                    <div id="mydivNo" class="positionNo"
                        style="position: absolute; z-index: 9; text-align: center; border: 1px solid #d3d3d3; cursor: move;"
                        onmouseover="dragElementNo('mydivNo' , document.getElementById('page_num').getAttribute('halamanpage'))">
                        <div id="mydivNoheader"
                            style="font-family: 'Times New Roman', Times, serif; font-size:18px; display: block; color: red;">NAMA LENGKAP
                            PESERTA KEGIATAN</div>
                    </div>
                    <div id="mydiv" class="positionParaf"
                        style="position: absolute; z-index: 9; text-align: center; border: 1px solid #d3d3d3; cursor: move;"
                        onmouseover="dragElementTt('mydiv' , document.getElementById('page_num').getAttribute('halamanpage'))">
                        <div id="mydivheader" style="display: block;">
                            <img src="/images/logo.png" width="125px" />
                        </div>
                    </div>
                    <div id="mydiv3" class="positionParaf3"
                        style="position: absolute; z-index: 9; text-align: center; border: 1px solid #d3d3d3; cursor: move;"
                        onmouseover="dragElementTt3('mydiv3' , document.getElementById('page_num').getAttribute('halamanpage'))">
                        <div id="mydiv3header" style="display: block;">
                            <img src="/images/logo.png" />
                        </div>
                    </div>
                    <div id="mydivQr" class="positionQr"
                        style="position: absolute; z-index: 9; text-align: center; border: 1px solid #d3d3d3; cursor: move;"
                        onmouseover="dragElementQr('mydivQr' , document.getElementById('page_num').getAttribute('halamanpage'))">
                        <div id="mydivQrheader" style="display: block; border: 1px">
                            <img src="/images/DzBQwWQkYHP7Sk5Pt3nu5OAOimFbgdDAPo40peSdCJ7nGn297dyBu1kndlskBcRkXC8HUhOOQIBimgYKKcY2DXtQp2u5beXv5BoC-2CZjCI9Urqj53t0yuBCTBt1WZCO9pqtq6ooPUoHn0Ci9gpAG4XbpMF3AZIkt8G1sJHcIeTsCDlUanZuqT7L09V3B303CcIHhcqBu.png"
                                width="100px" />
                        </div>
                    </div>
                    <canvas id="the-canvas" style="border: 1px solid black; direction: ltr;"></canvas>
                </div>
            </div>
        </div>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.9.359/pdf.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/qrcode/build/qrcode.min.js"></script>


        <script>
            var posisi_no_x = [];
            var posisi_no_y = [];

            var posisi_tt_x = [];
            var posisi_tt_y = [];

            var posisi_qr_x = [];
            var posisi_qr_y = [];

            var posisi_tt3_x = [];
            var posisi_tt3_y = [];


            var halaman_aktif = 0;
            var status_no = [];
            var status_tt = [];
            var status_qr = [];
            var status_tt3 = [];

            var canvas_height = null;
            var canvas_width = null;
            var pdf_url = "/storage/{{ $event->card_template }}";

            document.getElementById('id').value = '{{ $event->id }}';
            document.getElementById('preview').setAttribute('href', '/api/card/preview/{{ $event->id }}');
            document.getElementById('preview').setAttribute('target', '_blank');
            // document.getElementById('tandatangan').style.display = "none";
            // document.getElementById('nilaiSetinganTt').style.display = "none";
            // document.getElementById('nilaiSetinganNo').style.display = "none";

            hide_no();
            hide_tt();
            hide_qr();
            hide_tt3();

            renderPdf(pdf_url);

            'use strict';

            function renderPdf(ulr) {
                var url = ulr;

                // Loaded via <script> tag, create shortcut to access PDF.js exports.
                var pdfjsLib = window['pdfjs-dist/build/pdf'];

                // The workerSrc property shall be specified.
                pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.9.359/pdf.worker.js';

                var pdfDoc = null,
                    pageNum = 1,
                    pageRendering = false,
                    pageNumPending = null,
                    scale = 1.3335,
                    canvas = document.getElementById('the-canvas'),
                    ctx = canvas.getContext('2d');

                /**
                 * Get page info from document, resize canvas accordingly, and render page.
                 * @param num Page number.
                 */
                function renderPage(num) {
                    pageRendering = true;
                    // Using promise to fetch the page
                    pdfDoc.getPage(num).then(function(page) {
                        var viewport = page.getViewport({
                            scale: scale
                        });
                        canvas.height = viewport.height;
                        canvas.width = viewport.width;
                        // console.log(canvas.width + " " + canvas.height);

                        // Render PDF page into canvas context
                        var renderContext = {
                            canvasContext: ctx,
                            viewport: viewport
                        };
                        var renderTask = page.render(renderContext);

                        // Wait for rendering to finish
                        renderTask.promise.then(function() {
                            pageRendering = false;
                            if (pageNumPending !== null) {
                                // New page rendering is pending
                                renderPage(pageNumPending);
                                pageNumPending = null;
                            }
                        });
                    });

                    // Update page counters
                    document.getElementById('page_num').textContent = num;
                    document.getElementById('page_num').setAttribute('halamanpage', num);
                }

                /**
                 * If another page rendering in progress, waits until the rendering is
                 * finised. Otherwise, executes rendering immediately.
                 */
                function queueRenderPage(num) {
                    if (pageRendering) {
                        pageNumPending = num;
                    } else {
                        renderPage(num);
                    }
                }

                /**
                 * Displays previous page.
                 */
                function onPrevPage() {
                    if (pageNum <= 1) {
                        return;
                    }
                    pageNum--;
                    queueRenderPage(pageNum);
                    halaman_aktif = pageNum;
                    if (posisi_no_x[halaman_aktif] != undefined && posisi_no_y[halaman_aktif] != undefined) {
                        show_no();
                        document.getElementById("mydivNo").style.top = posisi_no_y[halaman_aktif];
                        document.getElementById("mydivNo").style.left = posisi_no_x[halaman_aktif];
                    } else {
                        hide_no();
                    }
                    if (posisi_tt_x[halaman_aktif] != undefined && posisi_tt_y[halaman_aktif] != undefined) {
                        show_tt();
                        document.getElementById("mydiv").style.top = posisi_tt_y[halaman_aktif];
                        document.getElementById("mydiv").style.left = posisi_tt_x[halaman_aktif];
                    } else {
                        hide_tt();
                    }
                    if (status_tt[halaman_aktif]) {
                        document.getElementById('halaman_tt').value = halaman_aktif;
                    } else {
                        document.getElementById('halaman_tt').value = "";
                    }

                    if (status_no[halaman_aktif]) {
                        document.getElementById('halaman_no').value = halaman_aktif;
                    } else {
                        document.getElementById('halaman_no').value = "";
                    }
                }
                document.getElementById('prev').addEventListener('click', onPrevPage);

                /**
                 * Displays next page.
                 */
                function onNextPage() {
                    if (pageNum >= pdfDoc.numPages) {
                        return;
                    }
                    pageNum++;
                    queueRenderPage(pageNum);
                    halaman_aktif = pageNum;

                    if (posisi_no_x[halaman_aktif] != undefined && posisi_no_y[halaman_aktif] != undefined) {
                        show_no();
                        document.getElementById("mydivNo").style.top = posisi_no_y[halaman_aktif];
                        document.getElementById("mydivNo").style.left = posisi_no_x[halaman_aktif];
                    } else {
                        hide_no();
                    }

                    if (posisi_tt_x[halaman_aktif] != undefined && posisi_tt_y[halaman_aktif] != undefined) {
                        show_tt();
                        document.getElementById("mydiv").style.top = posisi_tt_y[halaman_aktif];
                        document.getElementById("mydiv").style.left = posisi_tt_x[halaman_aktif];
                    } else {
                        hide_tt();
                    }
                    if (status_tt[halaman_aktif]) {
                        document.getElementById('halaman_tt').value = halaman_aktif;
                    } else {
                        document.getElementById('halaman_tt').value = "";
                    }
                    if (status_no[halaman_aktif]) {
                        document.getElementById('halaman_no').value = halaman_aktif;
                    } else {
                        document.getElementById('halaman_no').value = "";
                    }

                }
                document.getElementById('next').addEventListener('click', onNextPage);

                /**
                 * Asynchronously downloads PDF.
                 */
                pdfjsLib.getDocument(url).promise.then(function(pdfDoc_) {
                    pdfDoc = pdfDoc_;
                    document.getElementById('page_count').textContent = pdfDoc.numPages;
                    document.getElementById('page_count').setAttribute('jumlahpage', pdfDoc.numPages);
                    // Initial/first page rendering
                    renderPage(pageNum);
                    halaman_aktif = pageNum;
                });
            }

            function dragElementTt(elmntt, id) {
                // console.log('drag' , elmntt , id);
                var elmnt = document.getElementById(elmntt);
                var pos1 = 0,
                    pos2 = 0,
                    pos3 = 0,
                    pos4 = 0;
                if (document.getElementById(elmnt.id + "header")) {
                    /* if present, the header is where you move the DIV from:*/
                    document.getElementById(elmnt.id + "header").onmousedown = dragMouseDownTt;
                } else {
                    /* otherwise, move the DIV from anywhere inside the DIV:*/
                    elmnt.onmousedown = dragMouseDownTt;
                }

                function dragMouseDownTt(e) {
                    e = e || window.event;
                    e.preventDefault();
                    // get the mouse cursor position at startup:
                    pos3 = e.clientX;
                    pos4 = e.clientY;
                    document.onmouseup = closeDragElementTt;
                    // call a function whenever the cursor moves:
                    document.onmousemove = elementDragTt;
                }

                function elementDragTt(e) {
                    e = e || window.event;
                    e.preventDefault();
                    // calculate the new cursor position:
                    pos1 = pos3 - e.clientX;
                    pos2 = pos4 - e.clientY;
                    pos3 = e.clientX;
                    pos4 = e.clientY;

                    posisi_tt_y[halaman_aktif] = (elmnt.offsetTop - pos2) + "px";
                    posisi_tt_x[halaman_aktif] = (elmnt.offsetLeft - pos1) + "px";
                    // set the element's new position:
                    elmnt.style.top = posisi_tt_y[halaman_aktif];
                    elmnt.style.left = posisi_tt_x[halaman_aktif];
                    // 0.2645833333
                    var tt_x = (elmnt.offsetLeft - pos1);
                    var tt_y = (elmnt.offsetTop - pos2);

                    document.getElementById("halaman_tt").value = `${id}`;
                    // document.getElementById("posisi_x").value = `${tt_x - 88.1062499889}`;
                    // document.getElementById("posisi_y").value = `${tt_y - 50.0062499937}`;
                    document.getElementById("posisi_x").value = `${tt_x}`;
                    document.getElementById("posisi_y").value = `${tt_y}`;
                    document.getElementById("nilaiSetinganTt").value =
                        `Halaman : ${id} ,posisiX : ${(elmnt.offsetLeft - pos1)}, posisiY : ${(elmnt.offsetTop - pos2)}`;
                }

                function closeDragElementTt() {
                    /* stop moving when mouse button is released:*/
                    document.onmouseup = null;
                    document.onmousemove = null;
                    tandatangan();
                }
            }

            function dragElementTt3(elmntt, id) {
                // console.log('drag' , elmntt , id);
                var elmnt = document.getElementById(elmntt);
                var pos1 = 0,
                    pos2 = 0,
                    pos3 = 0,
                    pos4 = 0;
                if (document.getElementById(elmnt.id + "header")) {
                    /* if present, the header is where you move the DIV from:*/
                    document.getElementById(elmnt.id + "header").onmousedown = dragMouseDownTt3;
                } else {
                    /* otherwise, move the DIV from anywhere inside the DIV:*/
                    elmnt.onmousedown = dragMouseDownTt3;
                }

                function dragMouseDownTt3(e) {
                    e = e || window.event;
                    e.preventDefault();
                    // get the mouse cursor position at startup:
                    pos3 = e.clientX;
                    pos4 = e.clientY;
                    document.onmouseup = closeDragElementTt3;
                    // call a function whenever the cursor moves:
                    document.onmousemove = elementDragTt3;
                }

                function elementDragTt3(e) {
                    e = e || window.event;
                    e.preventDefault();
                    // calculate the new cursor position:
                    pos1 = pos3 - e.clientX;
                    pos2 = pos4 - e.clientY;
                    pos3 = e.clientX;
                    pos4 = e.clientY;

                    posisi_tt_y[halaman_aktif] = (elmnt.offsetTop - pos2) + "px";
                    posisi_tt_x[halaman_aktif] = (elmnt.offsetLeft - pos1) + "px";
                    // set the element's new position:
                    elmnt.style.top = posisi_tt_y[halaman_aktif];
                    elmnt.style.left = posisi_tt_x[halaman_aktif];
                    // 0.2645833333
                    var tt_x = (elmnt.offsetLeft - pos1);
                    var tt_y = (elmnt.offsetTop - pos2);

                    console.log('tt3 ' + id + ' ' + tt_x + ' ' + tt_y);

                    document.getElementById("halaman_tt3").value = `${id}`;
                    document.getElementById("posisi_x3").value = `${tt_x}`;
                    document.getElementById("posisi_y3").value = `${tt_y}`;
                    // document.getElementById("nilaiSetinganTt").value = `Halaman : ${id} ,posisiX : ${(elmnt.offsetLeft - pos1)}, posisiY : ${(elmnt.offsetTop - pos2)}`;
                }

                function closeDragElementTt3() {
                    /* stop moving when mouse button is released:*/
                    document.onmouseup = null;
                    document.onmousemove = null;
                    tandatangan();
                }
            }

            function dragElementQr(elmntt, id) {
                // console.log('drag' , elmntt , id);
                var elmnt = document.getElementById(elmntt);
                var pos1 = 0,
                    pos2 = 0,
                    pos3 = 0,
                    pos4 = 0;
                if (document.getElementById(elmnt.id + "header")) {
                    /* if present, the header is where you move the DIV from:*/
                    document.getElementById(elmnt.id + "header").onmousedown = dragMouseDownQr;
                } else {
                    /* otherwise, move the DIV from anywhere inside the DIV:*/
                    elmnt.onmousedown = dragMouseDownQr;
                }

                function dragMouseDownQr(e) {
                    e = e || window.event;
                    e.preventDefault();
                    // get the mouse cursor position at startup:
                    pos3 = e.clientX;
                    pos4 = e.clientY;
                    document.onmouseup = closeDragElementQr;
                    // call a function whenever the cursor moves:
                    document.onmousemove = elementDragQr;
                }

                function elementDragQr(e) {
                    e = e || window.event;
                    e.preventDefault();
                    // calculate the new cursor position:
                    pos1 = pos3 - e.clientX;
                    pos2 = pos4 - e.clientY;
                    pos3 = e.clientX;
                    pos4 = e.clientY;

                    posisi_qr_y[halaman_aktif] = (elmnt.offsetTop - pos2) + "px";
                    posisi_qr_x[halaman_aktif] = (elmnt.offsetLeft - pos1) + "px";
                    // set the element's new position:
                    elmnt.style.top = posisi_qr_y[halaman_aktif];
                    elmnt.style.left = posisi_qr_x[halaman_aktif];
                    // 0.2645833333
                    var qr_x = (elmnt.offsetLeft - pos1);
                    var qr_y = (elmnt.offsetTop - pos2);

                    console.log('qr ' + id + ' ' + qr_x + ' ' + qr_y);
                    document.getElementById("halaman_qr").value = `${id}`;
                    document.getElementById("posisi_x4").value = `${qr_x}`;
                    document.getElementById("posisi_y4").value = `${qr_y}`;
                }

                function closeDragElementQr() {
                    /* stop moving when mouse button is released:*/
                    document.onmouseup = null;
                    document.onmousemove = null;
                    tandatangan();
                }
            }

            function dragElementNo(elmntt, id) {
                // console.log('drag' , elmntt , id);
                var elmnt = document.getElementById(elmntt);
                var pos1 = 0,
                    pos2 = 0,
                    pos3 = 0,
                    pos4 = 0;
                // console.log("elmnt.id " + elmnt.id);
                if (document.getElementById(elmnt.id + "header")) {
                    /* if present, the header is where you move the DIV from:*/
                    document.getElementById(elmnt.id + "header").onmousedown = dragMouseDownNo;
                } else {
                    /* otherwise, move the DIV from anywhere inside the DIV:*/
                    elmnt.onmousedown = dragMouseDownNo;
                }

                function dragMouseDownNo(e) {
                    e = e || window.event;
                    e.preventDefault();
                    // get the mouse cursor position at startup:
                    pos3 = e.clientX;
                    pos4 = e.clientY;
                    document.onmouseup = closeDragElementNo;
                    // call a function whenever the cursor moves:
                    document.onmousemove = elementDragNo;
                }

                function elementDragNo(e) {
                    e = e || window.event;
                    e.preventDefault();
                    // calculate the new cursor position:
                    pos1 = pos3 - e.clientX;
                    pos2 = pos4 - e.clientY;
                    pos3 = e.clientX;
                    pos4 = e.clientY;

                    posisi_no_y[halaman_aktif] = elmnt.offsetTop + "px";
                    posisi_no_x[halaman_aktif] = elmnt.offsetLeft + "px";

                    // set the element's new position:
                    elmnt.style.top = (elmnt.offsetTop - pos2) + "px";
                    elmnt.style.left = (elmnt.offsetLeft - pos1) + "px";

                    // console.log(halaman_aktif + " NO X" + posisi_no_y[halaman_aktif]);
                    // console.log(halaman_aktif + " NO Y" + posisi_no_x[halaman_aktif]);

                    var no_x = (elmnt.offsetLeft - pos1);
                    var no_y = (elmnt.offsetTop - pos2);
                    console.log('no ' + no_x + ' ' + no_y);
                    document.getElementById("halaman_no").value = `${id}`;
                    document.getElementById("posisi_x2").value = `${no_x}`;
                    document.getElementById("posisi_y2").value = `${no_y}`;
                    document.getElementById("nilaiSetinganNo").value =
                        `Halaman : ${id} ,posisiX : ${(elmnt.offsetLeft - pos1)}, posisiY : ${(elmnt.offsetTop - pos2)}`;
                }

                function closeDragElementNo() {
                    /* stop moving when mouse button is released:*/
                    document.onmouseup = null;
                    document.onmousemove = null;
                    tandatangan();
                }
            }

            function show_no() {
                // $('#mydivNo').show();
                status_no[halaman_aktif] = true;
                document.getElementById('halaman_no').value = halaman_aktif;
                document.getElementById('mydivNo').style.display = "block";
            }

            function show_tt() {
                // $('#mydiv').show();
                status_tt[halaman_aktif] = true;
                document.getElementById('halaman_tt').value = halaman_aktif;
                document.getElementById('mydiv').style.display = "block";
            }

            function show_tt3() {
                // $('#mydiv').show();
                status_tt[halaman_aktif] = true;
                document.getElementById('halaman_tt3').value = halaman_aktif;
                document.getElementById('mydiv3').style.display = "block";
            }

            function show_qr() {
                // $('#mydiv').show();
                status_qr[halaman_aktif] = true;
                document.getElementById('halaman_qr').value = halaman_aktif;
                document.getElementById('mydivQr').style.display = "block";
            }

            function hide_no() {
                document.getElementById('mydivNo').style.display = "none";
            }

            function hide_tt() {
                document.getElementById('mydiv').style.display = "none";
            }

            function hide_tt3() {
                document.getElementById('mydiv3').style.display = "none";
            }

            function hide_qr() {
                document.getElementById('mydivQr').style.display = "none";
            }

            function tandatangan() {
                var dokumenId = document.getElementById('id').value;

                var halamanTt = document.getElementById('halaman_tt').value;
                var posisiX = document.getElementById('posisi_x').value;
                var posisiY = document.getElementById('posisi_y').value;

                var halamanTt3 = document.getElementById('halaman_tt3').value;
                var posisiX3 = document.getElementById('posisi_x3').value;
                var posisiY3 = document.getElementById('posisi_y3').value;

                var halamanNo = document.getElementById('halaman_no').value;
                var posisiX2 = document.getElementById('posisi_x2').value;
                var posisiY2 = document.getElementById('posisi_y2').value;

                var halamanQr = document.getElementById('halaman_qr').value;
                var posisiX4 = document.getElementById('posisi_x4').value;
                var posisiY4 = document.getElementById('posisi_y4').value;

                // Membuat objek yang berisi nilai-nilai yang diambil
                var data = {
                    id: dokumenId,
                    halaman_tt: halamanTt,
                    posisi_x: posisiX,
                    posisi_y: posisiY,
                    halaman_no: halamanNo,
                    posisi_x2: posisiX2,
                    posisi_y2: posisiY2,
                    halaman_tt3: halamanTt3,
                    posisi_x3: posisiX3,
                    posisi_y3: posisiY3,
                    halaman_qr: halamanQr,
                    posisi_x4: posisiX4,
                    posisi_y4: posisiY4
                };

                // Mengirimkan objek tersebut melalui permintaan HTTP ke endpoint API Laravel
                fetch('/api/setting-card', {
                        method: 'POST', // Metode permintaan HTTP
                        headers: {
                            'Content-Type': 'application/json', // Jenis konten yang dikirimkan
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify(data) // Mengubah objek menjadi string JSON
                    })
                    .then(response => {
                        // Mengelola respons dari server jika diperlukan
                        console.log('Response:', response);
                    })
                    .catch(error => {
                        // Mengelola kesalahan jika terjadi
                        console.error('Error:', error);
                    });
            }
        </script>
    </div>
@elseif ($event)
    <div class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-amber-950 sm:p-8">
        <h2 class="text-lg font-semibold">Template kartu belum tersedia</h2>
        <p class="mt-2 text-sm">Unggah template kartu PDF pada data kegiatan sebelum mengatur posisi nama, foto, dan QR code.</p>
        <a href="{{ url('/admin/events/' . $event->id . '/edit') }}" class="btn-primary mt-4">
            Edit {{ $event->event_title ?: 'kegiatan' }}
        </a>
        <a href="{{ url('/admin/events') }}" class="btn-secondary ml-2 mt-4">
            Kembali ke kegiatan
        </a>
    </div>
@else
    <div class="card p-6 sm:p-8">
        @if ($eventNotFound)
            <p class="mb-4 rounded-md border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800" role="alert">
                Kegiatan yang dipilih tidak ditemukan. Silakan pilih kegiatan yang tersedia.
            </p>
        @endif
        <h2 class="text-lg font-semibold text-slate-900">Pilih kegiatan untuk mengatur kartu</h2>
        <p class="mt-2 text-sm text-slate-600">Buka daftar kegiatan, lalu pilih <strong>Atur kartu</strong> pada kegiatan yang memiliki
            template kartu.</p>
        <a href="{{ url('/admin/events') }}" class="btn-primary mt-4">
            Buka daftar kegiatan
        </a>
    </div>
@endif
