
<div
    id="qr-scan-modal-root"
    x-data="qrScanModalComponent(@js(url('/device')))"
    @keydown.escape.window="if (isOpen) closeModal()"
    @open-camera-qr-scan.window="openModal()"
    x-show="isOpen"
    x-cloak
    class="fixed inset-0 z-[99999] flex items-center justify-center p-3 sm:p-6 print:hidden"
    role="dialog"
    aria-modal="true"
    aria-labelledby="qr-modal-title"
>
    {{-- Backdrop --}}
    <div
        x-show="isOpen"
        x-transition.opacity
        @click="closeModal()"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"
    ></div>

    {{-- Dialog --}}
    <div
        x-show="isOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-2"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-2"
        class="relative z-10 flex max-h-[92vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
    >
        {{-- Header --}}
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
            <div>
                <div class="flex items-center gap-2.5">
                    <h3 id="qr-modal-title" class="text-lg font-bold text-slate-900">
                        Scan QR Perangkat
                    </h3>

                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                        :class="scanning ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600'"
                    >
                        <span
                            class="h-1.5 w-1.5 rounded-full"
                            :class="scanning ? 'animate-ping bg-emerald-500' : 'bg-slate-400'"
                        ></span>

                        <span x-text="scanning ? 'Kamera Aktif' : 'Standby'"></span>
                    </span>
                </div>

                <p class="mt-0.5 text-xs text-slate-500">
                    Arahkan kamera ke stiker QR Code pada perangkat.
                </p>
            </div>

            <button
                type="button"
                @click="closeModal()"
                class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100"
                aria-label="Tutup"
            >
                ✕
            </button>
        </div>

        {{-- Camera --}}
        <div class="overflow-y-auto p-5 sm:p-6">
            <div class="relative overflow-hidden rounded-xl border-2 border-dashed border-slate-300 bg-slate-900">
                <div id="qr-modal-reader" class="w-full"></div>

                {{-- Loading --}}
                <div
                    x-show="starting && !errorMsg"
                    x-cloak
                    class="flex min-h-[240px] flex-col items-center justify-center p-6 text-center text-white"
                >
                    <div class="mb-3 h-7 w-7 animate-spin rounded-full border-4 border-slate-500 border-t-white"></div>
                    <p class="text-xs text-slate-300">Menyalakan kamera...</p>
                </div>

                {{-- Error --}}
                <div
                    x-show="errorMsg"
                    x-cloak
                    class="flex min-h-[240px] flex-col items-center justify-center p-6 text-center text-white"
                >
                    <p class="text-xs font-semibold" x-text="errorMsg"></p>

                    <p class="mt-1 text-[11px] text-slate-300">
                        Izinkan akses kamera di browser atau pilih gambar QR dari galeri.
                    </p>

                    <button
                        type="button"
                        @click="startCamera()"
                        class="mt-3 rounded-lg bg-white px-3.5 py-1.5 text-xs font-bold text-[#10254a]"
                    >
                        Coba Lagi
                    </button>
                </div>
            </div>

            {{-- Scan Success --}}
            <div
                x-show="detectedText"
                x-cloak
                class="mt-3.5 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-800"
            >
                <p class="font-bold">QR Terdeteksi! Membuka halaman perangkat...</p>
                <p class="mt-0.5 truncate font-mono text-[11px]" x-text="detectedText"></p>
            </div>
        </div>

        {{-- Footer --}}
        <div class="flex flex-wrap items-center justify-between gap-2.5 border-t border-slate-100 bg-slate-50 px-5 py-3.5 sm:px-6">
            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    x-show="cameras.length > 1"
                    @click="switchCamera()"
                    class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700"
                >
                    Ganti Kamera
                </button>

                <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[#10254a] bg-white px-3 py-2 text-xs font-semibold text-[#10254a]">
                    Upload Gambar QR

                    <input
                        type="file"
                        accept="image/*"
                        @change="scanFromFile($event)"
                        class="hidden"
                    >
                </label>
            </div>

            <button
                type="button"
                @click="closeModal()"
                class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700"
            >
                Tutup
            </button>
        </div>
    </div>
</div>

{{-- QR Scanner Library --}}
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<script>
    document.addEventListener('alpine:init', () => {

        Alpine.data('qrScanModalComponent', (deviceBaseUrl) => ({
            isOpen: false,
            html5QrCode: null,
            cameras: [],
            currentCameraIndex: 0,
            starting: false,
            scanning: false,
            errorMsg: '',
            detectedText: '',
            redirecting: false,

            openModal() {
                if (this.isOpen) return;

                this.isOpen = true;
                this.detectedText = '';
                this.redirecting = false;
                this.errorMsg = '';

                this.$nextTick(() => this.startCamera());
            },

            async closeModal() {
                this.isOpen = false;
                await this.stopCamera();
            },

            async stopCamera() {
                if (this.html5QrCode && this.scanning) {
                    try {
                        await this.html5QrCode.stop();
                    } catch (error) {
                        console.warn('Gagal menghentikan kamera:', error);
                    }
                }

                this.scanning = false;
                this.starting = false;
            },

            async startCamera() {
                if (this.starting) return;

                this.errorMsg = '';
                this.starting = true;

                try {
                    if (typeof Html5Qrcode === 'undefined') {
                        throw new Error('Library pemindai QR gagal dimuat.');
                    }

                    await this.stopCamera();

                    if (!this.html5QrCode) {
                        this.html5QrCode = new Html5Qrcode('qr-modal-reader');
                    }

                    if (this.cameras.length === 0) {
                        this.cameras = await Html5Qrcode.getCameras();

                        const backIndex = this.cameras.findIndex(cam =>
                            /back|rear|environment/i.test(cam.label)
                        );

                        if (backIndex !== -1) {
                            this.currentCameraIndex = backIndex;
                        }
                    }

                    const cameraConfig = this.cameras.length > 0
                        ? this.cameras[this.currentCameraIndex].id
                        : { facingMode: 'environment' };

                    await this.html5QrCode.start(
                        cameraConfig,
                        {
                            fps: 10,
                            qrbox: { width: 230, height: 230 },
                            aspectRatio: 1.333334,
                        },
                        (decodedText) => this.handleScanSuccess(decodedText),
                        () => {}
                    );

                    this.scanning = true;

                } catch (err) {
                    this.scanning = false;
                    this.errorMsg = 'Tidak dapat mengakses kamera: ' + (err?.message || err);

                } finally {
                    this.starting = false;
                }
            },

            async switchCamera() {
                if (this.cameras.length <= 1 || this.starting) return;

                this.currentCameraIndex =
                    (this.currentCameraIndex + 1) % this.cameras.length;

                await this.startCamera();
            },

            async scanFromFile(event) {
                const file = event.target.files?.[0];

                if (!file) return;

                this.errorMsg = '';

                try {
                    if (typeof Html5Qrcode === 'undefined') {
                        throw new Error('Library pemindai QR gagal dimuat.');
                    }

                    await this.stopCamera();

                    if (!this.html5QrCode) {
                        this.html5QrCode = new Html5Qrcode('qr-modal-reader');
                    }

                    const decodedText = await this.html5QrCode.scanFile(file, true);

                    await this.handleScanSuccess(decodedText);

                } catch (err) {
                    this.errorMsg = 'QR Code tidak terbaca dari gambar tersebut.';

                    if (this.isOpen) {
                        await this.startCamera();
                    }

                } finally {
                    event.target.value = '';
                }
            },

            async handleScanSuccess(decodedText) {
                if (this.redirecting) return;

                this.redirecting = true;

                const cleanText = (decodedText || '').trim();

                this.detectedText = cleanText;

                await this.stopCamera();

                if (/^https?:\/\//i.test(cleanText)) {
                    try {
                        const scannedUrl = new URL(cleanText);

                        if (scannedUrl.origin !== window.location.origin) {
                            this.errorMsg = 'QR Code bukan berasal dari situs perangkat ini.';
                            this.redirecting = false;
                            return;
                        }

                        window.location.href = scannedUrl.href;
                        return;

                    } catch (error) {
                        this.errorMsg = 'URL QR Code tidak valid.';
                        this.redirecting = false;
                        return;
                    }
                }

                window.location.href =
                    `${deviceBaseUrl}/${encodeURIComponent(cleanText)}`;
            }
        }));

    });

    window.openQrScanModal = function () {
        window.dispatchEvent(new CustomEvent('open-camera-qr-scan'));
    };
</script>
