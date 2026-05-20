@extends('layouts.app')
@section('title', 'Backup Files')
@section('breadcrumb')File Operations / <strong>Backup Files</strong>@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1 fw-bold">Backup Files</h4>
        <p class="text-muted small mb-0">Select files to backup securely</p>
    </div>
</div>

<div class="row g-4">
    {{-- Left: Upload Form --}}
    <div class="col-lg-7">
        <div class="page-card">
            <h6 class="fw-semibold mb-3"><i class="bi bi-folder-plus me-2 text-primary"></i>Select Files for Backup</h6>

            <form method="POST" action="{{ route('backup.store') }}" enctype="multipart/form-data" id="backupForm">
                @csrf

                {{-- Drop zone --}}
                <div id="dropZone" class="border-2 border-dashed rounded-3 text-center p-4 mb-3"
                     style="border-color:#cbd5e1!important;background:#f8fafc;cursor:pointer;transition:.2s;">
                    <i class="bi bi-cloud-upload" style="font-size:2.5rem;color:#94a3b8;"></i>
                    <p class="text-muted mb-1 mt-2">Drag &amp; drop files here, or</p>
                    <label for="fileInput" class="btn btn-sm btn-primary mb-0" style="cursor:pointer;">Browse Files</label>
                    <input type="file" id="fileInput" name="files[]" multiple class="d-none"
                           accept=".pdf,.jpg,.jpeg,.png,.gif,.doc,.docx,.xls,.xlsx,.txt">
                    <p class="text-muted small mt-2 mb-0">PDF, Images, Word, Excel, Text — Max 10 MB each · Up to 10 files</p>
                </div>

                {{-- Selected file list (checkbox-style like wireframe) --}}
                <div id="fileListContainer" class="d-none mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="form-label mb-0 fw-semibold small">Selected Files:</label>
                        <button type="button" class="btn btn-sm btn-link text-danger p-0" id="clearFiles">Clear All</button>
                    </div>
                    <div class="border rounded-3 overflow-hidden" id="fileListItems"></div>
                </div>

                {{-- Destination: browser File System Access API picker --}}
                <div class="mb-3">
                    <label class="form-label fw-semibold small">Save Destination</label>
                    {{-- Hidden input always carries the destination value --}}
                    <input type="hidden" name="destination" id="destinationInput" value="">

                    {{-- Shown when File System Access API is available (Chrome/Edge) --}}
                    <div id="fsaSection">
                        <button type="button" class="btn btn-outline-primary w-100 text-start d-flex align-items-center gap-2" id="pickUsbBtn">
                            <i class="bi bi-folder2-open fs-5"></i>
                            <span id="pickUsbLabel">Click to select destination folder…</span>
                        </button>
                        <div class="small text-muted mt-1">
                            <i class="bi bi-info-circle me-1"></i>A folder picker will open &mdash; navigate to and select your destination folder
                        </div>
                    </div>

                    {{-- Fallback for browsers that don\'t support File System Access API --}}
                    <div id="fsaFallback" class="d-none">
                        <select class="form-select form-select-sm" id="destinationSelect">
                            @forelse($usbDrives as $drive)
                                <option value="{{ $drive['label'] }}">\xF0\x9F\x92\xBF {{ $drive['label'] }}</option>
                            @empty
                                <option value="USB Drive">\xF0\x9F\x92\xBF USB Drive</option>
                            @endforelse
                        </select>
                        <div class="text-muted mt-1" style="font-size:.72rem;">
                                <i class="bi bi-info-circle me-1"></i>Use Chrome or Edge to enable direct folder selection
                            </div>
                    </div>
                </div>

                <div class="alert alert-light border d-flex gap-2 py-2 small mb-3">
                    <i class="bi bi-info-circle-fill text-primary mt-1"></i>
                    <div>Files will be <strong>stored securely</strong> in private storage. Use <strong>Encrypt Files</strong> to apply AES-256 + RSA-2048 encryption.</div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2" id="backupBtn" disabled>
                    <i class="bi bi-upload me-2"></i>Start Backup
                </button>
            </form>

            {{-- Success status (shown after redirect back) --}}
            @if(session('success'))
            <div class="alert alert-success d-flex align-items-center gap-2 mt-3 mb-0" id="successBanner">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div>
                    <strong>Backup Successful ✓</strong><br>
                    <small>{{ session('success') }}</small>
                </div>
            </div>
            @endif
        </div>
    </div>

    {{-- Right: Info & recent logs --}}
    <div class="col-lg-5">
        {{-- Encryption info card --}}
        <div class="page-card mb-3" style="background:linear-gradient(135deg,#1e3a8a 0%,#1e40af 100%);color:#fff;">
            <div class="d-flex align-items-center gap-3 mb-3">
                <div style="width:42px;height:42px;background:rgba(255,255,255,.15);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1.4rem;">
                    <i class="bi bi-shield-lock-fill"></i>
                </div>
                <div>
                    <div class="fw-bold">Encryption Method</div>
                    <div class="small opacity-75">After backup, files can be protected</div>
                </div>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <span class="badge px-3 py-2" style="background:rgba(255,255,255,.2);">AES-256-CBC</span>
                <span class="badge px-3 py-2" style="background:rgba(255,255,255,.2);">+</span>
                <span class="badge px-3 py-2" style="background:rgba(255,255,255,.2);">RSA-2048</span>
            </div>
        </div>

        {{-- Pending to encrypt --}}
        @php
            $pendingCount = \App\Models\BackupLog::where('user_id', auth()->id())->where('encryption_status','pending')->count();
        @endphp
        @if($pendingCount > 0)
        <div class="alert alert-warning d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div class="small">
                <strong>{{ $pendingCount }} file(s)</strong> backed up but not yet encrypted.
                <a href="{{ route('encrypt.index') }}" class="fw-semibold">Encrypt them now →</a>
            </div>
        </div>
        @endif

        {{-- Recent backups --}}
        <div class="page-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0 fw-semibold small">Recent Backups</h6>
                <a href="{{ route('backup.history') }}" class="small text-primary">View all</a>
            </div>
            @forelse($logs->take(5) as $log)
            <div class="d-flex align-items-center gap-2 py-2 border-bottom">
                @php
                    $ext = strtolower(pathinfo($log->file_name, PATHINFO_EXTENSION));
                    $ic = match(true){
                        $ext==='pdf' => ['pdf','bi-file-earmark-pdf'],
                        in_array($ext,['doc','docx']) => ['doc','bi-file-earmark-word'],
                        in_array($ext,['xls','xlsx']) => ['xls','bi-file-earmark-excel'],
                        in_array($ext,['jpg','jpeg','png','gif']) => ['img','bi-file-earmark-image'],
                        default => ['def','bi-file-earmark'],
                    };
                @endphp
                <div class="file-icon {{ $ic[0] }}" style="width:28px;height:28px;font-size:.85rem;flex-shrink:0;">
                    <i class="bi {{ $ic[1] }}"></i>
                </div>
                <div class="flex-grow-1 min-w-0">
                    <div class="small fw-medium text-truncate">{{ $log->file_name }}</div>
                    <div class="text-muted" style="font-size:.7rem;">{{ $log->backup_time->diffForHumans() }}</div>
                </div>
                @if($log->encryption_status === 'encrypted')
                    <span class="badge badge-encrypted" style="font-size:.65rem;">Encrypted</span>
                @elseif($log->encryption_status === 'decrypted')
                    <span class="badge badge-decrypted" style="font-size:.65rem;">Decrypted</span>
                @else
                    <span class="badge badge-pending" style="font-size:.65rem;">Pending</span>
                @endif
            </div>
            @empty
            <p class="text-muted small text-center py-3">No backups yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    #dropZone.drag-over { border-color: #1e3a8a !important; background: #eff6ff !important; }
    .file-row { display: flex; align-items: center; gap: .75rem; padding: .6rem 1rem; border-bottom: 1px solid #f1f5f9; background: #fff; }
    .file-row:last-child { border-bottom: none; }
    .file-row .form-check-input { width: 1.1em; height: 1.1em; cursor: pointer; }
</style>
@endpush

@push('scripts')
<script>
// ── File list management ─────────────────────────────────────────────
const input      = document.getElementById('fileInput');
const dropZone   = document.getElementById('dropZone');
const container  = document.getElementById('fileListContainer');
const listItems  = document.getElementById('fileListItems');
const backupBtn  = document.getElementById('backupBtn');
let selectedFiles = new DataTransfer();

function getFileIcon(name) {
    const ext = name.split('.').pop().toLowerCase();
    if (ext === 'pdf')                             return ['pdf', 'bi-file-earmark-pdf'];
    if (['doc','docx'].includes(ext))              return ['doc', 'bi-file-earmark-word'];
    if (['xls','xlsx'].includes(ext))              return ['xls', 'bi-file-earmark-excel'];
    if (['jpg','jpeg','png','gif'].includes(ext))  return ['img', 'bi-file-earmark-image'];
    if (ext === 'txt')                             return ['txt', 'bi-file-earmark-text'];
    return ['def', 'bi-file-earmark'];
}

function humanSize(bytes) {
    if (bytes < 1024)    return bytes + ' B';
    if (bytes < 1048576) return (bytes/1024).toFixed(1) + ' KB';
    return (bytes/1048576).toFixed(1) + ' MB';
}

function updateBackupBtn() {
    const hasDest = document.getElementById('destinationInput').value.trim() !== '';
    backupBtn.disabled = !(selectedFiles.files.length > 0 && hasDest);
}

function renderList() {
    listItems.innerHTML = '';
    if (selectedFiles.files.length === 0) {
        container.classList.add('d-none');
        updateBackupBtn();
        return;
    }
    container.classList.remove('d-none');
    Array.from(selectedFiles.files).forEach((f, idx) => {
        const [cls, icon] = getFileIcon(f.name);
        const row = document.createElement('div');
        row.className = 'file-row';
        row.innerHTML = `
            <input type="checkbox" class="form-check-input" data-idx="${idx}" checked>
            <div class="file-icon ${cls}" style="width:28px;height:28px;font-size:.85rem;">
                <i class="bi ${icon}"></i>
            </div>
            <div class="flex-grow-1 min-w-0">
                <div class="small fw-medium text-truncate">${f.name}</div>
                <div class="text-muted" style="font-size:.7rem;">${humanSize(f.size)}</div>
            </div>
            <button type="button" class="btn btn-link text-danger p-0 remove-file" data-idx="${idx}" style="font-size:.8rem;">
                <i class="bi bi-x-lg"></i>
            </button>`;
        listItems.appendChild(row);
    });
    document.querySelectorAll('.remove-file').forEach(btn => {
        btn.addEventListener('click', function () {
            const idx = parseInt(this.dataset.idx);
            const newDT = new DataTransfer();
            Array.from(selectedFiles.files).forEach((f, i) => { if (i !== idx) newDT.items.add(f); });
            selectedFiles = newDT;
            input.files = selectedFiles.files;
            renderList();
        });
    });
    updateBackupBtn();
}

input.addEventListener('change', function () {
    Array.from(this.files).forEach(f => selectedFiles.items.add(f));
    input.files = selectedFiles.files;
    renderList();
});

dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
dropZone.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.classList.remove('drag-over');
    Array.from(e.dataTransfer.files).forEach(f => selectedFiles.items.add(f));
    input.files = selectedFiles.files;
    renderList();
});
dropZone.addEventListener('click', e => { if (e.target.tagName !== 'LABEL') input.click(); });
document.getElementById('clearFiles').addEventListener('click', () => {
    selectedFiles = new DataTransfer();
    input.files = selectedFiles.files;
    renderList();
});

// ── File System Access API — browser USB picker ───────────────────────
let usbDirHandle = null;

const destInput  = document.getElementById('destinationInput');
const pickBtn    = document.getElementById('pickUsbBtn');
const pickLabel  = document.getElementById('pickUsbLabel');

if (!('showDirectoryPicker' in window)) {
    // Browser doesn't support FSA — show server-side fallback dropdown
    document.getElementById('fsaSection').classList.add('d-none');
    document.getElementById('fsaFallback').classList.remove('d-none');
    const sel = document.getElementById('destinationSelect');
    if (sel) {
        destInput.value = sel.value;
        sel.addEventListener('change', () => {
            destInput.value = sel.value;
            updateBackupBtn();
        });
    }
} else {
    // Chrome/Edge — File System Access API
    pickBtn.addEventListener('click', async () => {
        try {
            usbDirHandle = await window.showDirectoryPicker({ mode: 'readwrite', startIn: 'desktop' });
            pickLabel.textContent = usbDirHandle.name + ' ✓';
            pickBtn.classList.replace('btn-outline-primary', 'btn-success');
            destInput.value = usbDirHandle.name;
            updateBackupBtn();
        } catch (e) {
            if (e.name !== 'AbortError') alert('Could not access folder: ' + e.message);
        }
    });
}

// ── Write files to USB via FSA before submitting form ────────────────
async function writeFilesToUsb(files) {
    if (!usbDirHandle) return;
    try {
        const folder = await usbDirHandle.getDirectoryHandle('SecureFiles', { create: true });
        for (const file of files) {
            try {
                const fh       = await folder.getFileHandle(file.name, { create: true });
                const writable = await fh.createWritable();
                await writable.write(file);
                await writable.close();
            } catch (e) { console.warn('Write failed for ' + file.name, e); }
        }
    } catch (e) { console.warn('Could not create SecureFiles folder:', e); }
}

// ── Form submit ───────────────────────────────────────────────────────
document.getElementById('backupForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    backupBtn.disabled = true;

    if (usbDirHandle && selectedFiles.files.length > 0) {
        backupBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving files…';
        await writeFilesToUsb(Array.from(selectedFiles.files));
    }

    backupBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving\u2026';
    HTMLFormElement.prototype.submit.call(this); // native submit, bypasses listener
});
</script>
@endpush

