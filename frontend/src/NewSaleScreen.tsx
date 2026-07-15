import { useEffect, useState } from "react";
import type { FormEvent, ReactNode } from "react";
import { Plus, Search, ShoppingBag, Trash2, UserPlus, X } from "lucide-react";
import { useNavigate } from "react-router-dom";
import { api } from "./lib/api";
import type { Client, Material, Order, Page, Product } from "./types";
import { calculateSaleTotals } from "./lib/saleCalculator.mjs";

type DigitalLine = {
  paper_id: string;
  finish_id: string;
  foil_id: string;
  foil_extra_id: string;
  quantity: number;
};
type LargeLine = {
  material_id: string;
  width: number;
  height: number;
  unit: "in" | "ft";
  quantity: number;
  eyelet: boolean;
};
type SimpleLine = { item_id: string; quantity: number };
type ExpressPaySession = {
  checkout_url: string;
  status: string;
  order_id: number;
};
const digitalLine = (): DigitalLine => ({
  paper_id: "",
  finish_id: "",
  foil_id: "",
  foil_extra_id: "",
  quantity: 1,
});
const largeLine = (): LargeLine => ({
  material_id: "",
  width: 0,
  height: 0,
  unit: "ft",
  quantity: 1,
  eyelet: false,
});
const simpleLine = (): SimpleLine => ({ item_id: "", quantity: 1 });
const money = (value: string | number) =>
  `${Number(value || 0).toLocaleString("en-GH", { minimumFractionDigits: 2 })} Ghs`;

export function NewSaleScreen() {
  const navigate = useNavigate();
  const [materials, setMaterials] = useState<Record<string, Material[]>>({});
  const [products, setProducts] = useState<Product[]>([]);
  const [digital, setDigital] = useState<DigitalLine[]>([digitalLine()]);
  const [large, setLarge] = useState<LargeLine[]>([largeLine()]);
  const [retail, setRetail] = useState<SimpleLine[]>([simpleLine()]);
  const [dtf, setDtf] = useState<SimpleLine[]>([simpleLine()]);
  const [services, setServices] = useState<SimpleLine[]>([simpleLine()]);
  const [clientSearch, setClientSearch] = useState("");
  const [clientResults, setClientResults] = useState<Client[]>([]);
  const [client, setClient] = useState<Client | null>(null);
  const [creatingClient, setCreatingClient] = useState(false);
  const [newClient, setNewClient] = useState({
    name: "",
    phone: "",
    email: "",
    date_of_birth: "",
    location: "",
  });
  const [discount, setDiscount] = useState(0);
  const [payment, setPayment] = useState("");
  const [notes, setNotes] = useState("");
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  useEffect(() => {
    void api<Record<string, Material[]>>("/materials").then(setMaterials);
    void api<Product[]>("/products").then(setProducts);
  }, []);
  useEffect(() => {
    if (client) return;
    const timer = setTimeout(() => {
      void api<Page<Client>>(
        `/clients?search=${encodeURIComponent(clientSearch)}`,
      ).then((page) => setClientResults(page.data));
    }, 180);
    return () => clearTimeout(timer);
  }, [clientSearch, client]);

  const totals = calculateSaleTotals({
    digital,
    large,
    retail,
    dtf,
    services,
    materials,
    products,
  });

  async function createClient() {
    setError("");
    try {
      const created = await api<Client>("/clients", {
        method: "POST",
        body: JSON.stringify({
          ...newClient,
          email: newClient.email || null,
          website: "",
          notes: "",
        }),
      });
      setClient(created);
      setCreatingClient(false);
      setClientSearch("");
    } catch (problem) {
      setError((problem as Error).message);
    }
  }

  async function submit(event: FormEvent) {
    event.preventDefault();
    setBusy(true);
    setError("");
    const calculation_data = {
      digital_items: digital
        .filter((line) => line.paper_id)
        .map((line) => ({
          ...line,
          paper_id: Number(line.paper_id),
          finish_id: line.finish_id ? Number(line.finish_id) : null,
          foil_id: line.foil_id ? Number(line.foil_id) : null,
          foil_extra_id: line.foil_extra_id ? Number(line.foil_extra_id) : null,
        })),
      large_format_items: large
        .filter((line) => line.material_id)
        .map((line) => ({ ...line, material_id: Number(line.material_id) })),
      products: retail
        .filter((line) => line.item_id)
        .map((line) => ({
          product_id: Number(line.item_id),
          quantity: line.quantity,
        })),
      dtf_items: dtf
        .filter((line) => line.item_id)
        .map((line) => ({
          material_id: Number(line.item_id),
          quantity: line.quantity,
        })),
      services: services
        .filter((line) => line.item_id)
        .map((line) => ({
          material_id: Number(line.item_id),
          quantity: line.quantity,
        })),
    };
    try {
      const order = await api<Order>("/orders", {
        method: "POST",
        body: JSON.stringify({
          client_id: client?.id || null,
          discount_amount: discount,
          status: "pending",
          payment_status:
            payment === "expresspay" ? "pending" : payment || "unpaid",
          payment_method:
            payment === "expresspay"
              ? "expresspay"
              : payment === "paid"
                ? "cash"
                : null,
          notes,
          calculation_data,
          files: [],
        }),
      });
      if (payment === "expresspay") {
        try {
          const session = await api<ExpressPaySession>(
            `/orders/${order.id}/payments/expresspay`,
            { method: "POST" },
          );
          window.location.assign(session.checkout_url);
          return;
        } catch {
          navigate(`/orders/${order.id}?payment=initialization_error`);
          return;
        }
      }
      navigate(`/orders/${order.id}`);
    } catch (problem) {
      setError((problem as Error).message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <>
      <div className="mb-7">
        <h1 className="text-3xl font-black tracking-tight">New sale</h1>
        <p className="mt-1 text-sm text-slate-500">
          Add any number of jobs from any section. One combined grand total is
          submitted.
        </p>
      </div>
      <form onSubmit={submit} className="grid gap-6 xl:grid-cols-[1fr_360px]">
        <div className="sticky top-16 z-30 col-span-full flex items-center justify-between gap-4 rounded-2xl border border-yellow-300 bg-slate-950 px-4 py-3 text-white shadow-xl">
          <div>
            <p className="text-[10px] font-black uppercase tracking-[0.18em] text-slate-400">
              Current grand total
            </p>
            <p className="text-xl font-black text-yellow-400">
              {money(Math.max(0, totals.grand - discount))}
            </p>
          </div>
          <button
            type="submit"
            disabled={busy || totals.grand <= 0}
            className="shrink-0 rounded-xl bg-yellow-400 px-4 py-3 font-black text-black disabled:cursor-not-allowed disabled:opacity-40"
          >
            <ShoppingBag className="mr-2 inline" size={18} />
            {busy ? "Submitting…" : "Submit sale"}
          </button>
        </div>
        <div className="space-y-6">
          <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div className="mb-4 flex items-center justify-between">
              <div>
                <h2 className="font-black">Customer</h2>
                <p className="text-xs text-slate-500">
                  Search previous customers or create a profile.
                </p>
              </div>
              <button
                type="button"
                onClick={() => setCreatingClient(true)}
                className="btn-primary"
              >
                <UserPlus size={17} /> New client
              </button>
            </div>
            {client ? (
              <div className="flex items-center justify-between rounded-xl bg-emerald-50 p-4">
                <div>
                  <b>{client.name}</b>
                  <p className="text-sm text-emerald-700">
                    {client.phone || client.email}
                  </p>
                </div>
                <button type="button" onClick={() => setClient(null)}>
                  <X />
                </button>
              </div>
            ) : (
              <div className="relative">
                <Search
                  className="absolute left-3 top-3.5 text-slate-400"
                  size={18}
                />
                <input
                  className="input pl-10"
                  value={clientSearch}
                  onChange={(event) => setClientSearch(event.target.value)}
                  placeholder="Search name, phone or email…"
                />
                <div className="mt-2 max-h-52 overflow-auto rounded-xl border">
                  {clientResults.map((item) => (
                    <button
                      type="button"
                      key={item.id}
                      onClick={() => setClient(item)}
                      className="flex w-full justify-between border-b p-3 text-left text-sm last:border-0 hover:bg-slate-50"
                    >
                      <b>{item.name}</b>
                      <span className="text-slate-500">
                        {item.phone || item.email}
                      </span>
                    </button>
                  ))}
                </div>
              </div>
            )}
            {creatingClient && (
              <div className="mt-4 grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-2">
                <div className="sm:col-span-2 flex justify-between">
                  <b>Create client profile</b>
                  <button
                    type="button"
                    onClick={() => setCreatingClient(false)}
                  >
                    <X size={18} />
                  </button>
                </div>
                <Input
                  label="Name"
                  value={newClient.name}
                  onChange={(value) =>
                    setNewClient((current) => ({ ...current, name: value }))
                  }
                />
                <Input
                  label="Phone"
                  required={false}
                  value={newClient.phone}
                  onChange={(value) =>
                    setNewClient((current) => ({ ...current, phone: value }))
                  }
                />
                <Input
                  label="Email (optional)"
                  required={false}
                  value={newClient.email}
                  onChange={(value) =>
                    setNewClient((current) => ({ ...current, email: value }))
                  }
                />
                <Input
                  label="Location"
                  required={false}
                  value={newClient.location}
                  onChange={(value) =>
                    setNewClient((current) => ({ ...current, location: value }))
                  }
                />
                <div>
                  <label className="label">Birthday (optional)</label>
                  <input
                    className="input"
                    type="date"
                    max={new Date().toISOString().slice(0, 10)}
                    value={newClient.date_of_birth}
                    onChange={(event) =>
                      setNewClient((current) => ({
                        ...current,
                        date_of_birth: event.target.value,
                      }))
                    }
                  />
                </div>
                <button
                  type="button"
                  onClick={() => void createClient()}
                  className="btn-primary sm:col-span-2"
                >
                  Save and use client
                </button>
              </div>
            )}
          </section>

          <SaleSection
            title="Digital Press"
            copy="Paper, finish, foil and extra foil. Add as many press jobs as needed."
            onAdd={() => setDigital((lines) => [...lines, digitalLine()])}
            total={totals.digital}
          >
            {digital.map((line, index) => (
              <Line
                key={index}
                onRemove={() =>
                  setDigital((lines) => lines.filter((_, i) => i !== index))
                }
              >
                <Select
                  label="Paper"
                  value={line.paper_id}
                  items={materials.paper}
                  onChange={(value) =>
                    updateLine(setDigital, index, "paper_id", value)
                  }
                />
                <Select
                  label="Finish"
                  value={line.finish_id}
                  items={materials.finish}
                  onChange={(value) =>
                    updateLine(setDigital, index, "finish_id", value)
                  }
                />
                <Select
                  label="Foil"
                  value={line.foil_id}
                  items={materials.foil}
                  onChange={(value) =>
                    updateLine(setDigital, index, "foil_id", value)
                  }
                />
                <Select
                  label="Extra foil"
                  value={line.foil_extra_id}
                  items={materials.foil_extra}
                  onChange={(value) =>
                    updateLine(setDigital, index, "foil_extra_id", value)
                  }
                />
                <Quantity
                  value={line.quantity}
                  onChange={(value) =>
                    updateLine(setDigital, index, "quantity", value)
                  }
                />
              </Line>
            ))}
          </SaleSection>

          <SaleSection
            title="Large Format"
            copy="Original inches/feet square-foot formula with optional eyelets."
            onAdd={() => setLarge((lines) => [...lines, largeLine()])}
            total={totals.large}
          >
            {large.map((line, index) => {
              const area =
                line.unit === "in"
                  ? (line.width / 12) * (line.height / 12)
                  : line.width * line.height;
              return (
                <Line
                  key={index}
                  onRemove={() =>
                    setLarge((lines) => lines.filter((_, i) => i !== index))
                  }
                >
                  <Select
                    label="Material"
                    value={line.material_id}
                    items={materials.large_format}
                    onChange={(value) =>
                      updateLine(setLarge, index, "material_id", value)
                    }
                  />
                  <NumberInput
                    label={`Width (${line.unit})`}
                    value={line.width}
                    min={0}
                    onChange={(value) =>
                      updateLine(setLarge, index, "width", value)
                    }
                  />
                  <NumberInput
                    label={`Height (${line.unit})`}
                    value={line.height}
                    min={0}
                    onChange={(value) =>
                      updateLine(setLarge, index, "height", value)
                    }
                  />
                  <div>
                    <label className="label">Unit</label>
                    <select
                      className="input"
                      value={line.unit}
                      onChange={(event) =>
                        updateLine(
                          setLarge,
                          index,
                          "unit",
                          event.target.value as "in" | "ft",
                        )
                      }
                    >
                      <option value="in">Inches</option>
                      <option value="ft">Feet</option>
                    </select>
                  </div>
                  <Quantity
                    value={line.quantity}
                    onChange={(value) =>
                      updateLine(setLarge, index, "quantity", value)
                    }
                  />
                  <label className="mt-7 flex items-center gap-2 text-sm font-bold">
                    <input
                      type="checkbox"
                      checked={line.eyelet}
                      onChange={(event) =>
                        updateLine(
                          setLarge,
                          index,
                          "eyelet",
                          event.target.checked,
                        )
                      }
                    />{" "}
                    Eyelets (+1 Ghs each)
                  </label>
                  <p className="self-end text-sm text-blue-700">
                    {area.toFixed(2)} sq ft each
                  </p>
                </Line>
              );
            })}
          </SaleSection>

          <SaleSection
            title="Retail Items"
            copy="Products and items priced only from backend inventory."
            onAdd={() => setRetail((lines) => [...lines, simpleLine()])}
            total={totals.retail}
          >
            {retail.map((line, index) => (
              <Line
                key={index}
                onRemove={() =>
                  setRetail((lines) => lines.filter((_, i) => i !== index))
                }
              >
                <ProductSelect
                  value={line.item_id}
                  items={products}
                  onChange={(value) =>
                    updateLine(setRetail, index, "item_id", value)
                  }
                />
                <Quantity
                  value={line.quantity}
                  onChange={(value) =>
                    updateLine(setRetail, index, "quantity", value)
                  }
                />
              </Line>
            ))}
          </SaleSection>

          <SaleSection
            title="DTF Printing"
            copy="DTF sizes and rates are maintained in backend pricing."
            onAdd={() => setDtf((lines) => [...lines, simpleLine()])}
            total={totals.dtf}
          >
            {dtf.map((line, index) => (
              <Line
                key={index}
                onRemove={() =>
                  setDtf((lines) => lines.filter((_, i) => i !== index))
                }
              >
                <Select
                  label="DTF size / item"
                  value={line.item_id}
                  items={materials.dtf}
                  onChange={(value) =>
                    updateLine(setDtf, index, "item_id", value)
                  }
                />
                <Quantity
                  value={line.quantity}
                  onChange={(value) =>
                    updateLine(setDtf, index, "quantity", value)
                  }
                />
              </Line>
            ))}
          </SaleSection>

          <SaleSection
            title="Items and Optional Services"
            copy="Design, consultation, installation and other backend-priced services."
            onAdd={() => setServices((lines) => [...lines, simpleLine()])}
            total={totals.services}
          >
            {services.map((line, index) => (
              <Line
                key={index}
                onRemove={() =>
                  setServices((lines) => lines.filter((_, i) => i !== index))
                }
              >
                <Select
                  label="Service / item"
                  value={line.item_id}
                  items={materials.service}
                  onChange={(value) =>
                    updateLine(setServices, index, "item_id", value)
                  }
                />
                <Quantity
                  value={line.quantity}
                  onChange={(value) =>
                    updateLine(setServices, index, "quantity", value)
                  }
                />
              </Line>
            ))}
          </SaleSection>
        </div>

        <aside className="h-fit rounded-2xl bg-slate-950 p-5 text-white shadow-sm xl:sticky xl:top-24">
          <h2 className="mb-6 text-lg font-black">Grand total</h2>
          {Object.entries({
            "Digital Press": totals.digital,
            "Large Format": totals.large,
            "Retail Items": totals.retail,
            "DTF Printing": totals.dtf,
            "Optional Services": totals.services,
          }).map(([label, value]) => (
            <div
              key={label}
              className="flex justify-between py-2 text-sm text-slate-400"
            >
              <span>{label}</span>
              <span>{money(value)}</span>
            </div>
          ))}
          <div className="my-5 border-t border-white/10" />
          <div className="flex justify-between text-2xl font-black">
            <span>Total</span>
            <span className="text-yellow-400">
              {money(Math.max(0, totals.grand - discount))}
            </span>
          </div>
          <label className="field-label mt-6">Discount</label>
          <input
            type="number"
            min="0"
            max={totals.grand}
            step="0.01"
            className="input-dark"
            value={discount}
            onChange={(event) => setDiscount(Number(event.target.value))}
          />
          <label className="field-label mt-4">Payment</label>
          <select
            className="input-dark"
            value={payment}
            onChange={(event) => setPayment(event.target.value)}
          >
            <option value="">None / select payment</option>
            <option value="paid">Paid</option>
            <option value="expresspay">Pay online — ExpressPay</option>
            <option value="unpaid">Unpaid</option>
            <option value="credit">Credit</option>
            <option value="pending">Pending</option>
          </select>
          <label className="field-label mt-4">Sale notes</label>
          <textarea
            className="input-dark"
            value={notes}
            onChange={(event) => setNotes(event.target.value)}
          />
          {error && (
            <p className="mt-4 rounded-xl bg-red-500/10 p-3 text-sm text-red-300">
              {error}
            </p>
          )}
          <button
            disabled={busy || totals.grand <= 0}
            className="mt-6 w-full rounded-xl bg-yellow-400 py-3 font-black text-black disabled:opacity-40"
          >
            <ShoppingBag className="mr-2 inline" size={18} />
            {busy ? "Submitting…" : "Submit combined sale"}
          </button>
        </aside>
      </form>
    </>
  );
}

function updateLine<T>(
  setter: React.Dispatch<React.SetStateAction<T[]>>,
  index: number,
  key: keyof T,
  value: T[keyof T],
) {
  setter((lines) =>
    lines.map((line, i) => (i === index ? { ...line, [key]: value } : line)),
  );
}
function SaleSection({
  title,
  copy,
  total,
  onAdd,
  children,
}: {
  title: string;
  copy: string;
  total: number;
  onAdd: () => void;
  children: ReactNode;
}) {
  return (
    <section className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      <div className="mb-4 flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 className="text-lg font-black">{title}</h2>
          <p className="text-xs text-slate-500">{copy}</p>
        </div>
        <div className="text-right">
          <b>{money(total)}</b>
          <button
            type="button"
            onClick={onAdd}
            className="ml-3 rounded-lg bg-slate-950 px-3 py-2 text-xs font-black text-white"
          >
            <Plus className="mr-1 inline" size={15} /> Add
          </button>
        </div>
      </div>
      <div className="space-y-3">{children}</div>
    </section>
  );
}
function Line({
  onRemove,
  children,
}: {
  onRemove: () => void;
  children: ReactNode;
}) {
  return (
    <div className="relative grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2 xl:grid-cols-3">
      {children}
      <button
        type="button"
        onClick={onRemove}
        className="absolute right-2 top-2 rounded-lg p-1 text-red-600 hover:bg-red-50"
        title="Remove line"
      >
        <Trash2 size={16} />
      </button>
    </div>
  );
}
function Select({
  label,
  value,
  items = [],
  required = false,
  onChange,
}: {
  label: string;
  value: string;
  items?: Material[];
  required?: boolean;
  onChange: (value: string) => void;
}) {
  return (
    <div>
      <label className="label">{label}</label>
      <select
        required={required}
        className="input"
        value={value}
        onChange={(event) => onChange(event.target.value)}
      >
        <option value="">None</option>
        {items
          .filter((item) => item.is_active)
          .map((item) => (
            <option key={item.id} value={item.id}>
              {item.name} — {money(item.price)} / {item.unit}
            </option>
          ))}
      </select>
    </div>
  );
}
function ProductSelect({
  value,
  items,
  onChange,
}: {
  value: string;
  items: Product[];
  onChange: (value: string) => void;
}) {
  return (
    <div>
      <label className="label">Product / item</label>
      <select
        className="input"
        value={value}
        onChange={(event) => onChange(event.target.value)}
      >
        <option value="">None</option>
        {items
          .filter((item) => item.is_active)
          .map((item) => (
            <option key={item.id} value={item.id}>
              {item.name} — {money(item.price)}
            </option>
          ))}
      </select>
    </div>
  );
}
function Quantity({
  value,
  onChange,
}: {
  value: number;
  onChange: (value: number) => void;
}) {
  return (
    <NumberInput
      label="Quantity"
      value={value}
      step={1}
      onChange={(next) => onChange(Math.max(1, Math.floor(next)))}
    />
  );
}
function NumberInput({
  label,
  value,
  step = 0.01,
  min = step,
  onChange,
}: {
  label: string;
  value: number;
  step?: number;
  min?: number;
  onChange: (value: number) => void;
}) {
  const normalize = (next: number) => {
    const precision =
      step >= 1 ? 0 : Math.max(0, (String(step).split(".")[1] || "").length);
    if (!Number.isFinite(next)) return min;
    return Number(Math.max(min, next).toFixed(precision));
  };
  return (
    <div>
      <label className="label">{label}</label>
      <div className="flex overflow-hidden rounded-xl border border-slate-200 bg-white focus-within:border-yellow-500 focus-within:ring-4 focus-within:ring-yellow-100">
        <button
          type="button"
          onClick={() => onChange(normalize(value - step))}
          className="w-11 bg-slate-100 font-black hover:bg-slate-200"
          aria-label={`Decrease ${label}`}
        >
          −
        </button>
        <input
          min={min}
          step={step}
          type="number"
          className="min-w-0 flex-1 border-0 bg-white px-3 py-3 text-center text-sm outline-none"
          value={value}
          onChange={(event) => onChange(normalize(Number(event.target.value)))}
          onKeyDown={(event) => {
            if (event.key === "ArrowUp") {
              event.preventDefault();
              onChange(normalize(value + step));
            }
            if (event.key === "ArrowDown") {
              event.preventDefault();
              onChange(normalize(value - step));
            }
          }}
        />
        <button
          type="button"
          onClick={() => onChange(normalize(value + step))}
          className="w-11 bg-slate-100 font-black hover:bg-slate-200"
          aria-label={`Increase ${label}`}
        >
          +
        </button>
      </div>
    </div>
  );
}
function Input({
  label,
  value,
  required = true,
  onChange,
}: {
  label: string;
  value: string;
  required?: boolean;
  onChange: (value: string) => void;
}) {
  return (
    <div>
      <label className="label">{label}</label>
      <input
        required={required}
        className="input"
        value={value}
        onChange={(event) => onChange(event.target.value)}
      />
    </div>
  );
}
