<script setup>
import { ref, reactive, computed, watchEffect } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import MAppBar from '../mobile/MAppBar.vue'
import { MOBILE } from '../mobile/device.js'
import { applySeo } from '../seo.js'
import { store, toast } from '../stores/app.js'

const route = useRoute()
const router = useRouter()
const showMeasureTip = ref(false)

const TOOLS = [
  {
    slug: 'protein',
    name: 'حاسبة البروتين اليومي',
    short: 'البروتين',
    en: 'PROTEIN CALCULATOR',
    desc: 'احسب كام جرام بروتين محتاجه في اليوم حسب وزنك وهدفك (تخسيس، ثبات، أو بناء عضل) مع مكافئها بأكل مصري.',
  },
  {
    slug: 'body-fat',
    name: 'حاسبة نسبة الدهون (US Navy)',
    short: 'نسبة الدهون',
    en: 'BODY FAT CALCULATOR',
    desc: 'احسب نسبة الدهون التقريبية في جسمك بالمقاسات (طريقة US Navy) والكتلة العضلية الصافية من غير ميزان InBody.',
  },
  {
    slug: 'bmi',
    name: 'حاسبة الوزن المثالي والـ BMI',
    short: 'الوزن المثالي',
    en: 'BMI & IDEAL WEIGHT',
    desc: 'اعرف مؤشر كتلة الجسم (BMI) ونطاق الوزن الصحي المناسب لطولك في ثانية.',
  },
  {
    slug: 'water',
    name: 'حاسبة احتياج المية اليومي',
    short: 'المية اليومية',
    en: 'DAILY WATER CALCULATOR',
    desc: 'احسب كام لتر وكوباية مية جسمك محتاجها يوميًا حسب وزنك ومدة التمرين وحرارة الجو.',
  },
]

const activeSlug = computed(() => {
  const s = route.params.slug
  return TOOLS.some((t) => t.slug === s) ? s : 'protein'
})
const activeTool = computed(() => TOOLS.find((t) => t.slug === activeSlug.value))

function pickTool(slug) {
  router.replace(`/tools/${slug}`)
}

watchEffect(() => {
  const t = activeTool.value
  if (!t) return
  applySeo({
    title: `${t.name} | فورمة`,
    description: t.desc,
    path: route.params.slug ? `/tools/${t.slug}` : '/tools',
    image: '/img/banners/calculator-960.webp',
  })
})

/* ───── shared inputs (pre-filled from store.calc if user already used /calculator) ───── */
const form = reactive({
  sex: store.calc?.sex || 'm',
  weight: Number(store.calc?.weight) || 80,
  height: Number(store.calc?.height) || 175,
  goal: store.calc?.goal || 'lose', // lose | maintain | muscle
  waist: 90,
  neck: 38,
  hip: 98,
  trainMin: 45,
  hot: true,
})

/* 1) Protein */
const protein = computed(() => {
  const w = Math.max(35, Math.min(220, Number(form.weight) || 80))
  const [minM, maxM] = form.goal === 'muscle' ? [1.8, 2.2] : form.goal === 'lose' ? [1.6, 2.0] : [1.2, 1.6]
  const min = Math.round(w * minM)
  const max = Math.round(w * maxM)
  const mid = Math.round((min + max) / 2)
  return {
    min,
    max,
    mid,
    chickenG: Math.round((mid / 31) * 100), // 31g protein per 100g cooked breast
    eggs: Math.round(mid / 6.3),
    quraishG: Math.round((mid / 12) * 100),
  }
})

/* 2) Body Fat (US Navy formula, cm) */
const bodyFat = computed(() => {
  const h = Math.max(130, Math.min(230, Number(form.height) || 175))
  const w = Math.max(50, Math.min(180, Number(form.waist) || 90))
  const n = Math.max(25, Math.min(60, Number(form.neck) || 38))
  const hp = Math.max(60, Math.min(180, Number(form.hip) || 98))
  let pct = 0
  if (form.sex === 'm') {
    const diff = Math.max(1, w - n)
    pct = 495 / (1.0324 - 0.19077 * Math.log10(diff) + 0.15456 * Math.log10(h)) - 450
  } else {
    const diff = Math.max(1, w + hp - n)
    pct = 495 / (1.29579 - 0.35004 * Math.log10(diff) + 0.22100 * Math.log10(h)) - 450
  }
  pct = Math.max(3, Math.min(60, Math.round(pct * 10) / 10))
  const wt = Math.max(35, Number(form.weight) || 80)
  const fatKg = Math.round((wt * pct) / 100 * 10) / 10
  const leanKg = Math.round((wt - fatKg) * 10) / 10
  const label =
    form.sex === 'm'
      ? pct < 14 ? 'رياضي / ناشف' : pct < 20 ? 'لياقة كويسة' : pct < 25 ? 'متوسط' : 'محتاج تنشيف وتخسيس'
      : pct < 21 ? 'رياضي / ناشف' : pct < 28 ? 'لياقة كويسة' : pct < 32 ? 'متوسط' : 'محتاج تنشيف وتخسيس'
  return { pct, fatKg, leanKg, label }
})

/* 3) BMI & Ideal Weight */
const bmi = computed(() => {
  const hM = Math.max(1.3, Math.min(2.3, (Number(form.height) || 175) / 100))
  const w = Math.max(35, Math.min(220, Number(form.weight) || 80))
  const val = Math.round((w / (hM * hM)) * 10) / 10
  const minIdeal = Math.round(18.5 * hM * hM)
  const maxIdeal = Math.round(24.9 * hM * hM)
  const status = val < 18.5 ? 'نحافة' : val < 25 ? 'وزن صحي' : val < 30 ? 'وزن زايد شوية' : 'سمنة — محتاج خطة تخسيس'
  return { val, minIdeal, maxIdeal, status }
})

const bmiPct = computed(() => Math.max(4, Math.min(96, ((bmi.value.val - 15) / (36 - 15)) * 100)))
const bfPct = computed(() => {
  const [lo, hi] = form.sex === 'm' ? [6, 34] : [12, 42]
  return Math.max(4, Math.min(96, ((bodyFat.value.pct - lo) / (hi - lo)) * 100))
})

function copyResult() {
  let txt = ''
  if (activeSlug.value === 'protein') txt = `احتياجي اليومي من البروتين: ${protein.value.min}–${protein.value.max} جم (فورمة)`
  else if (activeSlug.value === 'body-fat') txt = `نسبة الدهون التقريبية: ${bodyFat.value.pct}% (${bodyFat.value.label}) — كتلة صافية ${bodyFat.value.leanKg} كجم (فورمة)`
  else if (activeSlug.value === 'bmi') txt = `مؤشر كتلة الجسم BMI: ${bmi.value.val} (${bmi.value.status}) — الوزن الصحي ${bmi.value.minIdeal}–${bmi.value.maxIdeal} كجم (فورمة)`
  else txt = `احتياجي اليومي من المية: ${water.value.liters} لتر (${water.value.cups} كوباية) (فورمة)`
  navigator.clipboard?.writeText(txt).then(() => toast('النتيجة اتنسخت ✓'))
}
/* 4) Water */
const water = computed(() => {
  const w = Math.max(35, Math.min(220, Number(form.weight) || 80))
  const baseMl = w * 33
  const trainMl = Math.max(0, Number(form.trainMin) || 0) * 10
  const hotMl = form.hot ? 400 : 0
  const totalMl = baseMl + trainMl + hotMl
  return {
    liters: Math.round((totalMl / 1000) * 10) / 10,
    cups: Math.round(totalMl / 250),
  }
})
</script>

<template>
  <div class="sx" :class="{ mob: MOBILE }">
    <MAppBar v-if="MOBILE" :title="activeTool.short" fallback="/" />

    <header class="sx-hero">
      <picture>
        <source media="(min-width: 700px)" srcset="/img/banners/challenge-960.webp" />
        <img class="sx-hero-img" src="/img/banners/challenge-640.webp" alt="" fetchpriority="high" />
      </picture>
      <div class="wrap sx-hero-in">
        <span class="sx-en">{{ activeTool.en }}</span>
        <h1>{{ activeTool.name }}</h1>
        <p class="sx-lead">{{ activeTool.desc }}</p>
      </div>
    </header>

    <section class="wrap t-sec">
      <div class="sx-chips" role="tablist" aria-label="حاسبات اللياقة">
        <button v-for="t in TOOLS" :key="t.slug" role="tab" :aria-selected="activeSlug === t.slug" :class="{ on: activeSlug === t.slug }" @click="pickTool(t.slug)">
          <span>{{ t.short }}</span>
        </button>
      </div>

      <div class="t-card">
        <!-- 1) PROTEIN -->
        <template v-if="activeSlug === 'protein'">
          <div class="t-grid">
            <label><span>وزنك (كجم)</span><input v-model.number="form.weight" type="number" inputmode="decimal" min="35" max="220" class="t-in ltr" /></label>
            <label>
              <span>هدفك</span>
              <select v-model="form.goal" class="t-in">
                <option value="lose">تخسيس وتنشيف</option>
                <option value="maintain">ثبات ولياقة</option>
                <option value="muscle">بناء عضل</option>
              </select>
            </label>
          </div>
          <div class="t-res">
            <small>احتياجك اليومي التقريبي</small>
            <b class="num">{{ protein.min }} – {{ protein.max }} <small>جم بروتين</small></b>
            <p>يعادل تقريبًا: <b>{{ protein.chickenG }} جم</b> صدور فراخ مطبوخة، أو <b>{{ protein.eggs }} بيضة</b>، أو <b>{{ protein.quraishG }} جم</b> جبنة قريش (وزّعهم على 3–4 وجبات في اليوم).</p>
          </div>
        </template>

        <!-- 2) BODY FAT -->
        <template v-else-if="activeSlug === 'body-fat'">
          <div class="t-grid">
            <label>
              <span>النوع</span>
              <select v-model="form.sex" class="t-in">
                <option value="m">راجل</option>
                <option value="f">ست</option>
              </select>
            </label>
            <label><span>الوزن (كجم)</span><input v-model.number="form.weight" type="number" min="35" max="220" class="t-in ltr" /></label>
            <label><span>الطول (سم)</span><input v-model.number="form.height" type="number" min="130" max="230" class="t-in ltr" /></label>
            <label><span>محيط الوسط عند السُرة (سم)</span><input v-model.number="form.waist" type="number" min="50" max="180" class="t-in ltr" /></label>
            <label><span>محيط الرقبة (سم)</span><input v-model.number="form.neck" type="number" inputmode="decimal" min="25" max="60" class="t-in ltr" /></label>
            <label v-if="form.sex === 'f'"><span>محيط الورك (سم)</span><input v-model.number="form.hip" type="number" inputmode="decimal" min="60" max="180" class="t-in ltr" /></label>
          </div>
          <button type="button" class="tip-btn" @click="showMeasureTip = !showMeasureTip">{{ showMeasureTip ? '− اخفي' : '+ إزاي تقيس صح بالمازورة؟' }}</button>
          <p v-if="showMeasureTip" class="tip-box">الوسط: عند السُرة وأنت واقف مرتاح ومطلّع نفسك عادي من غير ما تشفط بطنك. الرقبة: تحت تفاحة آدم بشوية. الورك (للسيدات): عند أعرض منطقة.</p>
          <div class="t-res">
            <small>نسبة الدهون التقريبية (US Navy)</small>
            <b class="num">{{ bodyFat.pct }}%</b>
            <div class="gauge" aria-hidden="true"><i class="g-dot" :style="{ left: bfPct + '%' }"></i></div>
            <p>التقييم: <b>{{ bodyFat.label }}</b> · كتلة دهون: <b class="num">{{ bodyFat.fatKg }} كجم</b> · كتلة صافية (عضل وعظم ومية): <b class="num">{{ bodyFat.leanKg }} كجم</b>.</p>
          </div>
        </template>

        <!-- 3) BMI -->
        <template v-else-if="activeSlug === 'bmi'">
          <div class="t-grid">
            <label><span>وزنك (كجم)</span><input v-model.number="form.weight" type="number" inputmode="decimal" min="35" max="220" class="t-in ltr" /></label>
            <label><span>طولك (سم)</span><input v-model.number="form.height" type="number" min="130" max="230" class="t-in ltr" /></label>
          </div>
          <div class="t-res">
            <small>مؤشر كتلة الجسم (BMI)</small>
            <b class="num">{{ bmi.val }}</b>
            <div class="gauge" aria-hidden="true"><i class="g-dot" :style="{ left: bmiPct + '%' }"></i></div>
            <p>الحالة: <b>{{ bmi.status }}</b> · نطاق الوزن الصحي التقريبي لطولك: <b class="num">{{ bmi.minIdeal }} – {{ bmi.maxIdeal }} كجم</b>. <small>(لو عندك كتلة عضلية عالية، الـ BMI لوحده مش كفاية — <button type="button" class="inline-lnk" @click="pickTool('body-fat')">استخدم حاسبة نسبة الدهون ←</button>)</small></p>
          </div>
        </template>

        <!-- 4) WATER -->
        <template v-else>
          <div class="t-grid">
            <label><span>وزنك (كجم)</span><input v-model.number="form.weight" type="number" inputmode="decimal" min="35" max="220" class="t-in ltr" /></label>
            <label><span>مدة التمرين اليومي (دقيقة)</span><input v-model.number="form.trainMin" type="number" min="0" max="180" class="t-in ltr" /></label>
            <label class="t-chk"><input v-model="form.hot" type="checkbox" /><span>الجو حر / عرق كتير</span></label>
          </div>
          <div class="t-res">
            <small>احتياجك اليومي التقريبي من المية</small>
            <b class="num">{{ water.liters }} <small>لتر</small></b>
            <p>يعادل حوالي <b class="num">{{ water.cups }} كوباية</b> (250 مل) موزّعين على مدار اليوم.</p>
          </div>
        </template>

        <div class="t-ctas">
          <RouterLink to="/calculator" class="btn btn-primary">احسب سعراتك وخد نظام أكل ببلاش</RouterLink>
          <button type="button" class="btn btn-ghost" @click="copyResult">انسخ النتيجة</button>
          <RouterLink to="/calories" class="btn btn-ghost">دليل سعرات الأكل المصري</RouterLink>
        </div>
        <p class="t-disc">الأرقام دي تقريبية وإرشادية للأصحاء ومش بديل عن استشارة دكتور أو أخصائي تغذية.</p>
      </div>
    </section>
  </div>
</template>

<style scoped>
.t-sec { padding-top: 28px; display: grid; gap: 18px; }
.t-card { max-width: 760px; border: 2px solid #fff; border-radius: 6px; background: #0f0f0f; box-shadow: 8px 8px 0 var(--orange); padding: 20px; display: grid; gap: 18px; }
.t-grid { display: grid; gap: 12px; }
@media (min-width: 640px) { .t-grid { grid-template-columns: repeat(2, 1fr); } }
.t-grid label { display: grid; gap: 6px; font-weight: 800; font-size: .88rem; }
.t-in { width: 100%; min-height: 46px; padding: 0 12px; border-radius: 8px; border: 1.5px solid #333; background: #161616; color: #fff; font: inherit; font-weight: 700; }
.t-in:focus { border-color: var(--orange); outline: none; }
.t-chk { display: flex !important; align-items: center; gap: 10px; align-self: end; min-height: 46px; cursor: pointer; }
.t-chk input { width: 20px; height: 20px; accent-color: var(--orange); }
.t-res { padding: 18px; border-radius: 6px; background: #161616; border: 1.5px solid #2b2b2b; display: grid; gap: 6px; }
.t-res > small { font-size: .82rem; font-weight: 800; color: var(--amber); }
.t-res > b { font-size: clamp(2.8rem, 9vw, 4rem); line-height: .95; color: var(--orange); }
.t-res > b small { font-family: var(--f-head); font-size: 1.3rem; color: #fff; }
.t-res p { font-size: .94rem; line-height: 1.8; color: rgba(255,255,255,.85); }
.t-ctas { display: flex; flex-wrap: wrap; gap: 10px; }
.t-disc { font-size: .8rem; color: var(--muted); }
.gauge { position: relative; height: 10px; border-radius: 99px; margin: 6px 0; direction: ltr; background: linear-gradient(90deg, #4fc3ff 0%, #3ddc84 32%, #ffb000 66%, #ff4d4d 100%); }
.g-dot { position: absolute; top: 50%; width: 18px; height: 18px; border-radius: 50%; background: #fff; border: 3px solid #0a0a0a; translate: -50% -50%; box-shadow: 0 2px 8px rgba(0,0,0,.6); transition: left .25s ease; }
.tip-btn { justify-self: start; font-weight: 800; font-size: .84rem; color: var(--amber); }
.tip-box { font-size: .85rem; color: rgba(255,255,255,.82); padding: 10px 12px; border-radius: 8px; background: #161616; border-inline-start: 3px solid var(--amber); line-height: 1.7; }
.inline-lnk { color: var(--orange); font-weight: 800; text-decoration: underline; padding: 0; }
</style>
