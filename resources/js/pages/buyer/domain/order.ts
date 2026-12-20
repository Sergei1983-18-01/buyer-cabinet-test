export type ItemStatus = 'matched' | 'pending'
export type PaymentStatus = 'unpaid' | 'paid' | 'unbilled'

export interface OrderItem {
  id: number
  clientName: string
  supplierName: string | null
  supplierSku: string | null
  quantity: number
  unit: string
  unitPriceKopecks: number | null
  lineTotalKopecks: number | null
  shippingEta: string | null
  status: ItemStatus
}

export interface Order {
  number: string
  stage: StageId
  stageHistory: { from: StageId; to: StageId; changedAt: string }[]
  paymentStatus: PaymentStatus
  processedCount: number
  totalCount: number
  totalKopecks: number
  payer: {
    name: string
    inn: string
    kpp: string
    address: string
    email: string
  }
  invoice: {
    available: boolean
    needsUpdate: boolean
  }
  items: OrderItem[]
}

export const stages = [
  {
    id: 'received',
    title: 'Заявка получена',
    description: 'Мы приняли заявку. Специалист проверит ваш список и начнёт подбирать товары.',
    next: 'Начнём подбор товаров и уточним цены у поставщиков.',
    action: 'Действий от вас пока не требуется.',
  },
  {
    id: 'sourcing',
    title: 'Подбираем товары',
    description: 'Проверяем наличие товаров, цены и сроки отгрузки у поставщиков.',
    next: 'Когда проверка завершится, сообщим о готовности предложения.',
    action: 'Действий от вас пока не требуется.',
  },
  {
    id: 'proposal',
    title: 'Предложение готово',
    description: 'Предложение по подобранным товарам готово к согласованию.',
    next: 'После согласования передадим заказ на отгрузку.',
    action: 'Проверьте товары, цены и сроки отгрузки.',
  },
  {
    id: 'fulfillment',
    title: 'Готовим отгрузку',
    description: 'Комплектуем согласованные товары и готовим документы.',
    next: 'Сообщим, когда товары будут готовы к отгрузке.',
    action: 'Действий от вас пока не требуется.',
  },
] as const

export type Stage = (typeof stages)[number]
export type StageId = Stage['id']

export const paymentLabels: Record<PaymentStatus, string> = {
  unbilled: 'Счёт готовится',
  unpaid: 'Не оплачен',
  paid: 'Оплачен',
}

const rubles = new Intl.NumberFormat('ru-RU', {
  style: 'currency',
  currency: 'RUB',
  minimumFractionDigits: 0,
  maximumFractionDigits: 2,
})

export function formatMoney(kopecks: number) {
  return rubles.format(kopecks / 100)
}
