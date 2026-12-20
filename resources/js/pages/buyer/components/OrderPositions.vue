<script setup lang="ts">
import { computed, ref } from 'vue'
import { formatMoney, type OrderItem } from '../domain/order'

const props = defineProps<{ items: OrderItem[]; early: boolean; matched: number; totalKopecks: number }>()
const activeFilter = ref<'all' | 'matched' | 'pending'>('all')

const filters = computed(() => [
  { key: 'all', label: 'Все', count: props.items.length },
  { key: 'matched', label: 'Подобраны', count: props.matched },
  { key: 'pending', label: 'Ожидают подбора', count: props.items.length - props.matched },
] as const)

const visibleItems = computed(() => activeFilter.value === 'all'
  ? props.items
  : props.items.filter(item => item.status === activeFilter.value))
</script>

<template>
  <section id="positions" class="panel positions" aria-labelledby="positions-title">
    <div class="positions-header">
      <div class="matching">
        <h2 id="positions-title">Товары в заявке</h2>
        <p>Подобрано {{ matched }} из {{ items.length }} <strong>{{ items.length ? Math.round(matched / items.length * 100) : 0 }}%</strong></p>
        <progress aria-label="Прогресс подбора" :value="matched" :max="items.length || 1"></progress>
      </div>
      <div class="filters" role="group" aria-label="Фильтр товарных позиций">
        <button
          v-for="filter in filters"
          :key="filter.key"
          type="button"
          class="filter"
          :aria-pressed="activeFilter === filter.key"
          @click="activeFilter = filter.key"
        >
          {{ filter.label }} <span>{{ filter.count }}</span>
        </button>
      </div>
    </div>

    <template v-if="visibleItems.length">
      <table class="position-table" aria-label="Товары из заявки и предложения поставщика">
        <colgroup>
          <col class="number-col" />
          <col class="products-col" />
          <col class="quantity-col" />
          <col class="price-col" />
          <col class="total-col" />
          <col class="shipping-col" />
        </colgroup>
        <thead>
          <tr>
            <th scope="col">№</th>
            <th scope="col">Позиция и предложение</th>
            <th scope="col">Кол-во</th>
            <th scope="col">Цена за ед.</th>
            <th scope="col">Сумма</th>
            <th scope="col">Отгрузка</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in visibleItems" :key="item.id" :class="{ 'pending-row': item.status === 'pending' }">
            <td class="row-number"><span class="mobile-only">№</span>{{ item.id }}</td>
            <td class="row-product">
              <div class="product-title">{{ item.clientName }}</div>
              <div v-if="item.supplierName" class="supplier">
                <span class="supplier-label">Подобрано</span>
                <span>{{ item.supplierName }}</span>
                <span v-if="item.supplierSku" class="sku">Арт. {{ item.supplierSku }}</span>
              </div>
              <div v-else class="supplier pending-supplier">
                <span class="pill pill-warning">{{ early ? 'В очереди на подбор' : 'Ожидает подбора' }}</span>
                <span class="pending-description">Предложения пока нет</span>
              </div>
            </td>
            <td class="row-quantity">
              <span class="mobile-label" aria-hidden="true">Кол-во</span>
              {{ item.quantity }} {{ item.unit }}
            </td>
            <td class="row-price">
              <span class="mobile-label" aria-hidden="true">Цена за ед.</span>
              <span v-if="item.unitPriceKopecks !== null">{{ formatMoney(item.unitPriceKopecks) }}</span>
              <span v-else class="muted">Уточняется</span>
            </td>
            <td class="row-total">
              <span class="mobile-label" aria-hidden="true">Сумма</span>
              <span v-if="item.lineTotalKopecks !== null" class="numeric">{{ formatMoney(item.lineTotalKopecks) }}</span>
              <span v-else class="muted">Уточняется</span>
            </td>
            <td class="row-shipping">
              <span class="mobile-label" aria-hidden="true">Отгрузка</span>
              <span v-if="item.shippingEta">{{ item.shippingEta }}</span>
              <span v-else class="muted">Уточняется</span>
            </td>
          </tr>
        </tbody>
      </table>
    </template>

    <p v-else class="empty-state">
      {{ activeFilter === 'matched' ? 'Подобранных товаров пока нет.' : 'Все позиции уже подобраны.' }}
    </p>

    <div v-if="matched" class="positions-footer">
      <span>Итого по оценённым позициям</span>
      <strong class="numeric">{{ formatMoney(totalKopecks) }}</strong>
    </div>
  </section>
</template>
