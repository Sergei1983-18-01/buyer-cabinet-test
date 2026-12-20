<script setup lang="ts">
import { computed, onUnmounted, ref } from 'vue'
import OrderPositions from './components/OrderPositions.vue'
import OrderProgress from './components/OrderProgress.vue'
import '@fontsource-variable/manrope'
import { getBuyerOrder } from '../../services/orderService'
import { formatMoney, paymentLabels, stages, type Order, type StageId } from './domain/order'

const order = ref<Order>()
const loading = ref(false)
const stage = computed(() => stages.find(stage => stage.id === order.value?.stage))

const stageTitle = (id: StageId) => stages.find(step => step.id === id)?.title
const localTime = new Intl.DateTimeFormat('ru-RU', { dateStyle: 'medium', timeStyle: 'medium' })
const copyResult = ref('')
let clearCopyResult: ReturnType<typeof setTimeout>

async function copyNumber(number: string) {
  clearTimeout(clearCopyResult)
  try {
    await navigator.clipboard.writeText(number)
    copyResult.value = 'Номер скопирован'
  } catch {
    copyResult.value = 'Выделите номер и скопируйте вручную'
  }
  clearCopyResult = setTimeout(() => { copyResult.value = '' }, 3500)
}

onUnmounted(() => clearTimeout(clearCopyResult))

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
        <div class="order-number">
          <h1>Заявка №<span>{{ order.number }}</span></h1>
          <button class="copy-number" type="button" aria-label="Скопировать номер заявки"
            title="Скопировать номер заявки" @click="copyNumber(order.number)">
            <svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
              <rect x="8" y="8" width="13" height="13" rx="3" />
              <path d="M16 5a2 2 0 0 0-2-2H6a3 3 0 0 0-3 3v8a2 2 0 0 0 2 2" />
            </svg>
          </button>
          <span class="copy-result" role="status">{{ copyResult }}</span>
        </div>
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
          <details class="stage-history">
            <summary>История этапов <span>{{ order.stageHistory.length }}</span></summary>
            <ol v-if="order.stageHistory.length">
              <li v-for="(event, index) in order.stageHistory" :key="order.stageHistory.length - index">
                <span>{{ stageTitle(event.from) }} → <strong>{{ stageTitle(event.to) }}</strong></span>
                <time :datetime="event.changedAt">{{ localTime.format(new Date(event.changedAt)) }}</time>
              </li>
            </ol>
            <p v-else>Этап ещё не менялся.</p>
          </details>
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
