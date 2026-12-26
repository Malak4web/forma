<script setup>
import { ref, reactive, computed, watchEffect } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import MAppBar from './MAppBar.vue'
import MSeg from './MSeg.vue'
import { applySeo } from '../seo.js'
import { store, toast } from '../stores/app.js'

const route = useRoute()
const router = useRouter()
const TOOLS = [
  { slug: 'protein', label: 'البروتين', name: 'حاسبة البروتين اليومي' },
  { slug: 'body-fat', label: 'الدهون', name: 'حاسبة نسبة الدهون' },
  { slug: 'bmi', label: 'BMI', name: 'الوزن المثالي والـ BMI' },
  { slug: 'water', label: 'المية', name: 'احتياج المية اليومي' },
]
const active = computed({
  get: () => (TOOLS.some((t) => t.slug === route.params.slug) ? route.params.slug : 'protein'),
  set: (s) => router.replace(`/tools/${s}`),
})
const currentTool = computed(() => TOOLS.find((t) => t.slug === active.value))
const showTip = ref(false)

watchEffect(() => {
  if (!currentTool.value) return
  applySeo({ title: `${currentTool.value.name} | فورمة`, path: `/tools/${currentTool.value.slug}` })
})

const form = reactive({
  sex: store.calc?.input?.sex || 'm',
  weight: Number(store.calc?.weight) || 80,
  height: Number(store.calc?.input?.height) || 175,
  goal: 'lose',
  waist: 90,
  neck: 38,
  hip: 98,
  trainMin: 45,
  hot: true,
})

const protein = computed(() => {
  const w = Math.max(35, Math.min(220, Number(form.weight) || 80))
  const [a, b] = form.goal === 'muscle' ? [1.8, 2.2] : form.goal === 'lose' ? [1.6, 2.0] : [1.2, 1.6]
  const min = Math.round(w * a), max = Math.round(w * b), mid = Math.round((min + max) / 2)
  return { min, max, chickenG: Math.round((mid / 31) * 100), eggs: Math.round(mid / 6.3), quraishG: Math.round((mid / 12) * 100) }
})
const bodyFat = computed(() => {
  const h = Math.max(130, Math.min(230, Number(form.height) || 175))
  const w = Math.max(50, Math.min(180, Number(form.waist) || 90))
  const n = Math.max(25, Math.min(60, Number(form.neck) || 38))
  const hp = Math.max(60, Math.min(180, Number(form.hip) || 98))
  let pct = form.sex === 'm'
    ? 495 / (1.0324 - 0.19077 * Math.log10(Math.max(1, w - n)) + 0.15456 * Math.log10(h)) - 450
    : 495 / (1.29579 - 0.35004 * Math.log10(Math.max(1, w + hp - n)) + 0.22100 * Math.log10(h)) - 450
  pct = Math.max(3, Math.min(60, Math.round(pct * 10) / 10))
  const wt = Math.max(35, Number(form.weight) || 80)
  const fatKg = Math.round((wt * pct) / 100 * 10) / 10
  const leanKg = Math.round((wt - fatKg) * 10) / 10
  const label = form.sex === 'm' ? (pct < 14 ? 'رياضي' : pct < 20 ? 'كويس' : pct < 25 ? 'متوسط' : 'محتاج تنشيف') : (pct < 21 ? 'رياضي' : pct < 28 ? 'كويس' : pct < 32 ? 'متوسط' : 'محتاج تنشيف')
  const [lo, hi] = form.sex === 'm' ? [6, 34] : [12, 42]
  return { pct, fatKg, leanKg, label, gauge: Math.max(4, Math.min(96, ((pct - lo) / (hi - lo)) * 100)) }
})
const bmi = computed(() => {
  const hM = Math.max(1.3, Math.min(2.3, (Number(form.height) || 175) / 100))
  const w = Math.max(35, Math.min(220, Number(form.weight) || 80))
  const val = Math.round((w / (hM * hM)) * 10) / 10
  const status = val < 18.5 ? 'نحافة' : val < 25 ? 'وزن صحي' : val < 30 ? 'وزن زايد شوية' : 'سمنة'
  return { val, minIdeal: Math.round(18.5 * hM * hM), maxIdeal: Math.round(24.9 * hM * hM), status, gauge: Math.max(4, Math.min(96, ((val - 15) / 21) * 100)) }
})
const water = computed(() => {
  const ml = Math.max(35, Number(form.weight) || 80) * 33 + Math.max(0, Number(form.trainMin) || 0) * 10 + (form.hot ? 400 : 0)
  return { liters: Math.round((ml / 1000) * 10) / 10, cups: Math.round(ml / 250) }
})
function copyResult() {
  const s = active.value === 'protein' ? `البروتين اليومي: ${protein.value.min}–${protein.value.max} جم`
    : active.value === 'body-fat' ? `نسبة الدهون: ${bodyFat.value.pct}% (${bodyFat.value.label})`
    : active.value === 'bmi' ? `BMI: ${bmi.value.val} (${bmi.value.status})`
    : `المية اليومية: ${water.value.liters} لتر (${water.value.cups} كوباية)`
  navigator.clipboard?.writeText(`${s} — فورمة`).then(() => toast('النتيجة اتنسخت ✓'))
}
</script>

<template>
  <div class="m-screen with-cta">
    <MAppBar title="حاسبات اللياقة" :subtitle="currentTool.name" fallback="/">
      <button type="button" class="mib" aria-label="نسخ النتيجة" @click="copyResult">⧉</button>
    </MAppBar>

    <div class="m-pad" style="padding-top: 8px">
      <MSeg v-model="active" :options="TOOLS.map((t) => ({ id: t.slug, label: t.label }))" />
    </div>

    <div class="m-pad m-stack body">
      <template v-if="active === 'protein'">
        <div class="m-card res">
          <small class="amber">احتياجك اليومي التقريبي</small>
          <b class="num big">{{ protein.min }} – {{ protein.max }} <small>جم</small></b>
          <p class="muted">يعادل ~<b>{{ protein.chickenG }} جم</b> فراخ أو <b>{{ protein.eggs }} بيضة</b> أو <b>{{ protein.quraishG }} جم</b> قريش.</p>
        </div>
        <div class="m-card inp-c">
          <label class="fld"><span class="m-label">وزنك (كجم)</span><input v-model.number="form.weight" type="number" inputmode="decimal" class="m-input ltr" /></label>
          <label class="fld"><span class="m-label">هدفك</span>
            <select v-model="form.goal" class="m-input"><option value="lose">تخسيس وتنشيف</option><option value="maintain">ثبات ولياقة</option><option value="muscle">بناء عضل</option></select>
          </label>
        </div>
      </template>

      <template v-else-if="active === 'body-fat'">
        <div class="m-card res">
          <small class="amber">نسبة الدهون (US Navy)</small>
          <b class="num big">{{ bodyFat.pct }}%</b>
          <div class="gauge"><i :style="{ left: bodyFat.gauge + '%' }"></i></div>
          <p class="muted">التقييم: <b style="color: #fff">{{ bodyFat.label }}</b> · دهون {{ bodyFat.fatKg }} كجم · صافي {{ bodyFat.leanKg }} كجم</p>
        </div>
        <div class="m-card inp-c">
          <MSeg v-model="form.sex" :options="[{ id: 'm', label: 'راجل' }, { id: 'f', label: 'ست' }]" />
          <div class="g2">
            <label class="fld"><span class="m-label">الوزن (كجم)</span><input v-model.number="form.weight" type="number" inputmode="decimal" class="m-input ltr" /></label>
            <label class="fld"><span class="m-label">الطول (سم)</span><input v-model.number="form.height" type="number" inputmode="decimal" class="m-input ltr" /></label>
            <label class="fld"><span class="m-label">الوسط (سم)</span><input v-model.number="form.waist" type="number" inputmode="decimal" class="m-input ltr" /></label>
            <label class="fld"><span class="m-label">الرقبة (سم)</span><input v-model.number="form.neck" type="number" inputmode="decimal" class="m-input ltr" /></label>
            <label v-if="form.sex === 'f'" class="fld" style="grid-column: span 2"><span class="m-label">الورك (سم)</span><input v-model.number="form.hip" type="number" inputmode="decimal" class="m-input ltr" /></label>
          </div>
          <button type="button" class="tip-b" @click="showTip = !showTip">{{ showTip ? '− اخفي' : '+ إزاي تقيس صح بالمازورة؟' }}</button>
          <p v-if="showTip" class="muted" style="font-size: .8rem; line-height: 1.6">الوسط عند السُرة وأنت مرتاح من غير ما تشفط بطنك. الرقبة تحت تفاحة آدم بشوية.</p>
        </div>
      </template>

      <template v-else-if="active === 'bmi'">
        <div class="m-card res">
          <small class="amber">مؤشر كتلة الجسم (BMI)</small>
          <b class="num big">{{ bmi.val }}</b>
          <div class="gauge"><i :style="{ left: bmi.gauge + '%' }"></i></div>
          <p class="muted">الحالة: <b style="color: #fff">{{ bmi.status }}</b> · الوزن الصحي: <b class="num">{{ bmi.minIdeal }}–{{ bmi.maxIdeal }}</b> كجم</p>
        </div>
        <div class="m-card inp-c g2">
          <label class="fld"><span class="m-label">الوزن (كجم)</span><input v-model.number="form.weight" type="number" inputmode="decimal" class="m-input ltr" /></label>
          <label class="fld"><span class="m-label">الطول (سم)</span><input v-model.number="form.height" type="number" inputmode="decimal" class="m-input ltr" /></label>
        </div>
      </template>

      <template v-else>
        <div class="m-card res">
          <small class="amber">احتياجك اليومي من المية</small>
          <b class="num big">{{ water.liters }} <small>لتر</small></b>
          <p class="muted">حوالي <b class="num amber">{{ water.cups }}</b> كوباية (250 مل) على مدار اليوم.</p>
        </div>
        <div class="m-card inp-c">
          <div class="g2">
            <label class="fld"><span class="m-label">الوزن (كجم)</span><input v-model.number="form.weight" type="number" inputmode="decimal" class="m-input ltr" /></label>
            <label class="fld"><span class="m-label">تمرين (دقيقة)</span><input v-model.number="form.trainMin" type="number" inputmode="numeric" class="m-input ltr" /></label>
          </div>
          <label class="chk"><input v-model="form.hot" type="checkbox" /><span>الجو حر / عرق كتير</span></label>
        </div>
      </template>
    </div>

    <div class="m-cta">
      <RouterLink to="/calculator" class="btn btn-primary">احسب سعراتك وخد نظام أكل ←</RouterLink>
    </div>
  </div>
</template>

<style scoped>
.body { padding-top: 12px; padding-bottom: 20px; }
.res { padding: 18px; display: grid; gap: 8px; background: linear-gradient(155deg, rgba(255, 106, 0, .14), var(--m-card) 60%); border-color: rgba(255, 106, 0, .35); }
.res small.amber { font-weight: 800; font-size: .78rem; }
.big { font-size: 3.4rem; line-height: .9; color: var(--orange); }
.big small { font-family: var(--f-head); font-size: 1.3rem; color: #fff; }
.res p { font-size: .84rem; line-height: 1.6; }
.gauge { position: relative; height: 9px; border-radius: 99px; direction: ltr; background: linear-gradient(90deg, #4fc3ff 0%, #3ddc84 32%, #ffb000 66%, #ff4d4d 100%); margin: 4px 0; }
.gauge i { position: absolute; top: 50%; width: 17px; height: 17px; border-radius: 50%; background: #fff; border: 3px solid #09090b; translate: -50% -50%; transition: left .25s; }
.inp-c { padding: 14px; display: grid; gap: 12px; }
.g2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.fld { display: grid; gap: 5px; }
.tip-b { justify-self: start; color: var(--amber); font-weight: 800; font-size: .82rem; }
.chk { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: .88rem; }
.chk input { width: 20px; height: 20px; accent-color: var(--orange); }
</style>
