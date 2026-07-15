import { useEffect, useMemo, useState } from "react";
import type { FormEvent, ReactNode } from "react";
import {
  BrowserRouter,
  NavLink,
  Navigate,
  Route,
  Routes,
  useNavigate,
  useParams,
} from "react-router-dom";
import {
  BarChart3,
  Boxes,
  CircleDollarSign,
  ClipboardList,
  LayoutDashboard,
  LogOut,
  Menu,
  Plus,
  Printer,
  RotateCcw,
  Search,
  ServerCog,
  ShoppingBag,
  Users,
  X,
} from "lucide-react";
import { api, download, token } from "./lib/api";
import type { Client, Material, Order, Page, Product, User } from "./types";
import { NewSaleScreen } from "./NewSaleScreen";
import { OrderDetailScreen } from "./OrderDetailScreen";

const money = (value: string | number) =>
  `${Number(value || 0).toLocaleString("en-GH", { minimumFractionDigits: 2 })} Ghs`;
const badge = (value: string) =>
  value === "paid" || value === "completed"
    ? "bg-emerald-50 text-emerald-700"
    : value === "credit" || value === "processing"
      ? "bg-amber-50 text-amber-700"
      : "bg-slate-100 text-slate-600";

function Login({ onLogin }: { onLogin: (user: User) => void }) {
  const navigate = useNavigate();
  const [username, setUsername] = useState("neni");
  const [password, setPassword] = useState("neni188");
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  async function submit(event: FormEvent) {
    event.preventDefault();
    setBusy(true);
    setError("");
    try {
      const result = await api<{ token: string; user: User }>("/login", {
        method: "POST",
        body: JSON.stringify({ username, password }),
      });
      localStorage.setItem("asafo_token", result.token);
      localStorage.setItem("asafo_user", JSON.stringify(result.user));
      onLogin(result.user);
      navigate("/");
    } catch (e) {
      setError((e as Error).message);
    } finally {
      setBusy(false);
    }
  }
  return (
    <main className="relative grid min-h-screen place-items-center bg-[#080b10] p-6 pb-24 text-white">
      <div className="absolute inset-0 bg-[radial-gradient(circle_at_25%_20%,rgba(250,204,21,.12),transparent_32%)]" />
      <form
        onSubmit={submit}
        className="relative w-full max-w-md rounded-3xl border border-white/10 bg-white/[.06] p-9 shadow-2xl backdrop-blur-xl"
      >
        <div className="mb-8 flex items-center gap-4">
          <div className="grid h-14 w-14 place-items-center rounded-2xl bg-yellow-400 text-xl font-black text-black">
            AP
          </div>
          <div>
            <p className="text-xs font-bold uppercase tracking-[.25em] text-yellow-400">
              NENIFIX
            </p>
            <h1 className="text-2xl font-black">Asafo Print POS</h1>
          </div>
        </div>
        <p className="mb-6 text-sm text-slate-400">
          Sign in to manage sales, production and clients.
        </p>
        <label className="field-label">Username</label>
        <input
          className="input-dark"
          value={username}
          onChange={(e) => setUsername(e.target.value)}
          autoFocus
        />
        <label className="field-label mt-4">Password</label>
        <input
          className="input-dark"
          type="password"
          value={password}
          onChange={(e) => setPassword(e.target.value)}
        />
        {error && (
          <p className="mt-4 rounded-xl bg-red-500/10 p-3 text-sm text-red-300">
            {error}
          </p>
        )}
        <button
          disabled={busy}
          className="mt-6 w-full rounded-xl bg-yellow-400 px-4 py-3 font-extrabold text-black transition hover:bg-yellow-300 disabled:opacity-50"
        >
          {busy ? "Signing in…" : "Sign in"}
        </button>
      </form>
      <DeveloperFooter dark className="absolute bottom-5 left-5 right-5" />
    </main>
  );
}

const nav = [
  ["/", "Overview", LayoutDashboard],
  ["/sale", "New sale", CircleDollarSign],
  ["/orders", "Orders", ClipboardList],
  ["/clients", "Clients", Users],
  ["/inventory", "Products & materials", Boxes],
  ["/analytics", "Analytics", BarChart3],
] as const;

function Shell({
  user,
  onLogout,
  children,
}: {
  user: User;
  onLogout: () => void;
  children: ReactNode;
}) {
  const [open, setOpen] = useState(false);
  return (
    <div className="min-h-screen bg-[#f4f5f7] text-slate-900">
      <aside
        className={`fixed inset-y-0 left-0 z-40 w-72 bg-[#0b0e13] p-5 text-white transition-transform lg:translate-x-0 ${open ? "translate-x-0" : "-translate-x-full"}`}
      >
        <div className="mb-9 flex items-center justify-between">
          <div className="flex items-center gap-3">
            <div className="grid h-11 w-11 place-items-center rounded-xl bg-yellow-400 font-black text-black">
              AP
            </div>
            <div>
              <b>ASAFO POS</b>
              <p className="text-[10px] font-bold tracking-[.2em] text-yellow-400">
                PRINT BUSINESS
              </p>
            </div>
          </div>
          <button className="lg:hidden" onClick={() => setOpen(false)}>
            <X />
          </button>
        </div>
        <nav className="space-y-1">
          {nav
            .filter(
              ([to]) =>
                user.role !== "staff" ||
                ["/sale", "/orders", "/clients"].includes(to),
            )
            .map(([to, label, Icon]) => (
              <NavLink
                key={to}
                to={to}
                end={to === "/"}
                onClick={() => setOpen(false)}
                className={({ isActive }) =>
                  `flex items-center gap-3 rounded-xl px-4 py-3 text-sm font-semibold transition ${isActive ? "bg-yellow-400 text-black" : "text-slate-400 hover:bg-white/5 hover:text-white"}`
                }
              >
                <Icon size={19} />
                {label}
              </NavLink>
            ))}
          {user.role !== "staff" && (
            <a
              href={
                import.meta.env.VITE_BACKEND_URL ||
                "http://127.0.0.1:8000/admin"
              }
              target="_blank"
              rel="noreferrer"
              className="mt-5 flex items-center gap-3 border-t border-white/10 px-4 pt-5 text-sm font-semibold text-slate-400 hover:text-white"
            >
              <ServerCog size={19} /> Backend hub
            </a>
          )}
        </nav>
        <div className="absolute bottom-5 left-5 right-5 border-t border-white/10 pt-5">
          <p className="font-bold">{user.display_name || user.username}</p>
          <p className="mb-4 text-xs capitalize text-slate-500">{user.role}</p>
          <button
            onClick={onLogout}
            className="flex items-center gap-2 text-sm text-slate-400 hover:text-white"
          >
            <LogOut size={17} /> Sign out
          </button>
        </div>
      </aside>
      <div className="lg:pl-72">
        <header className="sticky top-0 z-20 flex h-16 items-center border-b border-slate-200 bg-white/90 px-5 backdrop-blur lg:px-9">
          <button className="mr-4 lg:hidden" onClick={() => setOpen(true)}>
            <Menu />
          </button>
          <div>
            <p className="text-xs font-bold uppercase tracking-widest text-slate-400">
              Asafo Print
            </p>
            <p className="text-sm font-bold">Point of Sale</p>
          </div>
          <div className="ml-auto h-9 w-9 rounded-full bg-yellow-400 text-center text-sm font-black leading-9">
            {user.username.slice(0, 2).toUpperCase()}
          </div>
        </header>
        <div className="p-5 lg:p-9">{children}</div>
        <DeveloperFooter />
      </div>
    </div>
  );
}

function DeveloperFooter({
  dark = false,
  className = "",
}: {
  dark?: boolean;
  className?: string;
}) {
  const linkClass = dark
    ? "font-extrabold text-slate-300 hover:text-yellow-400"
    : "font-extrabold text-slate-600 hover:text-slate-950";
  return (
    <footer
      className={`mx-auto w-full px-5 py-5 text-center text-xs leading-6 ${dark ? "text-slate-500" : "text-slate-500"} ${className}`}
    >
      Developed by <strong>NeniFix</strong> · {" "}
      <a className={linkClass} href="https://nenifix.com" target="_blank" rel="noreferrer">
        Visit nenifix.com
      </a>{" "}
      · {" "}
      <a className={linkClass} href="https://wa.me/233537511886" target="_blank" rel="noreferrer">
        WhatsApp
      </a>{" "}
      · Call {" "}
      <a className={linkClass} href="tel:0537511886">0537511886</a> or {" "}
      <a className={linkClass} href="tel:+233202564302">+233202564302</a>
    </footer>
  );
}

function Heading({
  title,
  copy,
  action,
}: {
  title: string;
  copy: string;
  action?: ReactNode;
}) {
  return (
    <div className="mb-7 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 className="text-3xl font-black tracking-tight">{title}</h1>
        <p className="mt-1 text-sm text-slate-500">{copy}</p>
      </div>
      {action}
    </div>
  );
}
function Card({
  children,
  className = "",
}: {
  children: ReactNode;
  className?: string;
}) {
  return (
    <div
      className={`rounded-2xl border border-slate-200 bg-white p-5 shadow-sm ${className}`}
    >
      {children}
    </div>
  );
}

function Dashboard() {
  const [data, setData] = useState<any>(null);
  useEffect(() => {
    api("/dashboard").then(setData);
  }, []);
  if (!data) return <p>Loading dashboard…</p>;
  const stats =
    data.revenue === undefined
      ? ([
          ["Orders", data.orders, ClipboardList],
          ["Pending jobs", data.pending_orders, CircleDollarSign],
        ] as const)
      : ([
          ["Revenue", money(data.revenue), CircleDollarSign],
          ["Orders", data.orders, ClipboardList],
          ["Clients", data.clients, Users],
          ["Low stock", data.low_stock, Boxes],
        ] as const);
  return (
    <>
      <Heading
        title="Business overview"
        copy="Today’s shop activity at a glance."
        action={
          <NavLink to="/sale" className="btn-primary">
            <Plus size={18} /> New sale
          </NavLink>
        }
      />
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {stats.map(([label, value, Icon]) => (
          <Card key={label}>
            <div className="mb-5 flex items-center justify-between">
              <span className="text-sm font-semibold text-slate-500">
                {label}
              </span>
              <span className="rounded-xl bg-yellow-50 p-2 text-yellow-700">
                <Icon size={19} />
              </span>
            </div>
            <p className="text-3xl font-black">{value}</p>
          </Card>
        ))}
      </div>
      <Card className="mt-6">
        <h2 className="mb-5 text-lg font-black">Recent orders</h2>
        <OrderTable orders={data.recent_orders} />
      </Card>
    </>
  );
}

function OrderTable({ orders }: { orders: Order[] }) {
  return (
    <div className="overflow-x-auto">
      <table className="w-full min-w-[650px] text-left text-sm">
        <thead className="border-b text-xs uppercase tracking-wider text-slate-400">
          <tr>
            <th className="pb-3">Order</th>
            <th>Client</th>
            <th>Total</th>
            <th>Status</th>
            <th>Payment</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          {orders.map((o) => (
            <tr key={o.id} className="border-b border-slate-100 last:border-0">
              <td className="py-4 font-mono text-xs font-bold">
                <NavLink
                  className="hover:text-yellow-700 hover:underline"
                  to={`/orders/${o.id}`}
                >
                  {o.serial}
                </NavLink>
              </td>
              <td>{o.client?.name || "Walk-in"}</td>
              <td className="font-bold">{money(o.total_amount)}</td>
              <td>
                <span className={`badge ${badge(o.status)}`}>{o.status}</span>
              </td>
              <td>
                <span className={`badge ${badge(o.payment_status)}`}>
                  {o.payment_status}
                </span>
              </td>
              <td className="text-slate-500">
                {new Date(o.created_at).toLocaleDateString()}
              </td>
            </tr>
          ))}
        </tbody>
      </table>
      {orders.length === 0 && (
        <p className="py-8 text-center text-slate-400">No orders yet.</p>
      )}
    </div>
  );
}

function Orders() {
  const [page, setPage] = useState<Page<Order> | null>(null);
  useEffect(() => {
    api<Page<Order>>("/orders").then(setPage);
  }, []);
  return (
    <>
      <Heading
        title="Orders"
        copy="Track every print job and payment."
        action={
          <NavLink to="/sale" className="btn-primary">
            <Plus size={18} /> New sale
          </NavLink>
        }
      />
      <Card>
        {page ? <OrderTable orders={page.data} /> : "Loading orders…"}
      </Card>
    </>
  );
}

function LegacyOrderDetail() {
  const { id } = useParams();
  const [order, setOrder] = useState<Order | null>(null);
  const [refundAmount, setRefundAmount] = useState("");
  const [refundReason, setRefundReason] = useState("");
  const [printMode, setPrintMode] = useState<"a4" | "thermal">("a4");
  const [error, setError] = useState("");
  useEffect(() => {
    void api<Order>(`/orders/${id}`).then(setOrder);
  }, [id]);
  if (!order) return <p>Loading order…</p>;
  const calculation = order.calculation_data || {};
  const refunded = (order.refunds || []).reduce(
    (sum, refund) => sum + Number(refund.amount),
    0,
  );
  const refundable = Math.max(0, Number(order.total_amount) - refunded);
  async function updateStatus(status: string) {
    setOrder(
      await api<Order>(`/orders/${id}`, {
        method: "PATCH",
        body: JSON.stringify({ status }),
      }),
    );
  }
  async function refund(e: FormEvent) {
    e.preventDefault();
    setOrder(
      await api<Order>(`/orders/${id}/refunds`, {
        method: "POST",
        body: JSON.stringify({
          amount: Number(refundAmount),
          reason: refundReason,
          method: "cash",
        }),
      }),
    );
    setRefundAmount("");
    setRefundReason("");
  }
  function printReceipt(mode: "a4" | "thermal") {
    setPrintMode(mode);
    setTimeout(() => window.print(), 80);
  }
  async function pdfReceipt() {
    try {
      setError("");
      await download(
        `/orders/${id}/receipt.pdf`,
        `asafo-receipt-${order!.serial}.pdf`,
      );
    } catch (e) {
      setError((e as Error).message);
    }
  }
  void printMode;
  void error;
  void printReceipt;
  void pdfReceipt;
  return (
    <div className="receipt-page">
      <Heading
        title={`Order ${order.serial}`}
        copy="Review, print and manage this job."
        action={
          <div className="flex gap-2 print:hidden">
            <button onClick={() => window.print()} className="btn-primary">
              <Printer size={17} /> Print receipt
            </button>
          </div>
        }
      />
      <div className="grid gap-6 xl:grid-cols-[1fr_360px]">
        <Card className="receipt-card">
          <div className="mb-8 border-b border-dashed pb-6 text-center">
            <div className="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-xl bg-yellow-400 font-black">
              AP
            </div>
            <h2 className="text-xl font-black">ASAFO PRINT POS</h2>
            <p className="text-xs text-slate-500">
              NENIFIX · 00233 20 256 4302
            </p>
          </div>
          <div className="grid gap-4 text-sm sm:grid-cols-2">
            <div>
              <p className="label">Customer</p>
              <b>{order.client?.name || "Walk-in customer"}</b>
              <p className="text-slate-500">{order.client?.phone}</p>
            </div>
            <div className="sm:text-right">
              <p className="label">Date</p>
              <b>{new Date(order.created_at).toLocaleString()}</b>
            </div>
          </div>
          <div className="my-7 border-t" />
          <h3 className="mb-3 font-black capitalize">
            {String(calculation.kind || "Print")} job
          </h3>
          {calculation.kind === "product" &&
            calculation.products?.map((item: any) => (
              <div key={item.id} className="flex justify-between py-2 text-sm">
                <span>
                  {item.name} × {item.quantity}
                </span>
                <b>{money(Number(item.price) * item.quantity)}</b>
              </div>
            ))}
          {calculation.kind === "digital" &&
            ["paper", "finish", "foil", "foil_extra"].map(
              (key) =>
                calculation[key] && (
                  <div key={key} className="flex justify-between py-2 text-sm">
                    <span className="capitalize">
                      {key.replace("_", " ")}: {calculation[key].name}
                    </span>
                    <b>{money(calculation[key].price)}</b>
                  </div>
                ),
            )}
          {calculation.kind === "large" && (
            <div className="flex justify-between py-2 text-sm">
              <span>
                {calculation.material?.name} · {calculation.square_feet} sq ft
              </span>
              <b>{money(order.subtotal)}</b>
            </div>
          )}
          <div className="mt-7 space-y-2 border-t pt-5 text-sm">
            <div className="flex justify-between">
              <span>Subtotal</span>
              <b>{money(order.subtotal)}</b>
            </div>
            <div className="flex justify-between">
              <span>Discount</span>
              <b>-{money(order.discount_amount)}</b>
            </div>
            <div className="flex justify-between pt-2 text-xl">
              <b>Total</b>
              <b>{money(order.total_amount)}</b>
            </div>
            {refunded > 0 && (
              <div className="flex justify-between text-red-600">
                <span>Refunded</span>
                <b>-{money(refunded)}</b>
              </div>
            )}
          </div>
        </Card>
        <div className="space-y-6 print:hidden">
          <Card>
            <h3 className="mb-4 font-black">Production status</h3>
            <select
              className="input"
              value={order.status}
              onChange={(e) => updateStatus(e.target.value)}
            >
              <option value="pending">Pending</option>
              <option value="processing">Processing</option>
              <option value="completed">Completed</option>
            </select>
            <div className="mt-4 flex gap-2">
              <span className={`badge ${badge(order.status)}`}>
                {order.status}
              </span>
              <span className={`badge ${badge(order.payment_status)}`}>
                {order.payment_status}
              </span>
            </div>
          </Card>
          <Card>
            <h3 className="mb-1 flex items-center gap-2 font-black">
              <RotateCcw size={18} /> Issue refund
            </h3>
            <p className="mb-4 text-xs text-slate-500">
              Available: {money(refundable)}
            </p>
            <form onSubmit={refund}>
              <label className="label">Amount</label>
              <input
                required
                max={refundable}
                min="0.01"
                step="0.01"
                className="input"
                type="number"
                value={refundAmount}
                onChange={(e) => setRefundAmount(e.target.value)}
              />
              <label className="label mt-4">Reason</label>
              <textarea
                className="input"
                value={refundReason}
                onChange={(e) => setRefundReason(e.target.value)}
              />
              <button
                disabled={refundable <= 0}
                className="mt-4 w-full rounded-xl bg-red-600 py-2.5 text-sm font-black text-white disabled:opacity-40"
              >
                Refund payment
              </button>
            </form>
          </Card>
        </div>
      </div>
    </div>
  );
}

function Clients() {
  const [page, setPage] = useState<Page<Client> | null>(null);
  const [search, setSearch] = useState("");
  useEffect(() => {
    api<Page<Client>>(`/clients?search=${encodeURIComponent(search)}`).then(
      setPage,
    );
  }, [search]);
  return (
    <>
      <Heading title="Clients" copy="Customer accounts and contact details." />
      <div className="relative mb-5 max-w-md">
        <Search className="absolute left-3 top-3 text-slate-400" size={18} />
        <input
          className="input pl-10"
          placeholder="Search clients…"
          value={search}
          onChange={(e) => setSearch(e.target.value)}
        />
      </div>
      <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        {page?.data.map((c) => (
          <Card key={c.id}>
            <div className="mb-4 flex h-11 w-11 items-center justify-center rounded-full bg-slate-900 font-black text-yellow-400">
              {c.name.slice(0, 2).toUpperCase()}
            </div>
            <h3 className="font-black">{c.name}</h3>
            <p className="mt-1 text-sm text-slate-500">{c.email}</p>
            <p className="text-sm text-slate-500">{c.phone || "No phone"}</p>
            {c.date_of_birth && (
              <p className="mt-2 text-sm font-bold text-amber-700">
                Birthday: {new Date(`${c.date_of_birth}T00:00:00`).toLocaleDateString("en-GH", { day: "numeric", month: "long" })}
              </p>
            )}
            <p className="mt-4 text-xs font-bold uppercase tracking-wider text-slate-400">
              {c.location || "Location not set"}
            </p>
          </Card>
        ))}
      </div>
    </>
  );
}

function Inventory() {
  const [products, setProducts] = useState<Product[]>([]);
  const [materials, setMaterials] = useState<Record<string, Material[]>>({});
  useEffect(() => {
    api<Product[]>("/products").then(setProducts);
    api<Record<string, Material[]>>("/materials").then(setMaterials);
  }, []);
  return (
    <>
      <Heading
        title="Products & materials"
        copy="Pricing and stock—the source of truth for estimates."
      />
      <div className="grid gap-6 xl:grid-cols-2">
        <Card>
          <h2 className="mb-4 text-lg font-black">Retail products</h2>
          {products.map((p) => (
            <div
              key={p.id}
              className="flex items-center justify-between border-b py-3 last:border-0"
            >
              <div>
                <b>{p.name}</b>
                <p className="text-xs text-slate-400">
                  {p.stock_quantity} {p.unit} in stock
                </p>
              </div>
              <b>{money(p.price)}</b>
            </div>
          ))}
        </Card>
        <Card>
          <h2 className="mb-4 text-lg font-black">Print materials</h2>
          {Object.entries(materials).map(([category, items]) => (
            <div key={category} className="mb-5">
              <p className="mb-2 text-xs font-black uppercase tracking-widest text-yellow-700">
                {category.replace("_", " ")}
              </p>
              {items.map((m) => (
                <div key={m.id} className="flex justify-between py-1.5 text-sm">
                  <span>{m.name}</span>
                  <b>{money(m.price)}</b>
                </div>
              ))}
            </div>
          ))}
        </Card>
      </div>
    </>
  );
}

function LegacyNewSale() {
  const navigate = useNavigate();
  const [clients, setClients] = useState<Client[]>([]);
  const [products, setProducts] = useState<Product[]>([]);
  const [materials, setMaterials] = useState<Record<string, Material[]>>({});
  const [mode, setMode] = useState<"product" | "digital" | "large">("digital");
  const [clientId, setClientId] = useState("");
  const [productId, setProductId] = useState("");
  const [selected, setSelected] = useState<Record<string, string>>({});
  const [qty, setQty] = useState(1);
  const [width, setWidth] = useState(1);
  const [height, setHeight] = useState(1);
  const [discount, setDiscount] = useState(0);
  const [payment, setPayment] = useState("unpaid");
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    api<Page<Client>>("/clients").then((p) => setClients(p.data));
    api<Product[]>("/products").then(setProducts);
    api<Record<string, Material[]>>("/materials").then(setMaterials);
  }, []);

  const product = products.find((p) => p.id === Number(productId));
  const material = (category: string) =>
    materials[category]?.find((item) => item.id === Number(selected[category]));
  const paper = material("paper");
  const finish = material("finish");
  const foil = material("foil");
  const foilExtra = material("foil_extra");
  const largeFormat = material("large_format");
  const subtotal = useMemo(() => {
    if (mode === "product") return Number(product?.price || 0) * qty;
    if (mode === "large")
      return Number(largeFormat?.price || 0) * width * height * qty;
    return (
      [paper, finish, foil, foilExtra].reduce(
        (sum, item) => sum + Number(item?.price || 0),
        0,
      ) * qty
    );
  }, [
    mode,
    product,
    largeFormat,
    paper,
    finish,
    foil,
    foilExtra,
    qty,
    width,
    height,
  ]);
  const total = Math.max(0, subtotal - discount);
  const canSubmit =
    mode === "product" ? !!product : mode === "large" ? !!largeFormat : !!paper;

  function materialSelect(category: string, label: string, required = false) {
    return (
      <div>
        <label className="label">{label}</label>
        <select
          required={required}
          className="input"
          value={selected[category] || ""}
          onChange={(e) =>
            setSelected((current) => ({
              ...current,
              [category]: e.target.value,
            }))
          }
        >
          <option value="">Select {label.toLowerCase()}</option>
          {(materials[category] || [])
            .filter((item) => item.is_active)
            .map((item) => (
              <option value={item.id} key={item.id}>
                {item.name} — {money(item.price)}
              </option>
            ))}
        </select>
      </div>
    );
  }

  async function submit(e: FormEvent) {
    e.preventDefault();
    setBusy(true);
    const calculationData =
      mode === "product"
        ? {
            kind: mode,
            products: product
              ? [
                  {
                    id: product.id,
                    name: product.name,
                    quantity: qty,
                    price: product.price,
                  },
                ]
              : [],
          }
        : mode === "large"
          ? {
              kind: mode,
              material: largeFormat,
              width,
              height,
              quantity: qty,
              square_feet: width * height * qty,
            }
          : {
              kind: mode,
              paper,
              finish,
              foil,
              foil_extra: foilExtra,
              quantity: qty,
            };
    try {
      await api("/orders", {
        method: "POST",
        body: JSON.stringify({
          client_id: clientId || null,
          subtotal,
          discount_amount: discount,
          total_amount: total,
          status: "pending",
          payment_status: payment,
          calculation_data: calculationData,
          files: [],
        }),
      });
      navigate("/orders");
    } finally {
      setBusy(false);
    }
  }

  return (
    <>
      <Heading
        title="New sale"
        copy="Create retail, digital press or large-format jobs using your complete price catalog."
      />
      <form onSubmit={submit} className="grid gap-6 xl:grid-cols-[1fr_380px]">
        <Card>
          <div className="mb-6 grid grid-cols-3 gap-2 rounded-xl bg-slate-100 p-1">
            {(
              [
                ["digital", "Digital press"],
                ["large", "Large format"],
                ["product", "Retail item"],
              ] as const
            ).map(([value, label]) => (
              <button
                type="button"
                key={value}
                onClick={() => setMode(value)}
                className={`rounded-lg px-2 py-2.5 text-xs font-black transition sm:text-sm ${mode === value ? "bg-white shadow-sm" : "text-slate-500"}`}
              >
                {label}
              </button>
            ))}
          </div>
          <label className="label">Client</label>
          <select
            className="input"
            value={clientId}
            onChange={(e) => setClientId(e.target.value)}
          >
            <option value="">Walk-in customer</option>
            {clients.map((c) => (
              <option value={c.id} key={c.id}>
                {c.name}
              </option>
            ))}
          </select>
          {mode === "product" && (
            <div className="mt-5 grid gap-4 sm:grid-cols-[1fr_120px]">
              <div>
                <label className="label">Product</label>
                <select
                  required
                  className="input"
                  value={productId}
                  onChange={(e) => setProductId(e.target.value)}
                >
                  <option value="">Select product</option>
                  {products
                    .filter((p) => p.is_active)
                    .map((p) => (
                      <option value={p.id} key={p.id}>
                        {p.name} — {money(p.price)}
                      </option>
                    ))}
                </select>
              </div>
              <div>
                <label className="label">Quantity</label>
                <input
                  required
                  min="1"
                  className="input"
                  type="number"
                  value={qty}
                  onChange={(e) => setQty(Number(e.target.value))}
                />
              </div>
            </div>
          )}
          {mode === "digital" && (
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              {materialSelect("paper", "Paper", true)}
              {materialSelect("finish", "Finish")}
              {materialSelect("foil", "Foil")}
              {materialSelect("foil_extra", "Extra foil")}
              <div>
                <label className="label">Sheets / quantity</label>
                <input
                  required
                  min="1"
                  className="input"
                  type="number"
                  value={qty}
                  onChange={(e) => setQty(Number(e.target.value))}
                />
              </div>
            </div>
          )}
          {mode === "large" && (
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <div className="sm:col-span-2">
                {materialSelect("large_format", "Material", true)}
              </div>
              <div>
                <label className="label">Width (ft)</label>
                <input
                  required
                  min="0.1"
                  step="0.1"
                  className="input"
                  type="number"
                  value={width}
                  onChange={(e) => setWidth(Number(e.target.value))}
                />
              </div>
              <div>
                <label className="label">Height (ft)</label>
                <input
                  required
                  min="0.1"
                  step="0.1"
                  className="input"
                  type="number"
                  value={height}
                  onChange={(e) => setHeight(Number(e.target.value))}
                />
              </div>
              <div>
                <label className="label">Quantity</label>
                <input
                  required
                  min="1"
                  className="input"
                  type="number"
                  value={qty}
                  onChange={(e) => setQty(Number(e.target.value))}
                />
              </div>
            </div>
          )}
          <label className="label mt-5">Payment status</label>
          <select
            className="input"
            value={payment}
            onChange={(e) => setPayment(e.target.value)}
          >
            <option value="unpaid">Unpaid</option>
            <option value="paid">Paid</option>
            <option value="credit">Credit</option>
            <option value="pending">Pending</option>
          </select>
        </Card>
        <Card className="h-fit bg-slate-950 text-white">
          <h2 className="mb-6 text-lg font-black">Sale summary</h2>
          {mode === "large" && (
            <div className="mb-4 flex justify-between text-sm text-slate-400">
              <span>Total area</span>
              <span>{(width * height * qty).toFixed(2)} sq ft</span>
            </div>
          )}
          <div className="space-y-3 text-sm">
            <div className="flex justify-between text-slate-400">
              <span>Subtotal</span>
              <span>{money(subtotal)}</span>
            </div>
            <div className="flex items-center justify-between text-slate-400">
              <span>Discount</span>
              <input
                className="w-28 rounded-lg border border-white/10 bg-white/5 px-2 py-1 text-right text-white"
                type="number"
                min="0"
                value={discount}
                onChange={(e) => setDiscount(Number(e.target.value))}
              />
            </div>
          </div>
          <div className="my-6 border-t border-white/10" />
          <div className="flex items-end justify-between">
            <b>Total</b>
            <strong className="text-2xl text-yellow-400">{money(total)}</strong>
          </div>
          <button
            disabled={busy || !canSubmit}
            className="mt-7 w-full rounded-xl bg-yellow-400 py-3 font-black text-black disabled:opacity-40"
          >
            <ShoppingBag className="mr-2 inline" size={18} />
            {busy ? "Saving…" : "Create order"}
          </button>
        </Card>
      </form>
    </>
  );
}

function Analytics() {
  const [data, setData] = useState<any>(null);
  useEffect(() => {
    const load = () => void api("/analytics").then(setData);
    load();
    const timer = window.setInterval(load, 10000);
    return () => window.clearInterval(timer);
  }, []);
  if (!data) return <p>Loading live analytics…</p>;
  const maximum = Math.max(
    ...data.series.map((item: any) => Number(item.revenue)),
    1,
  );
  return (
    <>
      <Heading
        title="Live analytics"
        copy={`Business performance updated ${new Date(data.generated_at).toLocaleTimeString()}.`}
      />
      <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {[
          ["Today revenue", money(data.today_revenue)],
          ["Today orders", data.today_orders],
          ["Month revenue", money(data.month_revenue)],
          ["Month orders", data.month_orders],
          ["Total revenue", money(data.total_revenue)],
          ["Average sale", money(data.average_sale)],
          ["Clients", data.clients],
          ["Credit outstanding", money(data.credit_outstanding)],
        ].map(([label, value]) => (
          <Card key={String(label)}>
            <p className="text-xs font-black uppercase tracking-wider text-slate-400">
              {label}
            </p>
            <p className="mt-4 text-2xl font-black">{value}</p>
          </Card>
        ))}
      </div>
      <div className="mt-6 grid gap-6 xl:grid-cols-[1fr_360px]">
        <Card>
          <h2 className="mb-5 font-black">Last seven days revenue</h2>
          <div className="flex h-64 items-end gap-3">
            {data.series.map((item: any) => (
              <div
                key={item.date}
                className="flex h-full flex-1 flex-col justify-end gap-2 text-center"
              >
                <small className="text-[10px] font-bold text-slate-500">
                  {money(item.revenue)}
                </small>
                <div
                  className="min-h-1 rounded-t-lg bg-yellow-400"
                  style={{
                    height: `${Math.max(2, (Number(item.revenue) / maximum) * 85)}%`,
                  }}
                />
                <b className="text-xs">{item.label}</b>
              </div>
            ))}
          </div>
        </Card>
        <Card>
          <h2 className="mb-5 font-black">Business sections</h2>
          {Object.entries(data.sections).map(([name, value]) => (
            <div key={name} className="mb-4">
              <div className="flex justify-between text-sm">
                <span className="capitalize">{name.replace("_", " ")}</span>
                <b>{money(value as number)}</b>
              </div>
              <div className="mt-2 h-2 overflow-hidden rounded-full bg-slate-100">
                <div
                  className="h-full rounded-full bg-slate-950"
                  style={{
                    width: `${data.total_revenue ? Math.min(100, (Number(value) / data.total_revenue) * 100) : 0}%`,
                  }}
                />
              </div>
            </div>
          ))}
        </Card>
      </div>
    </>
  );
}

function NewSale() {
  return <NewSaleScreen />;
}

function OrderDetail() {
  return <OrderDetailScreen />;
}

void LegacyOrderDetail;
void LegacyNewSale;

function App() {
  const [user, setUser] = useState<User | null>(() => {
    try {
      return JSON.parse(localStorage.getItem("asafo_user") || "null");
    } catch {
      return null;
    }
  });
  async function logout() {
    try {
      await api("/logout", { method: "POST" });
    } catch {}
    localStorage.removeItem("asafo_token");
    localStorage.removeItem("asafo_user");
    setUser(null);
  }
  return (
    <BrowserRouter>
      <Routes>
        <Route
          path="/login"
          element={token() ? <Navigate to="/" /> : <Login onLogin={setUser} />}
        />
        <Route
          path="*"
          element={
            !token() || !user ? (
              <Navigate to="/login" />
            ) : (
              <Shell user={user} onLogout={logout}>
                <Routes>
                  <Route path="/" element={<Dashboard />} />
                  <Route path="/sale" element={<NewSale />} />
                  <Route path="/orders" element={<Orders />} />
                  <Route path="/orders/:id" element={<OrderDetail />} />
                  <Route path="/clients" element={<Clients />} />
                  <Route path="/inventory" element={<Inventory />} />
                  <Route path="/analytics" element={<Analytics />} />
                </Routes>
              </Shell>
            )
          }
        />
      </Routes>
    </BrowserRouter>
  );
}

export default App;
