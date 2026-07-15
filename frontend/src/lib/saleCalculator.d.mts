export type SaleTotals = { digital: number; large: number; retail: number; dtf: number; services: number; grand: number };
export function calculateSaleTotals(input: {
  digital: Array<{ paper_id: string; finish_id: string; foil_id: string; foil_extra_id: string; quantity: number }>;
  large: Array<{ material_id: string; width: number; height: number; unit: "in" | "ft"; quantity: number; eyelet: boolean }>;
  retail: Array<{ item_id: string; quantity: number }>;
  dtf: Array<{ item_id: string; quantity: number }>;
  services: Array<{ item_id: string; quantity: number }>;
  materials: Record<string, Array<{ id: number; price: string | number }>>;
  products: Array<{ id: number; price: string | number }>;
}): SaleTotals;
