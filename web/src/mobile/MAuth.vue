<script setup>
import { ref, reactive, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import MAppBar from './MAppBar.vue'
import MSeg from './MSeg.vue'
import BottomSheet from '../components/BottomSheet.vue'
import { register, login, toast, store } from '../stores/app.js'
import { fieldErrors } from '../api.js'
import { normalizePhone, isValidEgPhone, supportWaUrl } from '../utils.js'

const route = useRoute()
const router = useRouter()
const mode = ref(route.path === '/login' ? 'login' : 'register')
const err = reactive({})
watch(mode, (m) => {
  Object.keys(err).forEach((k) => (err[k] = ''))
  router.replace({ path: m === 'login' ? '/login' : '/register', query: route.query })
})
const next = computed(() => (typeof route.query.next === 'string' && route.query.next.startsWith('/') ? route.query.next : '/'))
const toCheckout = computed(() => next.value.startsWith('/checkout'))

const f = reactive({ name: store.calc?.leadName || '', phone: store.calc?.leadPhone || '', password: '', terms: false })
const show = ref(false)
const busy = ref(false)
const legalOpen = ref(false)
const forgotLink = computed(() => supportWaUrl(`أهلاً، نسيت باسورد حسابي في فورمة${f.phone ? ` (موبايل: ${normalizePhone(f.phone)})` : ''}`))

async function submit() {
  Object.keys(err).forEach((k) => (err[k] = ''))
  if (mode.value === 'register' && f.name.trim().length < 2) err.name = 'اكتب اسمك'
  if (!isValidEgPhone(f.phone)) err.phone = 'رقم موبايل مصري صح (11 رقم)'
  if (mode.value === 'register' ? f.password.length < 8 : !f.password) err.password = mode.value === 'register' ? 'الباسورد 8 حروف على الأقل' : 'اكتب الباسورد'
  if (mode.value === 'register' && !f.terms) err.terms = 'لازم توافق على الشروط'
  if (Object.values(err).some(Boolean)) return
  busy.value = true
  try {
    const phone = normalizePhone(f.phone)
    if (mode.value === 'register') {
      await register({ name: f.name.trim(), phone, email: null, password: f.password, goal: store.calc?.input?.goal || null, terms: f.terms })
      toast(`أهلًا يا ${f.name.trim()} 👊`)
    } else {
      await login({ phone, password: f.password })
      toast('أهلًا بيك تاني 👊')
    }
    router.replace(next.value)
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
  <div class="auth">
    <div class="art">
      <img src="/img/coach-arms-640.webp" alt="" />
      <MAppBar transparent close fallback="/" />
      <p v-if="toCheckout" class="step">خطوة 1 من 2 · الحساب</p>
    </div>
    <form class="sheet" novalidate @submit.prevent="submit">
      <MSeg v-model="mode" :options="[{ id: 'register', label: 'حساب جديد' }, { id: 'login', label: 'دخول' }]" />
      <h1>{{ mode === 'register' ? 'يلا نبدأ 👊' : 'أهلًا بيك تاني' }}</h1>

      <label v-if="mode === 'register'" class="fld">
        <span class="m-label">الاسم</span>
        <input v-model="f.name" class="m-input" :class="{ invalid: err.name }" autocomplete="name" @input="err.name = ''" />
        <small v-if="err.name" class="m-err">{{ err.name }}</small>
      </label>
      <label class="fld">
        <span class="m-label">رقم الموبايل (واتساب)</span>
        <input v-model="f.phone" class="m-input ltr" :class="{ invalid: err.phone }" type="tel" inputmode="tel" placeholder="01xxxxxxxxx" autocomplete="tel" @input="err.phone = ''" />
        <small v-if="err.phone" class="m-err">{{ err.phone }} <button v-if="err.phone.includes('ادخل')" type="button" class="lnk" @click="mode = 'login'">ادخل ←</button></small>
      </label>
      <label class="fld">
        <span class="m-label">الباسورد</span>
        <span class="pw">
          <input v-model="f.password" class="m-input ltr" :class="{ invalid: err.password }" :type="show ? 'text' : 'password'" :placeholder="mode === 'register' ? '8 حروف أو أرقام على الأقل' : ''" :autocomplete="mode === 'register' ? 'new-password' : 'current-password'" @input="err.password = ''" />
          <button type="button" class="eye" :aria-label="show ? 'اخفي الباسورد' : 'اظهر الباسورد'" @click="show = !show">{{ show ? 'اخفي' : 'اظهر' }}</button>
        </span>
        <small v-if="err.password" class="m-err">{{ err.password }}</small>
      </label>
      <label v-if="mode === 'register'" class="terms">
        <input v-model="f.terms" type="checkbox" @change="err.terms = ''" />
        <span>موافق على <button type="button" class="lnk ul" @click.stop="legalOpen = true">الشروط وسياسة الخصوصية</button></span>
      </label>
      <small v-if="err.terms" class="m-err">{{ err.terms }}</small>
      <a v-else-if="mode === 'login'" :href="forgotLink" target="_blank" rel="noopener" class="lnk forgot">نسيت الباسورد؟ كلّمنا واتساب ←</a>

      <button class="btn btn-primary btn-block sub-btn" :disabled="busy">{{ busy ? 'ثانية…' : mode === 'login' ? 'دخول' : toCheckout ? 'كمّل للدفع ←' : 'اعمل الحساب' }}</button>
    </form>

    <BottomSheet :open="legalOpen" title="الشروط والخصوصية" @close="legalOpen = false">
      <div class="legal-body">
        <p><b>المحتوى الرياضي:</b> برامج فورمة إرشادية وليست بديلًا عن الطبيب. لو عندك إصابة أو وجع مستمر اكشف الأول.</p>
        <p><b>الخصوصية:</b> اسمك ورقم موبايلك لتشغيل حسابك وحفظ تقدّمك ومتابعتك فقط — ومش بنشاركهم مع أي طرف تالت.</p>
        <button type="button" class="btn btn-primary btn-block" @click="f.terms = true; err.terms = ''; legalOpen = false">فهمت وموافق</button>
      </div>
    </BottomSheet>
  </div>
</template>

<style scoped>
.auth { min-height: 100dvh; display: flex; flex-direction: column; background: var(--m-card); }
.art { position: relative; height: clamp(140px, 24dvh, 210px); flex: none; background: var(--m-bg); }
.art > img { width: 100%; height: 100%; object-fit: cover; object-position: center 20%; }
.art::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to top, var(--m-card) 4%, transparent 65%); pointer-events: none; }
.step { position: absolute; z-index: 1; bottom: 32px; inset-inline-start: 16px; font-size: .76rem; font-weight: 800; color: var(--amber); background: rgba(7, 7, 9, .72); border: 1px solid rgba(255, 176, 0, .4); padding: 3px 10px; border-radius: 99px; }
.sheet { flex: 1; margin-top: -22px; position: relative; z-index: 2; background: var(--m-card); border-radius: 28px 28px 0 0; border-top: 1px solid var(--m-hair); padding: 18px 16px max(24px, env(safe-area-inset-bottom)); display: grid; gap: 12px; align-content: start; }
.sheet h1 { font-size: 1.85rem; }
.fld { display: grid; gap: 6px; }
.pw { position: relative; display: block; }
.pw .m-input { padding-left: 72px; padding-right: 14px; }
.eye { position: absolute; left: 8px; right: auto; top: 50%; translate: 0 -50%; font-size: .8rem; font-weight: 800; color: var(--muted); padding: 6px 8px; }
.terms { display: flex; gap: 10px; align-items: center; font-size: .88rem; }
.terms input { width: 20px; height: 20px; accent-color: var(--orange); flex: none; }
.lnk { color: var(--orange); font-weight: 800; font-size: .85rem; }
.lnk.ul { text-decoration: underline; padding: 0; }
.forgot { justify-self: start; }
.sub-btn { margin-top: 6px; min-height: 54px; border-radius: 17px; }
.legal-body { display: grid; gap: 12px; padding: 4px 0 8px; font-size: .9rem; color: rgba(255, 255, 255, .85); line-height: 1.75; }
.legal-body b { color: var(--amber); }
</style>
