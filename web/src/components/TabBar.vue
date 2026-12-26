<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { store, nextWorkout } from '../stores/app.js'

const route = useRoute()
const next = computed(() => nextWorkout())
const nextLink = computed(() => (next.value ? `/workout/${next.value.program.id}/${next.value.day}` : '/programs'))
const is = (prefix) => (prefix === '/' ? route.path === '/' : route.path.startsWith(prefix))
const meLink = computed(() => (store.user ? '/account' : '/login'))
const isAdminRoute = computed(() => route.path.startsWith('/admin'))
</script>

<template>
  <nav v-if="!isAdminRoute" class="tabdock" aria-label="التنقّل الرئيسي">
    <div class="tabbar">
      <RouterLink to="/" class="tab" :class="{ on: is('/') }" :aria-current="is('/') ? 'page' : null">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z" /></svg>
        <span>{{ store.user ? 'النهارده' : 'الرئيسية' }}</span>
      </RouterLink>

      <RouterLink v-if="store.user" to="/progress" class="tab" :class="{ on: is('/progress') }" :aria-current="is('/progress') ? 'page' : null">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 19h16M6 15l4-4 3 3 5-6" /><path d="M15 8h3v3" /></svg>
        <span>تقدّمي</span>
      </RouterLink>
      <RouterLink v-else to="/library" class="tab" :class="{ on: is('/library') }" :aria-current="is('/library') ? 'page' : null">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7.5" height="10" rx="2" /><rect x="13.5" y="3" width="7.5" height="10" rx="2" /><rect x="3" y="15.5" width="7.5" height="5.5" rx="2" /><rect x="13.5" y="15.5" width="7.5" height="5.5" rx="2" /></svg>
        <span>المكتبة</span>
      </RouterLink>

      <RouterLink :to="nextLink" class="tab go" :class="{ on: is('/workout') }" aria-label="تمرين النهارده">
        <span class="go-btn" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M8 5.5v13l11-6.5z" fill="#09090b" stroke="none" /></svg>
        </span>
        <span>{{ next?.started ? `اليوم ${next.day}` : 'اتمرن' }}</span>
      </RouterLink>

      <RouterLink v-if="store.user" to="/coach" class="tab" :class="{ on: is('/coach') }" :aria-current="is('/coach') ? 'page' : null">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z" /><path d="M8 10h8M8 13h5" /></svg>
        <span>الكوتش</span>
        <i v-if="store.coach.unread" class="dot num">{{ store.coach.unread }}</i>
      </RouterLink>
      <RouterLink v-else to="/programs" class="tab" :class="{ on: is('/programs') }" :aria-current="is('/programs') ? 'page' : null">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="16" rx="2.5" /><path d="M4 10h16M9 3v4M15 3v4" /></svg>
        <span>البرامج</span>
      </RouterLink>

      <RouterLink :to="meLink" class="tab" :class="{ on: is('/account') || is('/login') }" :aria-current="is('/account') ? 'page' : null">
        <span v-if="store.user" class="ava" aria-hidden="true">{{ store.user.name.charAt(0) }}</span>
        <svg v-else viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4" /><path d="M4 21c1.2-4 4.2-6 8-6s6.8 2 8 6" /></svg>
        <span>{{ store.user ? 'حسابي' : 'دخول' }}</span>
      </RouterLink>
    </div>
  </nav>
</template>

<style scoped>
.tabdock {
  position: fixed; z-index: 60; inset-inline: 0; bottom: 0;
  padding: 0 12px max(10px, env(safe-area-inset-bottom));
  pointer-events: none;
}
.tabbar {
  pointer-events: auto;
  display: grid; grid-template-columns: repeat(5, 1fr); align-items: end;
  padding: 6px 4px 8px;
  border-radius: 26px;
  background: rgba(16, 16, 22, .88);
  backdrop-filter: blur(22px);
  -webkit-backdrop-filter: blur(22px);
  border: 1px solid rgba(255, 255, 255, .09);
  box-shadow: 0 18px 40px -12px rgba(0, 0, 0, .85), inset 0 1px 0 rgba(255, 255, 255, .07);
}
.tab {
  position: relative; display: grid; justify-items: center; gap: 3px;
  padding: 5px 0 2px; font-size: .66rem; font-weight: 800;
  color: rgba(255, 255, 255, .48);
  -webkit-tap-highlight-color: transparent;
  transition: color .15s;
}
.tab svg { width: 22px; height: 22px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linejoin: round; stroke-linecap: round; transition: transform .18s cubic-bezier(.2, .8, .2, 1); }
.tab.on { color: #fff; }
.tab.on svg { stroke: var(--orange); transform: translateY(-2px); }
.tab.on::after { content: ''; width: 16px; height: 3px; border-radius: 99px; background: var(--orange); margin-top: 1px; }
.tab.go::after { display: none; }
.tab:active svg, .tab:active .go-btn { transform: scale(.86); }

.ava { width: 24px; height: 24px; border-radius: 8px; display: grid; place-items: center; background: #262630; color: #fff; font-family: var(--f-head); font-size: .92rem; line-height: 1; }
.tab.on .ava { background: var(--orange); color: #09090b; }

.dot { position: absolute; top: 0; inset-inline-start: calc(50% + 6px); min-width: 17px; height: 17px; padding: 0 4px; border-radius: 99px; background: var(--orange); color: #09090b; font-size: .78rem; font-style: normal; line-height: 17px; text-align: center; }

.go-btn {
  width: 52px; height: 52px; margin-top: -24px; border-radius: 18px;
  display: grid; place-items: center;
  background: linear-gradient(135deg, #ff7a18, var(--orange));
  box-shadow: 0 12px 24px -6px rgba(255, 106, 0, .75), 0 0 0 4px rgba(16, 16, 22, .95);
  transition: transform .18s cubic-bezier(.2, .8, .2, 1);
}
.go-btn svg { width: 24px; height: 24px; transform: translateX(1px); }
.go span:last-child { color: var(--orange); font-weight: 900; }

@media (min-width: 960px) { .tabdock { display: none; } }
</style>
