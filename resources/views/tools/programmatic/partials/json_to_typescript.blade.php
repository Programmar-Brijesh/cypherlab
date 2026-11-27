<div class="json-studio-grid">
    <!-- LEFT PANEL: INPUT -->
    <div class="json-glass-card">
        <div class="json-card-head">
            <div class="json-head-left">
                <div class="json-card-icon">{ }</div>
                <h3 class="json-card-title">JSON Source</h3>
            </div>
            <div style="display:flex; gap:6px;">
                <button type="button" class="json-btn-glass" style="padding:0.35rem 0.75rem; font-size:0.75rem;" onclick="loadTsSampleJson()">Sample</button>
                <button type="button" class="json-btn-glass" style="padding:0.35rem 0.75rem; font-size:0.75rem;" onclick="clearTsInput()">Clear</button>
            </div>
        </div>

        <textarea id="tsJsonInput" class="json-editor-textarea" placeholder='Paste JSON payload here...&#10;e.g. {"id": 1, "name": "CypherLab", "tags": ["tools", "seo"]}'></textarea>
        
        <div style="display:flex; gap:12px; align-items:center; margin-top:12px; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; gap:6px;">
                <label style="font-size:0.75rem; color:var(--text-muted); font-family:'Fira Code';">Root Interface:</label>
                <input type="text" id="rootInterfaceName" value="RootObject" style="background:rgba(8,12,24,0.9); border:1px solid rgba(255,255,255,0.15); border-radius:6px; color:#ffffff; padding:0.2rem 0.5rem; font-size:0.75rem; font-family:'Fira Code'; width:120px;" oninput="generateTypeScript()">
            </div>
            <div style="display:flex; align-items:center; gap:6px;">
                <label style="font-size:0.75rem; color:var(--text-muted); font-family:'Fira Code';">Export:</label>
                <select id="exportStyle" style="background:rgba(8,12,24,0.9); border:1px solid rgba(255,255,255,0.15); border-radius:6px; color:#ffffff; padding:0.2rem 0.5rem; font-size:0.75rem; font-family:'Fira Code';" onchange="generateTypeScript()">
                    <option value="export interface">export interface</option>
                    <option value="interface">interface</option>
                    <option value="export type">export type</option>
                </select>
            </div>
        </div>
    </div>

    <!-- RIGHT PANEL: TYPESCRIPT OUTPUT -->
    <div class="json-glass-card">
        <div class="json-card-head">
            <div class="json-head-left">
                <div class="json-card-icon"><i class="fab fa-js"></i></div>
                <h3 class="json-card-title">Generated TypeScript</h3>
            </div>
            <span id="tsStatusBadge" class="status-badge-pill badge-valid">
                <i class="fas fa-code me-1"></i> TS READY
            </span>
        </div>

        <pre id="tsOutput" class="json-output-viewer"><span style="color:var(--text-muted);">TypeScript interfaces will be generated here...</span></pre>
    </div>
</div>

<div class="json-action-bar">
    <button type="button" class="json-btn-primary" onclick="generateTypeScript()">
        <i class="fas fa-bolt"></i> Generate TypeScript
    </button>
    <button type="button" class="json-btn-glass" onclick="copyTsOutput()">
        <i class="fas fa-copy"></i> Copy Types
    </button>
    <button type="button" class="json-btn-glass" onclick="downloadTsFile()">
        <i class="fas fa-download"></i> Download .ts
    </button>
</div>

<script>
    const tsJsonInput = document.getElementById('tsJsonInput');
    const tsOutput = document.getElementById('tsOutput');
    const tsStatusBadge = document.getElementById('tsStatusBadge');
    const rootNameInput = document.getElementById('rootInterfaceName');
    const exportStyleSelect = document.getElementById('exportStyle');

    function toPascalCase(str) {
        return str
            .replace(/[-_ ]+(.)/g, (_, c) => c.toUpperCase())
            .replace(/^[a-z]/, c => c.toUpperCase());
    }

    function sanitizeKey(key) {
        if (/^[a-zA-Z_$][a-zA-Z0-9_$]*$/.test(key)) {
            return key;
        }
        return JSON.stringify(key);
    }

    function generateTypeScript() {
        const raw = (tsJsonInput.value || '').trim();
        if (!raw) {
            tsOutput.innerHTML = '<span style="color:var(--text-muted);">Please enter JSON data to generate types...</span>';
            tsStatusBadge.className = 'status-badge-pill badge-valid';
            tsStatusBadge.innerHTML = '<i class="fas fa-info-circle me-1"></i> READY';
            return;
        }

        let parsed;
        try {
            parsed = JSON.parse(raw);
        } catch (e) {
            tsOutput.innerHTML = `<span style="color:#fca5a5;"><i class="fas fa-exclamation-triangle me-1"></i> Invalid JSON:\n${e.message}</span>`;
            tsStatusBadge.className = 'status-badge-pill badge-invalid';
            tsStatusBadge.innerHTML = '<i class="fas fa-times-circle me-1"></i> INVALID JSON';
            return;
        }

        const rootName = toPascalCase((rootNameInput.value || 'RootObject').trim());
        const exportPrefix = exportStyleSelect.value;
        const subInterfaces = [];

        function parseType(val, parentKey) {
            if (val === null) return 'any | null';
            if (val === undefined) return 'undefined';
            if (typeof val === 'string') return 'string';
            if (typeof val === 'number') return 'number';
            if (typeof val === 'boolean') return 'boolean';

            if (Array.isArray(val)) {
                if (val.length === 0) return 'any[]';
                const firstElem = val[0];
                if (typeof firstElem === 'object' && firstElem !== null) {
                    const subName = toPascalCase(parentKey.replace(/s$/, '') || 'Item');
                    buildInterface(firstElem, subName);
                    return `${subName}[]`;
                }
                const elemType = typeof firstElem;
                return `${elemType}[]`;
            }

            if (typeof val === 'object') {
                const subName = toPascalCase(parentKey || 'ChildObject');
                buildInterface(val, subName);
                return subName;
            }

            return 'any';
        }

        function buildInterface(obj, interfaceName) {
            if (typeof obj !== 'object' || obj === null) return;
            const lines = [];

            if (exportPrefix === 'export type') {
                lines.push(`${exportPrefix} ${interfaceName} = {`);
            } else {
                lines.push(`${exportPrefix} ${interfaceName} {`);
            }

            for (const [key, value] of Object.entries(obj)) {
                const typeName = parseType(value, key);
                lines.push(`  ${sanitizeKey(key)}: ${typeName};`);
            }

            lines.push(exportPrefix === 'export type' ? '};' : '}');
            subInterfaces.push(lines.join('\n'));
        }

        if (Array.isArray(parsed)) {
            if (parsed.length > 0 && typeof parsed[0] === 'object' && parsed[0] !== null) {
                // Merge all properties across array items
                const unified = {};
                parsed.forEach(item => {
                    if (typeof item === 'object' && item !== null) {
                        Object.assign(unified, item);
                    }
                });
                buildInterface(unified, rootName);
            } else {
                const elemType = parsed.length > 0 ? typeof parsed[0] : 'any';
                subInterfaces.push(`${exportPrefix} ${rootName} = ${elemType}[];`);
            }
        } else {
            buildInterface(parsed, rootName);
        }

        const fullOutput = subInterfaces.reverse().join('\n\n');
        tsOutput.textContent = fullOutput;
        tsStatusBadge.className = 'status-badge-pill badge-valid';
        tsStatusBadge.innerHTML = '<i class="fas fa-check-circle me-1"></i> TYPES GENERATED';
        showGlobalToast('TypeScript interfaces created!');
    }

    function loadTsSampleJson() {
        const sample = {
            "id": "usr_9981",
            "name": "Brijesh Verma",
            "email": "developer@cypherlab.in",
            "is_verified": true,
            "roles": ["admin", "author"],
            "settings": {
                "theme": "dark",
                "notifications": true,
                "api_rate_limit": 5000
            },
            "recent_posts": [
                {
                    "title": "Scaling Laravel Microservices",
                    "views": 14200,
                    "published": true
                }
            ]
        };
        tsJsonInput.value = JSON.stringify(sample, null, 2);
        generateTypeScript();
    }

    function clearTsInput() {
        tsJsonInput.value = '';
        tsOutput.innerHTML = '<span style="color:var(--text-muted);">TypeScript interfaces will be generated here...</span>';
        tsStatusBadge.className = 'status-badge-pill badge-valid';
        tsStatusBadge.innerHTML = '<i class="fas fa-info-circle me-1"></i> READY';
        showGlobalToast('Workspace cleared');
    }

    function copyTsOutput() {
        const text = tsOutput.textContent;
        if (!text || text.includes('will be generated here')) return;
        navigator.clipboard.writeText(text).then(() => showGlobalToast('TypeScript copied to clipboard!'));
    }

    function downloadTsFile() {
        const text = tsOutput.textContent;
        if (!text || text.includes('will be generated here')) return;
        const rootName = (rootNameInput.value || 'types').toLowerCase();
        const blob = new Blob([text], { type: 'text/typescript' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = `${rootName}.ts`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        showGlobalToast('.ts file downloaded!');
    }
</script>
