<script setup>
import { ref, reactive, computed, watch } from 'vue'
import MAppBar from './MAppBar.vue'
import BottomSheet from '../components/BottomSheet.vue'
import { FOODS, FOOD_CATS, normalizeQuery, foodBySlug } from '../calories/data.js'
import { store } from '../stores/app.js'

const cat = ref('all')
const q = ref('')
const sortBy = ref('default')
const plateOpen = ref(false)

const filtered = computed(() => {
  const nq = normalizeQuery(q.value)
  let list = FOODS.filter((x) => (cat.value === 'all' || x.cat === cat.value) && (!nq || normalizeQuery(`${x.name} ${x.en} ${x.unit}`).includes(nq)))
  if (sortBy.value === 'kcal_asc') list = [...list].sort((a, b) => a.kcal - b.kcal)
  else if (sortBy.value === 'kcal_desc') list = [...list].sort((a, b) => b.kcal - a.kcal)
  else if (sortBy.value === 'protein_desc') list = [...list].sort((a, b) => b.p - a.p)
  return list
})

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
const clearPlate = () => plate.splice(0, plate.length)
const qtyInPlate = (slug) => plate.find((x) => x.slug === slug)?.qty || 0

const plateItems = computed(() =>
  plate.map((row) => {
    const f = foodBySlug(row.slug)
    return { ...f, qty: row.qty, tKcal: Math.round(f.kcal * row.qty), tP: Math.round(f.p * row.qty * 10) / 10, tC: Math.round(f.c * row.qty * 10) / 10, tF: Math.round(f.f * row.qty * 10) / 10 }
  }),
)
const userWeight = computed(() => Number(store.calc?.weight) || Number(store.weights.at(-1)?.kg) || 80)
const totals = computed(() => {
  const kcal = plateItems.value.reduce((s, x) => s + x.tKcal, 0)
  const p = Math.round(plateItems.value.reduce((s, x) => s + x.tP, 0))
  const c = Math.round(plateItems.value.reduce((s, x) => s + x.tC, 0))
  const f = Math.round(plateItems.value.reduce((s, x) => s + x.tF, 0))
  const k = (userWeight.value || 80) / 80
  return { kcal, p, c, f, walkMin: kcal ? Math.round(kcal / (4.5 * k)) : 0 }
})
const dailyTarget = computed(() => store.calc?.kcal || null)
const targetPct = computed(() => (dailyTarget.value ? Math.round((totals.value.kcal / dailyTarget.value) * 100) : 0))
</script>

<template>
  <div class="m-screen" :class="{ 'with-cta': plateItems.length }">
    <MAppBar title="سعرات الأكل المصري" :subtitle="`${filtered.length} أكلة`" fallback="/">
      <button type="button" class="mib plate-btn" aria-label="طبقك" @click="plateOpen = true">
        🍽️
        <i v-if="plateItems.length" class="p-bdg num">{{ plateItems.length }}</i>
      </button>
    </MAppBar>

    <div class="m-pad srch-w">
      <div class="srch-r">
        <input v-model="q" class="m-input" type="search" placeholder="دوّر: كشري، فول، حواوشي، فراخ…" aria-label="ابحث عن أكلة" />
        <select v-model="sortBy" class="m-input sel" aria-label="ترتيب">
          <option value="default">افتراضي</option>
          <option value="kcal_asc">أقل سعرات</option>
          <option value="kcal_desc">أعلى سعرات</option>
          <option value="protein_desc">أعلى بروتين</option>
        </select>
      </div>
    </div>

    <div class="m-chips" role="group" aria-label="تصنيف الأكل">
      <button v-for="c in FOOD_CATS" :key="c.id" :aria-pressed="cat === c.id" :class="{ on: cat === c.id }" @click="cat = c.id">{{ c.label }}</button>
    </div>

    <div v-if="filtered.length" class="m-pad m-stack list">
      <article v-for="x in filtered" :key="x.slug" class="m-card fc" :class="{ picked: qtyInPlate(x.slug) }">
        <RouterLink :to="`/calories/${x.slug}`" class="fc-top">
          <div class="fc-t">
            <b>{{ x.name }}</b>
            <small class="muted">{{ x.unit }} · {{ x.grams }} جم</small>
          </div>
          <div class="fc-k">
            <b class="num hl">{{ x.kcal }}</b>
            <small>سعرة</small>
          </div>
        </RouterLink>
        <div class="fc-m">
          <span>بروتين <b class="num">{{ x.p }}g</b></span>
          <span>كارب <b class="num">{{ x.c }}g</b></span>
          <span>دهون <b class="num">{{ x.f }}g</b></span>
        </div>
        <div class="fc-f">
          <div v-if="qtyInPlate(x.slug)" class="fstep" dir="ltr">
            <button type="button" @click="stepQty(x.slug, -0.5)">−</button>
            <span class="num">{{ qtyInPlate(x.slug) }}×</span>
            <button type="button" @click="stepQty(x.slug, 0.5)">+</button>
          </div>
          <button v-else type="button" class="fadd" @click="addToPlate(x.slug)">+ ضيف للطبق</button>
          <RouterLink :to="`/calories/${x.slug}`" class="fdet">تفاصيل ←</RouterLink>
        </div>
      </article>
    </div>

    <div v-else class="m-empty">
      <p>مفيش أكلة بالاسم ده.</p>
      <button class="btn btn-ghost btn-sm" @click="q = ''; cat = 'all'">اعرض الكل</button>
    </div>

    <!-- Floating Plate Dock -->
    <div v-if="plateItems.length" class="m-cta">
      <button type="button" class="btn btn-primary plate-dock" @click="plateOpen = true">
        <span>🍽️ طبقك ({{ plateItems.length }}) · <b class="num">{{ totals.kcal }}</b> سعرة · <b class="num">{{ totals.p }}g</b> بروتين</span>
        <span>افتح ↑</span>
      </button>
    </div>

    <!-- Plate Bottom Sheet -->
    <BottomSheet :open="plateOpen" title="طبقك الحالي" @close="plateOpen = false">
      <div v-if="!plateItems.length" class="m-empty">
        <p>الطبق فاضي — اضغط «+ ضيف للطبق» على أي أكلة عشان تحسب وجبتك.</p>
      </div>
      <div v-else class="ps-body">
        <div class="ps-stats">
          <div><b class="num hl">{{ totals.kcal }}</b><span>سعرة</span></div>
          <div><b class="num amber">{{ totals.p }}g</b><span>بروتين</span></div>
          <div><b class="num">{{ totals.c }}g</b><span>كارب</span></div>
          <div><b class="num">{{ totals.f }}g</b><span>دهون</span></div>
        </div>

        <div v-if="dailyTarget" class="ps-bar" :class="{ over: targetPct > 100 }">
          <div class="ps-bh"><span>من هدفك اليومي ({{ dailyTarget }} سعرة)</span><b class="num">{{ targetPct }}%</b></div>
          <div class="ps-tr"><i :style="{ width: Math.min(100, targetPct) + '%' }"></i></div>
        </div>

        <small class="muted">حرق تقريبي لوزن {{ userWeight }} كجم: <b class="num amber">{{ totals.walkMin }}</b> دقيقة مشي.</small>

        <ul class="ps-list">
          <li v-for="it in plateItems" :key="it.slug">
            <div><b>{{ it.name }}</b><small class="muted">{{ it.tKcal }} سعرة · {{ it.tP }}g بروتين</small></div>
            <div class="fstep sm" dir="ltr">
              <button type="button" @click="stepQty(it.slug, -0.5)">−</button>
              <span class="num">{{ it.qty }}×</span>
              <button type="button" @click="stepQty(it.slug, 0.5)">+</button>
            </div>
          </li>
        </ul>

        <button type="button" class="btn btn-ghost btn-sm btn-block" @click="clearPlate">فضّي الطبق</button>
      </div>
    </BottomSheet>
  </div>
</template>

<style scoped>
.plate-btn { position: relative; font-size: 1.05rem; }
.p-bdg { position: absolute; top: -4px; inset-inline-end: -4px; min-width: 18px; height: 18px; padding: 0 4px; border-radius: 99px; background: var(--orange); color: #09090b; font-style: normal; font-size: .78rem; line-height: 18px; text-align: center; }
.srch-w { padding-top: 8px; padding-bottom: 10px; }
.srch-r { display: grid; grid-template-columns: 1fr 112px; gap: 8px; }
.sel { padding-inline: 8px; font-size: .82rem; font-weight: 800; }
.list { padding-top: 12px; padding-bottom: 24px; }
.fc { padding: 14px; display: grid; gap: 8px; }
.fc.picked { border-color: rgba(255, 106, 0, .5); }
.fc-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 10px; }
.fc-t { display: grid; gap: 2px; min-width: 0; }
.fc-t b { font-size: 1rem; font-weight: 800; }
.fc-t small { font-size: .74rem; }
.fc-k { display: grid; justify-items: end; line-height: 1; flex: none; }
.fc-k b { font-size: 1.9rem; }
.fc-k small { font-size: .68rem; color: var(--muted); font-weight: 800; }
.fc-m { display: flex; gap: 12px; font-size: .74rem; color: var(--muted); font-weight: 700; padding: 6px 10px; border-radius: 10px; background: var(--m-card-2); }
.fc-m b { color: #fff; font-size: .9rem; }
.fc-f { display: flex; align-items: center; gap: 8px; }
.fadd { flex: 1; height: 40px; border-radius: 12px; border: 1px solid rgba(255, 106, 0, .55); background: rgba(255, 106, 0, .1); color: var(--orange); font-weight: 800; font-size: .84rem; }
.fstep { flex: 1; height: 40px; display: flex; align-items: center; justify-content: space-between; padding: 3px; border-radius: 12px; background: rgba(255, 106, 0, .14); border: 1px solid var(--orange); }
.fstep.sm { flex: none; width: 104px; height: 36px; }
.fstep button { width: 32px; height: 100%; border-radius: 9px; background: var(--orange); color: #09090b; font-weight: 900; font-size: 1.05rem; }
.fstep span { font-size: 1.05rem; color: #fff; }
.fdet { font-size: .8rem; font-weight: 800; color: var(--muted); padding: 6px; }
.plate-dock { justify-content: space-between; font-size: .92rem; padding-inline: 16px; }
.plate-dock .num { font-size: 1.15rem; }

.ps-body { display: grid; gap: 12px; padding: 4px 0 8px; }
.ps-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; text-align: center; }
.ps-stats div { padding: 10px 4px; border-radius: 14px; background: var(--m-card-2); display: grid; }
.ps-stats b { font-size: 1.55rem; line-height: 1; }
.ps-stats span { font-size: .7rem; color: var(--muted); font-weight: 800; }
.ps-bar { display: grid; gap: 4px; }
.ps-bh { display: flex; justify-content: space-between; font-size: .78rem; font-weight: 800; }
.ps-tr { height: 7px; border-radius: 99px; background: #24242f; overflow: hidden; }
.ps-tr i { display: block; height: 100%; background: var(--orange); }
.ps-bar.over .ps-bh b { color: var(--danger); }
.ps-bar.over .ps-tr i { background: var(--danger); }
.ps-list { list-style: none; margin: 0; padding: 0; display: grid; }
.ps-list li { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 0; border-top: 1px solid var(--m-hair); }
.ps-list li > div:first-child { display: grid; }
.ps-list b { font-size: .9rem; }
.ps-list small { font-size: .74rem; }
</style>
