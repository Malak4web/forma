<script setup>
import { ref, reactive, computed, watch, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import MAppBar from './MAppBar.vue'
import MSeg from './MSeg.vue'
import DietPicker from '../components/DietPicker.vue'
import { dietSplit, dietBySlug } from '../diets/data.js'
import { goals, activities, calcCalories } from '../nutrition.js'
import { store, saveLead, toast } from '../stores/app.js'
import { fieldErrors } from '../api.js'
import { normalizePhone, isValidEgPhone } from '../utils.js'

const router = useRouter()
const step = ref(1)
const STEPS = 5
const f = reactive({ sex: 'm', age: 28, weight: 85, height: 175, act: 1.375, goal: 'loss', diet: 'balanced', ...(store.calc?.input || {}) })
const res = computed(() => calcCalories(f, dietSplit(f.diet)))
const selectedDiet = computed(() => dietBySlug(f.diet))
watch([() => ({ ...f }), res], ([input, r]) => { store.calc = { ...store.calc, input, ...r, weight: input.weight } }, { deep: true })

const lead = reactive({ name: store.user?.name || store.calc?.leadName || '', phone: store.user?.phone || store.calc?.leadPhone || '' })
const err = reactive({})
const busy = ref(false)

const goalIcons = { loss: '🔥', cut: '⚡', gain: '💪' }
const goalHints = { loss: 'تنزل وزن وتخسّ الكرش', cut: 'تحرق دهون وتحافظ على العضل', gain: 'تكبّر عضلك وتقوى' }
const actIcons = ['🛋️', '🚶', '🏃', '🔥']
const steppers = [
  { k: 'weight', label: 'الوزن', unit: 'كجم', min: 35, max: 250, step: 1 },
  { k: 'height', label: 'الطول', unit: 'سم', min: 120, max: 220, step: 1 },
  { k: 'age', label: 'السن', unit: 'سنة', min: 14, max: 80, step: 1 },
]
const bump = (s, d) => (f[s.k] = Math.min(s.max, Math.max(s.min, (Number(f[s.k]) || s.min) + d * s.step)))
let hold
const press = (s, d) => { clearTimeout(hold); bump(s, d); hold = setTimeout(function rep() { bump(s, d); hold = setTimeout(rep, 70) }, 380) }
const release = () => clearTimeout(hold)
onUnmounted(release)

const titles = ['هدفك إيه؟', 'جسمك عامل إزاي دلوقتي؟', 'بتتحرك قد إيه في اليوم؟', 'عايز تمشي على أنهي نظام؟', 'نظامك جاهز!']
function pickAndAdvance(setter, val) {
  setter(val)
  setTimeout(() => { if (step.value < STEPS) step.value++ }, 180)
}
function next() {
  if (step.value < STEPS) return step.value++
  submit()
}
async function submit() {
  if (store.user && store.user.phone) {
    toast('تمام! نظامك جاهز')
    return router.push('/free-plan')
  }
  err.name = lead.name.trim().length < 2 ? 'اكتب اسمك' : ''
  err.phone = isValidEgPhone(lead.phone) ? '' : 'رقم موبايل مصري صح (11 رقم يبدأ بـ 01)'
  if (err.name || err.phone) return
  busy.value = true
  try {
    const c = { ...res.value }
    store.calc = { input: { ...f }, ...c, weight: f.weight }
    await saveLead({
      name: lead.name.trim(), phone: normalizePhone(lead.phone),
      goal: f.goal, diet: f.diet, sex: f.sex, age: f.age, weight: f.weight, height: f.height, activity: f.act, ...c,
    })
    toast('تمام! نظامك جاهز')
    router.push('/free-plan')
  } catch (e) {
    const fe = fieldErrors(e)
    Object.assign(err, fe)
    if (!Object.keys(fe).length) toast(e.message, 'err')
  } finally {
    busy.value = false
  }
}
function back() { step.value > 1 ? step.value-- : router.back() }
</script>

<template>
  <div class="m-screen with-cta calc">
    <MAppBar :back="false" title="حاسبة السعرات" :subtitle="`خطوة ${step} من ${STEPS}`">
      <template #start>
        <button class="mib" :aria-label="step > 1 ? 'الخطوة اللي فاتت' : 'رجوع'" @click="back"><svg viewBox="0 0 24 24"><path d="M9 6l6 6-6 6" /></svg></button>
      </template>
      <span class="num muted cnt">{{ step }}/{{ STEPS }}</span>
    </MAppBar>
    <div class="bar m-pad"><i v-for="i in STEPS" :key="i" :class="{ on: i <= step }"></i></div>

    <Transition name="slide" mode="out-in">
      <section :key="step" class="m-pad body">
        <h1>{{ titles[step - 1] }}</h1>

        <!-- 1. goal -->
        <div v-if="step === 1" class="opts" role="radiogroup" aria-label="الهدف">
          <button v-for="g in goals" :key="g.id" role="radio" :aria-checked="f.goal === g.id" class="opt" :class="{ on: f.goal === g.id }" @click="pickAndAdvance((v) => (f.goal = v), g.id)">
            <span class="ic">{{ goalIcons[g.id] }}</span>
            <span class="x"><b>{{ g.label }}</b><small>{{ goalHints[g.id] }}</small></span>
            <span class="radio"></span>
          </button>
        </div>

        <!-- 2. body -->
        <div v-else-if="step === 2" class="m-stack">
          <MSeg v-model="f.sex" :options="[{ id: 'm', label: 'راجل' }, { id: 'f', label: 'ست' }]" />
          <div v-for="s in steppers" :key="s.k" class="m-card stp">
            <span class="lbl"><b>{{ s.label }}</b><small>{{ s.unit }}</small></span>
            <div class="ctl" dir="ltr">
              <button type="button" class="mib" :aria-label="`قلّل ${s.label}`" @pointerdown="press(s, -1)" @pointerup="release" @pointerleave="release" @pointercancel="release">−</button>
              <input v-model.number="f[s.k]" class="num val" type="number" inputmode="numeric" :min="s.min" :max="s.max" :aria-label="s.label" />
              <button type="button" class="mib" :aria-label="`زوّد ${s.label}`" @pointerdown="press(s, 1)" @pointerup="release" @pointerleave="release" @pointercancel="release">+</button>
            </div>
          </div>
        </div>

        <!-- 3. activity -->
        <div v-else-if="step === 3" class="opts" role="radiogroup" aria-label="مستوى النشاط">
          <button v-for="(a, i) in activities" :key="a.v" role="radio" :aria-checked="f.act === a.v" class="opt" :class="{ on: f.act === a.v }" @click="pickAndAdvance((v) => (f.act = v), a.v)">
            <span class="ic">{{ actIcons[i] }}</span>
            <span class="x"><b>{{ a.label }}</b></span>
            <span class="radio"></span>
          </button>
        </div>

        <!-- 4. diet -->
        <div v-else-if="step === 4" class="m-stack">
          <p class="muted sub">هنفصّلك النظام ده على سعراتك. مش متأكد؟ سيبها على «فورمة المتوازن».</p>
          <DietPicker v-model="f.diet" :goal="f.goal" />
        </div>

        <!-- 5. result preview + lead -->
        <form v-else class="m-stack" novalidate @submit.prevent="submit">
          <div class="peek">
            <small class="amber">{{ selectedDiet?.noKcal ? 'نظام من غير عدّ سعرات' : 'احتياجك اليومي تقريبًا' }}</small>
            <div v-if="!selectedDiet?.noKcal" class="pk-n"><span class="num big">{{ res?.kcal ?? '—' }}</span><small class="muted">سعرة/يوم</small></div>
            <div v-else class="pk-nk"><b>{{ selectedDiet.name }}</b></div>
            <div v-if="res && !selectedDiet?.noKcal" class="pk-m">
              <span><b class="num">{{ res.protein }}g</b> بروتين</span>
              <span><b class="num">{{ res.carbs }}g</b> كارب</span>
              <span><b class="num">{{ res.fat }}g</b> دهون</span>
            </div>
          </div>

          <template v-if="!store.user">
            <label class="m-stack fld">
              <span class="m-label">اسمك</span>
              <input v-model="lead.name" class="m-input" :class="{ invalid: err.name }" autocomplete="given-name" @input="err.name = ''" />
              <small v-if="err.name" class="m-err">{{ err.name }}</small>
            </label>
            <label class="m-stack fld">
              <span class="m-label">رقم الواتساب</span>
              <input v-model="lead.phone" class="m-input ltr" :class="{ invalid: err.phone }" type="tel" inputmode="tel" placeholder="01xxxxxxxxx" autocomplete="tel" @input="err.phone = ''" />
              <small v-if="err.phone" class="m-err">{{ err.phone }}</small>
            </label>
            <small class="muted">مش هنبعتلك سبام. رقمك للنظام والمتابعة بس.</small>
          </template>
          <p v-else class="muted">نظامك هيتحفظ تلقائيًا على حسابك ({{ store.user.name }}).</p>
          <p class="muted disc">الأرقام تقريبية — مش حسابات دكتور.</p>
          <button type="submit" class="sr-only">إرسال</button>
        </form>
      </section>
    </Transition>

    <div class="m-cta">
      <button class="btn btn-primary" :disabled="busy" @click="next">{{ step < STEPS ? 'التالي ←' : busy ? 'ثانية…' : 'وريني نظامي ←' }}</button>
    </div>
  </div>
</template>

<style scoped>
.cnt { font-size: 1.05rem; }
.bar { display: flex; gap: 5px; padding-top: 8px; }
.bar i { flex: 1; height: 4px; border-radius: 9px; background: #1e1e26; transition: background .2s; }
.bar i.on { background: var(--orange); }
.body { padding-top: 20px; display: grid; gap: 16px; align-content: start; }
.body h1 { font-size: 1.9rem; line-height: 1.15; }
.opts { display: grid; gap: 10px; }
.opt { display: flex; align-items: center; gap: 12px; padding: 14px; border-radius: 20px; background: var(--m-card); border: 1px solid var(--m-hair); text-align: start; transition: border-color .15s, background .15s, transform .1s; }
.opt:active { transform: scale(.98); }
.opt.on { border-color: var(--orange); background: rgba(255, 106, 0, .1); }
.opt .ic { width: 46px; height: 46px; border-radius: 14px; background: var(--m-card-2); display: grid; place-items: center; font-size: 1.35rem; flex: none; }
.opt .x { flex: 1; display: grid; }
.opt .x b { font-size: 1rem; font-weight: 800; }
.opt .x small { color: var(--muted); font-size: .78rem; }
.radio { width: 22px; height: 22px; border-radius: 50%; border: 2px solid #3a3a46; flex: none; }
.opt.on .radio { border: 7px solid var(--orange); }
.stp { padding: 12px 14px; display: flex; align-items: center; justify-content: space-between; }
.lbl { display: grid; }
.lbl small { color: var(--muted); font-size: .75rem; }
.ctl { display: flex; align-items: center; gap: 10px; }
.ctl .mib { font-size: 1.35rem; font-weight: 800; touch-action: manipulation; user-select: none; }
.val { width: 74px; background: none; border: 0; color: #fff; text-align: center; font-size: 2.3rem; padding: 0; -moz-appearance: textfield; }
.val::-webkit-inner-spin-button { -webkit-appearance: none; }
.val:focus { outline: none; color: var(--orange); }
.peek { padding: 18px; border-radius: 22px; border: 1px solid rgba(255, 106, 0, .45); background: linear-gradient(155deg, rgba(255, 106, 0, .16), var(--m-card) 60%); display: grid; gap: 8px; }
.peek small.amber { font-weight: 800; font-size: .8rem; }
.pk-n { display: flex; align-items: baseline; gap: 8px; }
.pk-nk b { font-family: var(--f-head); font-size: 2rem; }
.big { font-size: 3.6rem; line-height: .9; }
.pk-m { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; padding-top: 8px; border-top: 1px solid var(--m-hair); font-size: .76rem; color: var(--muted); font-weight: 700; }
.pk-m b { color: #fff; font-size: 1.2rem; display: block; line-height: 1; }
.fld { gap: 6px; }
.sub { font-size: .84rem; margin-top: -8px; }
.disc { text-align: center; font-size: .76rem; }
.slide-enter-active, .slide-leave-active { transition: opacity .15s; }
.slide-enter-from, .slide-leave-to { opacity: 0; }
</style>
