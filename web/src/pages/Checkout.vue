<script setup>
import { ref, reactive, computed, onBeforeUnmount } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import NotFound from './NotFound.vue'
import { planById, payMethods, methodById, egp } from '../data.js'
import { store, createOrder, toast } from '../stores/app.js'
import { fieldErrors } from '../api.js'
import { normalizePhone, isValidEgPhone, supportWaUrl } from '../utils.js'

const route = useRoute()
const router = useRouter()
const plan = computed(() => planById(route.params.plan))
const method = ref(payMethods[0]?.id)
const m = computed(() => methodById(method.value))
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
    toast('اتنسخ ✓')
    clearTimeout(copyTimer)
    copyTimer = setTimeout(() => (copied.value = false), 2200)
  })
}

async function pay() {
  if (!m.value?.account) return toast('طريقة الدفع دي مش متاحة دلوقتي', 'err')
  Object.keys(err).forEach((k) => (err[k] = ''))
  if (m.value.payer_phone_required && !isValidEgPhone(payerPhone.value)) err.payer_phone = 'اكتب الرقم اللي حوّلت منه (11 رقم)'
  if (!file.value) err.receipt = 'ارفع صورة إيصال التحويل'
  if (err.payer_phone || err.receipt) return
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
  <div v-else class="wrap co">
    <ol class="steps" aria-label="خطوات الاشتراك">
      <li class="done"><span>✓</span>الحساب</li>
      <li class="on"><span class="num">2</span>الدفع</li>
      <li><span class="num">3</span>التفعيل</li>
    </ol>

    <div v-if="pending" class="pend">
      عندك طلب للباقة دي لسه بيتراجع. <RouterLink :to="`/checkout/result/${pending.id}`">شوف حالته ←</RouterLink>
    </div>

    <div class="co-mob-sum">
      <div>
        <b>{{ plan.name }}</b>
        <small class="muted">{{ plan.period }}</small>
      </div>
      <strong class="num amber">{{ egp(plan.price) }} ج.م</strong>
    </div>

    <form class="grid" novalidate @submit.prevent="pay">
      <section class="pay">
        <h1>حوّل وارفع الإيصال</h1>
        <div class="methods" role="radiogroup" aria-label="طريقة الدفع">
          <label v-for="pm in payMethods" :key="pm.id" class="m" :class="{ on: method === pm.id }">
            <input type="radio" v-model="method" :value="pm.id" name="method" />
            <span class="m-ic" :class="pm.id" aria-hidden="true">{{ pm.id === 'vodafone_cash' ? 'VF' : 'IP' }}</span>
            <span class="m-t"><b>{{ pm.label }}</b><small>{{ pm.hint }}</small></span>
            <span class="m-r" aria-hidden="true"></span>
          </label>
        </div>

        <ol class="howto">
          <li>
            <span class="n num">1</span>
            <div class="grow">
              <b>حوّل <span class="num amber">{{ egp(plan.price) }}</span> ج.م {{ m.id === 'instapay' ? 'على عنوان InstaPay' : 'على رقم فودافون كاش' }}</b>
              <button v-if="m.account" type="button" class="acct" :class="{ ok: copied }" @click="copy(m.account)">
                <span class="en">{{ m.account }}</span>
                <small>{{ copied ? 'اتنسخ ✓' : 'نسخ' }}</small>
              </button>
              <small v-else class="muted">الرقم هيتحدد قريب</small>
              <small v-if="m.holder" class="holder">باسم: <b>{{ m.holder }}</b></small>
            </div>
          </li>
          <li>
            <span class="n num">2</span>
            <div class="grow">
              <b>{{ m.payer_phone_required ? 'اكتب الرقم اللي حوّلت منه' : 'الرقم اللي حوّلت منه (اختياري)' }}</b>
              <input v-model="payerPhone" class="input ltr" :class="{ invalid: err.payer_phone }" type="tel" inputmode="tel" placeholder="01xxxxxxxxx" aria-label="رقم المحوِّل" @input="err.payer_phone = ''" />
              <small v-if="err.payer_phone" class="err">{{ err.payer_phone }}</small>
            </div>
          </li>
          <li>
            <span class="n num">3</span>
            <div class="grow">
              <b>ارفع سكرين شوت التحويل</b>
              <label class="upload" :class="{ has: preview, invalid: err.receipt }">
                <input type="file" accept="image/*" @change="onFile" />
                <template v-if="preview">
                  <img :src="preview" alt="صورة الإيصال" />
                  <span class="re-up">غيّر الصورة</span>
                </template>
                <span v-else>اختار صورة الإيصال (JPG / PNG)</span>
              </label>
              <small v-if="err.receipt" class="err">{{ err.receipt }}</small>
            </div>
          </li>
        </ol>

        <div class="trust-row">
          <p class="note">بنراجع التحويل ونفعّل اشتراكك خلال <span class="num">{{ m.review_hours }}</span> ساعة بالكتير (وغالبًا أسرع بكتير) — من غير تجديد تلقائي.</p>
          <a :href="helpWa" target="_blank" rel="noopener" class="wa-help">محتاج مساعدة في التحويل؟ كلّمنا واتساب ←</a>
        </div>
      </section>

      <aside class="sum">
        <h2>طلبك</h2>
        <div class="row"><span>{{ plan.name }}</span><span><span class="num">{{ egp(plan.price) }}</span> ج.م</span></div>
        <small class="muted">{{ plan.period }}</small>
        <ul><li v-for="f in plan.features" :key="f">{{ f }}</li></ul>
        <div class="row total"><span>الإجمالي</span><span><span class="num">{{ egp(plan.price) }}</span> ج.م</span></div>
        <button type="submit" class="btn btn-primary btn-block" :disabled="busy || !m?.account">{{ busy ? 'بنرفع الإيصال…' : 'ابعت الإيصال' }}</button>
        <small v-if="store.user" class="muted who">باسم: {{ store.user.name }} · <span class="en">{{ store.user.phone }}</span></small>
      </aside>
    </form>
  </div>
</template>

<style scoped>
.co { padding-block: 20px 60px; }
.steps { list-style: none; margin: 0 0 22px; padding: 0; display: flex; gap: 8px; font-weight: 800; font-size: .88rem; color: var(--muted); }
.steps li { display: flex; align-items: center; gap: 6px; flex: 1; padding-bottom: 8px; border-bottom: 3px solid #222; }
.steps span { width: 24px; height: 24px; border-radius: 50%; display: grid; place-items: center; background: #222; font-size: .95rem; }
.steps .done { color: var(--ok); border-color: var(--ok); }
.steps .done span { background: var(--ok); color: #0a0a0a; }
.steps .on { color: #fff; border-color: var(--orange); }
.steps .on span { background: var(--orange); color: #0a0a0a; }
.pend { margin-bottom: 16px; padding: 12px 14px; border-radius: 12px; background: rgba(255,176,0,.08); border: 1px solid rgba(255,176,0,.35); font-weight: 700; }
.pend a { color: var(--amber); font-weight: 800; }

.co-mob-sum { display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; margin-bottom: 16px; border-radius: 14px; background: #141414; border: 1px solid #262626; }
.co-mob-sum > div { display: grid; }
.co-mob-sum strong { font-size: 1.6rem; }
@media (min-width: 900px) { .co-mob-sum { display: none; } }

.grid { display: grid; gap: 20px; }
@media (min-width: 900px) { .grid { grid-template-columns: 1fr 360px; gap: 32px; align-items: start; } .sum { position: sticky; top: calc(var(--header) + 16px); } }
.pay h1 { font-size: clamp(2rem, 7vw, 2.8rem); margin-bottom: 14px; }
.methods { display: grid; gap: 8px; }
@media (min-width: 560px) { .methods { grid-template-columns: 1fr 1fr; } }
.m { position: relative; display: flex; align-items: center; gap: 10px; padding: 12px; border-radius: 14px; background: #121212; border: 1.5px solid #262626; cursor: pointer; transition: border-color .15s; }
.m:focus-within { outline: 3px solid var(--amber); outline-offset: 2px; }
.m.on { border-color: var(--orange); background: rgba(255,106,0,.06); }
.m input { position: absolute; opacity: 0; pointer-events: none; }
.m-ic { width: 38px; height: 38px; border-radius: 10px; flex: none; display: grid; place-items: center; font-family: var(--f-num); font-size: 1.15rem; letter-spacing: .04em; color: #fff; }
.m-ic.vodafone_cash { background: linear-gradient(135deg, #e60000, #a30000); }
.m-ic.instapay { background: linear-gradient(135deg, #5b2a86, #9b4dff); }
.m-t { flex: 1; display: grid; min-width: 0; }
.m-t small { color: var(--muted); font-size: .74rem; line-height: 1.4; }
.m-r { width: 18px; height: 18px; border-radius: 50%; border: 2px solid #444; flex: none; }
.m.on .m-r { border: 6px solid var(--orange); }

.howto { list-style: none; margin: 18px 0 0; padding: 0; display: grid; gap: 10px; }
.howto li { display: flex; gap: 12px; padding: 14px; border-radius: 14px; background: #0f0f0f; border: 1px solid #222; }
.howto .n { width: 30px; height: 30px; flex: none; border-radius: 8px; background: var(--orange); color: #0a0a0a; display: grid; place-items: center; font-size: 1.2rem; }
.howto li > div { display: grid; gap: 8px; align-content: start; min-width: 0; }
.grow { flex: 1; }
.acct { justify-self: start; display: flex; align-items: baseline; gap: 10px; padding: 8px 14px; border: 2px dashed var(--orange); border-radius: 10px; max-width: 100%; transition: border-color .15s, background-color .15s; }
.acct.ok { border-color: var(--ok); background: rgba(61,220,132,.08); }
.acct .en { font-size: clamp(1.2rem, 4vw, 1.7rem); letter-spacing: .05em; color: var(--amber); word-break: break-all; }
.acct small { color: var(--muted); font-weight: 800; flex: none; }
.acct.ok small { color: var(--ok); }
.holder { font-size: .82rem; color: var(--muted); }
.holder b { color: #fff; }
.upload { position: relative; display: grid; place-items: center; gap: 8px; min-height: 96px; padding: 12px; border: 1.5px dashed var(--orange); border-radius: 12px; text-align: center; font-weight: 800; cursor: pointer; color: var(--orange); overflow: hidden; }
.upload.invalid { border-color: var(--danger); }
.upload input { position: absolute; inset: 0; opacity: 0; cursor: pointer; }
.upload img { max-height: 220px; border-radius: 8px; }
.re-up { display: inline-block; padding: 4px 12px; border-radius: 99px; background: rgba(0,0,0,.78); border: 1px solid rgba(255,255,255,.25); color: #fff; font-size: .78rem; font-weight: 800; }
.err { color: var(--danger); font-weight: 800; font-size: .85rem; }
.trust-row { display: grid; gap: 10px; margin-top: 14px; }
.wa-help { justify-self: start; color: var(--ok); font-weight: 800; font-size: .88rem; }
.wa-help:hover { text-decoration: underline; }

.sum { padding: 20px; border-radius: 18px; background: #121212; border: 1px solid #262626; display: grid; gap: 10px; }
.sum h2 { font-size: 1.5rem; }
.row { display: flex; justify-content: space-between; font-weight: 800; }
.row .num { font-size: 1.4rem; }
.sum ul { margin: 0; padding: 10px 0; list-style: none; display: grid; gap: 4px; font-size: .88rem; color: var(--muted); border-block: 1px solid #222; }
.sum li::before { content: '✓ '; color: var(--orange); }
.total .num { font-size: 2rem; color: var(--amber); }
.who { font-size: .78rem; text-align: center; }
</style>
