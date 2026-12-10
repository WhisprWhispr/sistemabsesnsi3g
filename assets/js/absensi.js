/**
 * ============================================================
 * ABSENSI.JS - Kamera Webcam, Face Recognition AI,
 * Single Person Detection (Anti-Joki) & Validasi Biometrik
 * ============================================================
 */

let videoStream = null;
let faceDetectorInterval = null;
let modelsLoaded = false;
let masterFaceDescriptor = null;
let isSingleFaceDetected = false;
let isFaceMatched = false;
let currentFaceCount = 0;
let matchScore = 0;

// Model Weights CDN Path
const MODEL_URL = 'https://cdn.jsdelivr.net/gh/cgarciagl/face-api.js@master/weights';

/**
 * Inisialisasi Kamera Webcam
 */
async function startWebcam(videoElementId, onReadyCallback, errorCallback) {
    const video = document.getElementById(videoElementId);
    if (!video) return;

    try {
        videoStream = await navigator.mediaDevices.getUserMedia({
            video: {
                width: { ideal: 640 },
                height: { ideal: 480 },
                facingMode: 'user'
            },
            audio: false
        });
        video.srcObject = videoStream;
        
        video.onloadedmetadata = () => {
            video.play();
            if (onReadyCallback) onReadyCallback(video);
        };
    } catch (err) {
        console.error('Kamera gagal diakses:', err);
        if (errorCallback) {
            errorCallback('Tidak dapat mengakses kamera perangkat. Pastikan izin kamera telah diberikan pada browser Anda.');
        }
    }
}

/**
 * Matikan Stream Kamera & Loop Deteksi
 */
function stopWebcam() {
    if (faceDetectorInterval) {
        clearInterval(faceDetectorInterval);
        faceDetectorInterval = null;
    }
    if (videoStream) {
        videoStream.getTracks().forEach(track => track.stop());
        videoStream = null;
    }
}

/**
 * Memuat Model Face-API (TinyFaceDetector, FaceLandmark68, FaceRecognition)
 */
async function loadFaceModels(onProgress) {
    try {
        if (onProgress) onProgress('Memuat Model AI Pendeteksi Wajah...');
        
        if (typeof faceapi === 'undefined') {
            throw new Error('Library Face-API belum dimuat. Pastikan koneksi internet tersedia.');
        }

        await Promise.all([
            faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
            faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
            faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL)
        ]);

        modelsLoaded = true;
        if (onProgress) onProgress('Model AI berhasil dimuat.');
        return true;
    } catch (err) {
        console.warn('Gagal memuat model face-api dari remote weights:', err);
        if (onProgress) onProgress('Peringatan: Model AI Biometrik offline / fallback mode.');
        return false;
    }
}

/**
 * Ekstraksi Face Descriptor dari Master Foto Profil Akun
 */
async function extractMasterFaceDescriptor(masterImageUrl, onStatus) {
    if (!modelsLoaded || !masterImageUrl) return null;
    
    try {
        if (onStatus) onStatus('Mengekstrak master biometrik foto profil...');
        
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.src = masterImageUrl;

        await new Promise((resolve, reject) => {
            img.onload = resolve;
            img.onerror = reject;
        });

        const detection = await faceapi.detectSingleFace(img, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 }))
            .withFaceLandmarks()
            .withFaceDescriptor();

        if (detection && detection.descriptor) {
            masterFaceDescriptor = detection.descriptor;
            if (onStatus) onStatus('Master biometrik wajah berhasil dimuat.');
            return masterFaceDescriptor;
        } else {
            console.warn('Wajah tidak terdeteksi pada foto profil master.');
            if (onStatus) onStatus('Foto profil master tidak terdeteksi wajah jelas.');
            return null;
        }
    } catch (err) {
        console.warn('Gagal memproses master foto profil:', err);
        return null;
    }
}

/**
 * Mulai Loop Deteksi Wajah Real-Time pada Video
 */
function startLiveFaceRecognition(videoElementId, overlayCanvasId, userName, onResultUpdate) {
    const video = document.getElementById(videoElementId);
    const canvas = document.getElementById(overlayCanvasId);
    if (!video || !canvas) return;

    if (faceDetectorInterval) clearInterval(faceDetectorInterval);

    faceDetectorInterval = setInterval(async () => {
        if (!modelsLoaded || video.paused || video.ended || video.readyState < 2) return;

        const displaySize = { width: video.videoWidth || 640, height: video.videoHeight || 480 };
        faceapi.matchDimensions(canvas, displaySize);

        try {
            // Deteksi seluruh wajah yang ada di kamera video
            const detections = await faceapi.detectAllFaces(
                video, 
                new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.45 })
            ).withFaceLandmarks().withFaceDescriptors();

            const resizedDetections = faceapi.resizeResults(detections, displaySize);
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            currentFaceCount = detections.length;

            // LOGIKA 1: TIDAK ADA WAJAH (0 ORANG)
            if (currentFaceCount === 0) {
                isSingleFaceDetected = false;
                isFaceMatched = false;
                matchScore = 0;

                if (onResultUpdate) {
                    onResultUpdate({
                        status: 'no_face',
                        faceCount: 0,
                        isMatched: false,
                        message: 'Wajah tidak terdeteksi. Posisikan wajah tepat di depan kamera.'
                    });
                }
            } 
            // LOGIKA 2: LEBIH DARI 1 WAJAH (ANTI-JOKI / > 1 ORANG)
            else if (currentFaceCount > 1) {
                isSingleFaceDetected = false;
                isFaceMatched = false;
                matchScore = 0;

                // Gambar Bounding Box Merah untuk semua wajah yang terdeteksi
                resizedDetections.forEach((det, idx) => {
                    const box = det.detection.box;
                    const drawBox = new faceapi.draw.DrawBox(box, {
                        label: `Orang ${idx + 1} (Ditolak)`,
                        boxColor: '#ef4444',
                        lineWidth: 2
                    });
                    drawBox.draw(canvas);
                });

                if (onResultUpdate) {
                    onResultUpdate({
                        status: 'multiple_faces',
                        faceCount: currentFaceCount,
                        isMatched: false,
                        message: `🚫 Ditolak! Terdeteksi ${currentFaceCount} orang di kamera (Sistem anti-joki hanya mengizinkan 1 orang).`
                    });
                }
            } 
            // LOGIKA 3: TEPAT 1 ORANG TERDETEKSI (SINGLE PERSON)
            else {
                isSingleFaceDetected = true;
                const singleDet = resizedDetections[0];
                const liveDescriptor = detections[0].descriptor;

                // Cek Pencocokan dengan Master Wajah Profil
                if (masterFaceDescriptor) {
                    const distance = faceapi.euclideanDistance(masterFaceDescriptor, liveDescriptor);
                    // Threshold toleransi: < 0.55 adalah orang yang sama
                    const isSamePerson = distance <= 0.55;
                    const confidence = Math.max(0, Math.min(100, Math.round((1 - distance) * 100)));
                    
                    isFaceMatched = isSamePerson;
                    matchScore = confidence;

                    if (isSamePerson) {
                        // WAJAH COCOK (HIJAU)
                        const drawBox = new faceapi.draw.DrawBox(singleDet.detection.box, {
                            label: `✓ ${userName} (${confidence}%)`,
                            boxColor: '#22c55e',
                            lineWidth: 3
                        });
                        drawBox.draw(canvas);

                        if (onResultUpdate) {
                            onResultUpdate({
                                status: 'matched',
                                faceCount: 1,
                                isMatched: true,
                                confidence: confidence,
                                message: `✅ Wajah Terverifikasi: ${userName} (Kecocokan: ${confidence}%)`
                            });
                        }
                    } else {
                        // WAJAH TIDAK COCOK / ORANG LAIN (MERAH)
                        const drawBox = new faceapi.draw.DrawBox(singleDet.detection.box, {
                            label: `✕ Wajah Tidak Cocok (${confidence}%)`,
                            boxColor: '#ef4444',
                            lineWidth: 3
                        });
                        drawBox.draw(canvas);

                        if (onResultUpdate) {
                            onResultUpdate({
                                status: 'mismatch',
                                faceCount: 1,
                                isMatched: false,
                                confidence: confidence,
                                message: `❌ Wajah Tidak Dikenali / Tidak Cocok dengan akun ${userName}!`
                            });
                        }
                    }
                } else {
                    // JIKA MASTER FOTO PROFIL BELUM DISETEL / DEFAULT
                    isFaceMatched = true; // Fallback single face valid
                    const drawBox = new faceapi.draw.DrawBox(singleDet.detection.box, {
                        label: `1 Wajah Terdeteksi`,
                        boxColor: '#3b82f6',
                        lineWidth: 2
                    });
                    drawBox.draw(canvas);

                    if (onResultUpdate) {
                        onResultUpdate({
                            status: 'single_face_no_master',
                            faceCount: 1,
                            isMatched: true,
                            message: '✓ 1 Wajah Terdeteksi (Master wajah belum diatur di profil)'
                        });
                    }
                }
            }
        } catch (err) {
            console.error('Error saat deteksi live frame:', err);
        }
    }, 250);
}

/**
 * Ambil Foto dari Video ke Canvas dan konversi ke Base64 Data URL
 */
function capturePhoto(videoElementId, canvasElementId, previewImageId, hiddenInputId) {
    const video = document.getElementById(videoElementId);
    const canvas = document.getElementById(canvasElementId);
    const preview = document.getElementById(previewImageId);
    const hiddenInput = document.getElementById(hiddenInputId);

    if (!video || !canvas || !hiddenInput) return false;

    const context = canvas.getContext('2d');
    canvas.width = video.videoWidth || 640;
    canvas.height = video.videoHeight || 480;

    // Draw video frame to canvas (cerminkan normal)
    context.drawImage(video, 0, 0, canvas.width, canvas.height);

    // Konversi ke format JPEG Base64
    const photoDataUrl = canvas.toDataURL('image/jpeg', 0.88);

    // Simpan ke input hidden untuk dikirim ke PHP
    hiddenInput.value = photoDataUrl;

    if (preview) {
        preview.src = photoDataUrl;
        preview.style.display = 'block';
    }

    return true;
}
