<script setup>
import { ref, computed, watch } from 'vue'
import { driveId } from '../video.js'

const props = defineProps({
  src: { type: String, required: true },
  poster: { type: String, default: '' },
})

const el = ref(null)
const paused = ref(false)
const loading = ref(true)
const failed = ref(false)
const retryKey = ref(0)

const isCrossOrigin = computed(() => Boolean(driveId(props.src)) || /^https?:\/\//i.test(props.src))

watch(() => props.src, () => {
  paused.value = false
  loading.value = true
  failed.value = false
})

function toggle() {
  const v = el.value
  if (!v || failed.value) return
  if (v.paused) v.play().catch(() => {})
  else v.pause()
}

function retry() {
  failed.value = false
  loading.value = true
  retryKey.value++
}
</script>

<template>
  <div class="fp" :class="{ paused }">
    <video
      :key="`${src}#${retryKey}`"
      ref="el"
      :src="src"
      :poster="poster || undefined"
      :crossorigin="isCrossOrigin ? 'anonymous' : undefined"
      class="fp-v"
      autoplay
      loop
      muted
      playsinline
      preload="auto"
      disablepictureinpicture
      controlslist="nodownload nofullscreen noremoteplayback"
      @click="toggle"
      @contextmenu.prevent
      @playing="paused = false; loading = false; failed = false"
      @pause="paused = true"
      @canplay="loading = false"
      @waiting="loading = true"
      @error="loading = false; failed = true"
    ></video>

    <div v-if="loading && !failed" class="fp-spin" aria-hidden="true"><span></span></div>

    <div v-if="failed" class="fp-err">
      <p>الفيديو محمّلش — جرّب تاني</p>
      <button type="button" class="btn btn-primary btn-sm" @click="retry">إعادة المحاولة</button>
    </div>

    <button
      v-else
      type="button"
      class="fp-btn"
      :class="{ center: paused }"
      :aria-label="paused ? 'شغّل الفيديو' : 'وقّف الفيديو مؤقتًا'"
      @click.stop="toggle"
    >
      <svg v-if="paused" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z" fill="currentColor" /></svg>
      <svg v-else viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="5" width="4" height="14" rx="1" fill="currentColor" /><rect x="14" y="5" width="4" height="14" rx="1" fill="currentColor" /></svg>
    </button>
  </div>
</template>

<style scoped>
.fp { position: relative; width: 100%; height: 100%; background: #000; overflow: hidden; user-select: none; }
.fp-v { width: 100%; height: 100%; object-fit: cover; display: block; cursor: pointer; }
.fp-spin { position: absolute; inset: 0; display: grid; place-items: center; pointer-events: none; background: rgba(0, 0, 0, .35); }
.fp-spin span { width: 42px; height: 42px; border-radius: 50%; border: 4px solid rgba(255, 255, 255, .2); border-top-color: var(--orange); animation: fp-rot .8s linear infinite; }
@keyframes fp-rot { to { transform: rotate(360deg); } }

.fp-btn {
  position: absolute;
  inset: auto 0 16px 0;
  margin-inline: auto;
  width: 52px;
  height: 52px;
  border-radius: 50%;
  border: 2px solid rgba(255, 255, 255, .85);
  background: rgba(10, 10, 10, .72);
  color: #fff;
  display: grid;
  place-items: center;
  cursor: pointer;
  backdrop-filter: blur(4px);
  transition: transform .15s, background-color .15s, border-color .15s, color .15s;
}
.fp-btn svg { width: 22px; height: 22px; }
.fp-btn:hover { border-color: var(--orange); color: var(--orange); }
.fp-btn:active { transform: scale(.93); }

.fp-btn.center {
  inset: 0;
  margin: auto;
  width: 76px;
  height: 76px;
  border-color: var(--orange);
  background: var(--orange);
  color: #0a0a0a;
  box-shadow: 0 0 0 10px rgba(255, 106, 0, .25);
}
.fp-btn.center svg { width: 32px; height: 32px; transform: translateX(2px); }

.fp-err { position: absolute; inset: 0; display: grid; place-content: center; justify-items: center; gap: 12px; padding: 20px; text-align: center; background: rgba(0, 0, 0, .82); }
.fp-err p { font-weight: 700; font-size: .95rem; }
</style>
