@extends('layouts.app')
@section('title', 'Encrypt Files')
@section('breadcrumb')File Operations / <strong>Encrypt Files</strong>@endsection

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="mb-1 fw-bold">Encrypt Files</h4>
            <p class="text-muted small mb-0">Apply AES-256-CBC + RSA-2048 encryption to your backed-up files</p>
        </div>
    </div>

    <div class="row g-4">
        {{-- Left col: pending files for selection --}}
        <div class="col-lg-7">
            <div class="page-card">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-semibold mb-0">
                        <i class="bi bi-file-earmark-lock me-2 text-primary"></i>Pending Backup Files
                    </h6>
                    <span class="badge bg-warning text-dark" id="pendingCount">{{ $pending->count() }} pending</span>
                </div>

                @if ($pending->isEmpty())
                    <div class="text-center py-5">
                        <i class="bi bi-check-circle-fill text-success" style="font-size:3rem;"></i>
                        <h6 class="mt-3 text-muted">All files are encrypted!</h6>
                        <p class="text-muted small mb-3">No pending backup files need encryption.</p>
                        <a href="{{ route('backup.index') }}" class="btn btn-primary btn-sm">
                            <i class="bi bi-upload me-1"></i>Backup More Files
                        </a>
                    </div>
                @else
                    {{-- "Select all" header --}}
                    <div class="d-flex align-items-center gap-2 px-3 py-2 rounded-top"
                        style="background:#f8fafc;border:1px solid #e2e8f0;border-bottom:none;">
                        <input type="checkbox" class="form-check-input" id="selectAll" title="Select all">
                        <label for="selectAll" class="small fw-semibold mb-0 text-muted" style="cursor:pointer;">
                            Select All Files
                        </label>
                        <span class="ms-auto small text-muted" id="selectedLabel">0 selected</span>
                    </div>

                    <form method="POST" action="{{ route('encrypt.store') }}" id="encryptForm"
                        style="border:1px solid #e2e8f0;border-radius:0 0 .5rem .5rem;overflow:hidden;">
                        @csrf

                        @foreach ($pending as $log)
                            @php
                                $ext = strtolower(pathinfo($log->file_name, PATHINFO_EXTENSION));
                                $ic = match (true) {
                                    $ext === 'pdf' => ['pdf', 'bi-file-earmark-pdf'],
                                    in_array($ext, ['doc', 'docx']) => ['doc', 'bi-file-earmark-word'],
                                    in_array($ext, ['xls', 'xlsx']) => ['xls', 'bi-file-earmark-excel'],
                                    in_array($ext, ['jpg', 'jpeg', 'png', 'gif']) => ['img', 'bi-file-earmark-image'],
                                    $ext === 'txt' => ['txt', 'bi-file-earmark-text'],
                                    default => ['def', 'bi-file-earmark'],
                                };
                            @endphp
                            <div class="d-flex align-items-center gap-3 px-3 py-2 file-select-row"
                                style="border-bottom:1px solid #f1f5f9;cursor:pointer;">
                                <input type="checkbox" name="backup_ids[]" value="{{ $log->id }}"
                                    class="form-check-input file-checkbox" id="file_{{ $log->id }}">
                                <div class="file-icon {{ $ic[0] }}"
                                    style="width:32px;height:32px;font-size:.9rem;flex-shrink:0;">
                                    <i class="bi {{ $ic[1] }}"></i>
                                </div>
                                <div class="flex-grow-1 min-w-0"
                                    onclick="document.getElementById('file_{{ $log->id }}').click()">
                                    <div class="small fw-medium text-truncate">{{ $log->file_name }}</div>
                                    <div class="text-muted" style="font-size:.7rem;">
                                        {{ $log->file_size ?? '—' }} &bull; {{ $log->backup_time->format('d M Y, H:i') }}
                                    </div>
                                </div>
                                <span class="badge badge-pending">Pending</span>
                            </div>
                        @endforeach

                        {{-- USB destination picker --}}
                        <div class="p-3" style="background:#f0f9ff;border-top:1px solid #e2e8f0;">
                            <label class="form-label fw-semibold small mb-2">
                                <i class="bi bi-folder2-open me-1"></i>Save Destination
                            </label>

                            {{-- FSA picker (Chrome/Edge) --}}
                            <div id="fsaSection">
                                <button type="button" class="btn btn-outline-primary btn-sm w-100" id="pickUsbBtn">
                                    <i class="bi bi-folder2-open me-1"></i>
                                    <span id="pickUsbLabel">Click to select destination folder&hellip;</span>
                                </button>
                                <div class="text-muted mt-1" style="font-size:.72rem;">
                                    <i class="bi bi-info-circle me-1"></i>Use Chrome or Edge to enable direct folder saving.
                                </div>
                            </div>

                            {{-- Fallback dropdown (Firefox / no FSA) --}}
                            <div id="fsaFallback" class="d-none">
                                <select class="form-select form-select-sm" id="destinationSelect">
                                    @foreach($usbDrives as $drive)
                                        <option value="{{ $drive['label'] }}">{{ $drive['label'] }}</option>
                                    @endforeach
                                </select>
                                <div class="text-muted mt-1" style="font-size:.72rem;">
                                    <i class="bi bi-info-circle me-1"></i>Files will be saved via server path.
                                </div>
                            </div>

                            {{-- Inline error --}}
                            <div id="encryptError" class="alert alert-danger py-2 mt-2 small d-none"></div>
                        </div>

                        {{-- Encrypt button at end of form --}}
                        <div class="p-3" style="background:#f8fafc;">
                            <button type="submit" class="btn btn-primary w-100 py-2" id="encryptBtn" disabled>
                                <i class="bi bi-shield-lock me-2"></i>
                                <span id="encryptBtnText">Select files to encrypt</span>
                            </button>
                        </div>
                    </form>
                @endif
            </div>

            {{-- Success/error feedback after redirect --}}
            @if (session('success'))
                <div class="alert alert-success d-flex align-items-center gap-2 mt-3">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <div>
                        <strong>Encrypted Successfully ✓</strong><br>
                        <small>{{ session('success') }}</small>
                    </div>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger d-flex align-items-center gap-2 mt-3">
                    <i class="bi bi-x-circle-fill fs-5"></i>
                    <div><strong>Error:</strong> {{ session('error') }}</div>
                </div>
            @endif
        </div>

        {{-- Right col: encryption method info + stats --}}
        <div class="col-lg-5">
            {{-- Encryption method card --}}
            <div class="page-card mb-3" style="background:linear-gradient(135deg,#1e3a8a 0%,#1e40af 100%);color:#fff;">
                <h6 class="fw-bold mb-3"><i class="bi bi-shield-lock-fill me-2"></i>Encryption Method</h6>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <div class="p-3 text-center rounded-3" style="background:rgba(255,255,255,.12);">
                            <div class="fw-bold fs-5">AES</div>
                            <div class="small opacity-75">256-bit CBC</div>
                            <div style="font-size:.65rem;opacity:.6;" class="mt-1">File Encryption</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 text-center rounded-3" style="background:rgba(255,255,255,.12);">
                            <div class="fw-bold fs-5">RSA</div>
                            <div class="small opacity-75">2048-bit</div>
                            <div style="font-size:.65rem;opacity:.6;" class="mt-1">Key Wrapping</div>
                        </div>
                    </div>
                </div>
                <div class="small opacity-75">
                    <i class="bi bi-info-circle me-1"></i>
                    AES key is randomly generated per file, then securely wrapped with RSA-2048. The private key is
                    encrypted with your password.
                </div>
            </div>

            {{-- Selected files summary --}}
            <div class="page-card mb-3" id="selectionSummary">
                <h6 class="fw-semibold mb-3 small text-muted text-uppercase letter-spacing">Selection Summary</h6>
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="small">Selected Files</span>
                    <span class="fw-bold" id="summaryCount">0 files</span>
                </div>
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="small">Encryption</span>
                    <span class="badge bg-primary">AES-256 + RSA-2048</span>
                </div>
                <div class="d-flex align-items-center justify-content-between">
                    <span class="small">Already Encrypted</span>
                    <span class="fw-bold text-success">{{ $encrypted }} files</span>
                </div>
            </div>

            {{-- How it works --}}
            <div class="page-card">
                <h6 class="fw-semibold mb-3 small text-muted text-uppercase">How It Works</h6>
                <div class="d-flex gap-3 mb-3">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0"
                        style="width:28px;height:28px;font-size:.75rem;font-weight:700;">1</div>
                    <div class="small">
                        <div class="fw-semibold">Generate Keys</div>
                        <div class="text-muted">A unique AES-256 key + RSA-2048 keypair is generated for each file</div>
                    </div>
                </div>
                <div class="d-flex gap-3 mb-3">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0"
                        style="width:28px;height:28px;font-size:.75rem;font-weight:700;">2</div>
                    <div class="small">
                        <div class="fw-semibold">Encrypt File</div>
                        <div class="text-muted">File content is encrypted with AES-256-CBC using the random key</div>
                    </div>
                </div>
                <div class="d-flex gap-3 mb-3">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center flex-shrink-0"
                        style="width:28px;height:28px;font-size:.75rem;font-weight:700;">3</div>
                    <div class="small">
                        <div class="fw-semibold">Wrap AES Key</div>
                        <div class="text-muted">AES key is encrypted with RSA public key for secure key management</div>
                    </div>
                </div>
                <div class="d-flex gap-3">
                    <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center flex-shrink-0"
                        style="width:28px;height:28px;font-size:.75rem;font-weight:700;">✓</div>
                    <div class="small">
                        <div class="fw-semibold">Stored Securely</div>
                        <div class="text-muted">Encrypted file stored securely. Original file removed from server.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const checkboxes = document.querySelectorAll('.file-checkbox');
        const selectAll = document.getElementById('selectAll');
        const encryptBtn = document.getElementById('encryptBtn');
        const btnText = document.getElementById('encryptBtnText');
        const summary = document.getElementById('summaryCount');
        const label = document.getElementById('selectedLabel');

        function updateUI() {
            const checked = document.querySelectorAll('.file-checkbox:checked').length;
            summary.textContent = checked + ' file' + (checked !== 1 ? 's' : '');
            label.textContent = checked + ' selected';

            if (checked === 0) {
                encryptBtn.disabled = true;
                btnText.textContent = 'Select files to encrypt';
            } else {
                encryptBtn.disabled = false;
                btnText.textContent = 'Encrypt Now (' + checked + ' file' + (checked !== 1 ? 's' : '') + ')';
            }

            if (selectAll) {
                selectAll.indeterminate = checked > 0 && checked < checkboxes.length;
                selectAll.checked = checked === checkboxes.length && checked > 0;
            }
        }

        checkboxes.forEach(cb => {
            cb.addEventListener('change', updateUI);
            // Allow clicking the row to toggle
            cb.closest('.file-select-row').addEventListener('click', function(e) {
                if (e.target.type !== 'checkbox') {
                    cb.checked = !cb.checked;
                    updateUI();
                }
            });
        });

        if (selectAll) {
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(cb => {
                    cb.checked = this.checked;
                });
                updateUI();
            });
        }

        document.getElementById('encryptForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            encryptBtn.disabled = true;
            btnText.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Encrypting…';

            const errBox = document.getElementById('encryptError');
            errBox.classList.add('d-none');

            const formData = new FormData(this);
            let response;
            try {
                response = await fetch('{{ route("encrypt.store") }}', {
                    method: 'POST',
                    body: formData,
                    headers: { 'Accept': 'application/json' },
                });
            } catch (err) {
                showEncryptError('Network error: ' + err.message);
                return;
            }

            let data;
            try { data = await response.json(); } catch (_) { showEncryptError('Unexpected server response.'); return; }

            if (!response.ok || !data.success) {
                showEncryptError(data.error || 'Encryption failed.');
                return;
            }

            // Write .enc files to USB and remove originals via FSA
            if (usbDirHandle && data.files && data.files.length > 0) {
                btnText.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving files…';
                try {
                    const secureFolder = await usbDirHandle.getDirectoryHandle('SecureFiles', { create: true });
                    const encFolder    = await secureFolder.getDirectoryHandle('Encrypted', { create: true });

                    for (const file of data.files) {
                        // Write .enc file to SecureUSB/Encrypted/
                        try {
                            const bytes    = Uint8Array.from(atob(file.encContent), c => c.charCodeAt(0));
                            const fh       = await encFolder.getFileHandle(file.encFilename, { create: true });
                            const writable = await fh.createWritable();
                            await writable.write(bytes);
                            await writable.close();
                        } catch (e) { console.warn('Failed to write .enc:', file.encFilename, e); }

                        // Delete original plaintext from SecureUSB/
                        try {
                            await secureFolder.removeEntry(file.originalFilename);
                        } catch (e) { /* file may not exist on USB — that's fine */ }
                    }
                } catch (e) { console.warn('USB FSA write error:', e); }
            }

            // Show success and reload to refresh pending list
            const count = data.count;
            btnText.innerHTML = '<i class="bi bi-check-circle me-2"></i>' + count + ' file' + (count !== 1 ? 's' : '') + ' encrypted &amp; saved';
            encryptBtn.classList.replace('btn-primary', 'btn-outline-success');

            // Reload page after short delay so the pending list refreshes
            setTimeout(() => window.location.reload(), 1200);
        });

        function showEncryptError(msg) {
            const errBox = document.getElementById('encryptError');
            errBox.textContent = msg;
            errBox.classList.remove('d-none');
            encryptBtn.disabled = false;
            updateUI();
        }

        // ── Folder Picker (File System Access API) ──────────────────────
        let usbDirHandle = null;

        if (!('showDirectoryPicker' in window)) {
            document.getElementById('fsaSection').classList.add('d-none');
            document.getElementById('fsaFallback').classList.remove('d-none');
        } else {
            document.getElementById('pickUsbBtn').addEventListener('click', async () => {
                try {
                    usbDirHandle = await window.showDirectoryPicker({ mode: 'readwrite', startIn: 'desktop' });
                    const name = usbDirHandle.name;
                    document.getElementById('pickUsbLabel').textContent = name + ' ✓';
                    document.getElementById('pickUsbBtn').classList.replace('btn-outline-primary', 'btn-success');
                } catch (e) {
                    if (e.name !== 'AbortError') alert('Could not access folder: ' + e.message);
                }
            });
        }

        updateUI();
    </script>
@endpush

@push('styles')
    <style>
        .file-select-row:hover {
            background: #f8fafc;
        }

        .file-select-row:has(.file-checkbox:checked) {
            background: #eff6ff;
        }
    </style>
@endpush
