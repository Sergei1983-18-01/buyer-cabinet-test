<script setup lang="ts">
import { stages, type StageId } from '../domain/order'

const props = defineProps<{ active: StageId }>()
const activeIndex = () => stages.findIndex(stage => stage.id === props.active)
</script>

<template>
  <ol class="stepper" aria-label="Этапы обработки заявки">
    <li
      v-for="(stage, index) in stages"
      :key="stage.id"
      :class="{ 'is-complete': index < activeIndex(), 'is-current': stage.id === active }"
      :aria-current="stage.id === active ? 'step' : undefined"
    >
      <span class="stepper-marker" aria-hidden="true">
        <span v-if="index < activeIndex()" class="icon icon-check"></span>
        <template v-else>{{ index + 1 }}</template>
      </span>
      <span class="stepper-title">{{ stage.title }}</span>
      <span class="stepper-status">{{ index < activeIndex() ? 'Пройден' : stage.id === active ? 'Сейчас' : 'Впереди' }}</span>
    </li>
  </ol>
</template>
