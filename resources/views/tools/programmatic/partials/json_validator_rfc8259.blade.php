<div class="json-studio-grid">
    <!-- LEFT PANEL: INPUT -->
    <div class="json-glass-card">
        <div class="json-card-head">
            <div class="json-head-left">
                <div class="json-card-icon"><i class="fas fa-code"></i></div>
                <h3 class="json-card-title">JSON Payload Under Test</h3>
            </div>
            <div style="display:flex; gap:6px;">
                <button type="button" class="json-btn-glass" style="padding:0.35rem 0.75rem; font-size:0.75rem;" onclick="loadRfcValidSample()">Valid Sample</button>
                <button type="button" class="json-btn-glass" style="padding:0.35rem 0.75rem; font-size:0.75rem; color:#fca5a5;" onclick="loadRfcInvalidSample()">Invalid Sample</button>
                <button type="button" class="json-btn-glass" style="padding:0.35rem 0.75rem; font-size:0.75rem;" onclick="clearRfcInput()">Clear</button>
            </div>
        </div>

        <textarea id="rfcJsonInput" class="json-editor-textarea" placeholder="Paste JSON text to validate strictly against RFC 8259..."></textarea>
        
        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:8px;">
            <span style="font-size:0.75rem; color:var(--text-muted); font-family:'Fira Code';">IETF RFC 8259 Strict Parser</span>
            <span style="font-size:0.75rem; color:var(--text-muted); font-family:'Fira Code';" id="rfcCharCount">0 characters</span>
        </div>
    </div>

    <!-- RIGHT PANEL: DIAGNOSTICS & FORMATTED -->
    <div class="json-glass-card">
        <div class="json-card-head">
            <div class="json-head-left">
                <div class="json-card-icon"><i class="fas fa-microscope"></i></div>
                <h3 class="json-card-title">Diagnostics & Beautified</h3>
            </div>
            <span id="rfcStatusBadge" class="status-badge-pill badge-valid">
                <i class="fas fa-info-circle me-1"></i> READY TO VALIDATE
            </span>
        </div>

        <pre id="rfcOutput" class="json-output-viewer"><span style="color:var(--text-muted);">Validation diagnostics and formatted output will appear here...</span></pre>
    </div>
</div>

<div class="json-action-bar">
    <button type="button" class="json-btn-primary" onclick="validateRfc8259()">
        <i class="fas fa-check-double"></i> Validate RFC 8259 Compliance
    </button>
    <button type="button" class="json-btn-glass" onclick="copyRfcOutput()">
        <i class="fas fa-copy"></i> Copy Output
    </button>
    <button type="button" class="json-btn-glass" onclick="downloadRfcJson()">
        <i class="fas fa-download"></i> Download .json
    </button>
</div>

<script>
    const rfcJsonInput = document.getElementById('rfcJsonInput');
    const rfcOutput = document.getElementById('rfcOutput');
    const rfcStatusBadge = document.getElementById('rfcStatusBadge');
    const rfcCharCount = document.getElementById('rfcCharCount');

    if (rfcJsonInput) {
        rfcJsonInput.addEventListener('input', () => {
            rfcCharCount.textContent = `${rfcJsonInput.value.length} characters`;
        });
    }

    function checkRfcViolations(raw) {
        // Pre-scan for RFC 8259 explicit violations
        // 1. Comments
        if (/(\/\/.*$|\/\*[\s\S]*?\*\/)/m.test(raw)) {
            return {
                valid: false,
                rule: 'RFC 8259 Section 2 ("Grammar")',
                error: 'Comments are strictly prohibited in RFC 8259 JSON (found // or /* */ comments).'
            };
        }
        // 2. Trailing comma in objects: ,[\s]*\}
        if (/,\s*\}/.test(raw)) {
            return {
                valid: false,
                rule: 'RFC 8259 Section 5 ("Objects")',
                error: 'Trailing comma before closing object bracket "}" is forbidden.'
            };
        }
        // 3. Trailing comma in arrays: ,[\s]*\]
        if (/,\s*\]/.test(raw)) {
            return {
                valid: false,
                rule: 'RFC 8259 Section 6 ("Arrays")',
                error: 'Trailing comma before closing array bracket "]" is forbidden.'
            };
        }
        // 4. Single quotes around keys or strings: '[^']*'
        if (/'(?:[^'\\]|\\.)*'/.test(raw)) {
            return {
                valid: false,
                rule: 'RFC 8259 Section 7 ("Strings")',
                error: 'Single quotes are invalid in RFC 8259. All keys and strings must use double quotes (").'
            };
        }
        // 5. Leading zeros in numbers: e.g. 0123
        if (/(?:\b|:)0\d+/.test(raw)) {
            return {
                valid: false,
                rule: 'RFC 8259 Section 6 ("Numbers")',
                error: 'Numbers with leading zeros (e.g. 0123) are prohibited by RFC 8259.'
            };
        }
        return { valid: true };
    }

    function validateRfc8259() {
        const raw = (rfcJsonInput.value || '').trim();
        if (!raw) {
            rfcOutput.innerHTML = '<span style="color:var(--text-muted);">Please enter JSON data to validate...</span>';
            rfcStatusBadge.className = 'status-badge-pill badge-valid';
            rfcStatusBadge.innerHTML = '<i class="fas fa-info-circle me-1"></i> READY TO VALIDATE';
            return;
        }

        // Run RFC specific lexical scan
        const rfcScan = checkRfcViolations(raw);
        if (!rfcScan.valid) {
            rfcStatusBadge.className = 'status-badge-pill badge-invalid';
            rfcStatusBadge.innerHTML = '<i class="fas fa-times-circle me-1"></i> RFC 8259 VIOLATION';
            rfcOutput.innerHTML = `<div style="color:#fca5a5; font-weight:700; margin-bottom:8px;"><i class="fas fa-triangle-exclamation me-1"></i> RFC 8259 Syntax Error:</div>` +
                `<div style="color:#e2e8f0; margin-bottom:6px;">${rfcScan.error}</div>` +
                `<div style="color:var(--text-muted); font-size:0.75rem;">Standard: ${rfcScan.rule}</div>`;
            showGlobalToast('RFC 8259 validation error detected.');
            return;
        }

        // Run standard JSON.parse
        try {
            const parsed = JSON.parse(raw);
            const formatted = JSON.stringify(parsed, null, 2);
            rfcStatusBadge.className = 'status-badge-pill badge-valid';
            rfcStatusBadge.innerHTML = '<i class="fas fa-shield-check me-1"></i> RFC 8259 COMPLIANT';
            
            const stats = `/*\n * STATUS: 100% RFC 8259 COMPLIANT\n * Payload Size: ${new Blob([raw]).size} bytes\n * Top-level Type: ${Array.isArray(parsed) ? 'Array' : typeof parsed}\n */\n\n`;
            rfcOutput.textContent = stats + formatted;
            showGlobalToast('JSON is 100% RFC 8259 compliant!');
        } catch (e) {
            rfcStatusBadge.className = 'status-badge-pill badge-invalid';
            rfcStatusBadge.innerHTML = '<i class="fas fa-times-circle me-1"></i> PARSE ERROR';
            rfcOutput.innerHTML = `<span style="color:#fca5a5;"><i class="fas fa-exclamation-triangle me-1"></i> JSON Parse Failure:\n${e.message}</span>`;
            showGlobalToast('JSON parsing failed.');
        }
    }

    function loadRfcValidSample() {
        const valid = {
            "protocol": "HTTPS",
            "standard": "RFC 8259",
            "compliant": true,
            "status_code": 200,
            "headers": {
                "content-type": "application/json; charset=utf-8",
                "x-served-by": "CypherLab"
            },
            "features": ["zero-cloud", "client-side", "rfc8259-strict"]
        };
        rfcJsonInput.value = JSON.stringify(valid, null, 2);
        validateRfc8259();
    }

    function loadRfcInvalidSample() {
        rfcJsonInput.value = `// RFC 8259 Violations Sample\n{\n  'tool': 'JSON Alchemist',\n  "active": true,\n  "trailing_comma_error": [1, 2, 3,],\n  "octal_number": 077,\n}`;
        validateRfc8259();
    }

    function clearRfcInput() {
        rfcJsonInput.value = '';
        rfcOutput.innerHTML = '<span style="color:var(--text-muted);">Validation diagnostics and formatted output will appear here...</span>';
        rfcStatusBadge.className = 'status-badge-pill badge-valid';
        rfcStatusBadge.innerHTML = '<i class="fas fa-info-circle me-1"></i> READY TO VALIDATE';
        rfcCharCount.textContent = '0 characters';
        showGlobalToast('Editor cleared');
    }

    function copyRfcOutput() {
        const text = rfcOutput.textContent;
        if (!text || text.includes('will appear here')) return;
        navigator.clipboard.writeText(text).then(() => showGlobalToast('Output copied to clipboard!'));
    }

    function downloadRfcJson() {
        const text = rfcOutput.textContent;
        if (!text || text.includes('will appear here')) return;
        const blob = new Blob([text], { type: 'application/json' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'validated-rfc8259.json';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        showGlobalToast('.json file downloaded!');
    }
</script>
