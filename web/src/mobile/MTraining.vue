<script setup>
import { ref, reactive, computed, watch, watchEffect, onBeforeUnmount } from 'vue'
import { useRoute } from 'vue-router'
import MAppBar from './MAppBar.vue'
import MSeg from './MSeg.vue'
import FormaPlayer from '../components/FormaPlayer.vue'
import NotFound from '../pages/NotFound.vue'
import { trainingBySlug, trainingDay, fmtRest, PLACE, WEEKDAYS, shortKey } from '../training/data.js'
import { driveVideoFor } from '../training/videos.js'
import { videoById } from '../data.js'
import { applySeo } from '../seo.js'

const route = useRoute()
const t = computed(() => trainingBySlug(route.params.slug))
watchEffect(() => {
  if (!t.value) return
  applySeo({ title: `نظام ${t.value.name} — 4 أسابيع بالفيديو`, description: t.value.tagline, path: `/training/${t.value.slug}` })
})

const tab = ref('plan')
const tabs = [{ id: 'plan', label: 'التمرين' }, { id: 'split', label: 'الأسبوع' }, { id: 'prog', label: 'التطوّر' }]
const week = ref(1)
const day = ref(1)
const KEY = (s) => `forma:training:${s}`
const saved = reactive({ done: [] })
const isTraining = (n) => !trainingDay(t.value, n).rest
const trainingDays = computed(() => (t.value ? Array.from({ length: 28 }, (_, i) => i + 1).filter(isTraining) : []))

watch(t, (v) => {
  if (!v) return
  let s = {}
  try { s = JSON.parse(localStorage.getItem(KEY(v.slug)) || '{}') } catch { /* ignore */ }
  saved.done = s.done || []
  const first = trainingDays.value.find((n) => !saved.done.includes(n)) || 1
  day.value = first
  week.value = Math.ceil(first / 7)
}, { immediate: true })
watch(saved, () => { if (!t.value) return; try { localStorage.setItem(KEY(t.value.slug), JSON.stringify(saved)) } catch { /* ignore */ } }, { deep: true })

const weekDays = computed(() => Array.from({ length: 7 }, (_, i) => (week.value - 1) * 7 + i + 1))
const plan = computed(() => (t.value ? trainingDay(t.value, day.value) : null))
const isDone = computed(() => saved.done.includes(day.value))
const toggleDone = () => { const i = saved.done.indexOf(day.value); i >= 0 ? saved.done.splice(i, 1) : saved.done.push(day.value) }
const doneCount = computed(() => saved.done.filter((n) => trainingDays.value.includes(n)).length)

/* inline video modal */
const activeVideo = ref(null)
function openVideo(x) {
  const d = driveVideoFor(x.n)
  if (d) { activeVideo.value = { name: x.n, sets: x.sets, reps: x.reps, rest: x.rest, note: x.note, stream: d.stream, thumb: d.thumb }; return }
  const lv = x.vid ? videoById(x.vid) : null
  if (lv?.video) activeVideo.value = { name: x.n, sets: x.sets, reps: x.reps, rest: x.rest, note: x.note, stream: lv.video, thumb: lv.img }
}

/* floating rest timer */
const restLeft = ref(0)
let restInt = null
function startRest(secs) {
  const s = Number(secs) || 60
  clearInterval(restInt)
  restLeft.value = s
  restInt = setInterval(() => {
    restLeft.value--
    if (restLeft.value <= 0) { clearInterval(restInt); navigator.vibrate?.([120, 60, 120]) }
  }, 1000)
}
function stopRest() { clearInterval(restInt); restLeft.value = 0 }
onBeforeUnmount(stopRest)
</script>

<template>
  <NotFound v-if="!t" />
  <div v-else class="m-screen">
    <MAppBar :title="t.name" :subtitle="`${doneCount}/${trainingDays.length} حصة · ${PLACE[t.place]}`" fallback="/training" />

    <div class="m-pad" style="padding-top: 8px"><MSeg v-model="tab" :options="tabs" /></div>

    <section v-if="tab === 'plan'" class="m-pad m-stack pane">
      <div class="wchips">
        <button v-for="w in 4" :key="w" :class="{ on: week === w }" @click="week = w; day = (w - 1) * 7 + 1">أسبوع {{ w }}</button>
      </div>
      <div class="drow">
        <button v-for="n in weekDays" :key="n" class="db" :class="{ on: day === n, done: saved.done.includes(n), rest: trainingDay(t, n).rest }" @click="day = n">
          <span class="num">{{ n }}</span>
          <small>{{ trainingDay(t, n).rest ? 'راحة' : shortKey(trainingDay(t, n).key) }}</small>
        </button>
      </div>

      <div v-if="plan" class="m-card day-box">
        <header class="dh">
          <div>
            <small class="amber">أسبوع {{ week }} · يوم {{ day }}</small>
            <h2>{{ plan.rest ? 'يوم راحة' : plan.title }}</h2>
          </div>
          <button v-if="!plan.rest" type="button" class="btn btn-sm" :class="isDone ? 'btn-primary' : 'btn-ghost'" @click="toggleDone">
            {{ isDone ? '✓ خلص' : 'علّم خلص' }}
          </button>
        </header>

        <p v-if="plan.rest" class="muted" style="font-size: .88rem">ارتاح واشرب مية كويس — العضلة بتكبر يوم الراحة.</p>
        <ul v-else class="exs">
          <li v-for="(x, i) in plan.items" :key="i" class="ex-r">
            <button v-if="driveVideoFor(x.n)" type="button" class="thb" @click="openVideo(x)">
              <img :src="driveVideoFor(x.n).thumb" alt="" loading="lazy" referrerpolicy="no-referrer" />
              <span>▶</span>
            </button>
            <span v-else class="idx num">{{ i + 1 }}</span>
            <div class="ex-b" @click="openVideo(x)">
              <b class="en">{{ x.n }}</b>
              <small v-if="x.note" class="muted">{{ x.note }}</small>
            </div>
            <div class="ex-sr">
              <span class="sr num">{{ x.sets ? `${x.sets}×${x.reps}` : x.reps }}</span>
              <button v-if="x.rest" type="button" class="rest-btn" @click="startRest(x.rest)">⏱ {{ fmtRest(x.rest) }}</button>
            </div>
          </li>
        </ul>
      </div>
    </section>

    <section v-else-if="tab === 'split'" class="m-pad pane">
      <div class="m-card sp-list">
        <div v-for="(k, i) in t.split" :key="i" class="sp-r" :class="{ rest: k === 'rest' }">
          <small class="amber">{{ WEEKDAYS[i] }}</small>
          <b>{{ k === 'rest' ? 'راحة' : (t.days[k]?.title || k) }}</b>
        </div>
      </div>
    </section>

    <section v-else class="m-pad m-stack pane">
      <div v-for="(w, i) in t.weeks" :key="i" class="m-card wk-c" :class="{ cur: week === i + 1 }">
        <span class="num amber">0{{ i + 1 }}</span>
        <div><b>{{ w.t }}</b><p class="muted">{{ w.d }}</p></div>
      </div>
    </section>

    <!-- Floating Rest Timer Pill -->
    <div v-if="restLeft > 0" class="rest-fab">
      <span>⏱ راحة: <b class="num">{{ restLeft }}</b> ثانية</span>
      <button type="button" @click="stopRest">إيقاف</button>
    </div>

    <!-- Video Lightbox -->
    <Teleport to="body">
      <div v-if="activeVideo" class="vm" role="dialog" aria-modal="true" @click.self="activeVideo = null">
        <div class="vb">
          <header class="vh">
            <b class="en">{{ activeVideo.name }}</b>
            <button type="button" class="mib" @click="activeVideo = null">✕</button>
          </header>
          <div class="vf"><FormaPlayer :src="activeVideo.stream" :poster="activeVideo.thumb" /></div>
          <p v-if="activeVideo.note" class="vn">{{ activeVideo.note }}</p>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<style scoped>
.pane { padding-top: 12px; padding-bottom: 84px; }
.wchips { display: flex; gap: 6px; }
.wchips button { flex: 1; padding: 8px 4px; border-radius: 12px; background: var(--m-card); border: 1px solid var(--m-hair); font-size: .78rem; font-weight: 800; color: var(--muted); }
.wchips button.on { background: var(--orange); border-color: var(--orange); color: #09090b; }
.drow { display: grid; grid-template-columns: repeat(7, 1fr); gap: 5px; }
.db { aspect-ratio: 1; border-radius: 12px; background: var(--m-card); border: 1px solid var(--m-hair); display: grid; place-content: center; justify-items: center; color: var(--muted); }
.db .num { font-size: 1.2rem; line-height: 1; }
.db small { font-size: .56rem; font-weight: 800; }
.db.rest { border-style: dashed; }
.db.done { border-color: rgba(61, 220, 132, .5); color: var(--ok); }
.db.on { background: var(--orange); border-color: var(--orange); color: #09090b; }

.day-box { padding: 15px; display: grid; gap: 12px; }
.dh { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.dh small { font-size: .74rem; font-weight: 800; display: block; }
.dh h2 { font-family: var(--f-body); font-weight: 900; font-size: 1.12rem; }
.exs { list-style: none; margin: 0; padding: 0; display: grid; }
.ex-r { display: flex; align-items: center; gap: 10px; padding: 11px 0; border-top: 1px solid var(--m-hair); }
.thb { position: relative; width: 46px; height: 58px; border-radius: 10px; overflow: hidden; flex: none; background: #000; border: 1px solid var(--m-hair-2); }
.thb img { width: 100%; height: 100%; object-fit: cover; }
.thb span { position: absolute; inset: 0; display: grid; place-items: center; background: rgba(0, 0, 0, .35); color: #fff; font-size: .85rem; }
.idx { width: 32px; text-align: center; font-size: 1.4rem; color: var(--orange); flex: none; }
.ex-b { flex: 1; min-width: 0; display: grid; gap: 2px; cursor: pointer; }
.ex-b b { font-size: 1.05rem; line-height: 1.1; justify-self: start; }
.ex-b small { font-size: .74rem; line-height: 1.4; }
.ex-sr { display: grid; justify-items: end; gap: 4px; flex: none; }
.sr { padding: 2px 8px; border-radius: 8px; background: var(--orange); color: #09090b; font-size: 1.1rem; line-height: 1.2; }
.rest-btn { font-size: .68rem; font-weight: 800; color: var(--amber); padding: 2px 6px; border-radius: 6px; background: rgba(255, 176, 0, .12); }

.sp-list { padding: 4px 14px; display: grid; }
.sp-r { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; font-size: .9rem; }
.sp-r + .sp-r { border-top: 1px solid var(--m-hair); }
.sp-r.rest b { color: var(--muted); }
.wk-c { padding: 14px; display: flex; gap: 12px; align-items: flex-start; }
.wk-c.cur { border-color: var(--orange); }
.wk-c .num { font-size: 2rem; line-height: .9; }
.wk-c b { font-size: .95rem; display: block; margin-bottom: 3px; }
.wk-c p { font-size: .82rem; line-height: 1.6; }

.rest-fab { position: fixed; z-index: 65; inset-inline: 16px; bottom: max(16px, env(safe-area-inset-bottom)); display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; border-radius: 18px; background: var(--ok); color: #09090b; font-weight: 900; box-shadow: 0 12px 28px rgba(0, 0, 0, .6); }
.rest-fab .num { font-size: 1.4rem; }
.rest-fab button { padding: 4px 12px; border-radius: 99px; background: #09090b; color: #fff; font-weight: 800; font-size: .78rem; }

.vm { position: fixed; inset: 0; z-index: 400; background: rgba(0, 0, 0, .88); backdrop-filter: blur(8px); display: grid; place-items: center; padding: 14px; }
.vb { width: min(380px, 100%); background: var(--m-card); border: 1px solid var(--m-hair-2); border-radius: 22px; overflow: hidden; display: flex; flex-direction: column; }
.vh { display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; border-bottom: 1px solid var(--m-hair); }
.vh b { font-size: 1.3rem; }
.vf { position: relative; aspect-ratio: 9/16; max-height: 68dvh; background: #000; }
.vn { padding: 10px 14px; font-size: .82rem; color: var(--muted); }
</style>
