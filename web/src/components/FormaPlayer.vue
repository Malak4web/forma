<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue'
import { driveId } from '../video.js'

const props = defineProps({
  src: { type: String, required: true },
  poster: { type: String, default: '' },
})

const wrap = ref(null)
const el = ref(null)
const paused = ref(false)
const muted = ref(true)
const slow = ref(false)
const loading = ref(true)
const failed = ref(false)
const retryKey = ref(0)
const cur = ref(0)
const dur = ref(0)
const showCtrl = ref(true)
let hideTimer = null

const isCrossOrigin = computed(() => Boolean(driveId(props.src)) || /^https?:\/\//i.test(props.src))
const pct = computed(() => (dur.value > 0 ? Math.min(100, (cur.value / dur.value) * 100) : 0))

function bumpCtrl() {
  showCtrl.value = true
  clearTimeout(hideTimer)
  if (!paused.value) hideTimer = setTimeout(() => (showCtrl.value = false), 2500)
}

watch(() => props.src, () => {
  paused.value = false
  loading.value = true
  failed.value = false
  cur.value = 0
  dur.value = 0
  slow.value = false
  bumpCtrl()
})

function toggle() {
  const v = el.value
  if (!v || failed.value) return
  if (v.paused) v.play().catch(() => { paused.value = true; loading.value = false })
  else v.pause()
  bumpCtrl()
}

function toggleMute() {
  const v = el.value
  if (!v) return
  muted.value = !muted.value
  v.muted = muted.value
  bumpCtrl()
}

function toggleSlow() {
  const v = el.value
  if (!v) return
  slow.value = !slow.value
  v.playbackRate = slow.value ? 0.5 : 1
  bumpCtrl()
}

function seek(e) {
  const v = el.value
  if (!v || !dur.value) return
  const rect = e.currentTarget.getBoundingClientRect()
  const ratio = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width))
  v.currentTime = ratio * dur.value
  cur.value = v.currentTime
  bumpCtrl()
}

function fullscreen() {
  const target = wrap.value || el.value
  if (!target) return
  if (document.fullscreenElement) document.exitFullscreen?.().catch(() => {})
  else if (target.requestFullscreen) target.requestFullscreen().catch(() => {})
  else el.value?.webkitEnterFullscreen?.()
  bumpCtrl()
}

function onKey(e) {
  if (e.code === 'Space' || e.key === 'k' || e.key === 'K') { e.preventDefault(); toggle() }
  else if (e.key === 'm' || e.key === 'M') { e.preventDefault(); toggleMute() }
}

function retry() {
  failed.value = false
  loading.value = true
  retryKey.value++
}

onBeforeUnmount(() => clearTimeout(hideTimer))
</script>

<template>
  <div ref="wrap" class="fp" :class="{ paused, ui: showCtrl || paused }" tabindex="0" @mousemove="bumpCtrl" @keydown="onKey">
    <video
      :key="`${src}#${retryKey}`"
      ref="el"
      :src="src"
      :poster="poster || undefined"
      :crossorigin="isCrossOrigin ? 'anonymous' : undefined"
      class="fp-v"
      autoplay
      loop
      :muted="muted"
      playsinline
      preload="auto"
      disablepictureinpicture
      controlslist="nodownload noremoteplayback"
      @click="toggle"
      @contextmenu.prevent
      @loadedmetadata="dur = el?.duration || 0"
      @timeupdate="cur = el?.currentTime || 0"
      @playing="paused = false; loading = false; failed = false; bumpCtrl()"
      @pause="paused = true; showCtrl = true"
      @canplay="loading = false"
      @waiting="loading = true"
      @error="loading = false; failed = true"
    ></video>

    <div v-if="loading && !failed" class="fp-spin" aria-hidden="true"><span></span></div>

    <div v-if="failed" class="fp-err" role="status" aria-live="polite">
      <p>الفيديو محمّلش — جرّب تاني</p>
      <button type="button" class="btn btn-primary btn-sm" @click="retry">إعادة المحاولة</button>
    </div>

    <template v-else>
      <button
        v-if="paused"
        type="button"
        class="fp-center"
        aria-label="شغّل الفيديو"
        @click.stop="toggle"
      >
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z" fill="currentColor" /></svg>
      </button>

      <div class="fp-bar" dir="ltr" @click.stop>
        <button type="button" class="fp-ic" :aria-label="paused ? 'تشغيل' : 'إيقاف'" @click="toggle">
          <svg v-if="paused" viewBox="0 0 24 24"><path d="M8 5v14l11-7z" fill="currentColor" /></svg>
          <svg v-else viewBox="0 0 24 24"><rect x="6" y="5" width="4" height="14" rx="1" fill="currentColor" /><rect x="14" y="5" width="4" height="14" rx="1" fill="currentColor" /></svg>
        </button>

        <div class="fp-track" role="slider" :aria-valuenow="Math.round(pct)" aria-valuemin="0" aria-valuemax="100" aria-label="الوقت" @click="seek">
          <i :style="{ width: pct + '%' }"></i>
        </div>

        <button type="button" class="fp-pill" :class="{ on: slow }" aria-label="سرعة بطيئة" @click="toggleSlow">{{ slow ? '0.5×' : '1×' }}</button>
        <button type="button" class="fp-ic" :aria-label="muted ? 'شغّل الصوت' : 'اكتم الصوت'" @click="toggleMute">
          <svg v-if="muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"><path d="M11 5L6 9H2v6h4l5 4V5zM22 9l-6 6M16 9l6 6" /></svg>
          <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"><path d="M11 5L6 9H2v6h4l5 4V5zM15.5 8.5a5 5 0 0 1 0 7M19 5a9 9 0 0 1 0 14" /></svg>
        </button>
        <button type="button" class="fp-ic" aria-label="ملء الشاشة" @click="fullscreen">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3" /></svg>
        </button>
      </div>
    </template>
  </div>
</template>

<style scoped>
.fp { position: relative; width: 100%; height: 100%; background: #000; overflow: hidden; user-select: none; outline: none; }
.fp-v { width: 100%; height: 100%; object-fit: cover; display: block; cursor: pointer; }
.fp-spin { position: absolute; inset: 0; display: grid; place-items: center; pointer-events: none; background: rgba(0, 0, 0, .35); }
.fp-spin span { width: 42px; height: 42px; border-radius: 50%; border: 4px solid rgba(255, 255, 255, .2); border-top-color: var(--orange); animation: fp-rot .8s linear infinite; }
@keyframes fp-rot { to { transform: rotate(360deg); } }

.fp-center {
  position: absolute; inset: 0; margin: auto; width: 72px; height: 72px; border-radius: 50%;
  background: var(--orange); color: #0a0a0a; display: grid; place-items: center;
  box-shadow: 0 0 0 10px rgba(255, 106, 0, .25); transition: transform .15s;
}
.fp-center:active { transform: scale(.92); }
.fp-center svg { width: 30px; height: 30px; transform: translateX(2px); }

.fp-bar {
  position: absolute; inset-inline: 8px; bottom: 8px;
  display: flex; align-items: center; gap: 6px; padding: 6px 8px; border-radius: 12px;
  background: rgba(10, 10, 10, .78); backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,.12);
  opacity: 0; transform: translateY(6px); pointer-events: none; transition: opacity .2s, transform .2s;
}
.fp.ui .fp-bar { opacity: 1; transform: translateY(0); pointer-events: auto; }
.fp-ic { width: 32px; height: 32px; flex: none; border-radius: 8px; display: grid; place-items: center; color: #fff; }
.fp-ic:hover { color: var(--orange); }
.fp-ic svg { width: 18px; height: 18px; }
.fp-pill { flex: none; padding: 0 7px; height: 26px; border-radius: 6px; font-family: var(--f-num); font-size: .9rem; color: #fff; background: rgba(255,255,255,.12); }
.fp-pill.on { background: var(--orange); color: #0a0a0a; }
.fp-track { flex: 1; height: 20px; display: flex; align-items: center; cursor: pointer; }
.fp-track::before { content: ''; position: relative; width: 100%; height: 4px; border-radius: 99px; background: rgba(255,255,255,.22); display: none; }
.fp-track { position: relative; }
.fp-track i { display: block; height: 4px; border-radius: 99px; background: var(--orange); position: relative; z-index: 1; }
.fp-track::after { content: ''; position: absolute; inset-inline: 0; top: 50%; height: 4px; translate: 0 -50%; border-radius: 99px; background: rgba(255,255,255,.22); }

.fp-err { position: absolute; inset: 0; display: grid; place-content: center; justify-items: center; gap: 12px; padding: 20px; text-align: center; background: rgba(0, 0, 0, .82); }
.fp-err p { font-weight: 700; font-size: .95rem; }
</style>
