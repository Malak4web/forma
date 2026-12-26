<script setup>
import { ref, computed } from 'vue'
import MAppBar from './MAppBar.vue'
import { TRAININGS, T_GOALS, PLACE } from '../training/data.js'

const goal = ref('all')
const place = ref('all')
const places = [{ id: 'all', label: 'الكل' }, { id: 'gym', label: 'جيم' }, { id: 'home', label: 'من البيت' }]
const list = computed(() => TRAININGS.filter((t) =>
  (goal.value === 'all' || t.goal.includes(goal.value)) &&
  (place.value === 'all' || t.place === place.value),
))
</script>

<template>
  <div class="m-screen">
    <MAppBar title="أنظمة التدريب" :subtitle="`${list.length} جدول · 4 أسابيع`" fallback="/" />

    <div class="m-chips" style="padding-top: 8px" role="group" aria-label="الهدف">
      <button v-for="g in T_GOALS" :key="g.id" :aria-pressed="goal === g.id" :class="{ on: goal === g.id }" @click="goal = g.id">{{ g.label }}</button>
    </div>
    <div class="m-chips pl-row" role="group" aria-label="المكان">
      <button v-for="p in places" :key="p.id" :aria-pressed="place === p.id" :class="{ on: place === p.id }" @click="place = p.id">{{ p.label }}</button>
    </div>

    <div v-if="list.length" class="m-pad m-stack list">
      <RouterLink v-for="t in list" :key="t.slug" :to="`/training/${t.slug}`" class="m-card tc">
        <div class="tc-h">
          <div>
            <span class="en">{{ t.en }}</span>
            <h2>{{ t.name }}</h2>
          </div>
          <span class="m-tag">{{ t.level }}</span>
        </div>
        <p class="muted">{{ t.tagline }}</p>
        <div class="wkbar" :aria-label="`${t.daysPerWeek} أيام في الأسبوع`">
          <i v-for="(k, i) in t.split" :key="i" :class="{ on: k !== 'rest' }"></i>
        </div>
        <div class="tc-f">
          <small><b class="num">{{ t.daysPerWeek }}</b> أيام/أسبوع · <b class="num">{{ t.minutes }}</b> د · {{ PLACE[t.place] }}</small>
          <span class="go">افتح ←</span>
        </div>
      </RouterLink>
    </div>

    <div v-else class="m-empty">
      <p>مفيش نظام بالفلتر ده.</p>
      <button class="btn btn-ghost btn-sm" @click="goal = 'all'; place = 'all'">اعرض الكل</button>
    </div>
  </div>
</template>

<style scoped>
.pl-row { margin-top: 8px; }
.list { padding-top: 14px; padding-bottom: 24px; }
.tc { padding: 15px; display: grid; gap: 8px; transition: transform .12s, border-color .15s; }
.tc:active { transform: scale(.98); border-color: var(--orange); }
.tc-h { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
.tc-h .en { font-size: .78rem; color: rgba(255, 255, 255, .58); letter-spacing: .12em; display: block; }
.tc-h h2 { font-family: var(--f-body); font-weight: 900; font-size: 1.12rem; }
.tc p { font-size: .82rem; line-height: 1.55; }
.wkbar { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; }
.wkbar i { height: 6px; border-radius: 3px; background: #22222c; }
.wkbar i.on { background: var(--orange); }
.tc-f { display: flex; justify-content: space-between; align-items: center; font-size: .76rem; color: var(--muted); padding-top: 2px; }
.tc-f b { color: #fff; font-size: .95rem; }
.tc-f .go { color: var(--orange); font-weight: 900; font-size: .82rem; }
</style>
