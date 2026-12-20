<script setup>
import { computed, ref, watch } from 'vue';
import { onBeforeRouteLeave } from 'vue-router';
import { ElMessage } from 'element-plus';
import { ArrowDown, TopRight, Upload } from '@element-plus/icons-vue';
import PageCard from '../../components/common/PageCard.vue';
import PageHeader from '../../components/common/PageHeader.vue';
import { getOrder, saveOrder, uploadInvoice } from '../../services/orderService';
import { useAuthStore } from '../../stores/auth';
import { formatMoney, paymentLabels, stages } from '../buyer/domain/order';

const props = defineProps({ number: { type: String, required: true } });
const auth = useAuthStore();
const order = ref();
const snapshot = ref('');
const file = ref();
const busy = ref(false);
const error = ref('');
const dirty = computed(() => order.value && JSON.stringify(order.value) !== snapshot.value);
const savedOrder = computed(() => snapshot.value ? JSON.parse(snapshot.value) : null);
const stageIndex = id => stages.findIndex(stage => stage.id === id);
const stageWarnings = computed(() => {
    const current = order.value;
    const saved = savedOrder.value;
    if (!saved || !current || stageIndex(current.stage) <= stageIndex(saved.stage)) return [];

    const warnings = [];
    const pending = current.items.filter(item => item.status === 'pending').length;
    if (pending) warnings.push(`Ожидают подбора: ${pending} из ${current.items.length}.`);
    if (!saved.invoice.available || current.paymentStatus === 'unbilled') {
        warnings.push('Нет актуального PDF для покупателя.');
    } else if (JSON.stringify(current.items) !== JSON.stringify(saved.items)) {
        warnings.push('После сохранения изменений в позициях потребуется новый PDF.');
    }
    return warnings;
});
const editable = computed(() => auth.hasPermission('orders.update') && !busy.value);
const canUpload = computed(() => !dirty.value && !busy.value && order.value.processedCount > 0
    && order.value.paymentStatus !== 'unbilled');

async function run(operation, success) {
    const number = props.number;
    error.value = '';
    busy.value = true;
    try {
        const { data } = await operation();
        if (number !== props.number) return;
        order.value = data.data;
        snapshot.value = JSON.stringify(order.value);
        file.value = null;
        if (success) ElMessage.success(success);
    } catch (e) {
        if (number !== props.number) return;
        error.value = e.response?.data?.message || 'Не удалось выполнить запрос. Проверьте соединение.';
        ElMessage.error(error.value);
    } finally {
        if (number === props.number) busy.value = false;
    }
}

watch(() => props.number, number => {
    order.value = null;
    run(() => getOrder(number));
}, { immediate: true });

watch(dirty, value => {
    if (value) file.value = null;
});

onBeforeRouteLeave(() => !dirty.value || window.confirm('Уйти без сохранения изменений?'));

let nextId = 0;
function addItem() {
    order.value.items.push({
        id: --nextId, clientName: '', quantity: 1, unit: 'шт.', status: 'pending',
        supplierName: null, supplierSku: null, unitPriceKopecks: null, shippingEta: null,
    });
}

function removeItem(index) {
    if (window.confirm(`Удалить позицию №${index + 1} из заявки?`)) order.value.items.splice(index, 1);
}

function save() {
    if (!editable.value || !dirty.value) return;
    run(() => saveOrder(order.value), 'Заявка сохранена');
}
</script>

<template>
    <div class="mx-auto max-w-6xl space-y-5">
        <el-alert v-if="error" type="error" :title="error" :closable="false" />
        <p v-if="!order && busy">Загружаем заявку…</p>
        <template v-if="order">
            <PageHeader :title="`Заявка №${order.number}`" :description="order.payer.name">
                <template #actions>
                    <router-link v-if="order.isDemo" class="inline-flex items-center gap-1 text-sm font-medium text-blue-600 dark:text-blue-400" to="/buyer" target="_blank">
                        Открыть кабинет покупателя <el-icon><TopRight /></el-icon>
                    </router-link>
                </template>
            </PageHeader>

            <form class="space-y-5" @submit.prevent="save">
                <PageCard>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <label>Этап обработки
                            <select v-model="order.stage" :disabled="!editable">
                                <option v-for="stage in stages" :key="stage.id" :value="stage.id">{{ stage.title }}</option>
                            </select>
                        </label>
                        <label>Статус оплаты
                            <select v-model="order.paymentStatus" :disabled="!editable">
                                <option v-for="(label, status) in paymentLabels" :key="status" :value="status">{{ label }}</option>
                            </select>
                        </label>
                        <div>
                            <p class="text-sm text-slate-500">Сохранённая сумма · {{ order.processedCount }} из {{ order.totalCount }}</p>
                            <p class="mt-1 text-2xl font-semibold tabular-nums">{{ formatMoney(order.totalKopecks) }}</p>
                        </div>
                    </div>
                </PageCard>

                <PageCard>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold">Счёт PDF</h2>
                            <p v-if="order.invoice.needsUpdate" class="text-sm font-medium text-amber-700 dark:text-amber-400">Требует обновления. Предыдущий PDF недоступен.</p>
                            <p v-else-if="order.invoice.available" class="text-sm text-emerald-700 dark:text-emerald-400">{{ order.isDemo ? 'Актуальный счёт доступен покупателю' : 'Актуальный счёт загружен' }}</p>
                            <p v-else class="text-sm text-slate-500">Счёт недоступен</p>
                        </div>
                        <template v-if="auth.hasPermission('orders.invoice')">
                            <p v-if="dirty" class="text-sm text-slate-500">Сохраните заявку перед загрузкой PDF.</p>
                            <p v-else-if="!canUpload && !busy" class="text-sm text-slate-500">Подберите товары и укажите статус оплаты.</p>
                            <div v-else class="flex min-w-0 flex-wrap items-center gap-2">
                                <input :key="order.version" type="file" class="max-w-full text-sm file:mr-3 file:cursor-pointer file:rounded-md file:bg-slate-100 file:px-3 file:py-2 file:text-slate-800"
                                    accept="application/pdf,.pdf" aria-label="Выбрать PDF" :disabled="!canUpload" @change="file = $event.target.files[0]" />
                                <el-button :disabled="!canUpload || !file" :icon="Upload"
                                    @click="run(() => uploadInvoice(order, file), 'Счёт загружен')">Загрузить PDF</el-button>
                            </div>
                        </template>
                    </div>
                    <p v-if="order.isDemo" class="mt-3 text-xs text-slate-500">Учебная заявка открыта всем. Используйте только вымышленные данные и учебный PDF до 10 МБ.</p>
                </PageCard>

                <PageCard :padded="false">
                    <div class="flex items-center justify-between gap-2 p-4">
                        <h2 class="text-lg font-semibold">Позиции · {{ order.items.length }}</h2>
                        <el-button v-if="editable" :disabled="order.items.length >= 100" @click="addItem">Добавить позицию</el-button>
                    </div>
                    <details v-for="(item, index) in order.items" :key="item.id" :open="item.id < 0"
                        class="group border-t border-slate-200 dark:border-slate-800">
                        <summary class="flex cursor-pointer list-none items-center gap-3 px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-800">
                            <span class="w-6 shrink-0 text-sm text-slate-500">{{ index + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="break-words text-sm font-medium">{{ item.clientName || 'Новая позиция' }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ item.quantity }} {{ item.unit }} ·
                                    <span v-if="item.status === 'pending'" class="text-amber-700 dark:text-amber-400">Ожидает подбора</span>
                                    <span v-else>{{ item.supplierName }} {{ item.supplierSku }}</span>
                                </p>
                            </div>
                            <strong v-if="!dirty && item.lineTotalKopecks !== null" class="text-sm tabular-nums">{{ formatMoney(item.lineTotalKopecks) }}</strong>
                            <el-icon class="group-open:rotate-180"><ArrowDown /></el-icon>
                        </summary>
                        <fieldset :disabled="!editable" class="grid gap-4 bg-slate-50 p-4 sm:grid-cols-2 lg:grid-cols-4 dark:bg-slate-800">
                            <label class="sm:col-span-2">Название в заявке<input v-model="item.clientName" required maxlength="255" /></label>
                            <label>Количество<input v-model.number="item.quantity" type="number" min="1" max="10000" required /></label>
                            <label>Единица<input v-model="item.unit" maxlength="20" required /></label>
                            <label>Подбор
                                <select v-model="item.status">
                                    <option value="pending">Ожидает подбора</option>
                                    <option value="matched">Подобрано</option>
                                </select>
                            </label>
                            <template v-if="item.status === 'matched'">
                                <label class="sm:col-span-2">Товар поставщика<input v-model="item.supplierName" required maxlength="255" /></label>
                                <label>Цена за единицу, коп.<input v-model.number="item.unitPriceKopecks" type="number" min="1" max="1000000000" required /></label>
                                <label>Артикул<input v-model="item.supplierSku" maxlength="100" /></label>
                                <label class="sm:col-span-2">Срок отгрузки<input v-model="item.shippingEta" maxlength="255" /></label>
                            </template>
                            <div v-if="editable" class="self-end">
                                <el-button type="danger" text :disabled="order.items.length === 1" @click="removeItem(index)">Удалить позицию</el-button>
                            </div>
                        </fieldset>
                    </details>
                </PageCard>
                <div v-if="auth.hasPermission('orders.update')" class="sticky bottom-0 flex flex-wrap items-center justify-end gap-3 rounded-xl border border-slate-200 bg-white p-3 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                    <div v-if="stageWarnings.length" role="alert" class="w-full rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-950">
                        <strong>Проверьте перед сменой этапа.</strong> {{ stageWarnings.join(' ') }}
                    </div>
                    <span v-if="dirty" class="mr-auto text-sm">Есть несохранённые изменения</span>
                    <el-button v-if="dirty" :disabled="busy" @click="order = JSON.parse(snapshot)">Отменить</el-button>
                    <el-button type="primary" native-type="submit" :disabled="!dirty" :loading="busy">Сохранить заявку</el-button>
                </div>
            </form>
        </template>
    </div>
</template>

<style scoped>
label { display: block; font-size: 14px; font-weight: 500; }
label input, select {
    display: block; width: 100%; margin-top: 6px; padding: 8px 10px; border-radius: 6px;
    border: 1px solid var(--el-border-color); background: var(--el-bg-color); color: var(--el-text-color-primary);
}
label input:focus, select:focus { outline: 2px solid var(--el-color-primary); }
summary::-webkit-details-marker { display: none; }
</style>
