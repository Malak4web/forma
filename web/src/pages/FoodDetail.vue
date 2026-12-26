<script setup>
import { ref, computed, watchEffect } from 'vue'
import { useRoute } from 'vue-router'
import NotFound from './NotFound.vue'
import MAppBar from '../mobile/MAppBar.vue'
import { MOBILE } from '../mobile/device.js'
import SxIcon from '../components/SxIcon.vue'
import { FOODS, FOOD_CATS, foodBySlug } from '../calories/data.js'
import { store, toast } from '../stores/app.js'
import { applySeo } from '../seo.js'

const route = useRoute()
const food = computed(() => foodBySlug(route.params.slug))
const qty = ref(1)
const userWeight = computed(() => Number(store.calc?.weight) || Number(store.weights.at(-1)?.kg) || 80)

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

watchEffect(() => {
  if (!food.value) return
  qty.value = 1
  const f = food.value
  applySeo({
    title: `سعرات ${f.name} (${f.en}) — ${f.kcal} سعرة`,
    description: `كام سعرة في ${f.name}؟ ${f.unit} (${f.grams} جم) فيها ~${f.kcal} سعرة حرارية، ${f.p} جم بروتين، ${f.c} جم كارب، ${f.f} جم دهون، وتحتاج ~${f.walkMin} دقيقة مشي لحرقها + البديل الأصح.`,
    path: `/calories/${f.slug}`,
    image: '/img/banners/calculator-960.webp',
    type: 'article',
  })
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

const macroPcts = computed(() => {
  const s = scaled.value
  if (!s) return { p: 0, c: 0, f: 0 }
  const total = s.p * 4 + s.c * 4 + s.f * 9
  if (!total) return { p: 0, c: 0, f: 0 }
  return {
    p: Math.round((s.p * 4 / total) * 100),
    c: Math.round((s.c * 4 / total) * 100),
    f: Math.round((s.f * 9 / total) * 100),
  }
})

const catLabel = computed(() => FOOD_CATS.find((c) => c.id === food.value?.cat)?.label || '')
const related = computed(() => FOODS.filter((x) => x.cat === food.value?.cat && x.slug !== food.value?.slug).slice(0, 6))
const presets = [0.5, 1, 1.5, 2]
</script>

<template>
  <NotFound v-if="!food" />
  <article v-else class="sx diet-world" :class="{ mob: MOBILE }">
    <MAppBar v-if="MOBILE" :title="food.name" fallback="/calories" />

    <header class="sx-hero">
      <picture>
        <source media="(min-width: 700px)" srcset="/img/banners/calculator-960.webp" />
        <img class="sx-hero-img" src="/img/banners/calculator-640.webp" alt="" fetchpriority="high" />
      </picture>
      <div class="wrap sx-hero-in">
        <RouterLink v-if="!MOBILE" to="/calories" class="sx-crumb"><SxIcon name="right" />دليل سعرات الأكل</RouterLink>
        <span class="sx-en">{{ food.en }}</span>
        <h1>سعرات <span class="hl">{{ food.name }}</span></h1>
        <p class="sx-lead">{{ food.unit }} ({{ food.grams }} جم تقريبًا) فيها حوالي <b>{{ food.kcal }} سعرة حرارية</b>.</p>
        <ul class="sx-pills"><li class="on">{{ catLabel }}</li><li>{{ food.p }}g بروتين</li><li>{{ food.c }}g كارب</li><li>{{ food.f }}g دهون</li></ul>
      </div>
    </header>

    <section class="wrap fd-sec">
      <div class="fd-card">
        <div class="fd-head">
          <h2>احسب الكمية اللي <span class="hl">أكلتها</span></h2>
          <div class="fd-presets">
            <button v-for="p in presets" :key="p" type="button" :aria-pressed="qty === p" :class="{ on: qty === p }" @click="qty = p">{{ p }}×</button>
          </div>
        </div>

        <div class="fd-stats">
          <div><b class="num">{{ scaled.kcal }}</b><span>سعرة</span></div>
          <div><b class="num">{{ scaled.p }}g</b><span>بروتين</span></div>
          <div><b class="num">{{ scaled.c }}g</b><span>كارب</span></div>
          <div><b class="num">{{ scaled.f }}g</b><span>دهون</span></div>
        </div>

        <div v-if="scaled.kcal > 0" class="sx-bar">
          <i class="p" :style="{ flex: macroPcts.p }"></i>
          <i class="c" :style="{ flex: macroPcts.c }"></i>
          <i class="f" :style="{ flex: macroPcts.f }"></i>
        </div>
        <div class="sx-bar-l">
          <span><i style="background: var(--amber)"></i>بروتين <b class="num">{{ macroPcts.p }}%</b></span>
          <span><i style="background: #fff"></i>كارب <b class="num">{{ macroPcts.c }}%</b></span>
          <span><i style="background: var(--orange)"></i>دهون <b class="num">{{ macroPcts.f }}%</b></span>
          <span>الوزن التقريبي <b class="num">{{ scaled.grams }}g</b></span>
        </div>

        <div v-if="scaled.kcal > 0" class="fd-burn">
          <h3>محتاجة كام عشان تتحرق؟ <small>(لوزن ~{{ userWeight }} كجم)</small></h3>
          <div class="fd-burn-g">
            <div><b class="num">{{ scaled.walkMin }}</b><span>دقيقة مشي</span></div>
            <div><b class="num">{{ scaled.runMin }}</b><span>دقيقة جري</span></div>
            <div><b class="num">{{ scaled.ropeMin }}</b><span>دقيقة نط حبل</span></div>
          </div>
        </div>

        <div class="fd-swap">
          <b>البديل الأصح من فورمة</b>
          <p>{{ food.swap }}</p>
        </div>

        <p v-if="food.note" class="fd-note">{{ food.note }}</p>

        <div class="fd-ctas">
          <button type="button" class="btn btn-primary" @click="addToPlate">+ ضيف للطبق ({{ qty }}×)</button>
          <RouterLink to="/calories" class="btn btn-ghost">افتح حاسبة الطبق</RouterLink>
          <RouterLink to="/calculator" class="btn btn-ghost">احسب احتياجك اليومي</RouterLink>
        </div>
      </div>
    </section>

    <section v-if="related.length" class="wrap sx-sec">
      <div class="sx-h"><h2>أكلات <span class="hl">تانية في نفس القسم</span></h2><RouterLink to="/calories">كل الأكلات ←</RouterLink></div>
      <div class="sx-rail">
        <RouterLink v-for="r in related" :key="r.slug" :to="`/calories/${r.slug}`">
          <span class="sx-en">{{ r.kcal }} KCAL</span>
          <b>{{ r.name }}</b>
        </RouterLink>
      </div>
    </section>
  </article>
</template>

<style scoped>
.fd-sec { padding-top: 28px; }
.fd-card { max-width: 780px; border: 2px solid #fff; border-radius: 6px; background: #0f0f0f; box-shadow: 8px 8px 0 var(--orange); padding: 20px; display: grid; gap: 18px; }
.fd-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; }
.fd-head h2 { font-size: clamp(1.5rem, 5vw, 2rem); }
.fd-presets { display: flex; gap: 8px; }
.fd-presets button { min-width: 50px; height: 42px; border-radius: 8px; border: 1.5px solid #333; background: #161616; color: #fff; font-weight: 900; cursor: pointer; }
.fd-presets button.on { background: var(--orange); border-color: var(--orange); color: #0a0a0a; }
.fd-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; }
.fd-stats div { display: grid; justify-items: center; padding: 14px 6px; border-radius: 6px; background: #161616; border: 1px solid #262626; }
.fd-stats b { font-size: clamp(1.8rem, 5vw, 2.6rem); line-height: 1; color: var(--orange); }
.fd-stats span { font-size: .76rem; font-weight: 800; color: var(--muted); margin-top: 4px; }
.fd-burn h3 { font-size: 1.2rem; margin-bottom: 10px; }
.fd-burn small { font-size: .78rem; color: var(--muted); font-family: var(--f-body); }
.fd-burn-g { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
.fd-burn-g div { display: grid; justify-items: center; padding: 12px 6px; border-radius: 6px; background: #141414; border: 1px solid #222; }
.fd-burn-g b { font-size: 2rem; line-height: 1; color: var(--amber); }
.fd-burn-g span { font-size: .76rem; font-weight: 800; color: rgba(255,255,255,.75); margin-top: 4px; }
.fd-swap { padding: 14px 16px; border-radius: 6px; border: 2px solid var(--amber); background: #140e05; display: grid; gap: 4px; }
.fd-swap b { font-family: var(--f-head); font-weight: 400; font-size: 1.2rem; color: var(--amber); }
.fd-swap p { font-size: .95rem; line-height: 1.75; }
.fd-note { font-size: .9rem; color: rgba(255,255,255,.78); line-height: 1.8; }
.fd-ctas { display: flex; flex-wrap: wrap; gap: 10px; }
</style>
