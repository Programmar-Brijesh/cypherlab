<div class="b64-studio-grid">
    <!-- LEFT PANEL: INPUT -->
    <div class="b64-glass-card">
        <div class="b64-card-head">
            <div class="b64-head-left">
                <div class="b64-card-icon"><i class="fas fa-link"></i></div>
                <h3 class="b64-card-title">Input Payload</h3>
            </div>
            <div style="display:flex; gap:6px;">
                <button type="button" class="b64-btn-glass" style="padding:0.35rem 0.75rem; font-size:0.75rem;" onclick="loadUrlSafeSample()">Sample</button>
                <button type="button" class="b64-btn-glass" style="padding:0.35rem 0.75rem; font-size:0.75rem;" onclick="clearUrlSafeInput()">Clear</button>
            </div>
        </div>

        <textarea id="urlSafeInput" class="b64-editor-textarea" placeholder="Enter text or paste a standard Base64 / base64url string..."></textarea>
        
        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:10px;">
            <label style="font-size:0.78rem; color:var(--text-muted); cursor:pointer;">
                <input type="checkbox" id="stripPaddingCheck" checked onchange="handleUrlSafeTransform()"> Strip '=' padding (RFC 4648 §5)
            </label>
            <span style="font-size:0.75rem; color:var(--text-muted); font-family:'Fira Code';" id="urlSafeCharCount">0 chars</span>
        </div>
    </div>

    <!-- RIGHT PANEL: RESULT -->
    <div class="b64-glass-card">
        <div class="b64-card-head">
            <div class="b64-head-left">
                <div class="b64-card-icon"><i class="fas fa-shield-alt"></i></div>
                <h3 class="b64-card-title">Transformed URL-Safe Output</h3>
            </div>
            <span id="urlSafeStatusBadge" class="status-badge-pill badge-valid">
                <i class="fas fa-info-circle me-1"></i> READY
            </span>
        </div>

        <pre id="urlSafeOutput" class="b64-output-viewer"><span style="color:var(--text-muted);">URL-safe encoded or decoded data will appear here...</span></pre>
    </div>
</div>

<div class="b64-action-bar">
    <button type="button" class="b64-btn-primary" onclick="encodeToUrlSafe()">
        <i class="fas fa-lock"></i> Encode to Base64URL
    </button>
    <button type="button" class="b64-btn-primary" onclick="decodeFromUrlSafe()" style="background: linear-gradient(135deg, #a855f7 0%, #00d4ff 100%);">
        <i class="fas fa-unlock-alt"></i> Decode Base64URL
    </button>
    <button type="button" class="b64-btn-glass" onclick="standardToUrlSafe()">
        <i class="fas fa-arrows-rotate"></i> Standard &rarr; URL-Safe
    </button>
    <button type="button" class="b64-btn-glass" onclick="urlSafeToStandard()">
        <i class="fas fa-arrows-rotate"></i> URL-Safe &rarr; Standard
    </button>
    <button type="button" class="b64-btn-glass" onclick="copyUrlSafeOutput()">
        <i class="fas fa-copy"></i> Copy
    </button>
</div>

<script>
    const urlSafeInput = document.getElementById('urlSafeInput');
    const urlSafeOutput = document.getElementById('urlSafeOutput');
    const urlSafeStatusBadge = document.getElementById('urlSafeStatusBadge');
    const urlSafeCharCount = document.getElementById('urlSafeCharCount');
    const stripPaddingCheck = document.getElementById('stripPaddingCheck');

    if (urlSafeInput) {
        urlSafeInput.addEventListener('input', () => {
            urlSafeCharCount.textContent = `${urlSafeInput.value.length} chars`;
        });
    }

    function setUrlSafeStatus(text, valid = true) {
        urlSafeStatusBadge.innerHTML = `<i class="fas fa-${valid ? 'check-circle' : 'exclamation-circle'} me-1"></i> ${text}`;
        urlSafeStatusBadge.className = `status-badge-pill ${valid ? 'badge-valid' : 'badge-invalid'}`;
    }

    function encodeToUrlSafe() {
        const raw = urlSafeInput.value;
        if (!raw) {
            setUrlSafeStatus('EMPTY INPUT', false);
            return;
        }
        try {
            const utf8Bytes = new TextEncoder().encode(raw);
            let binary = '';
            for (let i = 0; i < utf8Bytes.length; i++) {
                binary += String.fromCharCode(utf8Bytes[i]);
            }
            let b64 = btoa(binary);
            let b64url = b64.replace(/\+/g, '-').replace(/\//g, '_');
            if (stripPaddingCheck.checked) {
                b64url = b64url.replace(/=+$/, '');
            }
            urlSafeOutput.textContent = b64url;
            setUrlSafeStatus('BASE64URL ENCODED', true);
            showGlobalToast('Encoded to RFC 4648 URL-safe Base64!');
        } catch (e) {
            setUrlSafeStatus('ERROR', false);
            urlSafeOutput.textContent = e.message;
        }
    }

    function decodeFromUrlSafe() {
        let raw = (urlSafeInput.value || '').trim();
        if (!raw) {
            setUrlSafeStatus('EMPTY INPUT', false);
            return;
        }
        try {
            // Replace URL-safe chars with standard chars
            let b64 = raw.replace(/-/g, '+').replace(/_/g, '/');
            // Re-pad if needed
            while (b64.length % 4 !== 0) {
                b64 += '=';
            }
            const binary = atob(b64);
            const bytes = new Uint8Array(binary.length);
            for (let i = 0; i < binary.length; i++) {
                bytes[i] = binary.charCodeAt(i);
            }
            const decoded = new TextDecoder('utf-8').decode(bytes);
            urlSafeOutput.textContent = decoded;
            setUrlSafeStatus('DECODED', true);
            showGlobalToast('Base64URL decoded successfully!');
        } catch (e) {
            setUrlSafeStatus('DECODE ERROR', false);
            urlSafeOutput.innerHTML = `<span style="color:#fca5a5;">Invalid Base64URL string: ${e.message}</span>`;
        }
    }

    function standardToUrlSafe() {
        const raw = (urlSafeInput.value || '').trim();
        if (!raw) return setUrlSafeStatus('EMPTY INPUT', false);
        let converted = raw.replace(/\+/g, '-').replace(/\//g, '_');
        if (stripPaddingCheck.checked) {
            converted = converted.replace(/=+$/, '');
        }
        urlSafeOutput.textContent = converted;
        setUrlSafeStatus('CONVERTED TO URL-SAFE', true);
        showGlobalToast('Converted standard + / to URL-safe - _ !');
    }

    function urlSafeToStandard() {
        const raw = (urlSafeInput.value || '').trim();
        if (!raw) return setUrlSafeStatus('EMPTY INPUT', false);
        let converted = raw.replace(/-/g, '+').replace(/_/g, '/');
        while (converted.length % 4 !== 0) {
            converted += '=';
        }
        urlSafeOutput.textContent = converted;
        setUrlSafeStatus('CONVERTED TO STANDARD', true);
        showGlobalToast('Converted to standard Base64 with padding!');
    }

    function loadUrlSafeSample() {
        // Sample standard base64 that has + and /
        urlSafeInput.value = "eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9+payload/data==";
        urlSafeCharCount.textContent = `${urlSafeInput.value.length} chars`;
        standardToUrlSafe();
    }

    function clearUrlSafeInput() {
        urlSafeInput.value = '';
        urlSafeOutput.innerHTML = '<span style="color:var(--text-muted);">URL-safe encoded or decoded data will appear here...</span>';
        urlSafeCharCount.textContent = '0 chars';
        setUrlSafeStatus('READY', true);
    }

    function copyUrlSafeOutput() {
        const text = urlSafeOutput.textContent;
        if (!text || text.includes('will appear here')) return;
        navigator.clipboard.writeText(text).then(() => showGlobalToast('Copied to clipboard!'));
    }
</script>
