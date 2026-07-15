import { useEffect, useState } from "react";
import type { FormEvent } from "react";
import {
  CreditCard,
  Download,
  Printer,
  RefreshCw,
  RotateCcw,
} from "lucide-react";
import { useParams } from "react-router-dom";
import { api, download } from "./lib/api";
import type { Order } from "./types";

const money = (value: string | number) =>
  `${Number(value || 0).toLocaleString("en-GH", { minimumFractionDigits: 2 })} Ghs`;
const badge = (value: string) =>
  value === "paid" || value === "completed"
    ? "bg-emerald-50 text-emerald-700"
    : value === "credit" || value === "processing"
      ? "bg-amber-50 text-amber-700"
      : "bg-slate-100 text-slate-600";
type ReceiptRow = { label: string; detail: string; total: number };
type ExpressPaySession = { checkout_url: string };
type ExpressPayResult = { status: string; message: string };

export function OrderDetailScreen() {
  const { id } = useParams();
  const [order, setOrder] = useState<Order | null>(null);
  const [printMode, setPrintMode] = useState<"a4" | "thermal">("a4");
  const [refundAmount, setRefundAmount] = useState("");
  const [refundReason, setRefundReason] = useState("");
  const [error, setError] = useState("");
  const [paymentBusy, setPaymentBusy] = useState(false);
  const currentUser = JSON.parse(
    localStorage.getItem("asafo_user") || "{}",
  ) as { role?: string };
  useEffect(() => {
    void api<Order>(`/orders/${id}`)
      .then(setOrder)
      .catch((problem) => setError((problem as Error).message));
  }, [id]);
  if (!order) return <p>{error || "Loading order…"}</p>;

  const calculation = order.calculation_data || {};
  const refunded = (order.refunds || []).reduce(
    (sum, refund) => sum + Number(refund.amount),
    0,
  );
  const refundable = Math.max(0, Number(order.total_amount) - refunded);
  const rows: ReceiptRow[] = [];
  calculation.digital_items?.forEach((item: any) =>
    rows.push({
      label: `Digital press × ${item.quantity}`,
      detail: Object.values(item.parts || {})
        .map((part: any) => part.name)
        .join(", "),
      total: item.line_total,
    }),
  );
  calculation.large_format_items?.forEach((item: any) =>
    rows.push({
      label: `${item.material.name} × ${item.quantity}`,
      detail: `${item.width} × ${item.height} ${item.unit} · ${item.square_feet_each} sq ft each${item.eyelet ? " · eyelets" : ""}`,
      total: item.line_total,
    }),
  );
  calculation.products?.forEach((item: any) =>
    rows.push({
      label: `${item.name} × ${item.quantity}`,
      detail: `${money(item.price)} each`,
      total: item.line_total,
    }),
  );
  calculation.services?.forEach((item: any) =>
    rows.push({ label: item.name, detail: "Service", total: item.line_total }),
  );
  calculation.dtf_items?.forEach((item: any) =>
    rows.push({
      label: `DTF ${item.size} × ${item.quantity}`,
      detail: `${money(item.rate)} each`,
      total: item.line_total,
    }),
  );

  function printReceipt(mode: "a4" | "thermal") {
    setPrintMode(mode);
    setTimeout(() => window.print(), 80);
  }
  async function updateStatus(status: string) {
    setOrder(
      await api<Order>(`/orders/${id}`, {
        method: "PATCH",
        body: JSON.stringify({ status }),
      }),
    );
  }
  async function refund(event: FormEvent) {
    event.preventDefault();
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
  async function exportPdf() {
    try {
      setError("");
      await download(
        `/orders/${id}/receipt.pdf`,
        `asafo-receipt-${order!.serial}.pdf`,
      );
    } catch (problem) {
      setError((problem as Error).message);
    }
  }
  async function payOnline() {
    setPaymentBusy(true);
    setError("");
    try {
      const session = await api<ExpressPaySession>(
        `/orders/${id}/payments/expresspay`,
        { method: "POST" },
      );
      window.location.assign(session.checkout_url);
    } catch (problem) {
      setError((problem as Error).message);
      setPaymentBusy(false);
    }
  }
  async function verifyOnlinePayment() {
    setPaymentBusy(true);
    setError("");
    try {
      const result = await api<ExpressPayResult>(
        `/orders/${id}/payments/expresspay/verify`,
        { method: "POST" },
      );
      setOrder(await api<Order>(`/orders/${id}`));
      if (result.status !== "paid")
        setError(`ExpressPay status: ${result.message}`);
    } catch (problem) {
      setError((problem as Error).message);
    } finally {
      setPaymentBusy(false);
    }
  }

  return (
    <div className={`receipt-page print-${printMode}`}>
      <div className="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1 className="text-3xl font-black tracking-tight">
            Order {order.serial}
          </h1>
          <p className="mt-1 text-sm text-slate-500">
            Print on 80 mm thermal or any Windows Epson, Canon or HP printer.
          </p>
        </div>
        <div className="flex flex-wrap gap-2 print:hidden">
          <button
            onClick={() => printReceipt("thermal")}
            className="btn-primary"
          >
            <Printer size={17} /> Thermal 80 mm
          </button>
          <button onClick={() => printReceipt("a4")} className="btn-primary">
            <Printer size={17} /> Standard printer
          </button>
          <button onClick={exportPdf} className="btn-primary">
            <Download size={17} /> Export PDF
          </button>
        </div>
      </div>
      {error && (
        <p className="mb-4 rounded-xl bg-red-50 p-3 text-sm text-red-700 print:hidden">
          {error}
        </p>
      )}
      <div className="grid gap-6 xl:grid-cols-[1fr_360px]">
        <div className="receipt-card rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
          <div className="mb-8 border-b border-dashed pb-6 text-center">
            <div className="mx-auto mb-3 grid h-12 w-12 place-items-center rounded-xl bg-yellow-400 font-black">
              AP
            </div>
            <h2 className="text-xl font-black">ASAFO PRINT POS</h2>
            <p className="text-xs text-slate-500">
              NENIFIX · 00233 20 256 4302
            </p>
            <p className="mt-2 font-mono text-xs">{order.serial}</p>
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
          {rows.map((row, index) => (
            <div
              key={index}
              className="receipt-row flex justify-between gap-4 border-b border-slate-100 py-3 text-sm"
            >
              <span>
                <b>{row.label}</b>
                <small className="block text-slate-500">{row.detail}</small>
              </span>
              <b className="whitespace-nowrap">{money(row.total)}</b>
            </div>
          ))}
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
          <p className="mt-8 text-center text-xs text-slate-500">
            Thank you for choosing Asafo Print.
          </p>
        </div>
        <div className="space-y-6 print:hidden">
          <div className="rounded-2xl border border-blue-200 bg-blue-50 p-5">
            <h3 className="mb-2 flex items-center gap-2 font-black">
              <CreditCard size={18} /> Online payment
            </h3>
            <p className="mb-4 text-sm text-slate-600">
              ExpressPay status:{" "}
              <b className="uppercase">{order.payment_status}</b>
            </p>
            {!["paid", "refunded"].includes(order.payment_status) && (
              <button
                type="button"
                disabled={paymentBusy}
                onClick={() => void payOnline()}
                className="w-full rounded-xl bg-blue-700 py-3 text-sm font-black text-white disabled:opacity-50"
              >
                <CreditCard className="mr-2 inline" size={17} />
                {paymentBusy ? "Connecting…" : "Pay online with ExpressPay"}
              </button>
            )}
            {order.payment_method === "expresspay" &&
              order.payment_status !== "paid" && (
                <button
                  type="button"
                  disabled={paymentBusy}
                  onClick={() => void verifyOnlinePayment()}
                  className="mt-2 w-full rounded-xl border border-blue-300 bg-white py-2.5 text-sm font-black text-blue-800 disabled:opacity-50"
                >
                  <RefreshCw className="mr-2 inline" size={16} /> Verify payment
                  status
                </button>
              )}
          </div>
          {currentUser.role === "developer" && (
            <>
              <div className="rounded-2xl border border-slate-200 bg-white p-5">
                <h3 className="mb-4 font-black">Production status</h3>
                <select
                  className="input"
                  value={order.status}
                  onChange={(event) => void updateStatus(event.target.value)}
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
              </div>
              <div className="rounded-2xl border border-slate-200 bg-white p-5">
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
                    onChange={(event) => setRefundAmount(event.target.value)}
                  />
                  <label className="label mt-4">Reason</label>
                  <textarea
                    className="input"
                    value={refundReason}
                    onChange={(event) => setRefundReason(event.target.value)}
                  />
                  <button
                    disabled={refundable <= 0}
                    className="mt-4 w-full rounded-xl bg-red-600 py-2.5 text-sm font-black text-white disabled:opacity-40"
                  >
                    Refund payment
                  </button>
                </form>
              </div>
            </>
          )}
        </div>
      </div>
    </div>
  );
}
