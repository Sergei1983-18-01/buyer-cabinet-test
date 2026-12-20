<script setup lang="ts">
import { computed, ref } from 'vue'
import OrderPositions from './components/OrderPositions.vue'
import OrderProgress from './components/OrderProgress.vue'
import '@fontsource-variable/manrope'
import { getBuyerOrder } from '../../services/orderService'
import { formatMoney, paymentLabels, stages, type Order } from './domain/order'

const order = ref<Order>()
const loading = ref(false)
const stage = computed(() => stages.find(stage => stage.id === order.value?.stage))

async function refresh() {
  loading.value = true
  try {
    const { data } = await getBuyerOrder()
    order.value = data.data
  } catch {
    order.value = undefined
  } finally {
    loading.value = false
  }
}

refresh()
</script>

<template>
<div class="buyer-cabinet">
  <header class="site-header">
    <div class="page-width header-inner">
      <div class="brand">
        <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
        <span>Кабинет покупателя</span>
      </div>
      <button class="refresh" type="button" :disabled="loading" @click="refresh">
        {{ loading ? 'Обновляем…' : 'Обновить' }}
      </button>
    </div>
  </header>

  <main v-if="order && stage" class="page-width main" :aria-busy="loading">
    <div class="page-intro">
      <div class="intro-heading">
        <h1>Заявка №{{ order.number }}</h1>
        <span class="pill pill-neutral">Учебная заявка</span>
      </div>
      <p>{{ order.payer.name }} <span class="separator" aria-hidden="true">·</span> <span>ИНН {{ order.payer.inn }}</span></p>
    </div>

    <div class="overview">
      <section class="panel workflow" aria-labelledby="workflow-title">
        <div class="panel-heading">
          <h2 id="workflow-title">Обработка заявки</h2>
          <span class="pill pill-teal status-pill"><span class="status-dot"></span>{{ stage.title }}</span>
        </div>
        <div aria-live="polite">
          <p class="workflow-description">{{ stage.description }}</p>
          <OrderProgress :active="stage.id" />
          <div class="next-step">
            <span class="icon icon-info" aria-hidden="true">i</span>
            <div>
              <h3>Что дальше</h3>
              <p>{{ stage.next }}</p>
              <p class="action-text">{{ stage.action }}</p>
            </div>
          </div>
        </div>
      </section>

      <section class="panel invoice" aria-labelledby="invoice-title">
        <div class="panel-heading">
          <h2 id="invoice-title">Сумма и счёт</h2>
          <span class="pill" :class="{ 'pill-warning': order.paymentStatus === 'unpaid', 'pill-teal': order.paymentStatus === 'paid', 'pill-neutral': order.paymentStatus === 'unbilled' }">
            {{ paymentLabels[order.paymentStatus] }}
          </span>
        </div>
        <div class="invoice-totals" aria-live="polite">
          <p class="amount-label">Итого по оценённым позициям</p>
          <p v-if="order.processedCount" class="amount numeric">{{ formatMoney(order.totalKopecks) }}</p>
          <p v-else class="amount amount-pending">Уточняется</p>
          <p class="amount-hint">
            Учтено {{ order.processedCount }} из {{ order.totalCount }} позиций.
            <template v-if="order.processedCount < order.totalCount">После подбора остальных товаров сумма может измениться.</template>
          </p>
        </div>
        <div class="invoice-action">
          <template v-if="order.invoice.available">
            <a class="primary-link" href="/api/v1/buyer/order/invoice" download>
              <span class="icon icon-download" aria-hidden="true"></span> Скачать счёт PDF
            </a>
            <p class="invoice-meta">Учебный документ · Не для оплаты</p>
          </template>
          <p v-else-if="order.invoice.needsUpdate" class="invoice-unavailable">Заявка изменилась. Обновляем счёт.</p>
          <p v-else class="invoice-unavailable">Счёт пока недоступен.</p>
        </div>
      </section>
    </div>

    <OrderPositions :items="order.items" :matched="order.processedCount" :total-kopecks="order.totalKopecks" :early="stage.id === 'received'" />

    <section class="panel payer" aria-labelledby="payer-title">
      <h2 id="payer-title">Реквизиты плательщика</h2>
      <dl class="payer-grid">
        <div><dt>Организация</dt><dd>{{ order.payer.name }}</dd></div>
        <div><dt>ИНН / КПП</dt><dd class="numeric">{{ order.payer.inn }} / {{ order.payer.kpp }}</dd></div>
        <div><dt>Адрес</dt><dd>{{ order.payer.address }}</dd></div>
        <div><dt>Электронная почта</dt><dd>{{ order.payer.email }}</dd></div>
      </dl>
      <p class="payer-note">Вымышленные реквизиты. Учебный счёт не предназначен для оплаты.</p>
    </section>
  </main>
  <p v-else class="page-width main" role="status">
    {{ loading ? 'Загружаем заявку…' : 'Не удалось загрузить заявку. Нажмите «Обновить», чтобы повторить.' }}
  </p>
</div>
</template>

<style src="./styles.css"></style>
