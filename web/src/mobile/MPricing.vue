<script setup>
import { ref, computed } from 'vue'
import MAppBar from './MAppBar.vue'
import MSeg from './MSeg.vue'
import Faq from '../components/Faq.vue'
import { plans, payMethods, egp } from '../data.js'
import { store } from '../stores/app.js'
import { supportWaUrl } from '../utils.js'

const sel = ref((plans.find((p) => p.highlight) || plans.at(-1))?.id)
const plan = computed(() => plans.find((p) => p.id === sel.value))
const options = computed(() => plans.map((p) => ({
  id: p.id,
  label: p.name.replace('فورمة ', ''),
  dot: p.highlight,
})))
const current = computed(() => store.subscription?.plan === sel.value || (plan.value?.price === 0 && !!store.user && !store.subscription))
const link = computed(() => {
  const p = plan.value
  if (!p) return '/'
  if (!p.price) return store.user ? '/programs' : '/register'
  return store.user ? `/checkout/${p.id}` : `/register?next=/checkout/${p.id}`
})
const wa = supportWaUrl('أهلاً، عندي سؤال عن باقات فورمة')
const showFaq = ref(false)

let sx = null
const ts = (e) => (sx = e.touches[0].clientX)
const te = (e) => {
  if (sx === null) return
  const dx = e.changedTouches[0].clientX - sx
  sx = null
  if (Math.abs(dx) < 50) return
  const i = plans.findIndex((p) => p.id === sel.value)
  const j = dx > 0 ? i + 1 : i - 1
  if (plans[j]) sel.value = plans[j].id
}
</script>

<template>
  <div class="m-screen with-cta">
    <MAppBar title="الباقات" fallback="/" />
    <div class="m-pad seg-w"><MSeg v-model="sel" :options="options" /></div>

    <Transition name="fade" mode="out-in">
      <div v-if="plan" :key="plan.id" class="m-pad wrapc" @touchstart.passive="ts" @touchend="te">
        <article class="pl" :class="{ hi: plan.highlight }">
          <span v-if="plan.tag || plan.highlight" class="m-tag">{{ plan.highlight ? 'الأوفر' : plan.tag }}</span>
          <h2>{{ plan.name }}</h2>
          <p class="price"><span class="num">{{ egp(plan.price) }}</span> ج.م <small class="muted">{{ plan.price ? plan.period : 'على طول' }}</small></p>
          <ul><li v-for="f in plan.features" :key="f">{{ f }}</li></ul>
        </article>
      </div>
    </Transition>

    <div class="m-pad trust">
      <div class="m-card tr-box">
        <div class="pays">
          <small class="muted">الدفع السريع بـ</small>
          <span v-for="m in payMethods" :key="m.id" class="pm" :class="m.id">{{ m.label }}</span>
        </div>
        <p class="muted tr-p">تحويل + صورة الإيصال ← تفعيل سريع · مفيش تجديد تلقائي · <a :href="wa" target="_blank" rel="noopener">دعم واتساب</a></p>
      </div>

      <button type="button" class="faq-tgl" @click="showFaq = !showFaq">
        <span>أسئلة شائعة قبل الاشتراك</span>
        <span>{{ showFaq ? '▴' : '▾' }}</span>
      </button>
      <div v-if="showFaq" class="faq-w"><Faq /></div>
    </div>

    <div class="m-cta">
      <span v-if="current" class="btn btn-ghost cur">باقتك الحالية ✓</span>
      <RouterLink v-else :to="link" class="btn" :class="plan?.price ? 'btn-primary' : 'btn-ghost'">{{ plan?.cta }}</RouterLink>
    </div>
  </div>
</template>

<style scoped>
.seg-w { padding-top: 8px; }
.wrapc { padding-top: 14px; }
.pl { position: relative; display: grid; gap: 10px; padding: 22px; border-radius: 26px; background: var(--m-card); border: 1px solid var(--m-hair); min-height: 310px; align-content: start; }
.pl.hi { border-color: rgba(255, 106, 0, .6); background: linear-gradient(165deg, rgba(255, 106, 0, .18), var(--m-card) 58%); box-shadow: 0 18px 40px -18px rgba(255, 106, 0, .45); }
.pl .m-tag { justify-self: start; }
.pl h2 { font-size: 1.9rem; }
.price { font-family: var(--f-head); font-size: 1.15rem; }
.price .num { font-size: 3.8rem; line-height: .9; }
.price small { font-family: var(--f-body); font-weight: 800; font-size: .85rem; }
.pl ul { margin: 6px 0 0; padding: 0; list-style: none; display: grid; gap: 9px; }
.pl li { display: flex; gap: 10px; font-weight: 600; font-size: .92rem; }
.pl li::before { content: '✓'; color: var(--orange); font-weight: 900; }

.trust { padding-top: 12px; display: grid; gap: 10px; padding-bottom: 18px; }
.tr-box { padding: 14px; display: grid; gap: 8px; text-align: center; }
.pays { display: flex; align-items: center; justify-content: center; gap: 8px; flex-wrap: wrap; }
.pm { font-size: .74rem; font-weight: 900; padding: 4px 11px; border-radius: 999px; color: #fff; }
.pm.vodafone_cash { background: #c80000; }
.pm.instapay { background: #6b2fa0; }
.tr-p { font-size: .76rem; line-height: 1.6; }
.tr-p a { color: var(--ok); font-weight: 800; }

.faq-tgl { display: flex; justify-content: space-between; align-items: center; padding: 13px 16px; border-radius: 16px; background: var(--m-card); border: 1px solid var(--m-hair); font-weight: 800; font-size: .88rem; }
.faq-w { padding-top: 4px; }
.cur { color: var(--ok); border-color: var(--ok); }
.fade-enter-active, .fade-leave-active { transition: opacity .15s; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
