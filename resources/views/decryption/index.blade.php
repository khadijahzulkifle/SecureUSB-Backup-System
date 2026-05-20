@extends('layouts.app')
@section('title', 'Decrypt Files')
@section('breadcrumb')File Operations / <strong>Decrypt Files</strong>@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 fw-bold">Decrypt Files</h4>
        <p class="text-muted small mb-0">Restore and download your encrypted backup files</p>
    </div>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-4">
    {{-- Backup record selector --}}
    <div class="col-md-5">
        <div class="page-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-semibold mb-0"><i class="bi bi-list-ul me-2 text-primary"></i>Select Backup Record</h6>
                <span class="badge bg-success">{{ $logs->count() }} encrypted</span>
            </div>

            @if($logs->isEmpty())
                <div class="text-center py-5">
                    <i class="bi bi-folder-x text-muted" style="font-size:2.5rem;"></i>
                    <p class="text-muted mt-2 mb-3 small">No encrypted backup records found.</p>
                    <a href="{{ route('backup.index') }}" class="btn btn-sm btn-primary me-2">
                        <i class="bi bi-upload me-1"></i>Backup Files
                    </a>
                    <a href="{{ route('encrypt.index') }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-shield-lock me-1"></i>Encrypt Files
                    </a>
                </div>
            @else
                <div id="backupList" style="max-height:420px;overflow-y:auto;">
                    @foreach($logs as $log)
                    @php
                        $ext = strtolower(pathinfo($log->file_name, PATHINFO_EXTENSION));
                        $ic = match(true){
                            $ext==='pdf' => ['pdf','bi-file-earmark-pdf'],
                            in_array($ext,['doc','docx']) => ['doc','bi-file-earmark-word'],
                            in_array($ext,['xls','xlsx']) => ['xls','bi-file-earmark-excel'],
                            in_array($ext,['jpg','jpeg','png','gif']) => ['img','bi-file-earmark-image'],
                            $ext==='txt' => ['txt','bi-file-earmark-text'],
                            default => ['enc','bi-file-earmark-lock'],
                        };
                    @endphp
                    <div class="backup-select-row d-flex align-items-center gap-2 p-2 rounded-2 mb-1"
                         style="cursor:pointer;border:1px solid transparent;transition:.15s;"
                         data-id="{{ $log->id }}"
                         data-name="{{ $log->file_name }}"
                         data-date="{{ $log->backup_time->format('d/m/Y H:i') }}"
                         data-dest="{{ $log->destination }}">
                        <div class="file-icon {{ $ic[0] }}" style="width:32px;height:32px;font-size:.85rem;flex-shrink:0;">
                            <i class="bi {{ $ic[1] }}"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="small fw-medium text-truncate">{{ $log->file_name }}</div>
                            <div class="text-muted" style="font-size:.7rem;">{{ $log->backup_time->format('d M Y, H:i') }}</div>
                        </div>
                        <span class="badge badge-encrypted flex-shrink-0" style="font-size:.65rem;">🔒</span>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Decrypt form --}}
    <div class="col-md-7">
        <div class="page-card">
            {{-- Mode tabs --}}
            <ul class="nav nav-tabs mb-3" id="decryptTabs">
                <li class="nav-item">
                    <button class="nav-link active" id="tab-list" data-target="panel-list">
                        <i class="bi bi-list-check me-1"></i>From Backup List
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="tab-upload" data-target="panel-upload">
                        <i class="bi bi-file-earmark-arrow-up me-1"></i>Upload .enc File
                    </button>
                </li>
            </ul>

            {{-- Panel 1: from backup list --}}
            <div id="panel-list">
            <h6 class="fw-semibold mb-3"><i class="bi bi-unlock me-2 text-success"></i>Decrypt Selected File</h6>

            <form method="POST" action="{{ route('decrypt.file') }}" id="decryptForm">
                @csrf

                <input type="hidden" name="backup_id" id="selectedBackupId" value="{{ request()->query('backup') }}">
                <input type="hidden" name="download_token" id="downloadToken" value="">

                <div class="mb-3 p-3 rounded-2" id="selectedFileInfo"
                     style="background:#f8fafc;border:1px dashed #cbd5e1;">
                    <p class="text-muted small mb-0 text-center">
                        <i class="bi bi-arrow-left me-1"></i>Select a backup record from the list
                    </p>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold small">Enter Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" id="decryptPassword"
                               class="form-control @error('password') is-invalid @enderror"
                               required placeholder="Your account password" maxlength="255">
                        <button class="btn btn-outline-secondary" type="button" id="toggleDecryptPwd" tabindex="-1">
                            <i class="bi bi-eye" id="decryptEye"></i>
                        </button>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="small text-muted mt-1">
                        <i class="bi bi-info-circle me-1"></i>Password unlocks the RSA-2048 private key to decrypt the AES-256 session key.
                    </div>
                </div>

                <div class="p-3 rounded-2 mb-3 d-flex gap-2 align-items-start"
                     style="background:#fffbeb;border:1px solid #fde68a;">
                    <i class="bi bi-exclamation-triangle-fill text-warning mt-1 flex-shrink-0"></i>
                    <div class="small">
                        <strong>Save Location:</strong> Select a destination folder below — the decrypted file will be saved there directly.
                    </div>
                </div>

                {{-- USB destination picker --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Save Destination</label>

                    <div id="fsaSection">
                        <button type="button" class="btn btn-outline-primary w-100 text-start d-flex align-items-center gap-2" id="pickUsbBtn">
                            <i class="bi bi-folder2-open fs-5"></i>
                            <span id="pickUsbLabel">Click to select destination folder&hellip;</span>
                        </button>
                        <div class="small text-muted mt-1">
                            <i class="bi bi-info-circle me-1"></i>Select a destination folder — decrypted file will be saved there
                        </div>
                    </div>

                    <div id="fsaFallback" class="d-none">
                        <div class="alert alert-info py-2 small mb-0">
                            <i class="bi bi-info-circle me-1"></i>Use Chrome or Edge to enable direct folder saving.
                        </div>
                    </div>
                </div>

                {{-- Inline error display for fetch errors --}}
                <div id="decryptError" class="alert alert-danger d-none mb-3"></div>

                <button type="submit" class="btn btn-success w-100 py-2" id="decryptBtn" disabled>
                    <i class="bi bi-unlock me-2"></i>Decrypt &amp; Save File
                </button>
            </form>
            </div>{{-- end panel-list --}}

            {{-- Panel 2: upload .enc file --}}
            <div id="panel-upload" class="d-none">
            <h6 class="fw-semibold mb-3"><i class="bi bi-file-earmark-arrow-up me-2 text-primary"></i>Upload &amp; Decrypt .enc File</h6>

            <form id="uploadDecryptForm">
                @csrf

                {{-- .enc file picker --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Select .enc File <span class="text-danger">*</span></label>
                    <div id="encDropZone" class="border-2 border-dashed rounded-3 text-center p-3 mb-2"
                         style="border-color:#cbd5e1!important;background:#f8fafc;cursor:pointer;transition:.2s;">
                        <i class="bi bi-file-earmark-lock" style="font-size:2rem;color:#94a3b8;"></i>
                        <p class="text-muted small mb-1 mt-1">Drag &amp; drop your <strong>.enc</strong> file here, or</p>
                        <label for="encFileInput" class="btn btn-sm btn-outline-primary mb-0" style="cursor:pointer;">Browse File</label>
                        <input type="file" id="encFileInput" name="enc_file" class="d-none" accept=".enc">
                    </div>
                    <div id="encFileInfo" class="d-none p-2 rounded-2 d-flex align-items-center gap-2"
                         style="background:#eff6ff;border:1px solid #bfdbfe;">
                        <i class="bi bi-file-earmark-lock-fill text-primary fs-5"></i>
                        <span id="encFileName" class="small fw-medium text-truncate flex-grow-1"></span>
                        <button type="button" id="clearEncFile" class="btn btn-sm btn-link text-danger p-0">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                </div>

                {{-- Password --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Enter Password <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" id="uploadPassword"
                               class="form-control" required placeholder="Your account password" maxlength="255">
                        <button class="btn btn-outline-secondary" type="button" id="toggleUploadPwd" tabindex="-1">
                            <i class="bi bi-eye" id="uploadEye"></i>
                        </button>
                    </div>
                    <div class="small text-muted mt-1">
                        <i class="bi bi-info-circle me-1"></i>Password unlocks the RSA-2048 private key to decrypt the AES-256 session key.
                    </div>
                </div>

                {{-- USB picker (shared FSA handle) --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Save Destination</label>
                    <div id="fsaSection2">
                        <button type="button" class="btn btn-outline-primary w-100 text-start d-flex align-items-center gap-2" id="pickUsbBtn2">
                            <i class="bi bi-folder2-open fs-5"></i>
                            <span id="pickUsbLabel2">Click to select destination folder&hellip;</span>
                        </button>
                        <div class="small text-muted mt-1">
                            <i class="bi bi-info-circle me-1"></i>Select a destination folder &mdash; decrypted file will be saved there
                        </div>
                    </div>
                    <div id="fsaFallback2" class="d-none">
                        <div class="alert alert-info py-2 small mb-0">
                            <i class="bi bi-info-circle me-1"></i>Use Chrome or Edge for direct folder saving.
                        </div>
                    </div>
                </div>

                <div id="uploadDecryptError" class="alert alert-danger d-none mb-3"></div>

                <button type="submit" class="btn btn-primary w-100 py-2" id="uploadDecryptBtn" disabled>
                    <i class="bi bi-unlock me-2"></i>Decrypt Uploaded File
                </button>
            </form>
            </div>{{-- end panel-upload --}}

            {{-- Status: File Restored (shown after success... decrypt returns a download, so errors come back) --}}
            @if(session('success'))
            <div class="alert alert-success d-flex align-items-center gap-2 mt-3 mb-0">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div><strong>File Restored ✓</strong><br><small>{{ session('success') }}</small></div>
            </div>
            @endif
        </div>

        {{-- Security info card --}}
        <div class="page-card mt-3" style="border-left:3px solid #10b981;">
            <div class="d-flex gap-3">
                <i class="bi bi-shield-check-fill text-success fs-4 flex-shrink-0"></i>
                <div class="small">
                    <div class="fw-semibold mb-1">Confidentiality Assured</div>
                    <div class="text-muted">Only the original uploader with the correct password can decrypt this file. The RSA private key is protected by your password and never transmitted.</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// ── Row selection ─────────────────────────────────────────────────────
const selectRows = document.querySelectorAll('.backup-select-row');
const hiddenId   = document.getElementById('selectedBackupId');
const fileInfo   = document.getElementById('selectedFileInfo');
const decryptBtn = document.getElementById('decryptBtn');

function checkDecryptReady() {
    decryptBtn.disabled = !hiddenId.value || !document.getElementById('decryptPassword').value;
}

function selectRow(row) {
    selectRows.forEach(r => { r.style.background = ''; r.style.borderColor = 'transparent'; });
    row.style.background  = '#eff6ff';
    row.style.borderColor = '#bfdbfe';
    hiddenId.value = row.dataset.id;
    fileInfo.innerHTML = `
        <div class="d-flex align-items-start gap-3">
            <i class="bi bi-file-earmark-lock-fill text-success fs-4 flex-shrink-0 mt-1"></i>
            <div class="flex-grow-1 min-w-0">
                <div class="fw-semibold text-truncate">${row.dataset.name}</div>
                <div class="small text-muted">Backed up: ${row.dataset.date}</div>
                <div class="small text-muted">Destination: ${row.dataset.dest}</div>
            </div>
            <span class="badge badge-encrypted flex-shrink-0">Encrypted</span>
        </div>`;
    checkDecryptReady();
}

selectRows.forEach(row => row.addEventListener('click', () => selectRow(row)));
document.getElementById('decryptPassword').addEventListener('input', checkDecryptReady);

const preId = hiddenId.value;
if (preId) { const r = document.querySelector(`[data-id="${preId}"]`); if (r) selectRow(r); }

document.getElementById('toggleDecryptPwd').addEventListener('click', function () {
    const p = document.getElementById('decryptPassword');
    const i = document.getElementById('decryptEye');
    p.type = p.type === 'password' ? 'text' : 'password';
    i.className = p.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
});

// ── Folder Picker (File System Access API) ──────────────────────
let usbDirHandle = null;

if (!('showDirectoryPicker' in window)) {
    document.getElementById('fsaSection').classList.add('d-none');
    document.getElementById('fsaFallback').classList.remove('d-none');
} else {
    document.getElementById('pickUsbBtn').addEventListener('click', async () => {
        try {
            usbDirHandle = await window.showDirectoryPicker({ mode: 'readwrite', startIn: 'desktop' });
            document.getElementById('pickUsbLabel').textContent = usbDirHandle.name + ' \u2713';
            document.getElementById('pickUsbBtn').classList.replace('btn-outline-primary', 'btn-success');
        } catch (e) {
            if (e.name !== 'AbortError') alert('Could not access folder: ' + e.message);
        }
    });
}

// ── Write decrypted file to selected folder ──────────────────────
async function saveToUsb(blob, filename) {
    if (!usbDirHandle) return false;
    try {
        const folder   = await usbDirHandle.getDirectoryHandle('SecureFiles', { create: true });
        const fileH    = await folder.getFileHandle(filename, { create: true });
        const writable = await fileH.createWritable();
        await writable.write(blob);
        await writable.close();
        return true;
    } catch (e) {
        console.warn('Write failed:', e);
        return false;
    }
}

// ── Form submit via fetch ─────────────────────────────────────────────
document.getElementById('decryptForm').addEventListener('submit', async function (e) {
    e.preventDefault();

    const errBox = document.getElementById('decryptError');
    errBox.classList.add('d-none');
    decryptBtn.disabled = true;
    decryptBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Decrypting\u2026';

    const formData = new FormData(this);

    let response;
    try {
        response = await fetch(this.action, {
            method: 'POST',
            body: formData,
            headers: { 'Accept': 'application/json, application/octet-stream' },
        });
    } catch (e) {
        showError('Network error: ' + e.message);
        return;
    }

    const contentType = response.headers.get('Content-Type') || '';

    // ── Error response (JSON) ──
    if (!response.ok || contentType.includes('application/json')) {
        let msg = 'Decryption failed.';
        try {
            const data = await response.json();
            msg = data.error || (data.errors ? Object.values(data.errors).flat().join(' ') : msg);
        } catch (_) {}
        showError(msg);
        return;
    }

    // ── Success — got the file bytes ──
    const blob = await response.blob();

    // Extract filename from Content-Disposition header
    const cd       = response.headers.get('Content-Disposition') || '';
    const match    = cd.match(/filename="?([^"]+)"?/);
    const filename = match ? match[1] : 'decrypted_file';

    // 1. Write to USB drive via FSA
    let savedToUsb = false;
    if (usbDirHandle) {
        decryptBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving file…';
        savedToUsb = await saveToUsb(blob, filename);
    }

    decryptBtn.disabled = false;
    decryptBtn.innerHTML = '<i class="bi bi-check-circle me-2"></i>'
        + (savedToUsb ? 'File Saved' : 'Decrypted');
    decryptBtn.classList.replace('btn-success', 'btn-outline-success');
});

function showError(msg) {
    const errBox    = document.getElementById('decryptError');
    errBox.textContent = msg;
    errBox.classList.remove('d-none');
    decryptBtn.disabled = false;
    decryptBtn.innerHTML = '<i class="bi bi-unlock me-2"></i>Decrypt &amp; Save File';
}

// ── Tabs ──────────────────────────────────────────────────────────────
document.querySelectorAll('#decryptTabs .nav-link').forEach(btn => {
    btn.addEventListener('click', function () {
        document.querySelectorAll('#decryptTabs .nav-link').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        document.getElementById('panel-list').classList.add('d-none');
        document.getElementById('panel-upload').classList.add('d-none');
        document.getElementById(this.dataset.target).classList.remove('d-none');
    });
});

// ── USB picker for Upload panel (shares usbDirHandle) ────────────────
if (!('showDirectoryPicker' in window)) {
    document.getElementById('fsaSection2').classList.add('d-none');
    document.getElementById('fsaFallback2').classList.remove('d-none');
} else {
    document.getElementById('pickUsbBtn2').addEventListener('click', async () => {
        try {
            usbDirHandle = await window.showDirectoryPicker({ mode: 'readwrite', startIn: 'desktop' });
            const name = usbDirHandle.name;
            document.getElementById('pickUsbLabel2').textContent = name + ' \u2713';
            document.getElementById('pickUsbBtn2').classList.replace('btn-outline-primary', 'btn-success');
            // Also update the first panel picker
            document.getElementById('pickUsbLabel').textContent = name + ' \u2713';
            document.getElementById('pickUsbBtn').classList.replace('btn-outline-primary', 'btn-success');
        } catch (e) {
            if (e.name !== 'AbortError') alert('Could not access folder: ' + e.message);
        }
    });
}

// ── Upload .enc file input ─────────────────────────────────────────────
const encInput    = document.getElementById('encFileInput');
const encDropZone = document.getElementById('encDropZone');
const encFileInfo = document.getElementById('encFileInfo');
const encFileName = document.getElementById('encFileName');
const uploadBtn   = document.getElementById('uploadDecryptBtn');

function checkUploadReady() {
    uploadBtn.disabled = !(encInput.files.length > 0 && document.getElementById('uploadPassword').value);
}

function setEncFile(file) {
    if (!file || !file.name.endsWith('.enc')) {
        alert('Please select a valid .enc file.');
        return;
    }
    const dt = new DataTransfer();
    dt.items.add(file);
    encInput.files = dt.files;
    encFileName.textContent = file.name;
    encFileInfo.classList.remove('d-none');
    checkUploadReady();
}

encInput.addEventListener('change', () => { if (encInput.files[0]) setEncFile(encInput.files[0]); });
encDropZone.addEventListener('dragover', e => { e.preventDefault(); encDropZone.style.borderColor = '#1e3a8a'; });
encDropZone.addEventListener('dragleave', () => { encDropZone.style.borderColor = '#cbd5e1'; });
encDropZone.addEventListener('drop', e => {
    e.preventDefault(); encDropZone.style.borderColor = '#cbd5e1';
    if (e.dataTransfer.files[0]) setEncFile(e.dataTransfer.files[0]);
});
encDropZone.addEventListener('click', e => { if (e.target.tagName !== 'LABEL') encInput.click(); });
document.getElementById('clearEncFile').addEventListener('click', () => {
    encInput.value = ''; encFileInfo.classList.add('d-none'); checkUploadReady();
});
document.getElementById('uploadPassword').addEventListener('input', checkUploadReady);

document.getElementById('toggleUploadPwd').addEventListener('click', function () {
    const p = document.getElementById('uploadPassword');
    const i = document.getElementById('uploadEye');
    p.type = p.type === 'password' ? 'text' : 'password';
    i.className = p.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
});

// ── Upload form submit ────────────────────────────────────────────────
document.getElementById('uploadDecryptForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const errBox = document.getElementById('uploadDecryptError');
    errBox.classList.add('d-none');
    uploadBtn.disabled = true;
    uploadBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Decrypting\u2026';

    const formData = new FormData();
    formData.append('_token', document.querySelector('input[name=_token]').value);
    formData.append('enc_file', encInput.files[0]);
    formData.append('password', document.getElementById('uploadPassword').value);

    let response;
    try {
        response = await fetch('{{ route("decrypt.upload") }}', {
            method: 'POST',
            body: formData,
            headers: { 'Accept': 'application/json, application/octet-stream' },
        });
    } catch (err) {
        showUploadError('Network error: ' + err.message); return;
    }

    const ct = response.headers.get('Content-Type') || '';
    if (!response.ok || ct.includes('application/json')) {
        let msg = 'Decryption failed.';
        try { const d = await response.json(); msg = d.error || msg; } catch (_) {}
        showUploadError(msg); return;
    }

    const blob     = await response.blob();
    const cd       = response.headers.get('Content-Disposition') || '';
    const match    = cd.match(/filename="?([^"]+)"?/);
    const filename = match ? match[1] : encInput.files[0].name.replace('.enc', '');

    let savedToUsb = false;
    if (usbDirHandle) {
        uploadBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving to File\u2026';
        savedToUsb = await saveToUsb(blob, filename);
    }

    uploadBtn.disabled = false;
    uploadBtn.innerHTML = '<i class="bi bi-check-circle me-2"></i>'
        + (savedToUsb ? 'Saved to File' : 'Decrypted');
    uploadBtn.classList.replace('btn-primary', 'btn-outline-success');
});

function showUploadError(msg) {
    const errBox = document.getElementById('uploadDecryptError');
    errBox.textContent = msg;
    errBox.classList.remove('d-none');
    uploadBtn.disabled = false;
    uploadBtn.innerHTML = '<i class="bi bi-unlock me-2"></i>Decrypt Uploaded File';
}
</script>
@endpush
