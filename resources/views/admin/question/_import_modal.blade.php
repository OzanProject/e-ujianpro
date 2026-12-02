<!-- Import Modal -->
@php
    $user = auth()->user();
    $baseRoute = $user->role === 'pengajar' ? 'pengajar.question' : 'admin.question';
@endphp
<div class="modal fade" id="importModal" tabindex="-1" role="dialog" aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-lg overflow-hidden">
            <div class="modal-header bg-gradient-to-r from-blue-700 to-indigo-800 text-white border-0 py-3">
                <h5 class="modal-title font-weight-bold" id="importModalLabel">
                    <i class="fas fa-file-import mr-2" id="importModalIcon"></i> <span id="importModalTitleText">Import Soal Massal</span>
                </h5>
                <button type="button" class="close text-white opacity-75 hover:opacity-100" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{ route($baseRoute . '.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body p-4 bg-light-gray">
                    <div class="btn-group btn-group-sm d-flex mb-3 shadow-sm rounded-lg overflow-hidden" role="group" aria-label="Mode Import">
                        <button type="button" class="btn btn-primary font-weight-bold w-50 py-2 import-mode-btn" data-mode="all">
                            <i class="fas fa-file-import mr-1"></i> Excel / Word / ZIP
                        </button>
                        <button type="button" class="btn btn-light text-dark font-weight-bold w-50 py-2 import-mode-btn" data-mode="zip">
                            <i class="fas fa-file-archive mr-1 text-warning"></i> Khusus Arsip ZIP (.zip)
                        </button>
                    </div>

                    <div class="alert bg-blue-50 border-0 shadow-sm rounded-lg d-flex align-items-start mb-4" id="importModeInfo" style="border-left: 4px solid #4e73df !important;">
                        <i class="fas fa-info-circle text-lg mr-3 mt-1 text-primary" id="importModeInfoIcon"></i>
                        <span class="text-sm text-dark" id="importModeInfoText">Sistem mendukung format <strong>.xlsx / .xls / .csv</strong> (Excel), <strong>.docx</strong> (Word), maupun arsip <strong>.zip</strong> berisi file soal &amp; gambar.</span>
                    </div>

                    <div class="form-group mb-4">
                        <label class="font-weight-bold text-dark text-sm">Mata Pelajaran Target <span class="text-danger">*</span></label>
                        <select name="subject_id" id="importSubjectId" class="form-control form-control-lg border-0 shadow-sm rounded-lg text-sm" required onchange="updateTemplateLink()">
                            <option value="">-- Pilih Mata Pelajaran --</option>
                            @foreach($subjects as $subject)
                                <option value="{{ $subject->id }}" {{ (string) request('subject_id') === (string) $subject->id ? 'selected' : '' }}>{{ $subject->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-4">
                        <label class="font-weight-bold text-dark text-sm" id="importFileLabel">Upload File (.xlsx / .docx / .zip) <span class="text-danger">*</span></label>
                        <div class="position-relative">
                            <input type="file" name="file" class="custom-file-input position-absolute" id="customFile" required accept=".xlsx, .xls, .csv, .docx, .zip" style="opacity:0; width:100%; height:100%; top:0; left:0; cursor: pointer; z-index: 10;">
                            <div class="border-dashed p-4 rounded-lg text-center bg-white shadow-sm transition-all" id="dropZone" style="border-color: #cbd5e1; border-width: 2px;">
                                <div class="bg-gray-100 rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px; background-color: #f8f9fc;">
                                    <i class="fas fa-cloud-upload-alt text-primary fa-lg" id="dropZoneIcon"></i>
                                </div>
                                <h6 class="font-weight-bold mb-1 text-dark" id="fileNameDisplay">Klik atau Drop File di Sini</h6>
                                <p class="text-xs text-muted mb-0" id="importFormatHint">Format yang didukung: Excel (.xlsx/.xls/.csv), Word (.docx), atau Arsip ZIP (.zip) — Maks 50MB</p>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4 border-light">
                    
                    <label class="font-weight-bold text-dark text-sm d-block mb-3 text-center">Panduan &amp; Template Format Soal:</label>
                    <div class="row">
                        <div class="col-4 pr-1">
                            <a href="{{ route($baseRoute . '.template') }}" id="downloadTemplateBtn" class="btn btn-white btn-block rounded-lg font-weight-bold shadow-sm d-flex flex-column align-items-center py-3 transition-all hover:bg-light" target="_blank" style="border: 1px solid rgba(40,167,69,0.3);">
                                 <i class="fas fa-file-excel fa-2x text-success mb-2"></i> 
                                 <span class="text-success text-xs">Template Excel</span>
                            </a>
                        </div>
                        <div class="col-4 px-1">
                            <a href="{{ route($baseRoute . '.template.word') }}" id="downloadTemplateWordBtn" class="btn btn-white btn-block rounded-lg font-weight-bold shadow-sm d-flex flex-column align-items-center py-3 transition-all hover:bg-light" target="_blank" style="border: 1px solid rgba(0,123,255,0.3);">
                                 <i class="fas fa-file-word fa-2x text-primary mb-2"></i> 
                                 <span class="text-primary text-xs">Template Word</span>
                            </a>
                        </div>
                        <div class="col-4 pl-1">
                            <button type="button" id="selectZipModeCard" class="btn btn-white btn-block rounded-lg font-weight-bold shadow-sm d-flex flex-column align-items-center py-3 transition-all hover:bg-light" style="border: 1px solid rgba(255,193,7,0.5);">
                                 <i class="fas fa-file-archive fa-2x text-warning mb-2"></i> 
                                 <span class="text-dark text-xs">Mode Arsip ZIP</span>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top-0 px-4 pb-4">
                    <button type="button" class="btn btn-light text-gray-600 font-weight-bold rounded-pill px-4" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary font-weight-bold shadow-sm rounded-pill px-4">
                        <i class="fas fa-upload mr-1"></i> Mulai Import
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function setImportModalMode(mode) {
        var isZip = mode === 'zip';

        $('.import-mode-btn').each(function() {
            var active = $(this).data('mode') === mode;
            $(this)
                .toggleClass('btn-primary text-white', active)
                .toggleClass('btn-light text-dark', !active);
        });

        if (isZip) {
            $('#importModalIcon').attr('class', 'fas fa-file-archive mr-2');
            $('#importModalTitleText').text('Import Soal Arsip ZIP');
            $('#importModeInfo').css('border-left', '4px solid #f6c23e');
            $('#importModeInfoIcon').attr('class', 'fas fa-file-archive text-lg mr-3 mt-1 text-warning');
            $('#importModeInfoText').html(
                'Upload file <strong>.zip</strong> berisi file soal (<strong>.docx</strong>, <strong>.xlsx</strong>, <strong>.xls</strong>, <strong>.csv</strong>) beserta gambarnya. ' +
                'Semua bentuk soal (<strong>PG, PG Kompleks, Benar/Salah, Isian, Menjodohkan, Esai</strong>) akan terdeteksi otomatis.'
            );
            $('#importFileLabel').html('Upload File Arsip (.zip) <span class="text-danger">*</span>');
            $('#customFile').attr('accept', '.zip');
            $('#dropZoneIcon').attr('class', 'fas fa-file-archive text-warning fa-lg');
            $('#importFormatHint').text('Format yang didukung: Arsip ZIP (.zip) berisi file Word/Excel soal & gambar — Maks 50MB');
        } else {
            $('#importModalIcon').attr('class', 'fas fa-file-import mr-2');
            $('#importModalTitleText').text('Import Soal Massal');
            $('#importModeInfo').css('border-left', '4px solid #4e73df');
            $('#importModeInfoIcon').attr('class', 'fas fa-info-circle text-lg mr-3 mt-1 text-primary');
            $('#importModeInfoText').html(
                'Sistem mendukung format <strong>.xlsx / .xls / .csv</strong> (Excel), <strong>.docx</strong> (Word), maupun arsip <strong>.zip</strong> berisi file soal &amp; gambar.'
            );
            $('#importFileLabel').html('Upload File (.xlsx / .docx / .zip) <span class="text-danger">*</span>');
            $('#customFile').attr('accept', '.xlsx, .xls, .csv, .docx, .zip');
            $('#dropZoneIcon').attr('class', 'fas fa-cloud-upload-alt text-primary fa-lg');
            $('#importFormatHint').text('Format yang didukung: Excel (.xlsx/.xls/.csv), Word (.docx), atau Arsip ZIP (.zip) — Maks 50MB');
        }
    }

    // Custom Dropzone File Display Interaction
    $(document).ready(function() {
        updateTemplateLink();

        $('#importModal').on('show.bs.modal', function(event) {
            var trigger = $(event.relatedTarget);
            var mode = (trigger && trigger.data('import-mode')) ? trigger.data('import-mode') : 'all';
            setImportModalMode(mode);
            $('#customFile').val('');
            $("#fileNameDisplay").html('Klik atau Drop File di Sini').removeClass('text-success').addClass('text-dark');
            $("#dropZone").css("border-color", "#cbd5e1").css("background-color", "#ffffff");
        });

        $('.import-mode-btn').on('click', function() {
            setImportModalMode($(this).data('mode'));
        });

        $('#selectZipModeCard').on('click', function() {
            setImportModalMode('zip');
        });

        $("#customFile").on("change", function() {
            var fileName = $(this).val().split("\\").pop();
            if(fileName) {
                $("#fileNameDisplay").html('<i class="fas fa-check-circle text-success mr-1"></i> ' + fileName).removeClass('text-dark').addClass('text-success');
                $("#dropZone").css("border-color", "#28a745").css("background-color", "#f0fdf4");
            } else {
                $("#fileNameDisplay").html('Klik atau Drop File di Sini').removeClass('text-success').addClass('text-dark');
                $("#dropZone").css("border-color", "#cbd5e1").css("background-color", "#ffffff");
            }
        });

        // Drag and Drop Visual Feedback
        $("#customFile").on("dragenter", function() {
            $("#dropZone").css("background-color", "#f8f9fc").css("border-color", "#4e73df");
        });
        $("#customFile").on("dragleave drop", function() {
            if(!$(this).val()) {
                $("#dropZone").css("background-color", "#ffffff").css("border-color", "#cbd5e1");
            }
        });
    });

    // Dynamic Template Link Update (For Excel Template, attaches subject ID)
    function updateTemplateLink() {
        var subjectId = document.getElementById('importSubjectId').value;
        var btn = document.getElementById('downloadTemplateBtn');
        var baseUrl = "{{ route($baseRoute . '.template') }}";
        
        if(subjectId) {
            btn.href = baseUrl + "?subject_id=" + subjectId;
        } else {
            btn.href = baseUrl;
        }
    }
</script>
@endpush
