<script setup>
import { ref, reactive, computed, onBeforeUnmount } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import MAppBar from './MAppBar.vue'
import MSeg from './MSeg.vue'
import NotFound from '../pages/NotFound.vue'
import { planById, payMethods, methodById, egp } from '../data.js'
import { store, createOrder, toast } from '../stores/app.js'
import { fieldErrors } from '../api.js'
import { normalizePhone, isValidEgPhone, supportWaUrl } from '../utils.js'

const route = useRoute()
const router = useRouter()
const plan = computed(() => planById(route.params.plan))
const method = ref(payMethods[0]?.id)
const m = computed(() => methodById(method.value))
const methodOptions = computed(() => payMethods.map((x) => ({ id: x.id, label: x.label })))
const payerPhone = ref(store.user?.phone || '')
const file = ref(null)
const preview = ref('')
const busy = ref(false)
const copied = ref(false)
const err = reactive({})
const pending = computed(() => store.orders.find((o) => o.plan === plan.value?.id && o.status === 'pending'))
const helpWa = computed(() => supportWaUrl(`أهلاً، محتاج مساعدة في دفع باقة ${plan.value?.name || ''} على فورمة`))

function onFile(e) {
  const f = e.target.files?.[0]
  err.receipt = ''
  if (!f) return
  if (!f.type.startsWith('image/')) { err.receipt = 'الإيصال لازم يكون صورة (JPG أو PNG)'; e.target.value = ''; return }
  if (f.size > 5 * 1024 * 1024) { err.receipt = 'الصورة أكبر من 5 ميجا'; e.target.value = ''; return }
  file.value = f
  if (preview.value) URL.revokeObjectURL(preview.value)
  preview.value = URL.createObjectURL(f)
}
onBeforeUnmount(() => preview.value && URL.revokeObjectURL(preview.value))

let copyTimer
function copy(t) {
  navigator.clipboard?.writeText(t).then(() => {
    copied.value = true
    toast('اتنسخ — حوّل عليه ✓')
    clearTimeout(copyTimer)
    copyTimer = setTimeout(() => (copied.value = false), 2200)
  })
}

async function pay() {
  if (!m.value?.account) return toast('طريقة الدفع دي مش متاحة دلوقتي', 'err')
  Object.keys(err).forEach((k) => (err[k] = ''))
  if (m.value?.payer_phone_required && !isValidEgPhone(payerPhone.value)) err.payer_phone = 'اكتب الرقم اللي حوّلت منه (11 رقم)'
  if (!file.value) err.receipt = 'ارفع صورة إيصال التحويل'
  if (err.payer_phone || err.receipt) {
    toast(err.payer_phone || err.receipt, 'err')
    document.getElementById(err.payer_phone ? 'mc-phone' : 'mc-receipt')?.scrollIntoView({ behavior: 'smooth', block: 'center' })
    return
  }
  busy.value = true
  try {
    const order = await createOrder({ plan: plan.value.id, method: method.value, payerPhone: normalizePhone(payerPhone.value), receipt: file.value })
    router.replace(`/checkout/result/${order.id}`)
  } catch (e) {
    const fe = fieldErrors(e)
    Object.assign(err, fe)
    if (!Object.keys(fe).length) toast(e.message, 'err')
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <NotFound v-if="!plan || !plan.price" />
  <div v-else class="m-screen with-cta">
    <MAppBar title="الدفع" subtitle="خطوة 2 من 2" fallback="/pricing">
      <span class="amt"><span class="num">{{ egp(plan.price) }}</span> ج.م</span>
    </MAppBar>

    <div class="m-pad m-stack body">
      <RouterLink v-if="pending" :to="`/checkout/result/${pending.id}`" class="pend">عندك طلب للباقة دي لسه بيتراجع — شوف حالته ←</RouterLink>
      <div class="m-card plan-bar">
        <b>{{ plan.name }}</b>
        <small class="muted">{{ plan.period }} · من غير تجديد تلقائي</small>
      </div>

      <MSeg v-model="method" :options="methodOptions" />

      <div class="m-card st">
        <header><span class="n num">1</span><b>حوّل <span class="num amber">{{ egp(plan.price) }}</span> ج.م {{ method === 'instapay' ? 'على InstaPay' : 'على فودافون كاش' }}</b></header>
        <button v-if="m?.account" type="button" class="acct" :class="{ ok: copied }" @click="copy(m.account)">
          <span class="en">{{ m.account }}</span>
          <small>{{ copied ? 'اتنسخ ✓' : 'نسخ' }}</small>
        </button>
        <small v-else class="muted">الرقم هيتحدد قريب</small>
        <small v-if="m?.holder" class="muted">باسم: <b style="color: #fff">{{ m.holder }}</b></small>
      </div>

      <div id="mc-phone" class="m-card st">
        <header><span class="n num">2</span><b>{{ m?.payer_phone_required ? 'الرقم اللي حوّلت منه' : 'الرقم اللي حوّلت منه (اختياري)' }}</b></header>
        <input v-model="payerPhone" class="m-input ltr" :class="{ invalid: err.payer_phone }" type="tel" inputmode="tel" placeholder="01xxxxxxxxx" aria-label="رقم المحوِّل" @input="err.payer_phone = ''" />
        <small v-if="err.payer_phone" class="m-err">{{ err.payer_phone }}</small>
      </div>

      <div id="mc-receipt" class="m-card st">
        <header><span class="n num">3</span><b>صورة الإيصال</b></header>
        <label class="up" :class="{ has: preview, invalid: err.receipt }">
          <input type="file" accept="image/*" @change="onFile" />
          <template v-if="preview">
            <img :src="preview" alt="صورة الإيصال" />
            <span class="re-up">غيّر الصورة</span>
          </template>
          <span v-else>📷 صوّر أو اختار صورة الإيصال</span>
        </label>
        <small v-if="err.receipt" class="m-err">{{ err.receipt }}</small>
      </div>

      <div class="trust-c">
        <small class="muted">بنراجع ونفعّل خلال <span class="num">{{ m?.review_hours || 24 }}</span> ساعة بالكتير.</small>
        <a :href="helpWa" target="_blank" rel="noopener" class="wa-h">محتاج مساعدة؟ كلّمنا واتساب ←</a>
      </div>
    </div>

    <div class="m-cta"><button class="btn btn-primary" :disabled="busy || !m?.account" @click="pay">{{ busy ? 'بنرفع الإيصال…' : 'ابعت الإيصال' }}</button></div>
  </div>
</template>

<style scoped>
.amt { font-family: var(--f-head); color: var(--amber); white-space: nowrap; }
.amt .num { font-size: 1.4rem; }
.body { padding-top: 10px; padding-bottom: 18px; }
.plan-bar { padding: 12px 14px; display: grid; gap: 2px; }
.plan-bar b { font-size: .96rem; }
.plan-bar small { font-size: .76rem; }
.pend { padding: 10px 12px; border-radius: 14px; background: rgba(255, 176, 0, .1); border: 1px solid rgba(255, 176, 0, .35); font-weight: 800; font-size: .84rem; color: var(--amber); }
.st { padding: 14px; display: grid; gap: 10px; }
.st header { display: flex; gap: 10px; align-items: center; }
.n { width: 28px; height: 28px; flex: none; border-radius: 10px; background: var(--orange); color: #09090b; display: grid; place-items: center; font-size: 1.1rem; }
.acct { display: flex; justify-content: space-between; align-items: center; gap: 8px; border: 1.5px dashed var(--orange); border-radius: 15px; padding: 11px 14px; transition: border-color .15s, background .15s; }
.acct.ok { border-color: var(--ok); background: rgba(61, 220, 132, .08); }
.acct .en { font-size: clamp(1.15rem, 5.2vw, 1.65rem); letter-spacing: .04em; color: var(--amber); word-break: break-all; text-align: start; }
.acct small { background: #fff; color: #09090b; font-weight: 900; font-size: .72rem; padding: 4px 10px; border-radius: 8px; flex: none; }
.acct.ok small { background: var(--ok); }
.up { position: relative; display: grid; place-items: center; gap: 8px; min-height: 92px; padding: 10px; border: 1.5px dashed var(--orange); border-radius: 15px; color: var(--orange); font-weight: 800; overflow: hidden; }
.up.invalid { border-color: var(--danger); }
.up input { position: absolute; inset: 0; opacity: 0; }
.up img { max-height: 165px; border-radius: 10px; }
.re-up { padding: 3px 12px; border-radius: 99px; background: rgba(7, 7, 9, .8); color: #fff; font-size: .76rem; }
.trust-c { display: grid; gap: 6px; text-align: center; padding-top: 4px; }
.wa-h { color: var(--ok); font-weight: 800; font-size: .84rem; }
</style>
