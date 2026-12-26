<script setup>
import { useRouter } from 'vue-router'
import { canGoBack } from '../router.js'

const props = defineProps({
  title: String,
  subtitle: String,
  back: { type: Boolean, default: true },
  close: Boolean,
  fallback: { type: String, default: '/' },
  transparent: Boolean,
})
const router = useRouter()

function goBack() {
  if (canGoBack()) return router.back()
  router.push(props.fallback || '/')
}
</script>

<template>
  <header class="mab" :class="{ transparent }">
    <button v-if="back" class="mib" :class="{ glass: transparent }" :aria-label="close ? 'قفل' : 'رجوع'" @click="goBack">
      <svg v-if="close" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18" /></svg>
      <svg v-else viewBox="0 0 24 24"><path d="M9 6l6 6-6 6" /></svg>
    </button>
    <slot name="start" />
    <div v-if="title" class="mab-titles">
      <span class="mab-t">{{ title }}</span>
      <small v-if="subtitle" class="mab-sub">{{ subtitle }}</small>
    </div>
    <span v-else class="mab-sp"></span>
    <slot />
  </header>
</template>

<style scoped>
.mab {
  position: sticky; top: 0; z-index: 40;
  display: flex; align-items: center; gap: 10px;
  min-height: calc(58px + env(safe-area-inset-top));
  padding: calc(env(safe-area-inset-top) + 7px) 14px 7px;
  background: rgba(7, 7, 9, .82);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border-bottom: 1px solid rgba(255, 255, 255, .05);
}
.mab.transparent {
  position: absolute; inset-inline: 0;
  background: linear-gradient(to bottom, rgba(7, 7, 9, .55), transparent);
  backdrop-filter: none; -webkit-backdrop-filter: none;
  border-bottom: 0;
}
.mab-titles { flex: 1; min-width: 0; display: grid; line-height: 1.15; }
.mab-t {
  font-family: var(--f-body); font-weight: 900; font-size: 1.08rem;
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.mab-sub { font-size: .72rem; font-weight: 700; color: var(--muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.mab-sp { flex: 1; }
</style>
