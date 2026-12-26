<script setup>
import { ref, computed, watch, watchEffect, onBeforeUnmount } from 'vue'
import { useRoute } from 'vue-router'
import MAppBar from './MAppBar.vue'
import MSeg from './MSeg.vue'
import FormaPlayer from '../components/FormaPlayer.vue'
import NotFound from '../pages/NotFound.vue'
import { videoById, programs, categories, isLatin } from '../data.js'
import { playableUrl, embedUrl } from '../video.js'
import { applySeo } from '../seo.js'

const route = useRoute()
const v = computed(() => videoById(route.params.id))
watchEffect(() => {
  if (!v.value) return
  applySeo({
    title: `${v.value.title} — ${v.value.ar}`,
    description: [v.value.ar, v.value.muscles ? `العضلات: ${v.value.muscles}` : '', v.value.level ? `المستوى: ${v.value.level}` : ''].filter(Boolean).join(' · '),
    path: `/library/${v.value.id}`,
    image: v.value.img,
    type: 'video.other',
  })
})
const catLabel = computed(() => categories.find((c) => c.id === v.value?.cat)?.label)
const inPrograms = computed(() => programs.filter((p) => p.weeks.some((w) => w.pool.includes(v.value?.id))))
const tab = ref('how')
const tabs = computed(() => [
  { id: 'how', label: 'الطريقة' },
  ...(v.value?.tips?.length ? [{ id: 'tips', label: 'نصايح' }] : []),
  ...(inPrograms.value.length ? [{ id: 'progs', label: 'في البرامج' }] : []),
])

/* quick single-exercise timer with Wake Lock + Web Audio cues */
const ROUNDS = computed(() => v.value?.sets || 3)
const WORK = computed(() => v.value?.work || 40)
const REST = computed(() => v.value?.rest ?? 20)
const playing = ref(false)
watch(() => route.params.id, () => { playing.value = false; tab.value = 'how' })

const timer = ref(null) // { round, phase: 'work'|'rest'|'done', left }
let t, deadline, pausedLeft = 0, lastBeep = -1, wakeLock = null, audioCtx = null
const paused = ref(false)

function beep(freq = 660, dur = 0.1) {
  try {
    if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)()
    if (audioCtx.state === 'suspended') audioCtx.resume()
    const o = audioCtx.createOscillator(), g = audioCtx.createGain()
    o.frequency.value = freq
    g.gain.setValueAtTime(0.16, audioCtx.currentTime)
    g.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + dur)
    o.connect(g); g.connect(audioCtx.destination)
    o.start(); o.stop(audioCtx.currentTime + dur + 0.02)
  } catch { /* ignore */ }
}
async function lockScreen() { try { if ('wakeLock' in navigator && !wakeLock) wakeLock = await navigator.wakeLock.request('screen') } catch { /* ignore */ } }
function releaseScreen() { try { wakeLock?.release(); wakeLock = null } catch { /* ignore */ } }

function startTimer() {
  lockScreen()
  beep(880, 0.14)
  timer.value = { round: 1, phase: 'work', left: WORK.value }
  deadline = Date.now() + WORK.value * 1000
  lastBeep = -1
  paused.value = false
  document.body.style.overflow = 'hidden'
  clearInterval(t); t = setInterval(tick, 180)
}
function skipPhase() {
  const s = timer.value
  if (!s || s.phase === 'done') return
  if (s.phase === 'work' && s.round === ROUNDS.value) { s.phase = 'done'; clearInterval(t); releaseScreen(); beep(1174, 0.22); navigator.vibrate?.([120, 60, 120]); return }
  if (s.phase === 'work') { s.phase = 'rest'; s.left = REST.value; beep(520, 0.14) }
  else { s.phase = 'work'; s.round++; s.left = WORK.value; beep(880, 0.16) }
  deadline = Date.now() + s.left * 1000
  lastBeep = -1
  paused.value = false
  navigator.vibrate?.(80)
}
function tick() {
  if (paused.value || !timer.value) return
  const rem = Math.max(0, Math.ceil((deadline - Date.now()) / 1000))
  timer.value.left = rem
  if (rem > 0 && rem <= 3 && rem !== lastBeep) { lastBeep = rem; beep(540, 0.08) }
  if (rem === 0) skipPhase()
}
function togglePause() {
  if (paused.value) { deadline = Date.now() + pausedLeft * 1000; paused.value = false }
  else { pausedLeft = Math.max(0, (deadline - Date.now()) / 1000); paused.value = true }
}
function stopTimer() {
  clearInterval(t)
  releaseScreen()
  document.body.style.overflow = ''
  timer.value = null
}
const onKey = (e) => { if (e.key === 'Escape' && timer.value) stopTimer() }
window.addEventListener('keydown', onKey)
onBeforeUnmount(() => { clearInterval(t); releaseScreen(); document.body.style.overflow = ''; window.removeEventListener('keydown', onKey); audioCtx?.close?.().catch(() => {}) })
const RR = 88, CC = 2 * Math.PI * RR
const total = computed(() => (timer.value?.phase === 'rest' ? Math.max(1, REST.value) : Math.max(1, WORK.value)))
</script>

<template>
  <NotFound v-if="!v" />
  <div v-else class="ex m-screen with-cta">
    <div class="media">
      <template v-if="playing && v.video">
        <FormaPlayer v-if="playableUrl(v.video)" :src="playableUrl(v.video)" :poster="v.img" class="mvid" />
        <iframe v-else :src="embedUrl(v.video)" class="mvid" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen" allowfullscreen></iframe>
      </template>
      <img v-else :src="v.img" :alt="v.title" referrerpolicy="no-referrer" @click="v.video && (playing = true)" />
      <MAppBar transparent fallback="/library">
        <RouterLink :to="{ path: '/library', query: { cat: v.cat } }" class="mib glass" aria-label="تمارين شبهه">
          <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7.5" height="10" rx="2" /><rect x="13.5" y="3" width="7.5" height="10" rx="2" /><rect x="3" y="15.5" width="7.5" height="5.5" rx="2" /><rect x="13.5" y="15.5" width="7.5" height="5.5" rx="2" /></svg>
        </RouterLink>
      </MAppBar>
      <button v-if="!playing && v.video" class="play" aria-label="شغّل الفيديو" @click="playing = true">
        <svg viewBox="0 0 24 24" width="30" height="30" aria-hidden="true"><path d="M8 5v14l11-7z" fill="currentColor" /></svg>
      </button>
    </div>

    <div class="m-pad head">
      <span class="m-tag">{{ catLabel }}</span>
      <h1 :class="isLatin(v.title) ? 'en' : 'ar-h1'">{{ v.title }}</h1>
      <p v-if="v.ar && v.ar !== v.title" class="hook">{{ v.ar }}</p>
      <div class="meta-pills">
        <span v-if="v.muscles">{{ v.muscles }}</span>
        <span v-if="v.level">{{ v.level }}</span>
        <span v-if="v.equipment">{{ v.equipment }}</span>
        <span v-if="v.reps">{{ v.reps }}</span>
      </div>
    </div>

    <MSeg v-if="tabs.length > 1" v-model="tab" :options="tabs" class="seg" />
    <div class="m-pad pane">
      <template v-if="tab === 'how'">
        <div class="set">
          <div><b class="num">{{ ROUNDS }}</b><span>جولات</span></div>
          <div><b class="num">{{ WORK }}</b><span>ثانية شغل</span></div>
          <div><b class="num">{{ REST }}</b><span>ثانية راحة</span></div>
        </div>
        <p v-if="v.description" class="desc">{{ v.description }}</p>
      </template>
      <ul v-else-if="tab === 'tips'" class="tips">
        <li v-for="tip in v.tips" :key="tip">{{ tip }}</li>
      </ul>
      <div v-else class="progs">
        <RouterLink v-for="p in inPrograms" :key="p.id" :to="`/programs/${p.id}`" class="pchip">{{ p.title }} ←</RouterLink>
      </div>
      <p class="note">لو حسّيت وجع مش مجرد تعب، وقّف. ولو الوجع شديد أو مستمر، اكشف عند دكتور.</p>
    </div>

    <div class="m-cta"><button class="btn btn-primary" @click="startTimer">▶ جرّبه دلوقتي — مؤقّت</button></div>

    <!-- full-screen quick timer -->
    <Teleport to="body">
      <div v-if="timer" class="qt" :class="timer.phase" role="dialog" aria-modal="true" :aria-label="v.title">
        <header class="qt-h">
          <button class="mib" aria-label="قفل" @click="stopTimer"><svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18" /></svg></button>
          <span class="muted">جولة <span class="num">{{ timer.round }}/{{ ROUNDS }}</span></span>
        </header>
        <template v-if="timer.phase !== 'done'">
          <img :src="v.img" alt="" class="qt-img" referrerpolicy="no-referrer" />
          <span class="qt-tag">{{ timer.phase === 'work' ? 'شغل' : 'راحة' }}</span>
          <h2 :class="isLatin(v.title) ? 'en' : 'ar-h1'">{{ v.title }}</h2>
          <div class="qt-ring">
            <svg viewBox="0 0 200 200"><circle cx="100" cy="100" :r="RR" class="tk" /><circle cx="100" cy="100" :r="RR" class="pg" :stroke-dasharray="CC" :stroke-dashoffset="CC * (1 - timer.left / total)" /></svg>
            <span class="num">{{ timer.left }}</span>
          </div>
          <div class="qt-btns" dir="ltr">
            <button class="qt-main" :aria-label="paused ? 'كمّل' : 'وقف'" @click="togglePause">{{ paused ? '▶' : '❚❚' }}</button>
            <button class="qt-skip" aria-label="تخطي" @click="skipPhase">⏭</button>
          </div>
        </template>
        <div v-else class="qt-done">
          <div class="badge">✓</div>
          <h2>عاش! <span class="hl">خلّصت الـ {{ ROUNDS }} جولات</span></h2>
          <button class="btn btn-primary" @click="stopTimer">تمام</button>
          <button class="btn btn-ghost" @click="startTimer">عيده تاني</button>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<style scoped>
.media { position: relative; height: 46dvh; min-height: 290px; flex: none; background: #000; }
.media > img, .mvid { width: 100%; height: 100%; object-fit: cover; object-position: center 35%; border: 0; display: block; }
.media::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to top, var(--m-bg) 2%, transparent 42%); pointer-events: none; }
.play { position: absolute; z-index: 2; inset: 0; margin: auto; width: 72px; height: 72px; border-radius: 50%; background: var(--orange); color: #09090b; display: grid; place-items: center; box-shadow: 0 0 0 10px rgba(255, 106, 0, .25); }
.play svg { transform: translateX(2px); }
.head { display: grid; gap: 4px; margin-top: -8px; position: relative; z-index: 1; }
.head .m-tag { justify-self: start; }
.head h1 { font-size: 2.7rem; line-height: .96; justify-self: start; }
.head h1.ar-h1 { font-family: var(--f-head); font-size: 1.85rem; line-height: 1.2; }
.hook { font-size: .95rem; font-weight: 700; color: rgba(255, 255, 255, .86); }
.meta-pills { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 4px; }
.meta-pills span { padding: 4px 10px; border-radius: 999px; background: var(--m-card-2); border: 1px solid var(--m-hair); font-size: .74rem; font-weight: 700; color: var(--muted); }
.seg { margin: 14px 16px 0; }
.pane { padding-top: 14px; display: grid; gap: 12px; align-content: start; }
.set { display: grid; grid-template-columns: repeat(3, 1fr); border-radius: 20px; border: 1px solid var(--m-hair); background: var(--m-card); text-align: center; overflow: hidden; }
.set div { display: grid; padding: 13px 4px; }
.set div + div { border-inline-start: 1px solid var(--m-hair); }
.set b { font-size: 2.1rem; line-height: 1; color: var(--orange); }
.set span { font-size: .72rem; color: var(--muted); font-weight: 800; }
.desc { font-size: .9rem; color: rgba(255, 255, 255, .82); line-height: 1.75; white-space: pre-line; }
.tips { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
.tips li { display: flex; gap: 10px; font-weight: 600; font-size: .92rem; }
.tips li::before { content: '◂'; color: var(--orange); }
.progs { display: flex; flex-wrap: wrap; gap: 8px; }
.pchip { border: 1px solid rgba(255, 106, 0, .45); background: rgba(255, 106, 0, .1); color: var(--orange); border-radius: 12px; padding: 8px 14px; font-weight: 800; font-size: .88rem; }
.note { font-size: .78rem; }

.qt { position: fixed; inset: 0; z-index: 300; background: var(--m-bg); display: flex; flex-direction: column; align-items: center; gap: 8px; padding: env(safe-area-inset-top) 16px max(20px, env(safe-area-inset-bottom)); }
.qt.rest { background: radial-gradient(circle at 50% 35%, rgba(61, 220, 132, .12), var(--m-bg) 60%); }
.qt-h { width: 100%; display: flex; align-items: center; justify-content: space-between; height: 56px; font-weight: 800; }
.qt-img { width: 100%; height: 26dvh; object-fit: cover; object-position: center 40%; border-radius: 22px; }
.qt-tag { margin-top: -28px; position: relative; background: var(--orange); color: #09090b; font-family: var(--f-head); padding: 2px 14px; border-radius: 99px; }
.rest .qt-tag { background: var(--ok); }
.qt h2 { font-size: 2.2rem; line-height: 1.05; text-align: center; }
.qt h2.ar-h1 { font-family: var(--f-head); font-size: 1.7rem; }
.qt-ring { position: relative; width: min(50vw, 28dvh); aspect-ratio: 1; }
.qt-ring svg { width: 100%; height: 100%; transform: rotate(-90deg); }
.qt-ring circle { fill: none; stroke-width: 12; }
.qt-ring .tk { stroke: #1d1d26; }
.qt-ring .pg { stroke: var(--orange); stroke-linecap: round; transition: stroke-dashoffset .2s linear; }
.rest .qt-ring .pg { stroke: var(--ok); }
.qt-ring .num { position: absolute; inset: 0; display: grid; place-items: center; font-size: clamp(3.8rem, 17vw, 5.2rem); }
.qt-btns { margin-top: auto; display: flex; align-items: center; gap: 14px; }
.qt-main { width: 76px; height: 76px; border-radius: 50%; background: var(--orange); color: #09090b; font-size: 1.6rem; font-weight: 900; }
.qt-skip { width: 52px; height: 52px; border-radius: 50%; background: var(--m-card-2); border: 1px solid var(--m-hair); font-size: 1.1rem; }
.qt-done { margin: auto 0; display: grid; gap: 12px; justify-items: center; text-align: center; width: 100%; }
.qt-done .badge { width: 92px; height: 92px; border-radius: 28px; background: var(--orange); color: #09090b; display: grid; place-items: center; font-size: 2.8rem; font-weight: 900; }
.qt-done h2 { font-size: 2rem; }
.qt-done .btn { width: 100%; }
</style>
