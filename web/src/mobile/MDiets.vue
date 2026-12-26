<script setup>
import { ref, computed } from 'vue'
import MAppBar from './MAppBar.vue'
import { DIETS, GOALS } from '../diets/data.js'
import { normalizeArabic } from '../utils.js'

const goal = ref('all')
const q = ref('')
const list = computed(() => {
  const s = normalizeArabic(q.value)
  return DIETS.filter((d) =>
    (goal.value === 'all' || d.goal.includes(goal.value)) &&
    (!s || normalizeArabic(`${d.name} ${d.en} ${d.tagline}`).includes(s)),
  )
})
</script>

<template>
  <div class="m-screen">
    <MAppBar title="أنظمة الأكل" :subtitle="`${list.length} نظام · خطط 30 يوم`" fallback="/" />

    <div class="m-pad srch">
      <input v-model="q" class="m-input" type="search" placeholder="دوّر: كيتو، صيام، طيبات، لو كارب…" aria-label="بحث في أنظمة الأكل" />
    </div>

    <div class="m-chips" role="group" aria-label="الهدف">
      <button v-for="g in GOALS" :key="g.id" :aria-pressed="goal === g.id" :class="{ on: goal === g.id }" @click="goal = g.id">{{ g.label }}</button>
    </div>

    <div v-if="list.length" class="m-pad m-stack list">
      <RouterLink v-for="d in list" :key="d.slug" :to="`/diets/${d.slug}`" class="m-card dc">
        <div class="dc-h">
          <div>
            <span class="en">{{ d.en }}</span>
            <h2>{{ d.name }}</h2>
          </div>
          <span class="m-tag">{{ d.level }}</span>
        </div>
        <p class="muted">{{ d.tagline }}</p>
        <div v-if="d.macros" class="mbar" aria-hidden="true">
          <i class="c" :style="{ flex: d.macros.c }"></i>
          <i class="p" :style="{ flex: d.macros.p }"></i>
          <i class="f" :style="{ flex: d.macros.f }"></i>
        </div>
        <div class="dc-f">
          <small v-if="d.macros">كارب <b class="num">{{ d.macros.c }}%</b> · بروتين <b class="num">{{ d.macros.p }}%</b> · دهون <b class="num">{{ d.macros.f }}%</b></small>
          <small v-else class="amber">من غير عدّ سعرات</small>
          <span class="go">افتح ←</span>
        </div>
      </RouterLink>
    </div>

    <div v-else class="m-empty">
      <p>مفيش نظام بالبحث ده.</p>
      <button class="btn btn-ghost btn-sm" @click="q = ''; goal = 'all'">اعرض الكل</button>
    </div>

    <div class="m-pad foot-cta">
      <RouterLink to="/calculator" class="m-card calc-ban">
        <span>🔥</span>
        <div><b>مش عارف تختار؟</b><small class="muted">احسب سعراتك وهنرشّحلك الأنسب لهدفك</small></div>
        <i>←</i>
      </RouterLink>
    </div>
  </div>
</template>

<style scoped>
.srch { padding-top: 8px; padding-bottom: 10px; }
.list { padding-top: 14px; }
.dc { padding: 15px; display: grid; gap: 8px; transition: transform .12s, border-color .15s; }
.dc:active { transform: scale(.98); border-color: var(--orange); }
.dc-h { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
.dc-h .en { font-size: .78rem; color: rgba(255, 255, 255, .58); letter-spacing: .12em; display: block; }
.dc-h h2 { font-family: var(--f-body); font-weight: 900; font-size: 1.12rem; line-height: 1.25; }
.dc p { font-size: .82rem; line-height: 1.55; }
.mbar { display: flex; height: 6px; gap: 3px; border-radius: 99px; overflow: hidden; }
.mbar i { display: block; border-radius: 99px; }
.mbar .c { background: #fff; }
.mbar .p { background: var(--amber); }
.mbar .f { background: var(--orange); }
.dc-f { display: flex; justify-content: space-between; align-items: center; padding-top: 4px; font-size: .74rem; color: var(--muted); }
.dc-f b { color: #fff; font-size: .92rem; }
.dc-f .go { color: var(--orange); font-weight: 900; font-size: .82rem; }
.foot-cta { padding-block: 16px 28px; }
.calc-ban { display: flex; align-items: center; gap: 12px; padding: 14px; border-color: rgba(255, 106, 0, .35); background: linear-gradient(135deg, rgba(255, 106, 0, .14), var(--m-card) 65%); }
.calc-ban span { font-size: 1.5rem; }
.calc-ban div { flex: 1; display: grid; }
.calc-ban b { font-size: .92rem; }
.calc-ban small { font-size: .75rem; }
.calc-ban i { font-style: normal; color: var(--orange); font-weight: 900; }
</style>
