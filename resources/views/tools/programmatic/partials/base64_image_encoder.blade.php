<style>
    .b64img-dropzone {
        border: 2px dashed rgba(0, 212, 255, 0.35);
        border-radius: 16px;
        padding: 2.5rem 1.5rem;
        text-align: center;
        background: rgba(8, 12, 24, 0.6);
        cursor: pointer;
        transition: all 0.25s ease;
        position: relative;
    }
    .b64img-dropzone:hover, .b64img-dropzone.dragover {
        border-color: var(--neon-accent);
        background: rgba(0, 212, 255, 0.06);
        transform: scale(1.01);
    }
    .b64img-grid {
        display: grid;
        grid-template-columns: 320px 1fr;
        gap: 1.5rem;
        margin-top: 1.5rem;
    }
    .b64img-preview-box {
        background: rgba(8, 12, 24, 0.9);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 14px;
        padding: 1rem;
        text-align: center;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 280px;
    }
    .b64img-preview-img {
        max-width: 100%;
        max-height: 200px;
        border-radius: 8px;
        object-fit: contain;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
    }
    .b64img-meta {
        margin-top: 0.75rem;
        font-size: 0.75rem;
        color: var(--text-muted);
        font-family: 'Fira Code', monospace;
    }
    .b64img-tabs {
        display: flex;
        gap: 8px;
        margin-bottom: 0.75rem;
        flex-wrap: wrap;
    }
    .b64img-tab-btn {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        color: var(--text-muted);
        padding: 0.4rem 0.85rem;
        border-radius: 8px;
        font-size: 0.8rem;
        font-family: 'Fira Code', monospace;
        cursor: pointer;
        transition: all 0.2s;
    }
    .b64img-tab-btn.active {
        background: rgba(0, 212, 255, 0.15);
        border-color: var(--neon-accent);
        color: var(--neon-accent);
        font-weight: 700;
    }
    .b64img-output-area {
        width: 100%;
        height: 250px;
        background: rgba(8, 12, 24, 0.95);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 12px;
        padding: 1rem;
        color: var(--neon-cyan);
        font-family: 'Fira Code', monospace;
        font-size: 0.82rem;
        line-height: 1.5;
        resize: vertical;
        word-break: break-all;
    }
    .b64img-actions {
        display: flex;
        gap: 10px;
        margin-top: 1rem;
        flex-wrap: wrap;
    }
    @media (max-width: 850px) {
        .b64img-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="prog-glass-card">
    <!-- FILE UPLOAD DROPZONE -->
    <div class="b64img-dropzone" id="imgDropzone" onclick="document.getElementById('imgFileInput').click()">
        <input type="file" id="imgFileInput" accept="image/*" style="display:none;" onchange="handleFileSelect(this.files[0])">
        <i class="fas fa-cloud-arrow-up" style="font-size: 2.5rem; color: var(--neon-accent); margin-bottom: 0.75rem;"></i>
        <h3 style="color:#ffffff; font-size:1.15rem; font-weight:700; margin-bottom:0.35rem;">Drag & Drop Image Here, or Browse</h3>
        <p style="color:var(--text-muted); font-size:0.85rem; margin-bottom:0.75rem;">Supports PNG, JPEG, WebP, SVG, GIF, BMP, ICO (Up to 10MB)</p>
        <button type="button" class="btn btn-sm btn-outline-info" style="font-family:'Fira Code'; font-size:0.75rem;" onclick="event.stopPropagation(); loadSampleImage();">
            <i class="fas fa-wand-magic-sparkles me-1"></i> Load Sample SVG Logo
        </button>
    </div>

    <!-- WORKSPACE PREVIEW & OUTPUT -->
    <div class="b64img-grid" id="imgWorkspace" style="display:none;">
        
        <!-- PREVIEW & META -->
        <div class="b64img-preview-box">
            <img id="previewImg" class="b64img-preview-img" alt="Preview">
            <div class="b64img-meta" id="imgMetaInfo">PNG &bull; 0 KB &bull; 0×0</div>
            <button type="button" class="btn btn-sm btn-outline-danger mt-3" style="font-size:0.75rem; font-family:'Fira Code';" onclick="resetImageEncoder()">
                <i class="fas fa-trash me-1"></i> Clear
            </button>
        </div>

        <!-- SNIPPET TABS & OUTPUT -->
        <div>
            <div class="b64img-tabs">
                <button type="button" class="b64img-tab-btn active" onclick="switchSnippet('datauri', this)">Data URI</button>
                <button type="button" class="b64img-tab-btn" onclick="switchSnippet('raw', this)">Raw Base64</button>
                <button type="button" class="b64img-tab-btn" onclick="switchSnippet('html', this)">HTML &lt;img&gt;</button>
                <button type="button" class="b64img-tab-btn" onclick="switchSnippet('css', this)">CSS background</button>
            </div>

            <textarea id="imgOutputBox" class="b64img-output-area" readonly></textarea>

            <div class="b64img-actions">
                <button type="button" class="b64-btn-primary" onclick="copyCurrentSnippet()">
                    <i class="fas fa-copy"></i> Copy Snippet
                </button>
                <button type="button" class="b64-btn-glass" onclick="downloadSnippet()">
                    <i class="fas fa-download"></i> Download .txt
                </button>
            </div>
        </div>

    </div>
</div>

<script>
    let rawBase64 = '';
    let dataUri = '';
    let currentMode = 'datauri';
    let currentFileName = 'image';

    const dropzone = document.getElementById('imgDropzone');
    if (dropzone) {
        ['dragenter', 'dragover'].forEach(eventName => {
            dropzone.addEventListener(eventName, (e) => { e.preventDefault(); dropzone.classList.add('dragover'); }, false);
        });
        ['dragleave', 'drop'].forEach(eventName => {
            dropzone.addEventListener(eventName, (e) => { e.preventDefault(); dropzone.classList.remove('dragover'); }, false);
        });
        dropzone.addEventListener('drop', (e) => {
            const files = e.dataTransfer.files;
            if (files.length > 0) handleFileSelect(files[0]);
        }, false);
    }

    function handleFileSelect(file) {
        if (!file || !file.type.startsWith('image/')) {
            alert('Please select a valid image file.');
            return;
        }
        currentFileName = file.name.split('.')[0] || 'image';
        const reader = new FileReader();
        reader.onload = function(e) {
            dataUri = e.target.result;
            rawBase64 = dataUri.split(',')[1] || '';

            const img = new Image();
            img.onload = function() {
                document.getElementById('previewImg').src = dataUri;
                const sizeKb = (file.size / 1024).toFixed(1);
                document.getElementById('imgMetaInfo').textContent = `${file.type.toUpperCase()} • ${sizeKb} KB • ${img.width}×${img.height}px`;
                document.getElementById('imgWorkspace').style.display = 'grid';
                updateSnippetOutput();
                showGlobalToast('Image converted to Base64!');
            };
            img.src = dataUri;
        };
        reader.readAsDataURL(file);
    }

    function loadSampleImage() {
        const sampleSvg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 240 80" width="240" height="80">
            <rect width="240" height="80" rx="12" fill="#070913"/>
            <circle cx="45" cy="40" r="22" fill="#00d4ff" opacity="0.2"/>
            <polygon points="45,26 58,48 32,48" fill="#00d4ff"/>
            <text x="82" y="46" fill="#ffffff" font-family="monospace" font-size="20" font-weight="bold">CypherLab</text>
        </svg>`;
        dataUri = 'data:image/svg+xml;base64,' + btoa(sampleSvg);
        rawBase64 = btoa(sampleSvg);
        currentFileName = 'cypherlab-sample-badge';
        document.getElementById('previewImg').src = dataUri;
        document.getElementById('imgMetaInfo').textContent = 'IMAGE/SVG+XML • 0.5 KB • 240×80px';
        document.getElementById('imgWorkspace').style.display = 'grid';
        updateSnippetOutput();
        showGlobalToast('Sample badge loaded!');
    }

    function switchSnippet(mode, btn) {
        currentMode = mode;
        document.querySelectorAll('.b64img-tab-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        updateSnippetOutput();
    }

    function updateSnippetOutput() {
        const outputBox = document.getElementById('imgOutputBox');
        if (currentMode === 'datauri') {
            outputBox.value = dataUri;
        } else if (currentMode === 'raw') {
            outputBox.value = rawBase64;
        } else if (currentMode === 'html') {
            outputBox.value = `<img src="${dataUri}" alt="${currentFileName}" />`;
        } else if (currentMode === 'css') {
            outputBox.value = `background-image: url("${dataUri}");`;
        }
    }

    function copyCurrentSnippet() {
        const val = document.getElementById('imgOutputBox').value;
        if (!val) return;
        navigator.clipboard.writeText(val).then(() => showGlobalToast('Snippet copied to clipboard!'));
    }

    function downloadSnippet() {
        const val = document.getElementById('imgOutputBox').value;
        if (!val) return;
        const blob = new Blob([val], { type: 'text/plain;charset=utf-8' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `${currentFileName}-base64.txt`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        showGlobalToast('.txt file downloaded!');
    }

    function resetImageEncoder() {
        document.getElementById('imgFileInput').value = '';
        document.getElementById('imgWorkspace').style.display = 'none';
        rawBase64 = '';
        dataUri = '';
        showGlobalToast('Image cleared');
    }
</script>
