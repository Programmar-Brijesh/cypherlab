<div class="b64-studio-grid">
    <!-- LEFT PANEL: INPUT -->
    <div class="b64-glass-card">
        <div class="b64-card-head">
            <div class="b64-head-left">
                <div class="b64-card-icon"><i class="fas fa-file-code"></i></div>
                <h3 class="b64-card-title">Input Content</h3>
            </div>
            <div style="display:flex; gap:6px;">
                <button type="button" class="b64-btn-glass" style="padding:0.35rem 0.75rem; font-size:0.75rem;" onclick="loadUnicodeSample()">Sample</button>
                <button type="button" class="b64-btn-glass" style="padding:0.35rem 0.75rem; font-size:0.75rem;" onclick="clearUtf8Input()">Clear</button>
            </div>
        </div>

        <textarea id="utf8Input" class="b64-editor-textarea" placeholder="Paste Base64 string to decode to UTF-8, or enter UTF-8 text to encode..."></textarea>
        <div style="font-size:0.75rem; color:var(--text-muted); text-align:right; margin-top:6px; font-family:'Fira Code';" id="utf8CharCount">0 characters</div>
    </div>

    <!-- RIGHT PANEL: OUTPUT -->
    <div class="b64-glass-card">
        <div class="b64-card-head">
            <div class="b64-head-left">
                <div class="b64-card-icon"><i class="fas fa-check-circle"></i></div>
                <h3 class="b64-card-title">UTF-8 Result</h3>
            </div>
            <span id="utf8StatusBadge" class="status-badge-pill badge-valid">
                <i class="fas fa-info-circle me-1"></i> READY
            </span>
        </div>

        <pre id="utf8Output" class="b64-output-viewer"><span style="color:var(--text-muted);">Decoded UTF-8 text or encoded Base64 will appear here...</span></pre>
    </div>
</div>

<div class="b64-action-bar">
    <button type="button" class="b64-btn-primary" onclick="decodeUtf8Base64()" style="background: linear-gradient(135deg, #a855f7 0%, #00d4ff 100%);">
        <i class="fas fa-unlock-alt"></i> Decode Base64 to UTF-8
    </button>
    <button type="button" class="b64-btn-primary" onclick="encodeUtf8Base64()">
        <i class="fas fa-lock"></i> Encode UTF-8 to Base64
    </button>
    <button type="button" class="b64-btn-glass" onclick="copyUtf8Output()">
        <i class="fas fa-copy"></i> Copy Output
    </button>
    <button type="button" class="b64-btn-glass" onclick="downloadUtf8Output()">
        <i class="fas fa-download"></i> Download .txt
    </button>
</div>

<script>
    const utf8Input = document.getElementById('utf8Input');
    const utf8Output = document.getElementById('utf8Output');
    const utf8StatusBadge = document.getElementById('utf8StatusBadge');
    const utf8CharCount = document.getElementById('utf8CharCount');

    if (utf8Input) {
        utf8Input.addEventListener('input', () => {
            utf8CharCount.textContent = `${utf8Input.value.length} characters`;
        });
    }

    function setUtf8Status(text, valid = true) {
        utf8StatusBadge.innerHTML = `<i class="fas fa-${valid ? 'check-circle' : 'exclamation-circle'} me-1"></i> ${text}`;
        utf8StatusBadge.className = `status-badge-pill ${valid ? 'badge-valid' : 'badge-invalid'}`;
    }

    function decodeUtf8Base64() {
        const raw = (utf8Input.value || '').trim();
        if (!raw) {
            setUtf8Status('EMPTY INPUT', false);
            utf8Output.innerHTML = '<span style="color:#fca5a5;">Please enter a Base64 string to decode.</span>';
            return;
        }

        try {
            // Normalize padding if missing
            let sanitized = raw.replace(/\s+/g, '');
            const binary = atob(sanitized);
            const bytes = new Uint8Array(binary.length);
            for (let i = 0; i < binary.length; i++) {
                bytes[i] = binary.charCodeAt(i);
            }
            const decoded = new TextDecoder('utf-8', { fatal: true }).decode(bytes);
            utf8Output.textContent = decoded;
            setUtf8Status('UTF-8 DECODED', true);
            showGlobalToast('Base64 decoded into UTF-8!');
        } catch (e) {
            setUtf8Status('INVALID BASE64', false);
            utf8Output.innerHTML = `<span style="color:#fca5a5;"><i class="fas fa-exclamation-triangle me-1"></i> Decoding Error: ${e.message}</span>`;
            showGlobalToast('Invalid Base64 or non-UTF-8 sequence.');
        }
    }

    function encodeUtf8Base64() {
        const raw = utf8Input.value || '';
        if (!raw) {
            setUtf8Status('EMPTY INPUT', false);
            utf8Output.innerHTML = '<span style="color:#fca5a5;">Please enter text to encode.</span>';
            return;
        }

        try {
            const bytes = new TextEncoder().encode(raw);
            let binary = '';
            for (let i = 0; i < bytes.length; i++) {
                binary += String.fromCharCode(bytes[i]);
            }
            const encoded = btoa(binary);
            utf8Output.textContent = encoded;
            setUtf8Status('ENCODED', true);
            showGlobalToast('UTF-8 text encoded to Base64!');
        } catch (e) {
            setUtf8Status('ENCODING ERROR', false);
            utf8Output.innerHTML = `<span style="color:#fca5a5;">Encoding error: ${e.message}</span>`;
        }
    }

    function loadUnicodeSample() {
        // Sample with multi-byte characters and emojis
        utf8Input.value = "8J+agCBDeXBoZXJMYWIgLSBVbmljb2RlICYgRW1vamkgVGVzdDogw6nDqMOgIMO8w7Fqw6cg5L2g5aW9IPCflKUg8J+Slw==";
        utf8CharCount.textContent = `${utf8Input.value.length} characters`;
        decodeUtf8Base64();
    }

    function clearUtf8Input() {
        utf8Input.value = '';
        utf8Output.innerHTML = '<span style="color:var(--text-muted);">Decoded UTF-8 text or encoded Base64 will appear here...</span>';
        utf8CharCount.textContent = '0 characters';
        setUtf8Status('READY', true);
        showGlobalToast('Workspace cleared');
    }

    function copyUtf8Output() {
        const text = utf8Output.textContent;
        if (!text || text.includes('will appear here')) return;
        navigator.clipboard.writeText(text).then(() => showGlobalToast('Output copied to clipboard!'));
    }

    function downloadUtf8Output() {
        const text = utf8Output.textContent;
        if (!text || text.includes('will appear here')) return;
        const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'utf8-decoded-result.txt';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        showGlobalToast('.txt file downloaded!');
    }
</script>
