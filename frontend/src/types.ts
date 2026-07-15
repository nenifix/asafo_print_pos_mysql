export type User = {
  id: number;
  username: string;
  display_name: string;
  role: string;
};
export type Client = {
  id: number;
  name: string;
  email: string;
  date_of_birth: string | null;
  phone: string;
  location: string;
};
export type Product = {
  id: number;
  name: string;
  price: string;
  stock_quantity: number;
  unit: string;
  is_active: boolean;
};
export type Material = {
  id: number;
  name: string;
  category: string;
  price: string;
  unit: string;
  is_active: boolean;
};
export type Refund = {
  id: number;
  amount: string;
  reason: string;
  method: string;
  refunded_by: string;
  created_at: string;
};
export type Order = {
  id: number;
  serial: string;
  client: Client | null;
  subtotal: string;
  discount_amount: string;
  total_amount: string;
  status: string;
  payment_status: string;
  payment_method: string;
  payment_transaction_id: string;
  calculation_data: Record<string, any> | null;
  refunds: Refund[];
  created_at: string;
};
export type Page<T> = {
  data: T[];
  current_page: number;
  last_page: number;
  total: number;
};
