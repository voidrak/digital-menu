export interface CafeInfo {
  name: string
  subtitle: string
  currency: string
  telebirr: string
  cbe_account: string
}

export interface Category {
  id: number
  name: string
  slug: string
  description: string | null
  sort_order: number
  is_active: boolean
  menu_items_count?: number
  menu_items?: MenuItem[]
}

export interface MenuItem {
  id: number
  category_id: number | null
  title: string
  description: string | null
  price: number
  image_path: string | null
  image_url: string | null
  is_available: boolean
  sort_order: number
  category?: Category | null
}

export interface DiningTable {
  id: number
  name: string
  table_number: string
  capacity: number
  qr_token: string
  is_active: boolean
  orders_count?: number
}

export interface OrderItem {
  id: number
  order_id: number
  menu_item_id: number | null
  title_snapshot: string
  unit_price: number
  quantity: number
  subtotal: number
  notes: string | null
}

export interface PaymentAccount {
  id: number
  provider_name: string
  account_type: 'bank' | 'mobile_money'
  account_number: string
  account_holder: string | null
  is_active: boolean
  sort_order: number
}

export type OrderStatus = 'pending' | 'preparing' | 'ready' | 'served' | 'cancelled'
export type PaymentStatus = 'unpaid' | 'paid'
export type PaymentMethod = string

export interface Order {
  id: number
  order_number: string
  dining_table_id: number | null
  table_label: string | null
  customer_name: string | null
  customer_phone: string | null
  notes: string | null
  status: OrderStatus
  payment_status: PaymentStatus
  payment_method: PaymentMethod | null
  total_amount: number
  created_at: string
  updated_at: string
  items: OrderItem[]
  dining_table?: DiningTable | null
}

export interface AdminUser {
  id: number
  name: string
  email: string
  phone: string | null
  role: string
}

export interface DashboardStats {
  total_orders: number
  pending_orders: number
  preparing_orders: number
  ready_orders: number
  today_revenue: number
  menu_items_count: number
  active_tables_count: number
}
