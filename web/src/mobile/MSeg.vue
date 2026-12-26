<script setup>
defineProps({ options: Array, modelValue: [String, Number] }) // options: [{ id, label, dot?, badge? }]
const emit = defineEmits(['update:modelValue'])
</script>

<template>
  <div class="mseg" role="tablist">
    <button
      v-for="o in options" :key="o.id" role="tab" :aria-selected="modelValue === o.id"
      :class="{ on: modelValue === o.id }" @click="emit('update:modelValue', o.id)"
    >
      <span>{{ o.label }}</span>
      <i v-if="o.badge" class="bdg num">{{ o.badge }}</i>
      <i v-else-if="o.dot" class="dot" aria-hidden="true"></i>
    </button>
  </div>
</template>

<style scoped>
.mseg {
  display: flex; padding: 4px; gap: 4px;
  border-radius: 16px;
  background: var(--m-card);
  border: 1px solid var(--m-hair);
}
.mseg button {
  position: relative; flex: 1; min-height: 40px; padding: 0 8px;
  border-radius: 12px;
  display: inline-flex; align-items: center; justify-content: center; gap: 5px;
  font-weight: 800; font-size: .82rem; color: var(--muted); white-space: nowrap;
  transition: background-color .16s, color .16s, transform .1s;
}
.mseg button:active { transform: scale(.97); }
.mseg button.on {
  background: #fff; color: #09090b;
  box-shadow: 0 4px 12px -4px rgba(0, 0, 0, .6);
}
.dot { width: 7px; height: 7px; border-radius: 50%; background: var(--orange); }
.bdg { min-width: 17px; height: 17px; padding: 0 4px; border-radius: 99px; background: var(--orange); color: #09090b; font-style: normal; font-size: .78rem; line-height: 17px; text-align: center; }
</style>
