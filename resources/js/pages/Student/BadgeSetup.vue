<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, reactive, ref } from 'vue'
import { Head, router, useForm } from '@inertiajs/vue3'
import { route } from 'ziggy-js'
import { AlertCircle, Camera, CheckCircle2, RefreshCw, ShieldCheck, XCircle } from 'lucide-vue-next'
import { FilesetResolver, ImageSegmenter } from '@mediapipe/tasks-vision'

interface Props {
  bloodGroups: string[]
  student: {
    id: number
    name: string
    serial_number?: string | null
    zh_tomar?: string | null
    group?: string | null
    blood_group?: string | null
    badge_photo?: string | null
    badge_photo_url?: string | null
    class_name?: string | null
    department_name?: string | null
  }
}

interface DetectedFaceBox {
  boundingBox: {
    x: number
    y: number
    width: number
    height: number
  }
}

interface BrowserFaceDetector {
  detect: (source: CanvasImageSource) => Promise<DetectedFaceBox[]>
}

const props = defineProps<Props>()

const form = useForm<{
  blood_group: string
  photo: File | null
}>({
  blood_group: props.student.blood_group || '',
  photo: null,
})

const needsBloodGroup = computed(() => !props.student.blood_group)
const needsPhoto = computed(() => !props.student.badge_photo)

const videoRef = ref<HTMLVideoElement | null>(null)
const canvasRef = ref<HTMLCanvasElement | null>(null)
const analysisCanvasRef = ref<HTMLCanvasElement | null>(null)
const cameraStream = ref<MediaStream | null>(null)
const isCameraOpen = ref(false)
const isAnalyzing = ref(false)
const isSegmenterLoading = ref(false)
const isSegmenterReady = ref(false)
const isProcessingPhoto = ref(false)
const cameraError = ref('')
const capturedPreviewUrl = ref<string | null>(props.student.badge_photo_url || null)
const shutterFlash = ref(false)

// Live quality checker state
const checks = reactive({
  background: false,
  face: false,
  lighting: false,
  steady: false,
})

const guidanceMessage = ref('چاوەڕوانی ئامادەبوونی کامێرا...')
const countdown = ref<number | null>(null)
const countdownProgress = ref(0)

const allChecksPassed = computed(
  () => checks.background && checks.face && checks.lighting && checks.steady,
)

const kurdishCountdown = computed(() => {
  if (countdown.value === 3) return '٣'
  if (countdown.value === 2) return '٢'
  if (countdown.value === 1) return '١'
  return ''
})

// Internal analysis timers & buffers
let analysisInterval: number | null = null
let prevLumaFrame: Uint8Array | null = null
let validSinceMs: number | null = null
let invalidStreak = 0
let isCapturing = false
let nativeFaceDetector: BrowserFaceDetector | null = null
let nativeFaceCount: number | null = null
let nativeFaceBox: DetectedFaceBox['boundingBox'] | null = null
let faceDetectBusy = false

let imageSegmenter: ImageSegmenter | null = null
let segmenterInitPromise: Promise<ImageSegmenter | null> | null = null

if (typeof window !== 'undefined' && 'FaceDetector' in window) {
  try {
    const DetectorCtor = (window as unknown as { FaceDetector: new (opts?: object) => BrowserFaceDetector }).FaceDetector
    nativeFaceDetector = new DetectorCtor({ fastMode: true, maxDetectedFaces: 2 })
  } catch {
    nativeFaceDetector = null
  }
}

const ANALYSIS_W = 160
const ANALYSIS_H = 200
const CAPTURE_W = 480
const CAPTURE_H = 600
const COUNTDOWN_MS = 3000

function computePortraitCrop(vw: number, vh: number) {
  const targetRatio = 4 / 5
  const videoRatio = vw / vh
  if (videoRatio > targetRatio) {
    const sh = vh
    const sw = vh * targetRatio
    return { sx: (vw - sw) / 2, sy: 0, sw, sh }
  }
  const sw = vw
  const sh = vw / targetRatio
  return { sx: 0, sy: (vh - sh) / 2, sw, sh }
}

function resetCheckerState() {
  checks.background = false
  checks.face = false
  checks.lighting = false
  checks.steady = false
  guidanceMessage.value = 'دەموچاوت بخەرە ناو چوارچێوەکە؛ باگراوند بە شێوەی خۆکار سپی دەکرێت.'
  countdown.value = null
  countdownProgress.value = 0
  validSinceMs = null
  invalidStreak = 0
  prevLumaFrame = null
  nativeFaceCount = null
  nativeFaceBox = null
  faceDetectBusy = false
  isProcessingPhoto.value = false
  isCapturing = false
}

async function ensureSegmenter(): Promise<ImageSegmenter | null> {
  if (imageSegmenter) {
    isSegmenterReady.value = true
    return imageSegmenter
  }
  if (segmenterInitPromise) return segmenterInitPromise

  isSegmenterLoading.value = true
  segmenterInitPromise = (async () => {
    const wasmUrl = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@1.3.0/wasm'
    const modelUrl =
      'https://storage.googleapis.com/mediapipe-models/image_segmenter/selfie_segmenter/float16/latest/selfie_segmenter.tflite'
    try {
      const vision = await FilesetResolver.forVisionTasks(wasmUrl)
      const segmenter = await ImageSegmenter.createFromOptions(vision, {
        baseOptions: {
          modelAssetPath: modelUrl,
          delegate: 'GPU',
        },
        runningMode: 'IMAGE',
        outputCategoryMask: false,
        outputConfidenceMasks: true,
      })
      imageSegmenter = segmenter
      isSegmenterReady.value = true
      return segmenter
    } catch {
      try {
        const vision = await FilesetResolver.forVisionTasks(wasmUrl)
        const segmenter = await ImageSegmenter.createFromOptions(vision, {
          baseOptions: {
            modelAssetPath: modelUrl,
            delegate: 'CPU',
          },
          runningMode: 'IMAGE',
          outputCategoryMask: false,
          outputConfidenceMasks: true,
        })
        imageSegmenter = segmenter
        isSegmenterReady.value = true
        return segmenter
      } catch {
        isSegmenterReady.value = false
        return null
      }
    } finally {
      isSegmenterLoading.value = false
    }
  })()

  return segmenterInitPromise
}

function samplePersonAlpha(mask: Float32Array, mw: number, mh: number, u: number, v: number): number {
  if (!mw || !mh || !mask.length) return 1
  const x = Math.min(mw - 1, Math.max(0, u * (mw - 1)))
  const y = Math.min(mh - 1, Math.max(0, v * (mh - 1)))
  const x0 = Math.floor(x)
  const y0 = Math.floor(y)
  const x1 = Math.min(mw - 1, x0 + 1)
  const y1 = Math.min(mh - 1, y0 + 1)
  const fx = x - x0
  const fy = y - y0

  const p00 = mask[y0 * mw + x0]
  const p10 = mask[y0 * mw + x1]
  const p01 = mask[y1 * mw + x0]
  const p11 = mask[y1 * mw + x1]

  const top = p00 + (p10 - p00) * fx
  const bot = p01 + (p11 - p01) * fx
  const raw = top + (bot - top) * fy

  // Smoothstep transition around person boundary for natural edges
  const low = 0.35
  const high = 0.72
  if (raw <= low) return 0
  if (raw >= high) return 1
  const t = (raw - low) / (high - low)
  return t * t * (3 - 2 * t)
}

function applyWhiteBackgroundToCanvas(
  canvas: HTMLCanvasElement,
  ctx: CanvasRenderingContext2D,
  segmenter: ImageSegmenter | null,
) {
  if (!segmenter) return

  let result: ReturnType<ImageSegmenter['segment']> | null = null
  try {
    result = segmenter.segment(canvas)
    const masks = result.confidenceMasks
    if (!masks || masks.length === 0) return

    const labels = segmenter.getLabels?.() ?? []
    let targetMask = masks[0]
    let invertMask = false

    if (masks.length >= 2) {
      const personIdx = labels.findIndex((l) => /person|selfie|foreground/i.test(l))
      targetMask = masks[personIdx >= 0 ? personIdx : 1]
    } else {
      invertMask = labels.length > 0 && /background/i.test(labels[0])
    }

    const raw = targetMask.getAsFloat32Array()
    const mw = targetMask.width
    const mh = targetMask.height
    const personMask = new Float32Array(raw.length)

    for (let i = 0; i < raw.length; i++) {
      personMask[i] = invertMask ? 1 - raw[i] : raw[i]
    }

    // Guard against inverted masks
    let centerSum = 0
    let centerCount = 0
    const xStart = Math.floor(mw * 0.3)
    const xEnd = Math.floor(mw * 0.7)
    const yStart = Math.floor(mh * 0.25)
    const yEnd = Math.floor(mh * 0.75)
    for (let y = yStart; y < yEnd; y++) {
      const row = y * mw
      for (let x = xStart; x < xEnd; x++) {
        centerSum += personMask[row + x]
        centerCount++
      }
    }
    const centerAvg = centerCount > 0 ? centerSum / centerCount : 0

    let edgeSum = 0
    for (let x = 0; x < mw; x++) {
      edgeSum += personMask[x]
    }
    const edgeAvg = mw > 0 ? edgeSum / mw : 0

    if (edgeAvg > 0.75 && centerAvg < 0.35) {
      for (let i = 0; i < personMask.length; i++) {
        personMask[i] = 1 - personMask[i]
      }
    }

    const outW = canvas.width
    const outH = canvas.height
    const imgData = ctx.getImageData(0, 0, outW, outH)
    const px = imgData.data

    for (let y = 0; y < outH; y++) {
      const v = y / Math.max(1, outH - 1)
      const rowBase = y * outW * 4
      for (let x = 0; x < outW; x++) {
        const u = x / Math.max(1, outW - 1)
        const alpha = samplePersonAlpha(personMask, mw, mh, u, v)
        const idx = rowBase + x * 4
        px[idx] = Math.round(px[idx] * alpha + 255 * (1 - alpha))
        px[idx + 1] = Math.round(px[idx + 1] * alpha + 255 * (1 - alpha))
        px[idx + 2] = Math.round(px[idx + 2] * alpha + 255 * (1 - alpha))
        px[idx + 3] = 255
      }
    }

    ctx.putImageData(imgData, 0, 0)
  } catch {
    // If single-shot segmentation fails, keep the captured frame cleanly
  } finally {
    result?.close()
  }
}

function stopAnalysisLoop() {
  if (analysisInterval !== null) {
    window.clearInterval(analysisInterval)
    analysisInterval = null
  }
  isAnalyzing.value = false
}

function stopCamera() {
  stopAnalysisLoop()
  if (cameraStream.value) {
    cameraStream.value.getTracks().forEach((track) => track.stop())
    cameraStream.value = null
  }
  isCameraOpen.value = false
  resetCheckerState()
}

function startAnalysisLoop() {
  stopAnalysisLoop()
  resetCheckerState()
  isAnalyzing.value = true
  analysisInterval = window.setInterval(() => {
    analyzeCurrentFrame()
  }, 200)
}

async function openCamera() {
  cameraError.value = ''
  if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
    cameraError.value =
      'کامێرا لەم وێبگەڕە یان پەیوەندییەدا پشتگیری ناکرێت. تکایە لە وێبگەڕێکی پشتگیریکراوەوە بچۆ ژوورەوە و ڕێگە بە کامێرا بدە.'
    return
  }

  try {
    stopCamera()
    const stream = await navigator.mediaDevices.getUserMedia({
      video: {
        facingMode: 'user',
        width: { ideal: 720 },
        height: { ideal: 900 },
      },
      audio: false,
    })
    cameraStream.value = stream
    isCameraOpen.value = true

    await nextTick()
    if (videoRef.value) {
      videoRef.value.srcObject = stream
      await videoRef.value.play().catch(() => {})
      void ensureSegmenter()
      startAnalysisLoop()
    }
  } catch {
    cameraError.value =
      'ڕێگەپێدانی کامێرا نەدرا یان کامێرا بەردەست نییە. تکایە ڕێگە بە کامێرای ئامێرەکەت بدە تا وێنەی ڕاستەوخۆ بگریت.'
  }
}

function analyzeCurrentFrame() {
  if (isCapturing || !isCameraOpen.value || !videoRef.value || !analysisCanvasRef.value) return
  const video = videoRef.value
  if (video.readyState < 2 || !video.videoWidth || !video.videoHeight) return

  const canvas = analysisCanvasRef.value
  if (canvas.width !== ANALYSIS_W || canvas.height !== ANALYSIS_H) {
    canvas.width = ANALYSIS_W
    canvas.height = ANALYSIS_H
  }
  const ctx = canvas.getContext('2d', { willReadFrequently: true })
  if (!ctx) return

  const { sx, sy, sw, sh } = computePortraitCrop(video.videoWidth, video.videoHeight)

  // Draw the tiny mirrored analysis frame (160x200) for fast face/lighting/steady checks
  ctx.save()
  ctx.translate(ANALYSIS_W, 0)
  ctx.scale(-1, 1)
  ctx.drawImage(video, sx, sy, sw, sh, 0, 0, ANALYSIS_W, ANALYSIS_H)
  ctx.restore()

  // Optional native FaceDetector enhancement (non-blocking)
  if (nativeFaceDetector && !faceDetectBusy) {
    faceDetectBusy = true
    nativeFaceDetector
      .detect(canvas)
      .then((faces) => {
        nativeFaceCount = faces.length
        nativeFaceBox = faces.length === 1 ? faces[0].boundingBox : null
      })
      .catch(() => {
        nativeFaceCount = null
        nativeFaceBox = null
      })
      .finally(() => {
        faceDetectBusy = false
      })
  }

  const imageData = ctx.getImageData(0, 0, ANALYSIS_W, ANALYSIS_H).data
  const totalPixels = ANALYSIS_W * ANALYSIS_H
  const currLuma = new Uint8Array(totalPixels)

  // 1) Background metrics (3 independent zones: top strip, upper-left, upper-right)
  let bgCount = 0
  let bgWhiteCount = 0
  let bgDarkCount = 0
  let bgY = 0
  let bgYSq = 0
  let bgR = 0
  let bgG = 0
  let bgB = 0
  let bgCb = 0
  let bgCr = 0
  let topBgCount = 0
  let topBgWhite = 0
  let leftBgCount = 0
  let leftBgWhite = 0
  let rightBgCount = 0
  let rightBgWhite = 0

  // 2) Face oval metrics (aligned with visual guide)
  const cx = ANALYSIS_W * 0.5
  const cy = ANALYSIS_H * 0.44
  const rx = ANALYSIS_W * 0.23
  const ry = ANALYSIS_H * 0.25

  let ovalCount = 0
  let ovalSkinCount = 0
  let leftOvalSkin = 0
  let rightOvalSkin = 0
  let ovalY = 0
  let leftFaceY = 0
  let leftFaceCount = 0
  let rightFaceY = 0
  let rightFaceCount = 0

  // Global upper skin centroid & top-border closeness
  let upperSkinCount = 0
  let sumSkinX = 0
  let sumSkinY = 0
  let topStripCount = 0
  let topStripSkin = 0

  // Eye band variance (ensures real facial details, not flat paper/wall)
  let eyeCount = 0
  let eyeY = 0
  let eyeYSq = 0

  // First pass: luminance, background, skin, lighting
  for (let y = 0; y < ANALYSIS_H; y++) {
    const rowOffset = y * ANALYSIS_W
    for (let x = 0; x < ANALYSIS_W; x++) {
      const idx = rowOffset + x
      const p = idx * 4
      const r = imageData[p]
      const g = imageData[p + 1]
      const b = imageData[p + 2]

      const luma = 0.299 * r + 0.587 * g + 0.114 * b
      currLuma[idx] = luma

      const maxC = Math.max(r, g, b)
      const minC = Math.min(r, g, b)
      const chroma = maxC - minC

      // YCbCr components (used for both background neutrality and skin-tone detection)
      const cb = 128 - 0.168736 * r - 0.331264 * g + 0.5 * b
      const cr = 128 + 0.5 * r - 0.418688 * g - 0.081312 * b

      // Background mask: full top edge + upper left/right corners (catches shelves/frames/tiles)
      const isTopBg = y >= 2 && y <= 20 && x >= 3 && x <= ANALYSIS_W - 4
      const isLeftBg = y >= 16 && y <= 88 && x >= 3 && x <= 26
      const isRightBg = y >= 16 && y <= 88 && x >= ANALYSIS_W - 27 && x <= ANALYSIS_W - 4
      if (isTopBg || isLeftBg || isRightBg) {
        bgCount++
        bgY += luma
        bgYSq += luma * luma
        bgR += r
        bgG += g
        bgB += b
        bgCb += cb
        bgCr += cr

        if (luma < 170) {
          bgDarkCount++
        }

        const sat = maxC > 0 ? chroma / maxC : 0
        const colorDist = Math.hypot(cb - 128, cr - 128)
        const isPixelWhite =
          luma >= 202 &&
          minC >= 188 &&
          chroma <= 22 &&
          sat <= 0.11 &&
          colorDist <= 14

        if (isPixelWhite) {
          bgWhiteCount++
        }
        if (isTopBg) {
          topBgCount++
          if (isPixelWhite) topBgWhite++
        }
        if (isLeftBg) {
          leftBgCount++
          if (isPixelWhite) leftBgWhite++
        }
        if (isRightBg) {
          rightBgCount++
          if (isPixelWhite) rightBgWhite++
        }
      }

      // YCbCr skin-tone detection (works across diverse skin tones)
      const isSkin = luma > 48 && luma < 240 && cb >= 75 && cb <= 129 && cr >= 131 && cr <= 178

      if (y < 24 && x >= 30 && x <= ANALYSIS_W - 30) {
        topStripCount++
        if (isSkin) topStripSkin++
      }

      if (y < 156 && isSkin) {
        upperSkinCount++
        sumSkinX += x
        sumSkinY += y
      }

      // Inside face oval
      const dx = (x - cx) / rx
      const dy = (y - cy) / ry
      if (dx * dx + dy * dy <= 1) {
        ovalCount++
        ovalY += luma
        if (x < cx) {
          leftFaceY += luma
          leftFaceCount++
        } else {
          rightFaceY += luma
          rightFaceCount++
        }
        if (isSkin) {
          ovalSkinCount++
          if (x < cx) leftOvalSkin++
          else rightOvalSkin++
        }
      }

      // Eye band region
      if (y >= 66 && y <= 94 && x >= 52 && x <= 108) {
        eyeCount++
        eyeY += luma
        eyeYSq += luma * luma
      }
    }
  }

  // Background texture & tile/seam edge detection (rejects tiled, brick, patterned, or cluttered walls)
  let bgGradCount = 0
  let bgGradSum = 0
  let bgEdgePixels = 0
  for (let y = 3; y <= 87; y++) {
    const rowOffset = y * ANALYSIS_W
    for (let x = 4; x <= ANALYSIS_W - 5; x++) {
      const isTopBg = y <= 19
      const isSideBg = y >= 17 && (x <= 25 || x >= ANALYSIS_W - 26)
      if (!isTopBg && !isSideBg) continue

      const idx = rowOffset + x
      const gx = Math.abs(currLuma[idx] - currLuma[idx - 1])
      const gy = Math.abs(currLuma[idx] - currLuma[idx - ANALYSIS_W])
      const grad = gx + gy
      bgGradSum += grad
      bgGradCount++
      if (grad >= 11) {
        bgEdgePixels++
      }
    }
  }
  const bgAvgGrad = bgGradCount > 0 ? bgGradSum / bgGradCount : 0
  const bgEdgeRatio = bgGradCount > 0 ? bgEdgePixels / bgGradCount : 0
  const bgDarkRatio = bgCount > 0 ? bgDarkCount / bgCount : 1

  // Strict white-background evaluation across all 3 zones (rejects gray, tiled, colored, dark, and busy walls)
  const bgAvgY = bgCount > 0 ? bgY / bgCount : 0
  const bgAvgR = bgCount > 0 ? bgR / bgCount : 0
  const bgAvgG = bgCount > 0 ? bgG / bgCount : 0
  const bgAvgB = bgCount > 0 ? bgB / bgCount : 0
  const bgAvgCb = bgCount > 0 ? bgCb / bgCount : 128
  const bgAvgCr = bgCount > 0 ? bgCr / bgCount : 128
  const bgAvgMax = Math.max(bgAvgR, bgAvgG, bgAvgB, 1)
  const bgAvgMin = Math.min(bgAvgR, bgAvgG, bgAvgB)
  const bgAvgChroma = bgAvgMax - bgAvgMin
  const bgAvgSat = bgAvgChroma / bgAvgMax
  const bgColorCast = Math.hypot(bgAvgCb - 128, bgAvgCr - 128)
  const bgVariance = bgCount > 0 ? Math.max(0, bgYSq / bgCount - bgAvgY * bgAvgY) : 999
  const bgStdDev = Math.sqrt(bgVariance)
  const bgWhiteRatio = bgCount > 0 ? bgWhiteCount / bgCount : 0
  const topWhiteRatio = topBgCount > 0 ? topBgWhite / topBgCount : 0
  const leftWhiteRatio = leftBgCount > 0 ? leftBgWhite / leftBgCount : 0
  const rightWhiteRatio = rightBgCount > 0 ? rightBgWhite / rightBgCount : 0
  const facePreviewAvgY = ovalCount > 0 ? ovalY / ovalCount : 0

  let bgReason = ''
  if (isSegmenterReady.value || isSegmenterLoading.value) {
    // AI white-background conversion runs automatically once on capture (zero live lag)
    bgReason = ''
  } else if (bgAvgChroma > 20 || bgAvgSat > 0.1 || bgColorCast > 13) {
    bgReason = 'پشتەوەکە ڕەنگدارە و سپی نییە؛ تەنها لەبەردەم دیواری سپی ڕێگەپێدراوە.'
  } else if (bgAvgY < 205 || bgAvgMin < 192) {
    bgReason = 'پشتەوەکە خۆڵەمێشی یان تاریکە؛ پێویستە لەبەردەم دیوارێکی تەواو سپی و ڕووناک بوەستیت.'
  } else if (bgDarkRatio > 0.04) {
    bgReason = 'لە گۆشەکان یان پشتەوەت شتی تر یان سێبەر دەردەکەوێت؛ لەبەردەم دیوارێکی سپی و پاک بوەستە.'
  } else if (bgStdDev > 24 || bgEdgeRatio > 0.055 || bgAvgGrad > 3.6) {
    bgReason = 'پشتەوەکە کاشی یان نەخشدارە و سادە نییە؛ تەنها دیواری سپی و سادە قبوڵ دەکرێت.'
  } else if (bgWhiteRatio < 0.85 || topWhiteRatio < 0.78 || leftWhiteRatio < 0.78 || rightWhiteRatio < 0.78) {
    bgReason = 'هەموو بەشەکانی پشتەوەت سپی نین؛ دڵنیابە سەرەوە و هەردوو لای پشتت تەواو سپی بن.'
  } else if (bgAvgY < facePreviewAvgY + 20 && bgAvgY < 222) {
    bgReason = 'پشتەوەکە بە پێویست لە ڕووخسارت ڕووناکتر نییە؛ لەبەردەم دیواری سپی و ڕووناک بوەستە.'
  }
  const backgroundOk = bgReason === ''

  // Second pass inside face oval: subject contrast against background + Laplacian sharpness
  let ovalNonBgCount = 0
  let lapSum = 0
  let lapCount = 0
  for (let y = 36; y <= 132; y++) {
    const rowOffset = y * ANALYSIS_W
    for (let x = 44; x <= 116; x++) {
      const dx = (x - cx) / rx
      const dy = (y - cy) / ry
      if (dx * dx + dy * dy <= 1) {
        const idx = rowOffset + x
        const c = currLuma[idx]
        if (Math.abs(c - bgAvgY) > 20) {
          ovalNonBgCount++
        }
        const lap = Math.abs(
          4 * c - currLuma[idx - 1] - currLuma[idx + 1] - currLuma[idx - ANALYSIS_W] - currLuma[idx + ANALYSIS_W],
        )
        lapSum += lap
        lapCount++
      }
    }
  }

  // Motion evaluation (frame-to-frame difference)
  let motionDiff = 0
  if (prevLumaFrame && prevLumaFrame.length === totalPixels) {
    let diffSum = 0
    for (let i = 0; i < totalPixels; i += 2) {
      diffSum += Math.abs(currLuma[i] - prevLumaFrame[i])
    }
    motionDiff = diffSum / (totalPixels / 2)
  }
  prevLumaFrame = currLuma

  // Compute final face / lighting / sharpness metrics
  const faceAvgY = ovalCount > 0 ? ovalY / ovalCount : 0
  const leftAvgY = leftFaceCount > 0 ? leftFaceY / leftFaceCount : faceAvgY
  const rightAvgY = rightFaceCount > 0 ? rightFaceY / rightFaceCount : faceAvgY
  const lightBalanceDiff = Math.abs(leftAvgY - rightAvgY)

  const ovalSkinRatio = ovalCount > 0 ? ovalSkinCount / ovalCount : 0
  const ovalNonBgRatio = ovalCount > 0 ? ovalNonBgCount / ovalCount : 0
  const topSkinRatio = topStripCount > 0 ? topStripSkin / topStripCount : 0
  const skinCx = upperSkinCount > 0 ? sumSkinX / upperSkinCount / ANALYSIS_W : 0.5
  const skinCy = upperSkinCount > 0 ? sumSkinY / upperSkinCount / ANALYSIS_H : 0.5
  const skinSymmetry =
    Math.max(leftOvalSkin, rightOvalSkin) > 0
      ? Math.min(leftOvalSkin, rightOvalSkin) / Math.max(leftOvalSkin, rightOvalSkin)
      : 0

  const eyeAvgY = eyeCount > 0 ? eyeY / eyeCount : 0
  const eyeStdDev = eyeCount > 0 ? Math.sqrt(Math.max(0, eyeYSq / eyeCount - eyeAvgY * eyeAvgY)) : 0
  const sharpness = lapCount > 0 ? lapSum / lapCount : 0

  // Evaluate Face condition + exact guidance
  let faceOk = true
  let faceReason = ''

  if (nativeFaceCount === 0) {
    faceOk = false
    faceReason = 'دەموچاو نەدۆزرایەوە؛ ڕووت ڕاستەوخۆ لە کامێراکە بکە.'
  } else if (nativeFaceCount !== null && nativeFaceCount > 1) {
    faceOk = false
    faceReason = 'تەنها یەک کەس دەبێت لە بەردەم کامێراکەدا بێت.'
  } else if (nativeFaceBox) {
    const fcx = (nativeFaceBox.x + nativeFaceBox.width / 2) / ANALYSIS_W
    const fcy = (nativeFaceBox.y + nativeFaceBox.height / 2) / ANALYSIS_H
    const fw = nativeFaceBox.width / ANALYSIS_W
    if (fw < 0.25) {
      faceOk = false
      faceReason = 'کەمێک لە کامێراکە نزیک ببەوە تا دەموچاوت لە ناو هێڵەکە بێت.'
    } else if (fw > 0.68 || nativeFaceBox.y < 10) {
      faceOk = false
      faceReason = 'کەمێک لە کامێراکە دوور بکەوە تا سەرت بە تەواوی دەربکەوێت.'
    } else if (Math.abs(fcx - 0.5) > 0.11 || fcy < 0.28 || fcy > 0.58) {
      faceOk = false
      faceReason = 'دەموچاوت بهێنە ناوەڕاستی چوارچێوە هێڵکارییەکە.'
    } else if (skinSymmetry < 0.52) {
      faceOk = false
      faceReason = 'سەرت ڕێک بکەرەوە و ڕاستەوخۆ سەیری کامێراکە بکە.'
    }
  } else {
    // Fallback multi-cue face check (works on all browsers)
    if (ovalSkinRatio < 0.17 || ovalNonBgRatio < 0.35 || eyeStdDev < 11) {
      faceOk = false
      faceReason = 'دەموچاوت بە ڕوونی لە ناو هێڵەکەدا نییە؛ نزیک ببەوە و سەیری کامێرا بکە.'
    } else if (topSkinRatio > 0.12) {
      faceOk = false
      faceReason = 'زۆر نزیکیت؛ کەمێک لە کامێراکە دوور بکەوە.'
    } else if (Math.abs(skinCx - 0.5) > 0.12) {
      faceOk = false
      faceReason = 'دەموچاوت بهێنە ناوەڕاستی هێڵەکە.'
    } else if (skinCy < 0.27) {
      faceOk = false
      faceReason = 'کەمێک سەرت دابەزێنە بۆ ناو هێڵەکە.'
    } else if (skinCy > 0.58) {
      faceOk = false
      faceReason = 'کەمێک سەرت بەرز بکەرەوە بۆ ناو هێڵەکە.'
    } else if (skinSymmetry < 0.54) {
      faceOk = false
      faceReason = 'ڕووت ڕاستەوخۆ لە کامێراکە بکە (بە لار مەوەستە).'
    }
  }

  // Evaluate Lighting
  let lightingOk = true
  let lightReason = ''
  if (faceAvgY < 72) {
    lightingOk = false
    lightReason = 'ڕووناکی کەمە؛ لە شوێنێکی ڕووناکتر بوەستە.'
  } else if (faceAvgY > 232) {
    lightingOk = false
    lightReason = 'ڕووناکی زۆر توندە؛ کەمێک لە تیشکی ڕاستەوخۆ دوور بکەوە.'
  } else if (lightBalanceDiff > 48) {
    lightingOk = false
    lightReason = 'سێبەر لەسەر لایەکی دەموچاوت هەیە؛ ڕووت ڕاستەوخۆ لە ڕووناکی بکە.'
  }

  // Evaluate Sharpness & Stability
  let steadyOk = true
  let steadyReason = ''
  if (motionDiff > 13) {
    steadyOk = false
    steadyReason = 'مەجوڵێ؛ بە جێگیری بوەستە تا وێنەکە بگیرێت.'
  } else if (sharpness < 3.8) {
    steadyOk = false
    steadyReason = 'وێنەکە لێڵە؛ کامێراکە بە جێگیری ڕابگرە و پاک بکەرەوە.'
  }

  checks.background = backgroundOk
  checks.face = faceOk
  checks.lighting = lightingOk
  checks.steady = steadyOk

  const passedNow = backgroundOk && faceOk && lightingOk && steadyOk

  if (passedNow) {
    invalidStreak = 0
    const now = performance.now()
    if (validSinceMs === null) {
      validSinceMs = now
    }
    const elapsed = now - validSinceMs
    const remainingMs = Math.max(0, COUNTDOWN_MS - elapsed)
    countdown.value = Math.max(1, Math.ceil(remainingMs / 1000))
    countdownProgress.value = Math.min(100, (elapsed / COUNTDOWN_MS) * 100)
    guidanceMessage.value = 'زۆر باشە! مەجوڵێ... وێنەکە بە شێوەی خۆکار دەگیرێت'

    if (elapsed >= COUNTDOWN_MS) {
      triggerAutoCapture()
    }
  } else {
    invalidStreak++
    if (invalidStreak >= 2) {
      validSinceMs = null
      countdown.value = null
      countdownProgress.value = 0
    }

    if (!faceOk) {
      guidanceMessage.value = faceReason
    } else if (!backgroundOk) {
      guidanceMessage.value = bgReason
    } else if (!lightingOk) {
      guidanceMessage.value = lightReason
    } else if (!steadyOk) {
      guidanceMessage.value = steadyReason
    }
  }
}

function triggerAutoCapture() {
  if (isCapturing) return
  isCapturing = true
  stopAnalysisLoop()
  shutterFlash.value = true

  window.setTimeout(() => {
    shutterFlash.value = false
    capturePhoto()
  }, 160)
}

async function capturePhoto() {
  if (!videoRef.value || !canvasRef.value) {
    isCapturing = false
    return
  }
  const video = videoRef.value
  const canvas = canvasRef.value
  const vw = video.videoWidth || CAPTURE_W
  const vh = video.videoHeight || CAPTURE_H
  const { sx, sy, sw, sh } = computePortraitCrop(vw, vh)

  canvas.width = CAPTURE_W
  canvas.height = CAPTURE_H

  const ctx = canvas.getContext('2d', { willReadFrequently: true })
  if (!ctx) {
    isCapturing = false
    return
  }

  isProcessingPhoto.value = true

  // 1) Draw mirrored cropped portrait onto output canvas
  ctx.save()
  ctx.translate(CAPTURE_W, 0)
  ctx.scale(-1, 1)
  ctx.drawImage(video, sx, sy, sw, sh, 0, 0, CAPTURE_W, CAPTURE_H)
  ctx.restore()

  // 2) Run AI background removal ONCE on the captured frame (pure #FFFFFF background)
  const segmenter = await ensureSegmenter()
  applyWhiteBackgroundToCanvas(canvas, ctx, segmenter)

  // 3) Encode compact WebP photo
  canvas.toBlob(
    (blob) => {
      isProcessingPhoto.value = false
      if (!blob) {
        isCapturing = false
        return
      }
      const isWebp = blob.type === 'image/webp'
      const filename = `live-photo-${Date.now()}.${isWebp ? 'webp' : 'jpg'}`
      const file = new File([blob], filename, { type: isWebp ? 'image/webp' : 'image/jpeg' })
      form.photo = file

      if (capturedPreviewUrl.value && capturedPreviewUrl.value.startsWith('blob:')) {
        URL.revokeObjectURL(capturedPreviewUrl.value)
      }
      capturedPreviewUrl.value = URL.createObjectURL(blob)
      form.clearErrors('photo')
      stopCamera()
    },
    'image/webp',
    0.82,
  )
}

function submitForm() {
  form.post(route('student.badge-setup.store'), {
    forceFormData: true,
    onSuccess: () => {
      stopCamera()
    },
  })
}

function logout() {
  stopCamera()
  router.post(route('logout'))
}

onBeforeUnmount(() => {
  stopCamera()
  if (imageSegmenter) {
    imageSegmenter.close()
    imageSegmenter = null
    segmenterInitPromise = null
  }
  if (capturedPreviewUrl.value && capturedPreviewUrl.value.startsWith('blob:')) {
    URL.revokeObjectURL(capturedPreviewUrl.value)
  }
})
</script>

<template>
  <Head title="تەواوکردنی زانیاریی وێنە و گروپی خوێن" />

  <div class="min-h-screen bg-slate-100 py-6 sm:py-8 px-3 sm:px-4 flex items-center justify-center text-base" dir="rtl">
    <div class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white shadow-lg overflow-hidden">
      <!-- Header -->
      <div class="bg-[#0f2a4a] px-4 py-4 sm:px-6 sm:py-5 text-white">
        <div class="flex items-start justify-between gap-3">
          <h1 class="text-lg sm:text-2xl font-bold leading-snug flex-1 min-w-0">
            تەواوکردنی زانیاریی پێویست بۆ چوونەژوورەوە
          </h1>
          <button
            type="button"
            @click="logout"
            class="shrink-0 rounded-lg border border-white/25 bg-white/10 hover:bg-white/20 px-3 py-1.5 sm:px-4 sm:py-2 text-xs sm:text-sm font-semibold text-white transition cursor-pointer"
          >
            چوونەدەرەوە
          </button>
        </div>
        <p class="text-sm sm:text-base text-blue-100 mt-2 leading-relaxed">
          پێش چوونە ناو هەژمارەکەت، پێویستە وێنەی ڕاستەوخۆ و گروپی خوێنەکەت دیاری بکەیت.
        </p>
      </div>

      <!-- Student Info Strip -->
      <div class="bg-slate-50 border-b border-slate-200 px-4 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-2 text-sm sm:text-base text-slate-700">
        <div>
          <span class="text-slate-500">خوێندکار:</span>
          <strong class="text-slate-900 mr-1">{{ student.name }}</strong>
        </div>
        <div class="flex flex-wrap items-center gap-2 sm:gap-3 text-sm">
          <span v-if="student.class_name" class="rounded-md bg-white border border-slate-200 px-3 py-1 font-medium">
            {{ student.class_name }}<span v-if="student.group"> · گرووپ {{ student.group }}</span>
          </span>
          <span v-if="student.department_name" class="rounded-md bg-white border border-slate-200 px-3 py-1 font-medium">
            {{ student.department_name }}
          </span>
        </div>
      </div>

      <!-- Missing status notice -->
      <div class="px-4 sm:px-6 pt-5">
        <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3.5 text-sm sm:text-base text-amber-900 leading-relaxed">
          <span class="font-bold">تێبینی:</span>
          <span v-if="needsBloodGroup && needsPhoto" class="mr-1">
            گروپی خوێن و وێنەی باجت تۆمار نەکراون.
          </span>
          <span v-else-if="needsBloodGroup" class="mr-1">
            گروپی خوێنەکەت تۆمار نەکراوە.
          </span>
          <span v-else-if="needsPhoto" class="mr-1">
            وێنەی باجت تۆمار نەکراوە.
          </span>
        </div>
      </div>

      <form @submit.prevent="submitForm" class="p-4 sm:p-6 space-y-6">
        <!-- Blood Group -->
        <fieldset :aria-describedby="form.errors.blood_group ? 'blood_group_error' : undefined">
          <legend class="block text-base font-bold text-slate-800 mb-2.5">
            گروپی خوێن <span class="text-red-600">*</span>
          </legend>
          <div class="grid grid-cols-4 gap-2.5" role="radiogroup" aria-label="گروپی خوێن">
            <label
              v-for="bg in bloodGroups"
              :key="bg"
              class="relative flex items-center justify-center gap-2 rounded-xl border px-3 py-2.5 text-base font-bold transition cursor-pointer select-none focus-within:ring-2 focus-within:ring-[#0f2a4a] focus-within:ring-offset-2"
              :class="
                form.blood_group === bg
                  ? 'border-[#0f2a4a] bg-[#0f2a4a] text-white shadow-sm'
                  : form.errors.blood_group
                    ? 'border-red-300 bg-white text-slate-800 hover:border-[#0f2a4a]/60 hover:bg-slate-50'
                    : 'border-slate-300 bg-white text-slate-800 hover:border-[#0f2a4a]/60 hover:bg-slate-50'
              "
            >
              <input
                v-model="form.blood_group"
                type="radio"
                name="blood_group"
                :value="bg"
                class="sr-only"
              />
              <span
                class="h-4 w-4 shrink-0 rounded-full border-2 flex items-center justify-center transition"
                :class="
                  form.blood_group === bg
                    ? 'border-white bg-white'
                    : 'border-slate-400 bg-transparent'
                "
                aria-hidden="true"
              >
                <span
                  v-if="form.blood_group === bg"
                  class="h-2 w-2 rounded-full bg-[#0f2a4a]"
                />
              </span>
              <span dir="ltr">{{ bg }}</span>
            </label>
          </div>
          <p v-if="form.errors.blood_group" id="blood_group_error" class="mt-1.5 text-sm font-semibold text-red-600">
            {{ form.errors.blood_group }}
          </p>
        </fieldset>

        <!-- Live Camera & Smart Auto-Capture -->
        <div class="space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="block text-base font-bold text-slate-800">
              وێنەی ڕاستەوخۆ <span v-if="needsPhoto" class="text-red-600">*</span>
            </label>
            <div class="flex flex-wrap items-center gap-2">
              <button
                type="button"
                @click="isCameraOpen ? stopCamera() : openCamera()"
                class="inline-flex items-center gap-2 rounded-xl bg-[#0f2a4a] hover:bg-[#091c33] text-white px-4 py-2.5 text-sm sm:text-base font-semibold transition cursor-pointer"
              >
                <Camera v-if="!isCameraOpen && !form.photo" class="h-4 w-4" />
                <RefreshCw v-else-if="!isCameraOpen && form.photo" class="h-4 w-4" />
                <span>
                  {{ isCameraOpen ? 'داخستنی کامێرا' : (form.photo ? 'دووبارە گرتنی وێنە' : 'کردنەوەی کامێرا (وێنەی ڕاستەوخۆ)') }}
                </span>
              </button>
            </div>
          </div>

          <!-- Sample Photo & Capture Guidelines -->
          <div class="rounded-2xl border border-blue-200 bg-blue-50/70 p-4 flex flex-col sm:flex-row items-center gap-4">
            <!-- Visual Sample Card -->
            <div class="shrink-0 flex flex-col items-center">
              <div class="relative h-28 w-24 rounded-xl border-2 border-[#0f2a4a]/30 bg-white shadow-inner overflow-hidden flex items-end justify-center">
                <div class="pointer-events-none absolute inset-1.5 rounded-lg border border-dashed border-emerald-500/70"></div>
                <svg viewBox="0 0 100 120" class="h-full w-full" aria-hidden="true">
                  <rect width="100" height="120" fill="#ffffff" />
                  <path d="M14 120 C16 95, 32 88, 50 88 C68 88, 84 95, 86 120 Z" fill="#1e3a5f" />
                  <path d="M40 88 L50 103 L60 88 Z" fill="#ffffff" />
                  <rect x="42" y="72" width="16" height="18" rx="6" fill="#eab696" />
                  <ellipse cx="50" cy="48" rx="20" ry="25" fill="#f1c2a5" />
                  <path d="M30 44 C30 24, 70 24, 70 44 C68 32, 32 32, 30 44 Z" fill="#1e293b" />
                  <circle cx="42" cy="46" r="2.2" fill="#0f172a" />
                  <circle cx="58" cy="46" r="2.2" fill="#0f172a" />
                  <path d="M37 41 Q42 39 46 41" stroke="#1e293b" stroke-width="1.8" fill="none" stroke-linecap="round" />
                  <path d="M54 41 Q58 39 63 41" stroke="#1e293b" stroke-width="1.8" fill="none" stroke-linecap="round" />
                  <path d="M50 47 L49 54 L52 55" stroke="#c58c6e" stroke-width="1.5" fill="none" stroke-linecap="round" />
                  <path d="M44 61 Q50 64 56 61" stroke="#9a5b45" stroke-width="1.8" fill="none" stroke-linecap="round" />
                </svg>
                <span class="absolute top-1 right-1 rounded bg-emerald-600 px-1.5 py-0.5 text-[10px] font-bold text-white leading-none">
                  نموونە
                </span>
              </div>
              <span class="mt-1.5 text-xs font-bold text-emerald-700">شێوازی دروست</span>
            </div>

            <!-- Rules List -->
            <div class="flex-1 space-y-1.5 text-sm sm:text-base text-slate-800">
              <p class="font-bold text-[#0f2a4a]">مەرجەکانی وێنەگرتنی خۆکاری باج:</p>
              <ul class="space-y-1 text-sm text-slate-700 leading-relaxed list-disc pr-5">
                <li><strong>باگراوندی سپی خۆکار:</strong> هەر باگراوندێک لە پشتت بێت بە زیرەکی دەستکرد دەکرێتە سپی ساف و ڕوون.</li>
                <li><strong>ڕاستەوخۆ و ڕووبەڕوو:</strong> کامێراکە ڕاستەوخۆ ڕووی لە دەموچاوت بێت و سەرت ڕێک بێت.</li>
                <li><strong>وێنەگرتنی خۆکار (٣ چرکە):</strong> کاتێک هەموو مەرجەکان دروست بن، چرکەژمێر دێتە سەر شاشە و دوای ٣ چرکە خۆی وێنەکە دەگرێت.</li>
              </ul>
            </div>
          </div>

          <p v-if="cameraError" class="text-sm font-semibold text-amber-700">
            {{ cameraError }}
          </p>

          <!-- Live Camera Feed with Real-Time Checker & 3-Second Auto Countdown -->
          <div v-if="isCameraOpen" class="rounded-2xl border border-slate-300 bg-slate-900 p-4 text-center space-y-4">
            <!-- Dynamic Status Banner -->
            <div
              class="rounded-xl px-4 py-2.5 text-sm sm:text-base font-bold flex items-center justify-center gap-2 transition-colors"
              :class="
                allChecksPassed
                  ? 'bg-emerald-500/20 border border-emerald-400/60 text-emerald-200'
                  : 'bg-amber-500/20 border border-amber-400/60 text-amber-200'
              "
            >
              <ShieldCheck v-if="allChecksPassed" class="h-5 w-5 shrink-0 text-emerald-300" />
              <AlertCircle v-else class="h-5 w-5 shrink-0 text-amber-300" />
              <span>{{ isSegmenterLoading ? 'چالاککردنی باگراوندی سپیی خۆکار...' : guidanceMessage }}</span>
            </div>

            <!-- Video Container (4:5 Portrait) -->
            <div
              class="relative mx-auto max-w-xs overflow-hidden rounded-2xl border-2 bg-black aspect-[4/5] transition-colors duration-200"
              :class="allChecksPassed ? 'border-emerald-400 shadow-[0_0_25px_rgba(16,185,129,0.45)]' : 'border-amber-400/70'"
            >
              <video
                ref="videoRef"
                autoplay
                playsinline
                muted
                class="h-full w-full object-cover -scale-x-100"
              />

              <!-- Processing White Background Overlay (runs once on capture) -->
              <div
                v-if="isProcessingPhoto"
                class="absolute inset-0 z-20 flex flex-col items-center justify-center gap-2 bg-slate-950/70 text-white"
              >
                <div class="h-9 w-9 animate-spin rounded-full border-4 border-white/30 border-t-emerald-400"></div>
                <span class="text-sm font-bold">خەریکی سپیکردنی باگراوند...</span>
              </div>

              <!-- Frontal Face & Shoulders Framing Overlay -->
              <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center pt-2">
                <div
                  class="h-52 w-40 rounded-full border-2 shadow-[0_0_0_9999px_rgba(15,23,42,0.18)] transition-all duration-200"
                  :class="
                    allChecksPassed
                      ? 'border-emerald-400 border-solid scale-[1.01]'
                      : 'border-amber-300/90 border-dashed'
                  "
                ></div>
                <div
                  class="mt-2 h-14 w-56 rounded-t-full border-t-2 border-dashed transition-colors duration-200"
                  :class="allChecksPassed ? 'border-emerald-300/90' : 'border-white/70'"
                ></div>
              </div>

              <!-- 3-Second Countdown Ring Overlay -->
              <div
                v-if="countdown !== null"
                class="pointer-events-none absolute inset-0 flex items-center justify-center bg-slate-950/25"
              >
                <div class="relative flex h-28 w-28 items-center justify-center">
                  <svg class="h-full w-full -rotate-90" viewBox="0 0 100 100">
                    <circle
                      cx="50"
                      cy="50"
                      r="44"
                      fill="rgba(15, 23, 42, 0.55)"
                      stroke="rgba(255, 255, 255, 0.25)"
                      stroke-width="6"
                    />
                    <circle
                      cx="50"
                      cy="50"
                      r="44"
                      fill="none"
                      stroke="#34d399"
                      stroke-width="6"
                      stroke-linecap="round"
                      :stroke-dasharray="276.46"
                      :stroke-dashoffset="276.46 - (276.46 * countdownProgress) / 100"
                      class="transition-all duration-150 ease-linear"
                    />
                  </svg>
                  <span class="absolute text-5xl font-extrabold text-white drop-shadow">
                    {{ kurdishCountdown }}
                  </span>
                </div>
              </div>

              <!-- Shutter Flash -->
              <div
                v-if="shutterFlash"
                class="pointer-events-none absolute inset-0 bg-white/95 transition-opacity duration-150"
              ></div>
            </div>

            <!-- Live 4-Point Compliance Checklist -->
            <div class="grid grid-cols-2 gap-2 text-right max-w-md mx-auto">
              <div
                class="flex items-center gap-2 rounded-xl px-3 py-2 text-xs sm:text-sm font-semibold border transition-colors"
                :class="
                  checks.background
                    ? 'bg-emerald-500/15 border-emerald-400/50 text-emerald-200'
                    : 'bg-rose-500/15 border-rose-400/40 text-rose-200'
                "
              >
                <CheckCircle2 v-if="checks.background" class="h-4 w-4 shrink-0 text-emerald-400" />
                <XCircle v-else class="h-4 w-4 shrink-0 text-rose-400" />
                <span>باگراوندی سپیی خۆکار</span>
              </div>

              <div
                class="flex items-center gap-2 rounded-xl px-3 py-2 text-xs sm:text-sm font-semibold border transition-colors"
                :class="
                  checks.face
                    ? 'bg-emerald-500/15 border-emerald-400/50 text-emerald-200'
                    : 'bg-rose-500/15 border-rose-400/40 text-rose-200'
                "
              >
                <CheckCircle2 v-if="checks.face" class="h-4 w-4 shrink-0 text-emerald-400" />
                <XCircle v-else class="h-4 w-4 shrink-0 text-rose-400" />
                <span>دەموچاوی ڕووبەڕوو</span>
              </div>

              <div
                class="flex items-center gap-2 rounded-xl px-3 py-2 text-xs sm:text-sm font-semibold border transition-colors"
                :class="
                  checks.lighting
                    ? 'bg-emerald-500/15 border-emerald-400/50 text-emerald-200'
                    : 'bg-rose-500/15 border-rose-400/40 text-rose-200'
                "
              >
                <CheckCircle2 v-if="checks.lighting" class="h-4 w-4 shrink-0 text-emerald-400" />
                <XCircle v-else class="h-4 w-4 shrink-0 text-rose-400" />
                <span>ڕووناکیی گونجاو</span>
              </div>

              <div
                class="flex items-center gap-2 rounded-xl px-3 py-2 text-xs sm:text-sm font-semibold border transition-colors"
                :class="
                  checks.steady
                    ? 'bg-emerald-500/15 border-emerald-400/50 text-emerald-200'
                    : 'bg-rose-500/15 border-rose-400/40 text-rose-200'
                "
              >
                <CheckCircle2 v-if="checks.steady" class="h-4 w-4 shrink-0 text-emerald-400" />
                <XCircle v-else class="h-4 w-4 shrink-0 text-rose-400" />
                <span>جێگیری و ڕوونی</span>
              </div>
            </div>

            <div class="flex justify-center pt-1">
              <button
                type="button"
                @click="stopCamera"
                class="rounded-xl bg-slate-700 hover:bg-slate-600 text-white px-5 py-2.5 text-sm sm:text-base font-semibold transition cursor-pointer"
              >
                پاشگەزبوونەوە
              </button>
            </div>
          </div>

          <canvas ref="canvasRef" class="hidden" />
          <canvas ref="analysisCanvasRef" class="hidden" />

          <!-- Preview Area -->
          <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-slate-50 p-4">
            <div class="h-24 w-20 shrink-0 overflow-hidden rounded-xl border border-slate-300 bg-white flex items-center justify-center">
              <img
                v-if="capturedPreviewUrl"
                :src="capturedPreviewUrl"
                alt="وێنەی خوێندکار"
                class="h-full w-full object-cover"
              />
              <span v-else class="text-sm text-slate-400 text-center px-1">بێ وێنە</span>
            </div>
            <div class="text-sm text-slate-600 space-y-1">
              <p class="font-semibold text-slate-800 leading-relaxed flex items-center gap-1.5">
                <CheckCircle2 v-if="form.photo" class="h-4 w-4 shrink-0 text-emerald-600" />
                <span>
                  {{
                    form.photo
                      ? 'وێنەی ڕاستەوخۆ هەموو مەرجەکانی تێپەڕاند و بە سەرکەوتوویی گیرا.'
                      : student.badge_photo
                        ? 'وێنەی پێشوو لە سیستەم تۆمار کراوە.'
                        : 'هیچ وێنەیەک نەگیراوە.'
                  }}
                </span>
              </p>
              <p class="text-xs sm:text-sm text-slate-500">
                کامێرا بکەرەوە؛ دوای جێبەجێکردنی مەرجەکان وێنەکە بە شێوەی خۆکار لە دوای ٣ چرکە دەگیرێت.
              </p>
            </div>
          </div>

          <p v-if="form.errors.photo" class="mt-1 text-sm font-semibold text-red-600">
            {{ form.errors.photo }}
          </p>
        </div>

        <!-- Submit -->
        <div class="pt-2 flex items-center justify-end">
          <button
            type="submit"
            :disabled="form.processing || (needsPhoto && !form.photo)"
            class="w-full sm:w-auto rounded-xl bg-[#0f2a4a] hover:bg-[#091c33] disabled:opacity-50 disabled:cursor-not-allowed px-6 py-3 text-base font-bold text-white shadow transition cursor-pointer"
          >
            {{ form.processing ? 'لە کاتی پاشەکەوتکردندایە...' : 'پاشەکەوتکردن و چوونەژوورەوە' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
