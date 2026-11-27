<div class="json-studio-grid">
    <!-- LEFT PANEL: RAW TEXT INPUT -->
    <div class="json-glass-card">
        <div class="json-card-head">
            <div class="json-head-left">
                <div class="json-card-icon"><i class="fas fa-quote-left"></i></div>
                <h3 class="json-card-title">String Input</h3>
            </div>
            <div style="display:flex; gap:6px;">
                <button type="button" class="json-btn-glass" style="padding:0.35rem 0.75rem; font-size:0.75rem;" onclick="loadEscapeSample()">Sample</button>
                <button type="button" class="json-btn-glass" style="padding:0.35rem 0.75rem; font-size:0.75rem;" onclick="clearEscapeInput()">Clear</button>
            </div>
        </div>

        <textarea id="escapeInput" class="json-editor-textarea" placeholder="Enter raw string (with quotes, newlines, tabs, backslashes) or paste escaped JSON string to unescape..."></textarea>
        
        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:8px;">
            <label style="font-size:0.78rem; color:var(--text-muted); cursor:pointer;">
                <input type="checkbox" id="wrapQuotesCheck" checked> Wrap output in outer double quotes (&quot;...&quot;)
            </label>
            <span style="font-size:0.75rem; color:var(--text-muted); font-family:'Fira Code';" id="escapeCharCount">0 characters</span>
        </div>
    </div>

    <!-- RIGHT PANEL: PROCESSED OUTPUT -->
    <div class="json-glass-card">
        <div class="json-card-head">
            <div class="json-head-left">
                <div class="json-card-icon"><i class="fas fa-check-circle"></i></div>
                <h3 class="json-card-title">Escaped / Unescaped Result</h3>
            </div>
            <span id="escapeStatusBadge" class="status-badge-pill badge-valid">
                <i class="fas fa-info-circle me-1"></i> READY
            </span>
        </div>

        <pre id="escapeOutput" class="json-output-viewer"><span style="color:var(--text-muted);">Transformed JSON string will appear here...</span></pre>
    </div>
</div>

<div class="json-action-bar">
    <button type="button" class="json-btn-primary" onclick="handleEscapeString()">
        <i class="fas fa-lock"></i> Escape for JSON
    </button>
    <button type="button" class="json-btn-primary" onclick="handleUnescapeString()" style="background: linear-gradient(135deg, #a855f7 0%, #00d4ff 100%);">
        <i class="fas fa-unlock-alt"></i> Unescape JSON String
    </button>
    <button type="button" class="json-btn-glass" onclick="copyEscapeOutput()">
        <i class="fas fa-copy"></i> Copy Result
    </button>
    <button type="button" class="json-btn-glass" onclick="downloadEscapeOutput()">
        <i class="fas fa-download"></i> Download .txt
    </button>
</div>

<script>
    const escapeInput = document.getElementById('escapeInput');
    const escapeOutput = document.getElementById('escapeOutput');
    const escapeStatusBadge = document.getElementById('escapeStatusBadge');
    const escapeCharCount = document.getElementById('escapeCharCount');
    const wrapQuotesCheck = document.getElementById('wrapQuotesCheck');

    if (escapeInput) {
        escapeInput.addEventListener('input', () => {
            escapeCharCount.textContent = `${escapeInput.value.length} characters`;
        });
    }

    function setEscapeStatus(text, valid = true) {
        escapeStatusBadge.innerHTML = `<i class="fas fa-${valid ? 'check-circle' : 'exclamation-circle'} me-1"></i> ${text}`;
        escapeStatusBadge.className = `status-badge-pill ${valid ? 'badge-valid' : 'badge-invalid'}`;
    }

    function handleEscapeString() {
        const raw = escapeInput.value;
        if (!raw) {
            setEscapeStatus('EMPTY INPUT', false);
            escapeOutput.innerHTML = '<span style="color:var(--text-muted);">Please enter text to escape...</span>';
            return;
        }

        // Standard JSON string escape using JSON.stringify
        let escaped = JSON.stringify(raw);
        if (!wrapQuotesCheck.checked) {
            // Remove the bounding quotes
            escaped = escaped.slice(1, -1);
        }

        escapeOutput.textContent = escaped;
        setEscapeStatus('ESCAPED FOR JSON', true);
        showGlobalToast('String escaped successfully!');
    }

    function handleUnescapeString() {
        let raw = escapeInput.value;
        if (!raw) {
            setEscapeStatus('EMPTY INPUT', false);
            escapeOutput.innerHTML = '<span style="color:var(--text-muted);">Please enter an escaped JSON string to unescape...</span>';
            return;
        }

        raw = raw.trim();
        // If not wrapped in quotes, wrap so JSON.parse can read it as a string
        if (!raw.startsWith('"') || !raw.endsWith('"')) {
            raw = `"${raw}"`;
        }

        try {
            const unescaped = JSON.parse(raw);
            escapeOutput.textContent = unescaped;
            setEscapeStatus('UNESCAPED TO RAW', true);
            showGlobalToast('String unescaped to raw characters!');
        } catch (e) {
            setEscapeStatus('INVALID ESCAPE', false);
            escapeOutput.innerHTML = `<span style="color:#fca5a5;"><i class="fas fa-exclamation-triangle me-1"></i> Unescape Error: ${e.message}</span>`;
            showGlobalToast('Invalid escape sequences detected.');
        }
    }

    function loadEscapeSample() {
        escapeInput.value = `<div class="hero-box">\n\t<h1>"CypherLab" Developer Portal</h1>\n\t<p>Path: C:\\Users\\Admin\\config.json</p>\n</div>`;
        escapeCharCount.textContent = `${escapeInput.value.length} characters`;
        handleEscapeString();
    }

    function clearEscapeInput() {
        escapeInput.value = '';
        escapeOutput.innerHTML = '<span style="color:var(--text-muted);">Transformed JSON string will appear here...</span>';
        setEscapeStatus('READY', true);
        escapeCharCount.textContent = '0 characters';
        showGlobalToast('Editor cleared');
    }

    function copyEscapeOutput() {
        const text = escapeOutput.textContent;
        if (!text || text.includes('will appear here')) return;
        navigator.clipboard.writeText(text).then(() => showGlobalToast('Result copied to clipboard!'));
    }

    function downloadEscapeOutput() {
        const text = escapeOutput.textContent;
        if (!text || text.includes('will appear here')) return;
        const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'escaped-string.txt';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        showGlobalToast('.txt file downloaded!');
    }
</script>
