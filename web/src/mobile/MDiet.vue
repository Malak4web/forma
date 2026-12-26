<script setup>
import { ref, reactive, computed, watch, watchEffect } from 'vue'
import { useRoute } from 'vue-router'
import MAppBar from './MAppBar.vue'
import MSeg from './MSeg.vue'
import NotFound from '../pages/NotFound.vue'
import { dietBySlug, dietDay, CYCLE_LABEL } from '../diets/data.js'
import { store, toast } from '../stores/app.js'
import { applySeo } from '../seo.js'

const route = useRoute()
const d = computed(() => dietBySlug(route.params.slug))
watchEffect(() => {
  if (!d.value) return
  applySeo({ title: `نظام ${d.value.name} — خطة 30 يوم`, description: d.value.tagline, path: `/diets/${d.value.slug}` })
})

const tab = ref('plan')
const tabs = [
  { id: 'plan', label: 'خطة 30 يوم' },
  { id: 'rules', label: 'مسموح/ممنوع' },
  { id: 'shop', label: 'المشتريات' },
  { id: 'info', label: 'عن النظام' },
]

const week = ref(1)
const day = ref(1)
const KEY = (s) => `forma:diet:${s}`
const saved = reactive({ done: [], shop: [] })
watch(d, (v) => {
  if (!v) return
  let s = {}
  try { s = JSON.parse(localStorage.getItem(KEY(v.slug)) || '{}') } catch { /* ignore */ }
  saved.done = s.done || []
  saved.shop = s.shop || []
  const first = Array.from({ length: 30 }, (_, i) => i + 1).find((n) => !saved.done.includes(n)) || 1
  day.value = first
  week.value = Math.ceil(first / 7)
}, { immediate: true })
watch(saved, () => { if (!d.value) return; try { localStorage.setItem(KEY(d.value.slug), JSON.stringify(saved)) } catch { /* ignore */ } }, { deep: true })

const weekDays = computed(() => Array.from({ length: week.value === 5 ? 2 : 7 }, (_, i) => (week.value - 1) * 7 + i + 1))
const plan = computed(() => (d.value ? dietDay(d.value, day.value) : null))
const isDone = computed(() => saved.done.includes(day.value))
const toggleDone = () => { const i = saved.done.indexOf(day.value); i >= 0 ? saved.done.splice(i, 1) : saved.done.push(day.value) }
const nextDay = () => { if (day.value < 30) { day.value++; week.value = Math.ceil(day.value / 7) } }
const toggleShop = (item) => { const i = saved.shop.indexOf(item); i >= 0 ? saved.shop.splice(i, 1) : saved.shop.push(item) }
const clearShop = () => { saved.shop.splice(0, saved.shop.length); toast('اتفضّت القائمة') }
const target = computed(() => store.calc?.kcal || null)
const scale = computed(() => (target.value && plan.value && !d.value?.noKcal ? Math.round(((target.value - plan.value.kcal) / plan.value.kcal) * 100) : null))
const cycleLabels = computed(() => d.value?.cycleLabels || CYCLE_LABEL)
</script>

<template>
  <NotFound v-if="!d" />
  <div v-else class="m-screen with-cta">
    <MAppBar :title="d.name" :subtitle="`${saved.done.length}/30 يوم خلصوا`" fallback="/diets" />

    <!-- Top Spec Pills -->
    <div class="m-pad top-sp">
      <div class="m-card spec">
        <div v-if="d.macros">
          <b class="num amber">{{ d.macros.p }}%</b><span>بروتين</span>
        </div>
        <div v-if="d.macros">
          <b class="num">{{ d.macros.c }}%</b><span>كارب</span>
        </div>
        <div v-if="d.macros">
          <b class="num hl">{{ d.macros.f }}%</b><span>دهون</span>
        </div>
        <div v-else class="nk"><b>من غير سعرات</b><span>كُل لما تجوع</span></div>
        <div><b class="lvl">{{ d.level }}</b><span>المستوى</span></div>
      </div>
    </div>

    <div class="m-pad" style="padding-top: 10px"><MSeg v-model="tab" :options="tabs" /></div>

    <!-- TAB 1: 30-DAY PLAN -->
    <section v-if="tab === 'plan'" class="m-pad m-stack pane">
      <div class="wchips">
        <button v-for="w in 5" :key="w" :class="{ on: week === w }" @click="week = w; day = (w - 1) * 7 + 1">أسبوع {{ w }}</button>
      </div>

      <div class="drow">
        <button v-for="n in weekDays" :key="n" class="db" :class="{ on: day === n, done: saved.done.includes(n) }" @click="day = n">
          <span class="num">{{ n }}</span>
          <small v-if="saved.done.includes(n)">✓</small>
        </button>
      </div>

      <div v-if="plan" class="m-card day-box">
        <header class="dh">
          <div>
            <small class="amber">اليوم {{ day }} من 30 <template v-if="plan.type">· {{ cycleLabels[plan.type] || plan.type }}</template></small>
            <h2>وجبات اليوم</h2>
          </div>
          <div v-if="!d.noKcal" class="kc">
            <b class="num">{{ target || plan.kcal }}</b>
            <span>سعرة</span>
          </div>
        </header>

        <p v-if="scale && Math.abs(scale) >= 5" class="sc-note">
          حسب سعراتك: {{ scale > 0 ? 'زوّد' : 'قلّل' }} كل وجبة ~<b class="num">{{ Math.abs(scale) }}%</b>.
        </p>

        <ul class="mlist">
          <li v-for="(m, i) in plan.meals" :key="i">
            <span class="ml-k">{{ m.label }}</span>
            <span class="ml-n">{{ m.n }}</span>
            <span v-if="!d.noKcal && m.kcal" class="num ml-c">{{ target ? Math.round((m.kcal * target) / plan.kcal) : m.kcal }}</span>
          </li>
        </ul>

        <div class="df">
          <button type="button" class="btn btn-sm" :class="isDone ? 'btn-primary' : 'btn-ghost'" @click="toggleDone">
            {{ isDone ? '✓ خلصت اليوم' : 'علّم إن اليوم خلص' }}
          </button>
          <button v-if="day < 30" type="button" class="btn btn-ghost btn-sm" @click="nextDay">اليوم الجاي ←</button>
        </div>
      </div>
    </section>

    <!-- TAB 2: EAT / AVOID -->
    <section v-else-if="tab === 'rules'" class="m-pad m-stack pane">
      <div class="m-card rbox yes">
        <h3>✓ مسموح تاكل</h3>
        <ul><li v-for="x in d.eat" :key="x">{{ x }}</li></ul>
      </div>
      <div class="m-card rbox no">
        <h3>✕ ابعد عن</h3>
        <ul><li v-for="x in d.avoid" :key="x">{{ x }}</li></ul>
      </div>
    </section>

    <!-- TAB 3: SHOPPING LIST -->
    <section v-else-if="tab === 'shop'" class="m-pad m-stack pane">
      <div class="sh-h">
        <span class="muted">جبت <b class="num amber">{{ saved.shop.length }}</b> من <b class="num">{{ (d.shopping || []).length }}</b></span>
        <button v-if="saved.shop.length" type="button" class="clr-sh" @click="clearShop">فضّي القائمة</button>
      </div>
      <div class="m-card sh-list">
        <button v-for="item in d.shopping || []" :key="item" type="button" class="sh-row" :class="{ got: saved.shop.includes(item) }" @click="toggleShop(item)">
          <span class="chk">{{ saved.shop.includes(item) ? '✓' : '' }}</span>
          <span>{{ item }}</span>
        </button>
      </div>
    </section>

    <!-- TAB 4: ABOUT -->
    <section v-else class="m-pad m-stack pane">
      <div class="m-card ibox">
        <h3>بيشتغل إزاي؟</h3>
        <ol><li v-for="s in d.how" :key="s.t"><b>{{ s.t }}:</b> {{ s.d }}</li></ol>
      </div>
      <div v-if="d.tips?.length" class="m-card ibox">
        <h3>نصايح مهمة</h3>
        <ul><li v-for="tp in d.tips" :key="tp">{{ tp }}</li></ul>
      </div>
      <div v-if="d.warn" class="warn-b">
        <b>⚠️ تنبيه طبي</b>
        <p>{{ d.warn }}</p>
      </div>
    </section>

    <div class="m-cta">
      <RouterLink to="/calculator" class="btn btn-primary">ظبّط النظام على سعراتك ←</RouterLink>
    </div>
  </div>
</template>

<style scoped>
.top-sp { padding-top: 8px; }
.spec { display: grid; grid-template-columns: repeat(4, 1fr); text-align: center; padding: 10px 4px; }
.spec > div { display: grid; place-items: center; gap: 2px; }
.spec > div + div { border-inline-start: 1px solid var(--m-hair); }
.spec b { font-size: 1.45rem; line-height: 1; }
.spec .lvl { font-size: .88rem; font-weight: 900; color: #fff; }
.spec .nk { grid-column: span 3; }
.spec .nk b { font-size: 1rem; color: var(--amber); }
.spec span { font-size: .68rem; color: var(--muted); font-weight: 800; }

.pane { padding-top: 12px; padding-bottom: 20px; }
.wchips { display: flex; gap: 6px; overflow-x: auto; scrollbar-width: none; }
.wchips::-webkit-scrollbar { display: none; }
.wchips button { flex: none; padding: 7px 13px; border-radius: 999px; background: var(--m-card); border: 1px solid var(--m-hair); font-size: .78rem; font-weight: 800; color: var(--muted); }
.wchips button.on { background: var(--orange); border-color: var(--orange); color: #09090b; }

.drow { display: grid; grid-template-columns: repeat(7, 1fr); gap: 6px; }
.db { aspect-ratio: 1; border-radius: 13px; background: var(--m-card); border: 1px solid var(--m-hair); display: grid; place-content: center; justify-items: center; color: var(--muted); }
.db .num { font-size: 1.25rem; line-height: 1; }
.db small { font-size: .6rem; color: var(--ok); font-weight: 900; }
.db.done { border-color: rgba(61, 220, 132, .45); color: #fff; }
.db.on { background: var(--orange); border-color: var(--orange); color: #09090b; }
.db.on small { color: #09090b; }

.day-box { padding: 16px; display: grid; gap: 12px; }
.dh { display: flex; justify-content: space-between; align-items: flex-end; gap: 8px; }
.dh small { font-size: .75rem; font-weight: 800; display: block; }
.dh h2 { font-family: var(--f-body); font-weight: 900; font-size: 1.15rem; }
.kc { display: grid; justify-items: end; line-height: 1; }
.kc b { font-size: 2rem; color: var(--orange); }
.kc span { font-size: .7rem; color: var(--muted); font-weight: 800; }
.sc-note { font-size: .78rem; padding: 8px 10px; border-radius: 10px; background: rgba(255, 176, 0, .09); color: var(--amber); font-weight: 700; }
.mlist { list-style: none; margin: 0; padding: 0; display: grid; }
.mlist li { display: grid; grid-template-columns: 72px 1fr auto; gap: 8px; align-items: baseline; padding: 10px 0; border-top: 1px solid var(--m-hair); font-size: .88rem; }
.ml-k { font-size: .75rem; font-weight: 900; color: var(--orange); }
.ml-n { font-weight: 700; line-height: 1.5; }
.ml-c { color: var(--amber); font-size: 1.05rem; }
.df { display: flex; gap: 8px; }
.df .btn { flex: 1; }

.rbox { padding: 16px; display: grid; gap: 8px; }
.rbox h3 { font-family: var(--f-body); font-weight: 900; font-size: 1rem; }
.rbox.yes h3 { color: var(--ok); }
.rbox.no h3 { color: var(--danger); }
.rbox ul { margin: 0; padding: 0; list-style: none; display: grid; gap: 6px; font-size: .88rem; color: rgba(255, 255, 255, .86); }
.rbox li { padding-top: 6px; border-top: 1px solid var(--m-hair); }

.sh-h { display: flex; justify-content: space-between; align-items: center; font-size: .84rem; font-weight: 800; }
.clr-sh { color: var(--danger); font-weight: 800; font-size: .8rem; }
.sh-list { padding: 4px 14px; display: grid; }
.sh-row { display: flex; align-items: center; gap: 10px; padding: 12px 0; text-align: start; font-weight: 700; font-size: .9rem; }
.sh-row + .sh-row { border-top: 1px solid var(--m-hair); }
.sh-row .chk { width: 22px; height: 22px; border-radius: 7px; border: 2px solid var(--orange); display: grid; place-items: center; font-size: .78rem; font-weight: 900; color: #09090b; flex: none; }
.sh-row.got { color: var(--muted); text-decoration: line-through; }
.sh-row.got .chk { background: var(--orange); }

.ibox { padding: 16px; display: grid; gap: 10px; }
.ibox h3 { font-family: var(--f-body); font-weight: 900; font-size: 1rem; color: var(--amber); }
.ibox ol, .ibox ul { margin: 0; padding-inline-start: 18px; display: grid; gap: 8px; font-size: .88rem; color: rgba(255, 255, 255, .84); line-height: 1.65; }
.warn-b { padding: 14px; border-radius: 18px; border: 1px solid rgba(255, 176, 0, .4); background: rgba(255, 176, 0, .08); display: grid; gap: 4px; font-size: .84rem; }
.warn-b b { color: var(--amber); }
</style>
