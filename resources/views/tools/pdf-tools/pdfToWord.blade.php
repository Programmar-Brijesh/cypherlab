@extends('layouts.app')

@section('title', 'Free Online PDF to Word Converter – Convert PDF to DOCX | CypherLab')
@section('meta_description', 'Convert PDF files to editable Word (DOCX) documents online. Fast, layout-preserved, secure & free tool by CypherLab.')
@section('canonical', route('pdf.to-word'))

@push('schema')
{!! \App\Services\SeoService::generateSoftwareSchema('Free Online PDF to Word Converter (PDF Werkstatt)', 'Convert PDF documents to editable DOCX Word files with layout formatting preserved.', route('pdf.to-word')) !!}
{!! \App\Services\SeoService::generateBreadcrumbSchema([
    'Home' => route('home'),
    'PDF Tools' => route('pdf.tools'),
    'PDF to Word' => route('pdf.to-word'),
]) !!}
@endpush

@section('content')
<style>
    /* Same cyber theme as other tools */
    .compress-page {
        background: var(--bg-deep);
        padding: 2rem 0;
    }

    .tool-box {
        background: var(--glass-bg);
        backdrop-filter: blur(10px);
        border-radius: 28px;
        padding: 2rem;
        border: 1px solid rgba(0, 212, 255, 0.15);
    }

    .section-title-wrapper {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 1.5rem;
    }

    .section-icon {
        font-size: 1.4rem;
        color: var(--neon-blue);
    }

    .section-title {
        font-size: 1.5rem;
        font-weight: 700;
        background: linear-gradient(135deg, #fff, var(--neon-blue));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .upload-zone {
        border: 2px dashed rgba(0, 212, 255, 0.4);
        border-radius: 24px;
        padding: 2rem;
        text-align: center;
        cursor: pointer;
        background: rgba(10, 14, 26, 0.5);
        margin-bottom: 1.5rem;
        transition: 0.2s;
    }

    .upload-zone.dragover {
        border-color: var(--neon-blue);
        background: rgba(0, 212, 255, 0.05);
    }

    .upload-icon {
        font-size: 3rem;
        color: var(--neon-blue);
        margin-bottom: 1rem;
    }

    .file-info-card {
        background: rgba(10, 14, 26, 0.4);
        border-radius: 20px;
        padding: 1rem;
        margin-bottom: 1.5rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .compression-options {
        margin: 1.5rem 0;
    }

    .option-group {
        margin-bottom: 1.5rem;
    }

    .preset-buttons {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        margin-top: 0.5rem;
    }

    .preset-btn {
        background: rgba(0, 212, 255, 0.1);
        border: 1px solid rgba(0, 212, 255, 0.3);
        padding: 0.5rem 1.2rem;
        border-radius: 40px;
        cursor: pointer;
        transition: 0.2s;
    }

    .preset-btn.active {
        background: linear-gradient(135deg, #00d4ff, #2affdf);
        color: #0a0e1a;
        border-color: transparent;
    }

    .quality-slider {
        width: 100%;
        margin-top: 0.5rem;
        accent-color: var(--neon-blue);
    }

    .btn-primary {
        background: linear-gradient(135deg, #00d4ff, #2affdf);
        color: #0a0e1a;
        border: none;
        padding: 0.8rem 1.8rem;
        border-radius: 50px;
        font-weight: 700;
        cursor: pointer;
        transition: 0.2s;
    }

    .btn-primary:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    .btn-secondary {
        background: transparent;
        border: 1px solid var(--neon-blue);
        color: var(--neon-blue);
        padding: 0.5rem 1rem;
        border-radius: 40px;
        cursor: pointer;
        transition: 0.2s;
    }

    .progress-bar {
        width: 100%;
        height: 4px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: 4px;
        overflow: hidden;
        margin: 1rem 0;
    }

    .progress-fill {
        width: 0%;
        height: 100%;
        background: linear-gradient(90deg, var(--neon-blue), var(--neon-cyan));
        transition: width 0.3s;
    }

    .result-box {
        margin-top: 1.5rem;
        background: rgba(10, 14, 26, 0.4);
        border-radius: 20px;
        padding: 1.2rem;
    }

    .size-comparison {
        display: flex;
        justify-content: space-around;
        flex-wrap: wrap;
        gap: 1rem;
        margin: 1rem 0;
    }

    .size-card {
        text-align: center;
        padding: 1rem;
        background: rgba(0, 0, 0, 0.3);
        border-radius: 16px;
        flex: 1;
    }

    .preview-image {
        max-width: 100%;
        max-height: 200px;
        border-radius: 12px;
        margin-top: 0.5rem;
    }

    .rename-input {
        background: rgba(10, 14, 26, 0.9);
        border: 1px solid var(--neon-blue);
        border-radius: 12px;
        padding: 0.5rem;
        color: white;
        width: 250px;
    }

    .toast {
        position: fixed;
        bottom: 2rem;
        right: 2rem;
        background: #0a0e1a;
        border-left: 4px solid var(--neon-blue);
        padding: 0.8rem 1.2rem;
        border-radius: 12px;
        z-index: 1000;
        animation: slideIn 0.3s;
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateX(30px);
        }

        to {
            opacity: 1;
            transform: translateX(0);
        }
    }

    @media (max-width: 768px) {
        .tool-box {
            padding: 1.2rem;
        }

        .rename-input {
            width: 100%;
        }
    }
</style>

<div class="compress-page">
    <div class="container">
        <div class="tool-box">
            <div class="section-title-wrapper">
                <span class="section-icon">📄➡️📝</span>
                <h1 class="section-title">Free Online PDF to Word Converter</h1>
            </div>

            <div id="uploadZone" class="upload-zone">
                <i class="fas fa-cloud-upload-alt upload-icon"></i>
                <p class="upload-text">Drop PDF here or click to select</p>
                <p class="upload-hint">Single PDF, max 20MB</p>
                <input type="file" id="fileInput" accept=".pdf" style="display:none">
            </div>

            <div id="fileInfo" style="display: none;">
                <div class="file-info-card">
                    <span><i class="fas fa-file-pdf"></i> <span id="fileName"></span></span>
                    <span><i class="fas fa-file-alt"></i> <span id="filePages"></span> pages</span>
                    <span><i class="fas fa-weight-hanging"></i> <span id="fileSize"></span></span>
                </div>
            </div>

            <div id="conversionOptions" style="display: none;">
                <div class="compression-options">
                    <div class="option-group">
                        <label class="upload-text">Conversion Settings</label>
                        <p style="font-size:0.75rem; color:var(--text-muted);">We'll extract text and formatting where possible. For scanned PDFs, OCR may be limited.</p>
                    </div>
                </div>

                <div class="text-center">
                    <button id="convertBtn" class="btn-primary" disabled>
                        <i class="fas fa-exchange-alt"></i> Convert to Word
                    </button>
                </div>
            </div>

            <div id="progressContainer" style="display: none;">
                <div class="progress-bar">
                    <div class="progress-fill" id="progressFill"></div>
                </div>
                <p id="progressText" style="font-size:0.75rem;">Processing...</p>
            </div>

            <div id="resultPanel" style="display: none;">
                <div class="result-box">
                    <h4>Conversion Complete</h4>
                    <div class="size-comparison">
                        <div class="size-card">
                            <i class="fas fa-file-pdf"></i> PDF (original)<br>
                            <strong id="originalSizeDisplay"></strong>
                        </div>
                        <div class="size-card">
                            <i class="fas fa-file-word"></i> DOCX (new)<br>
                            <strong id="wordSizeDisplay"></strong>
                        </div>
                        <div class="size-card">
                            <i class="fas fa-check-circle"></i> Status<br>
                            <strong id="statusDisplay">Ready</strong>
                        </div>
                    </div>
                    <div class="text-center" style="margin-top: 1rem;">
                        <input type="text" id="renameInput" class="rename-input" value="converted.docx" placeholder="Filename">
                        <button id="downloadBtn" class="btn-primary" style="margin-left: 0.5rem;">
                            <i class="fas fa-download"></i> Download DOCX
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- TECHNICAL GUIDE & DOCUMENTATION -->
        <section class="mt-4 pt-2" aria-label="PDF to Word Converter Technical Guide">
            <div class="tool-box mb-4">
                <h2 class="h4 fw-bold text-white mb-3">How the Online PDF to Word (DOCX) Converter Works</h2>
                <p class="text-white-50" style="font-size:0.93rem; line-height:1.7;">
                    CypherLab's PDF to Word Converter transforms text-based PDF documents into editable Microsoft Word (<code>.docx</code>) files. On the server, it parses embedded text streams per page using <strong>Smalot PdfParser</strong> and packages clean OpenXML paragraphs into a standard <code>.docx</code> archive via PHP's <strong>ZipArchive</strong>.
                </p>

                <div class="row g-4 mt-2">
                    <div class="col-md-6">
                        <h3 class="h6 fw-bold text-info mb-2"><i class="fas fa-list-ol me-2"></i>How to Convert PDF to DOCX</h3>
                        <ol class="text-white-50" style="font-size:0.88rem; line-height:1.65; padding-left:1.2rem;">
                            <li class="mb-1">Drop a PDF document (up to <strong>20 MB</strong>) into the upload zone.</li>
                            <li class="mb-1">Click <strong>Convert to Word</strong> to extract text paragraphs into an editable <code>.docx</code> structure.</li>
                            <li>Review the generated file size, customize the filename if needed, and click <strong>Download DOCX</strong>.</li>
                        </ol>
                    </div>
                    <div class="col-md-6">
                        <h3 class="h6 fw-bold text-info mb-2"><i class="fas fa-microchip me-2"></i>Technical Specifications</h3>
                        <ul class="list-unstyled text-white-50" style="font-size:0.88rem; line-height:1.65;">
                            <li class="mb-1"><strong>Accepted Input:</strong> Standard text-based PDF (<code>.pdf</code>), max <strong>20 MB</strong></li>
                            <li class="mb-1"><strong>Output Format:</strong> Editable OpenXML Word document (<code>.docx</code>)</li>
                            <li class="mb-1"><strong>Extraction Engine:</strong> Server-side <code>Smalot\PdfParser</code> + <code>ZipArchive</code></li>
                            <li><strong>Transport Security:</strong> HTTPS-encrypted upload and download</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="tool-box h-100">
                        <h3 class="h6 fw-bold text-white mb-2"><i class="fas fa-exclamation-triangle me-2 text-warning"></i>Scanned PDFs &amp; Troubleshooting</h3>
                        <ul class="text-white-50" style="font-size:0.87rem; line-height:1.65; padding-left:1.1rem; margin-bottom:0;">
                            <li class="mb-2"><strong>Blank or minimal text in DOCX:</strong> If your PDF is a scanned image without selectable text, standard text parsing cannot read pixels. Use our <a href="{{ route('pdf.ocr') }}" class="text-info">PDF OCR Reader</a> to extract text from scanned pages.</li>
                            <li><strong>File exceeds 20 MB:</strong> Shrink it first with <a href="{{ route('pdf.compress') }}" class="text-info">PDF Compressor</a> or extract specific pages using <a href="{{ route('pdf.split') }}" class="text-info">PDF Splitter</a>.</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="tool-box h-100">
                        <h3 class="h6 fw-bold text-white mb-2"><i class="fas fa-question-circle me-2 text-info"></i>Frequently Asked Questions</h3>
                        <div class="mb-2">
                            <h4 class="h6 text-white mb-1">Can I edit the downloaded DOCX in Microsoft Word or Google Docs?</h4>
                            <p class="text-white-50" style="font-size:0.86rem; margin:0;">Yes. The output is a standard OpenXML <code>.docx</code> file compatible with Microsoft Word, LibreOffice Writer, and Google Docs.</p>
                        </div>
                        <div>
                            <h4 class="h6 text-white mb-1">Need to convert Word back to PDF?</h4>
                            <p class="text-white-50" style="font-size:0.86rem; margin:0;">Use our <a href="{{ route('word.to-pdf') }}" class="text-info">Word to PDF Converter</a> to turn <code>.doc</code> or <code>.docx</code> files back into PDFs.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex gap-2 flex-wrap align-items-center">
                <span class="text-white-50" style="font-size:0.8rem; font-weight:600; text-transform:uppercase;">Related PDF Tools:</span>
                <a href="{{ route('word.to-pdf') }}" class="btn btn-sm btn-outline-secondary text-white-50">Word to PDF Converter</a>
                <a href="{{ route('pdf.ocr') }}" class="btn btn-sm btn-outline-secondary text-white-50">PDF OCR Reader</a>
                <a href="{{ route('pdf.tools') }}" class="btn btn-sm btn-outline-secondary text-white-50">PDF Tools Hub</a>
            </div>
        </section>
    </div>
</div>

<script>
    let uploadedFile = null; // { id, name, size, pages, gsAvailable (optional) }
    let convertInProgress = false;
    let sessionId = null;

    const uploadZone = document.getElementById('uploadZone');
    const fileInput = document.getElementById('fileInput');
    const fileInfoDiv = document.getElementById('fileInfo');
    const fileNameSpan = document.getElementById('fileName');
    const filePagesSpan = document.getElementById('filePages');
    const fileSizeSpan = document.getElementById('fileSize');
    const conversionOptionsDiv = document.getElementById('conversionOptions');
    const convertBtn = document.getElementById('convertBtn');
    const progressContainer = document.getElementById('progressContainer');
    const progressFill = document.getElementById('progressFill');
    const progressText = document.getElementById('progressText');
    const resultPanel = document.getElementById('resultPanel');
    const originalSizeDisplay = document.getElementById('originalSizeDisplay');
    const wordSizeDisplay = document.getElementById('wordSizeDisplay');
    const statusDisplay = document.getElementById('statusDisplay');
    const renameInput = document.getElementById('renameInput');
    const downloadBtn = document.getElementById('downloadBtn');

    function showToast(msg, isError = false) {
        const toast = document.createElement('div');
        toast.className = 'toast';
        if (isError) toast.style.borderLeftColor = '#ff2e9e';
        toast.innerText = msg;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }

    function formatBytes(bytes) {
        if (!bytes) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    async function uploadFile(file) {
        if (file.type !== 'application/pdf') {
            showToast('Please select a PDF file', true);
            return false;
        }
        if (file.size > 20 * 1024 * 1024) {
            showToast('File exceeds 20MB limit', true);
            return false;
        }

        const formData = new FormData();
        formData.append('file', file);

        try {
            const res = await fetch('{{ route("pdf.toword.upload") }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.error);

            uploadedFile = {
                id: data.id,
                name: data.name,
                size: data.size,
                pages: data.pages,
            };
            fileNameSpan.innerText = data.name;
            filePagesSpan.innerText = data.pages;
            fileSizeSpan.innerText = formatBytes(data.size);
            fileInfoDiv.style.display = 'block';
            conversionOptionsDiv.style.display = 'block';
            convertBtn.disabled = false;
            // reset previous result
            resultPanel.style.display = 'none';
            sessionId = null;
            return true;
        } catch (err) {
            showToast('Upload failed: ' + err.message, true);
            return false;
        }
    }

    convertBtn.addEventListener('click', async () => {
        if (!uploadedFile || convertInProgress) return;
        convertInProgress = true;
        convertBtn.disabled = true;
        progressContainer.style.display = 'block';
        progressFill.style.width = '20%';
        progressText.innerText = 'Starting conversion...';

        const payload = {
            id: uploadedFile.id
        };

        try {
            progressFill.style.width = '60%';
            progressText.innerText = 'Converting PDF to Word...';
            const res = await fetch('{{ route("pdf.toword.process") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.error);

            sessionId = data.sessionId;
            originalSizeDisplay.innerText = formatBytes(data.originalSize);
            wordSizeDisplay.innerText = formatBytes(data.wordSize);
            statusDisplay.innerText = 'Conversion successful';
            resultPanel.style.display = 'block';
            progressFill.style.width = '100%';
            progressText.innerText = 'Conversion complete!';
            showToast('PDF converted to Word successfully!');
        } catch (err) {
            showToast('Conversion failed: ' + err.message, true);
            resultPanel.style.display = 'none';
        } finally {
            setTimeout(() => {
                progressContainer.style.display = 'none';
                progressFill.style.width = '0%';
                convertInProgress = false;
                convertBtn.disabled = false;
            }, 1000);
        }
    });

    downloadBtn.addEventListener('click', async () => {
        if (!sessionId) return;
        let newName = renameInput.value.trim();
        if (!newName) newName = 'converted.docx';
        if (!newName.endsWith('.docx')) newName += '.docx';

        try {
            const formData = new FormData();
            formData.append('sessionId', sessionId);
            formData.append('rename', newName);
            const res = await fetch('{{ route("pdf.toword.download") }}', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });
            if (!res.ok) throw new Error('Download failed');
            const blob = await res.blob();
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = newName;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
            showToast(`Downloaded ${newName}`);
        } catch (err) {
            showToast('Download failed: ' + err.message, true);
        }
    });

    // Upload events
    uploadZone.addEventListener('click', () => fileInput.click());
    uploadZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        uploadZone.classList.add('dragover');
    });
    uploadZone.addEventListener('dragleave', () => uploadZone.classList.remove('dragover'));
    uploadZone.addEventListener('drop', (e) => {
        e.preventDefault();
        uploadZone.classList.remove('dragover');
        const files = Array.from(e.dataTransfer.files);
        if (files.length) uploadFile(files[0]);
    });
    fileInput.addEventListener('change', () => {
        if (fileInput.files.length) {
            uploadFile(fileInput.files[0]);
            fileInput.value = '';
        }
    });
</script>
@endsection