<script setup>
import { ref, reactive, computed, watch } from 'vue'
import MAppBar from '../mobile/MAppBar.vue'
import { MOBILE } from '../mobile/device.js'
import SxIcon from '../components/SxIcon.vue'
import { FOODS, FOOD_CATS, normalizeQuery, foodBySlug } from '../calories/data.js'
import { store } from '../stores/app.js'
import { calcCalories } from '../nutrition.js'

const cat = ref('all')
const q = ref('')
const sortBy = ref('default') // default | kcal_asc | kcal_desc | protein_desc

const filtered = computed(() => {
  const nq = normalizeQuery(q.value)
  let list = FOODS.filter((x) => (cat.value === 'all' || x.cat === cat.value) && (!nq || normalizeQuery(`${x.name} ${x.en} ${x.unit}`).includes(nq)))
  if (sortBy.value === 'kcal_asc') list = [...list].sort((a, b) => a.kcal - b.kcal)
  else if (sortBy.value === 'kcal_desc') list = [...list].sort((a, b) => b.kcal - a.kcal)
  else if (sortBy.value === 'protein_desc') list = [...list].sort((a, b) => b.p - a.p)
  return list
})

/* ───── Interactive Meal / Plate Calculator (persisted in localStorage) ───── */
const KEY = 'forma:plate:v1'
let initial = []
try { initial = JSON.parse(localStorage.getItem(KEY) || '[]') } catch { /* ignore */ }
const plate = reactive(Array.isArray(initial) ? initial.filter((x) => foodBySlug(x.slug)) : [])
watch(plate, () => { try { localStorage.setItem(KEY, JSON.stringify(plate)) } catch { /* ignore */ } }, { deep: true })

function addToPlate(slug) {
  const row = plate.find((x) => x.slug === slug)
  if (row) row.qty = Math.round((row.qty + 0.5) * 10) / 10
  else plate.push({ slug, qty: 1 })
}
function stepQty(slug, delta) {
  const idx = plate.findIndex((x) => x.slug === slug)
  if (idx < 0) return
  const next = Math.round((plate[idx].qty + delta) * 10) / 10
  if (next <= 0) plate.splice(idx, 1)
  else plate[idx].qty = next
}
function clearPlate() { plate.splice(0, plate.length) }

const plateItems = computed(() =>
  plate.map((row) => {
    const f = foodBySlug(row.slug)
    return {
      ...f,
      qty: row.qty,
      tKcal: Math.round(f.kcal * row.qty),
      tP: Math.round(f.p * row.qty * 10) / 10,
      tC: Math.round(f.c * row.qty * 10) / 10,
      tF: Math.round(f.f * row.qty * 10) / 10,
    }
  }),
)

const userWeight = computed(() => Number(store.calc?.weight) || Number(store.weights.at(-1)?.kg) || 80)
const burnFactor = computed(() => userWeight.value / 80)

const totals = computed(() => {
  const kcal = plateItems.value.reduce((s, x) => s + x.tKcal, 0)
  const p = Math.round(plateItems.value.reduce((s, x) => s + x.tP, 0))
  const c = Math.round(plateItems.value.reduce((s, x) => s + x.tC, 0))
  const f = Math.round(plateItems.value.reduce((s, x) => s + x.tF, 0))
  const k = burnFactor.value || 1
  return { kcal, p, c, f, walkMin: kcal ? Math.round(kcal / (4.5 * k)) : 0, runMin: kcal ? Math.round(kcal / (11 * k)) : 0 }
})

const dailyTarget = computed(() => {
  if (store.calc?.kcal) return store.calc.kcal
  if (!store.calc) return null
  try { return calcCalories(store.calc).kcal } catch { return null }
})
const targetPct = computed(() => (dailyTarget.value ? Math.round((totals.value.kcal / dailyTarget.value) * 100) : 0))
const qtyInPlate = (slug) => plate.find((x) => x.slug === slug)?.qty || 0
const scrollToPlate = () => document.getElementById('plate-sec')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
</script>

<template>
  <div class="sx diet-world" :class="{ mob: MOBILE }">
    <MAppBar v-if="MOBILE" title="دليل سعرات الأكل" fallback="/" />

    <!-- ───── HERO ───── -->
    <header class="sx-hero">
      <picture>
        <source media="(min-width: 700px)" srcset="/img/banners/calculator-960.webp" />
        <img class="sx-hero-img" src="/img/banners/calculator-640.webp" alt="" fetchpriority="high" />
      </picture>
      <div class="wrap sx-hero-in">
        <span class="sx-en">EGYPTIAN FOOD CALORIE GUIDE</span>
        <h1>دليل سعرات <span class="hl">الأكل المصري</span></h1>
        <p class="sx-lead">ابحث عن أي أكلة مصرية أو عادية، اعرف سعراتها وبروتينها وبديلها الأصح، وجمّع وجبتك في الطبق عشان تحسب مجموعك في ثانية.</p>
        <div class="sx-count">
          <span class="num">{{ FOODS.length }}</span>
          <span>أكلة ومشروب<br />بسعرات وماكروز</span>
        </div>
      </div>
    </header>

    <!-- ───── MEAL BUILDER (PLATE) ───── -->
    <section id="plate-sec" class="wrap plate-sec">
      <div class="plate-box" :class="{ empty: !plateItems.length }">
        <header class="plate-h">
          <div>
            <span class="kicker">احسب وجبتك دلوقتي</span>
            <h2>طبقك <span class="hl">الحالي</span></h2>
          </div>
          <button v-if="plateItems.length" type="button" class="btn btn-ghost btn-sm" @click="clearPlate">فضّي الطبق</button>
        </header>

        <div v-if="!plateItems.length" class="plate-empty">
          <p>اضغط <b>+ ضيف للطبق</b> على أي أكلة تحت عشان تجمع سعرات وجبتك (بروتين · كارب · دهون · وقت الحرق) تلقائيًا.</p>
        </div>

        <template v-else>
          <div class="plate-stats">
            <div><b class="num">{{ totals.kcal }}</b><span>سعرة</span></div>
            <div><b class="num">{{ totals.p }}g</b><span>بروتين</span></div>
            <div><b class="num">{{ totals.c }}g</b><span>كارب</span></div>
            <div><b class="num">{{ totals.f }}g</b><span>دهون</span></div>
          </div>

          <div v-if="dailyTarget" class="plate-bar" :class="{ over: targetPct > 100 }">
            <div class="plate-bar-t">
              <span>نسبة من هدفك اليومي (<b class="num">{{ dailyTarget }}</b> سعرة)</span>
              <b class="num">{{ targetPct }}%</b>
            </div>
            <div class="plate-track"><i :style="{ width: Math.min(100, targetPct) + '%' }"></i></div>
          </div>

          <p class="plate-burn">
            الحرق التقريبي لوزن <b class="num">{{ userWeight }}</b> كجم: <b class="num">{{ totals.walkMin }}</b> دقيقة مشي · أو <b class="num">{{ totals.runMin }}</b> دقيقة جري.
          </p>

          <ul class="plate-list">
            <li v-for="it in plateItems" :key="it.slug">
              <RouterLink :to="`/calories/${it.slug}`" class="pl-name">
                <b>{{ it.name }}</b>
                <small>{{ it.unit }} · {{ it.tKcal }} سعرة · {{ it.tP }}g بروتين</small>
              </RouterLink>
              <div class="pl-qty" dir="ltr">
                <button type="button" aria-label="قلّل" @click="stepQty(it.slug, -0.5)">−</button>
                <span class="num">{{ it.qty }}×</span>
                <button type="button" aria-label="زوّد" @click="stepQty(it.slug, 0.5)">+</button>
              </div>
            </li>
          </ul>
        </template>
      </div>
    </section>

    <!-- ───── SEARCH & FILTERS ───── -->
    <section class="wrap sx-toolbar">
      <div class="cal-search">
        <input
          v-model="q"
          type="search"
          class="cal-in"
          placeholder="ابحث عن أكلة… (كشري، حواوشي، فراخ، بيض، عيش، كنافة…)"
          aria-label="ابحث عن أكلة"
        />
        <select v-model="sortBy" class="cal-sel" aria-label="ترتيب">
          <option value="default">الترتيب الافتراضي</option>
          <option value="kcal_asc">الأقل سعرات</option>
          <option value="kcal_desc">الأعلى سعرات</option>
          <option value="protein_desc">الأعلى بروتين</option>
        </select>
      </div>

      <div class="sx-chips" role="group" aria-label="تصنيف الأكلات">
        <button v-for="c in FOOD_CATS" :key="c.id" :aria-pressed="cat === c.id" :class="{ on: cat === c.id }" @click="cat = c.id">
          <span>{{ c.label }}</span>
        </button>
      </div>
    </section>

    <!-- ───── FOODS GRID ───── -->
    <section class="wrap">
      <div v-if="!filtered.length" class="sx-empty">
        <p>مفيش أكلة بالاسم ده — جرّب كلمة تانية زي «كشري» أو «فراخ» أو «فول».</p>
        <button type="button" class="btn btn-ghost btn-sm" style="margin-top: 10px" @click="q = ''; cat = 'all'">اعرض كل الأكلات</button>
      </div>
      <div v-else class="cal-grid">
        <article v-for="x in filtered" :key="x.slug" class="cal-card" :class="{ picked: qtyInPlate(x.slug) > 0 }">
          <RouterLink :to="`/calories/${x.slug}`" class="cal-top">
            <span class="cal-unit">{{ x.unit }} · {{ x.grams }} جم</span>
            <h3>{{ x.name }}</h3>
            <span class="cal-en">{{ x.en }}</span>
          </RouterLink>

          <div class="cal-nums">
            <div class="cal-kc"><b class="num">{{ x.kcal }}</b><small>سعرة</small></div>
            <div class="cal-macros">
              <span>بروتين <b class="num">{{ x.p }}g</b></span>
              <span>كارب <b class="num">{{ x.c }}g</b></span>
              <span>دهون <b class="num">{{ x.f }}g</b></span>
            </div>
          </div>

          <p class="cal-swap"><b>البديل الأصح:</b> {{ x.swap }}</p>

          <footer class="cal-f">
            <div v-if="qtyInPlate(x.slug)" class="cal-step" dir="ltr">
              <button type="button" aria-label="قلّل" @click="stepQty(x.slug, -0.5)">−</button>
              <span class="num">{{ qtyInPlate(x.slug) }}×</span>
              <button type="button" aria-label="زوّد" @click="stepQty(x.slug, 0.5)">+</button>
            </div>
            <button v-else type="button" class="cal-add" @click="addToPlate(x.slug)">+ ضيف للطبق</button>
            <RouterLink :to="`/calories/${x.slug}`" class="cal-more" aria-label="تفاصيل الأكلة">التفاصيل <SxIcon name="left" /></RouterLink>
          </footer>
        </article>
      </div>

      <p class="cal-note">كل السعرات والماكروز تقريبية إرشادية وتختلف حسب طريقة الطبخ وكمية الزيت أو السمنة. عايز تعرف احتياجك اليومي؟ <RouterLink to="/calculator">جرّب حاسبة السعرات ببلاش ←</RouterLink></p>
    </section>

    <!-- Floating Plate Summary Bar -->
    <button v-if="plateItems.length" type="button" class="plate-fab" @click="scrollToPlate">
      <span>🍽️ طبقك (<b class="num">{{ plateItems.length }}</b>): <b class="num">{{ totals.kcal }}</b> سعرة · <b class="num">{{ totals.p }}g</b> بروتين</span>
      <strong>عرض ↑</strong>
    </button>
  </div>
</template>

<style scoped>
.plate-sec { padding-top: 28px; }
.plate-box { border: 2px solid #fff; border-radius: 6px; background: #0f0f0f; box-shadow: 7px 7px 0 var(--orange); padding: 18px; display: grid; gap: 14px; }
.plate-h { display: flex; justify-content: space-between; align-items: flex-end; gap: 12px; }
.plate-h h2 { font-size: clamp(1.6rem, 5vw, 2.2rem); line-height: 1.05; }
.plate-empty p { color: rgba(255,255,255,.78); font-size: .94rem; line-height: 1.7; }
.plate-empty b { color: var(--orange); }
.plate-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
.plate-stats div { display: grid; justify-items: center; padding: 12px 6px; border-radius: 6px; background: #161616; border: 1px solid #262626; }
.plate-stats b { font-size: clamp(1.6rem, 5vw, 2.3rem); line-height: 1; color: var(--orange); }
.plate-stats span { font-size: .74rem; font-weight: 800; color: var(--muted); margin-top: 4px; }
.plate-bar { display: grid; gap: 6px; }
.plate-bar-t { display: flex; justify-content: space-between; font-size: .84rem; font-weight: 800; }
.plate-bar-t b { color: var(--amber); }
.plate-track { height: 8px; border-radius: 999px; background: #222; overflow: hidden; }
.plate-track i { display: block; height: 100%; background: var(--orange); transition: width .2s; }
.plate-bar.over .plate-bar-t b { color: var(--danger); }
.plate-bar.over .plate-track i { background: var(--danger); }
.plate-burn { font-size: .86rem; color: rgba(255,255,255,.8); }
.plate-burn b { color: var(--amber); font-size: 1.05rem; }
.plate-list { list-style: none; margin: 0; padding: 0; border-top: 1px solid #222; }
.plate-list li { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 10px 0; border-bottom: 1px solid #1e1e1e; }
.plate-list li:last-child { border-bottom: 0; }
.pl-name { display: grid; gap: 2px; min-width: 0; }
.pl-name b { font-size: .95rem; font-weight: 800; }
.pl-name small { font-size: .78rem; color: var(--muted); }
.pl-qty { display: inline-flex; align-items: center; gap: 6px; flex: none; }
.pl-qty button { width: 38px; height: 38px; border-radius: 9px; border: 1.5px solid #333; background: #161616; color: #fff; font-weight: 900; font-size: 1.05rem; }
.pl-qty button:hover { border-color: var(--orange); color: var(--orange); }
.pl-qty span { min-width: 34px; text-align: center; font-size: 1.05rem; color: var(--amber); }

.cal-search { display: grid; gap: 10px; }
@media (min-width: 700px) { .cal-search { grid-template-columns: 1fr 220px; } }
.cal-in, .cal-sel { width: 100%; min-height: 48px; padding: 0 14px; border-radius: 10px; border: 1.5px solid #333; background: #141414; color: #fff; font: inherit; font-weight: 700; }
.cal-in:focus, .cal-sel:focus { border-color: var(--orange); outline: none; }

.cal-grid { display: grid; gap: 14px; padding-top: 18px; }
@media (min-width: 700px) { .cal-grid { grid-template-columns: repeat(2, 1fr); gap: 18px; } }
@media (min-width: 1080px) { .cal-grid { grid-template-columns: repeat(3, 1fr); } }
.cal-card { display: flex; flex-direction: column; gap: 10px; padding: 16px; border-radius: 6px; background: #0f0f0f; border: 2px solid #262626; transition: border-color .15s, transform .15s, box-shadow .15s; }
.cal-card:hover { border-color: #fff; transform: translate(-3px, -3px); box-shadow: 5px 5px 0 var(--orange); }
.cal-card.picked { border-color: var(--orange); }
.cal-top { display: grid; gap: 2px; }
.cal-unit { font-size: .76rem; font-weight: 800; color: var(--amber); }
.cal-top h3 { font-size: 1.45rem; line-height: 1.15; }
.cal-en { font-family: var(--f-num); direction: ltr; unicode-bidi: isolate; justify-self: start; font-size: .85rem; letter-spacing: .1em; color: rgba(255,255,255,.45); }
.cal-nums { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 12px; background: #151515; border-radius: 6px; }
.cal-kc { display: grid; line-height: 1; }
.cal-kc b { font-size: 2.3rem; color: var(--orange); line-height: .85; }
.cal-kc small { font-size: .72rem; font-weight: 800; color: var(--muted); margin-top: 4px; }
.cal-macros { display: flex; flex-wrap: wrap; gap: 6px 10px; font-size: .78rem; font-weight: 800; color: rgba(255,255,255,.72); }
.cal-macros b { color: #fff; font-size: .95rem; }
.cal-swap { font-size: .82rem; color: rgba(255,255,255,.75); line-height: 1.65; }
.cal-swap b { color: var(--amber); }
.cal-f { margin-top: auto; display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-top: 6px; }
.cal-add { flex: 1; min-height: 40px; padding: 0 12px; border-radius: 8px; border: 1.5px solid var(--orange); background: transparent; color: var(--orange); font-weight: 800; font-size: .86rem; cursor: pointer; }
.cal-add:hover { background: var(--orange); color: #0a0a0a; }
.cal-step { flex: 1; display: flex; align-items: center; justify-content: space-between; min-height: 40px; padding: 2px; border-radius: 8px; border: 1.5px solid var(--orange); background: rgba(255,106,0,.12); }
.cal-step button { width: 36px; height: 34px; border-radius: 6px; background: var(--orange); color: #0a0a0a; font-weight: 900; font-size: 1.1rem; }
.cal-step span { font-size: 1.15rem; color: #fff; }
.plate-fab { position: fixed; z-index: 45; inset-inline: 16px; bottom: max(16px, env(safe-area-inset-bottom)); max-width: 520px; margin-inline: auto; display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; border-radius: 14px; background: var(--orange); color: #0a0a0a; font-weight: 800; font-size: .88rem; box-shadow: 0 12px 32px rgba(0,0,0,.65); }
.plate-fab .num { font-size: 1.15rem; }
.plate-fab strong { font-family: var(--f-head); font-size: 1.1rem; white-space: nowrap; }
.cal-more { display: inline-flex; align-items: center; gap: 4px; font-weight: 800; font-size: .84rem; color: rgba(255,255,255,.8); padding: 6px 8px; }
.cal-more svg { width: 15px; height: 15px; }
.cal-more:hover { color: #fff; }
.cal-note { margin-top: 28px; font-size: .86rem; color: rgba(255,255,255,.68); line-height: 1.8; }
.cal-note a { color: var(--orange); font-weight: 800; text-decoration: underline; }
</style>
