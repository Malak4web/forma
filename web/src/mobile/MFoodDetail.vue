<script setup>
import { ref, computed, watchEffect } from 'vue'
import { useRoute } from 'vue-router'
import MAppBar from './MAppBar.vue'
import NotFound from '../pages/NotFound.vue'
import { FOODS, FOOD_CATS, foodBySlug } from '../calories/data.js'
import { store, toast } from '../stores/app.js'
import { applySeo } from '../seo.js'

const route = useRoute()
const food = computed(() => foodBySlug(route.params.slug))
const qty = ref(1)
const presets = [0.5, 1, 1.5, 2]
const userWeight = computed(() => Number(store.calc?.weight) || Number(store.weights.at(-1)?.kg) || 80)

watchEffect(() => {
  if (!food.value) return
  qty.value = 1
  applySeo({ title: `سعرات ${food.value.name} — ${food.value.kcal} سعرة`, description: food.value.unit, path: `/calories/${food.value.slug}` })
})

const scaled = computed(() => {
  const f = food.value
  if (!f) return null
  const m = qty.value
  const kcal = Math.round(f.kcal * m)
  const k = (userWeight.value || 80) / 80
  return {
    grams: Math.round(f.grams * m),
    kcal,
    p: Math.round(f.p * m * 10) / 10,
    c: Math.round(f.c * m * 10) / 10,
    f: Math.round(f.f * m * 10) / 10,
    walkMin: kcal ? Math.max(1, Math.round(kcal / (4.5 * k))) : 0,
    runMin: kcal ? Math.max(1, Math.round(kcal / (11 * k))) : 0,
    ropeMin: kcal ? Math.max(1, Math.round(kcal / (12.5 * k))) : 0,
  }
})
const catLabel = computed(() => FOOD_CATS.find((c) => c.id === food.value?.cat)?.label || '')
const related = computed(() => FOODS.filter((x) => x.cat === food.value?.cat && x.slug !== food.value?.slug).slice(0, 5))

function addToPlate() {
  if (!food.value) return
  const KEY = 'forma:plate:v1'
  let arr = []
  try { arr = JSON.parse(localStorage.getItem(KEY) || '[]') } catch { arr = [] }
  if (!Array.isArray(arr)) arr = []
  const row = arr.find((x) => x.slug === food.value.slug)
  if (row) row.qty = Math.round((row.qty + qty.value) * 10) / 10
  else arr.push({ slug: food.value.slug, qty: qty.value })
  try { localStorage.setItem(KEY, JSON.stringify(arr)) } catch { /* ignore */ }
  toast(`اتضاف ${food.value.name} (${qty.value}×) للطبق ✓`)
}
</script>

<template>
  <NotFound v-if="!food" />
  <div v-else class="m-screen with-cta">
    <MAppBar :title="food.name" :subtitle="`${catLabel} · ${food.unit}`" fallback="/calories" />

    <div class="m-pad m-stack body">
      <div class="m-card hero-c">
        <div class="hc-top">
          <span class="m-tag">{{ scaled.grams }} جم تقريبًا</span>
          <div class="pr">
            <button v-for="p in presets" :key="p" type="button" :aria-pressed="qty === p" :class="{ on: qty === p }" @click="qty = p">{{ p }}×</button>
          </div>
        </div>
        <div class="hc-num"><b class="num hl">{{ scaled.kcal }}</b><span>سعرة حرارية</span></div>
        <div class="hc-mac">
          <div><b class="num amber">{{ scaled.p }}g</b><span>بروتين</span></div>
          <div><b class="num">{{ scaled.c }}g</b><span>كارب</span></div>
          <div><b class="num">{{ scaled.f }}g</b><span>دهون</span></div>
        </div>
      </div>

      <div v-if="scaled.kcal > 0" class="m-card burn">
        <h3>وقت الحرق <small class="muted">(لوزن ~{{ userWeight }} كجم)</small></h3>
        <div class="bg3">
          <div><b class="num amber">{{ scaled.walkMin }}</b><span>دقيقة مشي</span></div>
          <div><b class="num amber">{{ scaled.runMin }}</b><span>دقيقة جري</span></div>
          <div><b class="num amber">{{ scaled.ropeMin }}</b><span>نط حبل</span></div>
        </div>
      </div>

      <div class="m-card swap">
        <small class="amber">البديل الأصح من فورمة</small>
        <p>{{ food.swap }}</p>
      </div>

      <p v-if="food.note" class="muted nt">{{ food.note }}</p>

      <div v-if="related.length" class="rel">
        <h3>أكلات شبهها</h3>
        <div class="m-stack">
          <RouterLink v-for="r in related" :key="r.slug" :to="`/calories/${r.slug}`" class="m-li">
            <span class="x"><b>{{ r.name }}</b><small>{{ r.unit }}</small></span>
            <b class="num amber">{{ r.kcal }}</b>
          </RouterLink>
        </div>
      </div>
    </div>

    <div class="m-cta">
      <button type="button" class="btn btn-primary" @click="addToPlate">+ ضيف للطبق ({{ qty }}×)</button>
      <RouterLink to="/calories" class="btn btn-ghost slim">الطبق</RouterLink>
    </div>
  </div>
</template>

<style scoped>
.body { padding-top: 10px; padding-bottom: 20px; }
.hero-c { padding: 18px; display: grid; gap: 14px; background: linear-gradient(155deg, rgba(255, 106, 0, .14), var(--m-card) 60%); border-color: rgba(255, 106, 0, .35); }
.hc-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.pr { display: flex; gap: 5px; }
.pr button { min-width: 42px; height: 36px; border-radius: 10px; background: var(--m-card-2); border: 1px solid var(--m-hair); font-weight: 800; font-size: .82rem; color: var(--muted); }
.pr button.on { background: var(--orange); border-color: var(--orange); color: #09090b; }
.hc-num { display: flex; align-items: baseline; gap: 8px; }
.hc-num b { font-size: 3.8rem; line-height: .88; }
.hc-num span { font-weight: 800; color: var(--muted); font-size: .88rem; }
.hc-mac { display: grid; grid-template-columns: repeat(3, 1fr); text-align: center; padding-top: 12px; border-top: 1px solid var(--m-hair); }
.hc-mac div { display: grid; }
.hc-mac b { font-size: 1.6rem; line-height: 1; }
.hc-mac span { font-size: .7rem; color: var(--muted); font-weight: 800; }

.burn { padding: 15px; display: grid; gap: 10px; }
.burn h3 { font-family: var(--f-body); font-weight: 900; font-size: .96rem; }
.bg3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; text-align: center; }
.bg3 div { padding: 10px 4px; border-radius: 14px; background: var(--m-card-2); display: grid; }
.bg3 b { font-size: 1.75rem; line-height: 1; }
.bg3 span { font-size: .7rem; color: var(--muted); font-weight: 700; }

.swap { padding: 15px; display: grid; gap: 4px; border-color: rgba(255, 176, 0, .35); background: rgba(255, 176, 0, .06); }
.swap small { font-weight: 900; font-size: .76rem; }
.swap p { font-size: .9rem; line-height: 1.65; }
.nt { font-size: .82rem; line-height: 1.65; }
.rel { display: grid; gap: 10px; padding-top: 6px; }
.rel h3 { font-family: var(--f-body); font-weight: 900; font-size: 1rem; }
</style>
